<?php

use App\Models\Akun;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\ImportHistorisService;
use App\Support\NamaOrang;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-08-26');

    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->unit = UnitUsaha::factory()->create(['desa_id' => $this->desa->id]);
    $this->piutang = Akun::factory()->create(['kode_akun' => '1-12-001', 'nama_akun' => 'Piutang', 'tipe_akun' => 'aset']);
    $this->modal = Akun::factory()->create(['kode_akun' => '3-10-001', 'nama_akun' => 'Modal', 'tipe_akun' => 'ekuitas']);
    $this->service = app(ImportHistorisService::class);
});

function barisPinjaman(int $sppk, string $nama, ?string $jk, string $tanggal, int $tenor = 10, bool $lunas = true): array
{
    return [
        'baris' => $sppk + 8, 'no_sppk' => $sppk, 'nama' => $nama, 'jenis_kelamin' => $jk, 'sektor' => null,
        'tanggal_pinjaman' => $tanggal, 'tenor' => $tenor, 'pokok' => 1000000.0, 'jasa' => 150000.0,
        'jasa_persen' => 1.5, 'bayar_pokok' => $lunas ? 1000000.0 : 0.0, 'bayar_jasa' => 0.0,
        'sisa_pokok' => $lunas ? 0.0 : 1000000.0, 'lunas' => $lunas,
    ];
}

function imporBaris($ctx, array $rows, array $keputusan = []): array
{
    return $ctx->service->import(
        desaId: $ctx->desa->id,
        parsed: ['periode' => null, 'rows' => $rows],
        unitUsahaId: $ctx->unit->id,
        akunPiutangId: $ctx->piutang->id,
        akunModalId: $ctx->modal->id,
        userId: $ctx->admin->id,
        keputusan: $keputusan,
    );
}

it('menormalkan singkatan dan gelar nama', function () {
    expect(NamaOrang::normal('MHD. Yusuf'))->toBe('MUHAMMAD YUSUF')
        ->and(NamaOrang::normal('H. Abd Rahman'))->toBe('ABDUL RAHMAN')
        ->and(NamaOrang::normal('M Nasir'))->toBe('MUHAMMAD NASIR')
        ->and(NamaOrang::mirip('SUSANTI', 'SUSANTY'))->toBeTrue()
        ->and(NamaOrang::mirip('RINA', 'RANI'))->toBeFalse()
        ->and(NamaOrang::mirip('ANI', 'ANI SUSANTI'))->toBeFalse();
});

it('mengelompokkan penulisan nama yang mirip, tapi tidak yang beda jenis kelamin', function () {
    $rows = [
        barisPinjaman(1, 'MHD YUSUF', 'L', '2016-01-01'),
        barisPinjaman(2, 'MUHAMMAD YUSUF', 'L', '2017-03-01'),
        barisPinjaman(3, 'SUSANTI', 'P', '2016-01-01'),
        barisPinjaman(4, 'SUSANTO', 'L', '2016-01-01'),
        barisPinjaman(5, 'BUDI', 'L', '2016-01-01'),
    ];

    $kelompok = collect($this->service->kandidatGanda($this->desa->id, $rows))->where('jenis', 'mirip')->values();

    expect($kelompok)->toHaveCount(1)
        ->and(collect($kelompok[0]['anggota'])->pluck('nama')->sort()->values()->all())->toBe(['MHD YUSUF', 'MUHAMMAD YUSUF']);
});

it('menggabungkan nama mirip menjadi satu anggota bila dicentang', function () {
    $rows = [
        barisPinjaman(1, 'MHD YUSUF', 'L', '2016-01-01'),
        barisPinjaman(2, 'MUHAMMAD YUSUF', 'L', '2017-03-01', lunas: false),
    ];
    $kelompok = $this->service->kandidatGanda($this->desa->id, $rows);
    $g = $kelompok[0];
    $tujuan = collect($g['anggota'])->firstWhere('nama', 'MUHAMMAD YUSUF')['kunci'];

    $keputusan = $this->service->keputusan($kelompok, [$g['kunci'] => true], [$g['kunci'] => $tujuan], []);
    $hasil = imporBaris($this, $rows, $keputusan);

    expect($hasil['anggota_baru'])->toBe(1)
        ->and(Anggota::withoutGlobalScopes()->pluck('nama')->all())->toBe(['MUHAMMAD YUSUF'])
        ->and(Pinjaman::withoutGlobalScopes()->distinct()->count('anggota_id'))->toBe(1);
});

it('tanpa centang, nama mirip tetap menjadi anggota terpisah', function () {
    $rows = [
        barisPinjaman(1, 'MHD YUSUF', 'L', '2016-01-01'),
        barisPinjaman(2, 'MUHAMMAD YUSUF', 'L', '2017-03-01'),
    ];

    expect(imporBaris($this, $rows)['anggota_baru'])->toBe(2);
});

it('menyambungkan ke anggota yang sudah ada di sistem dengan ejaan berbeda', function () {
    $lama = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'Abdul Rahman', 'nik' => '1405010101010001',
        'jenis_kelamin' => 'L', 'tanggal_gabung' => '2015-01-01', 'status' => 'aktif',
    ]);
    $rows = [barisPinjaman(1, 'ABD RAHMAN', 'L', '2018-01-01', lunas: false)];

    $kelompok = $this->service->kandidatGanda($this->desa->id, $rows);
    expect($kelompok)->toHaveCount(1);
    $g = $kelompok[0];
    expect($g['saran'])->toBe('db:'.$lama->id);

    $hasil = imporBaris($this, $rows, $this->service->keputusan($kelompok, [$g['kunci'] => true], [$g['kunci'] => $g['saran']], []));

    expect($hasil['anggota_baru'])->toBe(0)
        ->and($hasil['anggota_terhubung'])->toBe(1)
        ->and(Pinjaman::withoutGlobalScopes()->first()->anggota_id)->toBe($lama->id);
});

it('menandai nama sama dengan pinjaman tumpang tindih dan bisa dipisah', function () {
    $rows = [
        barisPinjaman(1, 'DESI', 'P', '2017-01-01', tenor: 12),
        barisPinjaman(2, 'DESI', 'P', '2017-05-01', tenor: 12),   // masih berjalan -> mencurigakan
        barisPinjaman(3, 'RUDI', 'L', '2016-01-01', tenor: 6),
        barisPinjaman(4, 'RUDI', 'L', '2017-01-01', tenor: 6),    // berurutan -> wajar
    ];

    $kelompok = collect($this->service->kandidatGanda($this->desa->id, $rows))->where('jenis', 'senama')->values();
    expect($kelompok)->toHaveCount(1)
        ->and($kelompok[0]['anggota'][0]['nama'])->toBe('DESI');

    $hasil = imporBaris($this, $rows, $this->service->keputusan($kelompok->all(), [], [], [$kelompok[0]['kunci'] => true]));

    expect($hasil['anggota_baru'])->toBe(3)
        ->and(Anggota::withoutGlobalScopes()->where('nama', 'DESI')->count())->toBe(2)
        ->and(Anggota::withoutGlobalScopes()->where('nama', 'RUDI')->count())->toBe(1);
});

it('layar tinjau menampilkan kelompok nama dan perkiraan jumlah orang', function () {
    $rows = [
        barisPinjaman(1, 'MHD YUSUF', 'L', '2016-01-01'),
        barisPinjaman(2, 'MUHAMMAD YUSUF', 'L', '2017-03-01'),
        barisPinjaman(3, 'DESI', 'P', '2017-01-01', tenor: 12),
        barisPinjaman(4, 'DESI', 'P', '2017-05-01', tenor: 12),
    ];
    $kelompok = $this->service->kandidatGanda($this->desa->id, $rows);
    $mirip = collect($kelompok)->firstWhere('jenis', 'mirip');
    $senama = collect($kelompok)->firstWhere('jenis', 'senama');

    $this->actingAs($this->admin);

    Livewire\Livewire::test(App\Livewire\MasterData\ImportHistoris\Index::class)
        ->set('step', 2)
        ->set('ringkasan', ['jumlah_anggota' => 3])
        ->set('kelompokGanda', $kelompok)
        ->set('gabung', [$mirip['kunci'] => false])
        ->set('pisah', [$senama['kunci'] => false])
        ->set('namaTujuan', [$mirip['kunci'] => $mirip['saran']])
        ->assertSee('Verifikasi nama (2 kelompok perlu dicek)')
        ->assertSee('MHD YUSUF')
        ->assertSee('SPPK 4')
        ->set("gabung.{$mirip['kunci']}", true)
        ->assertSee('Pakai nama')
        ->assertSet('perkiraanAnggota', 2)
        ->set("pisah.{$senama['kunci']}", true)
        ->assertSet('perkiraanAnggota', 3);
});
