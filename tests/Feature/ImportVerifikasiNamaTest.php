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

it('menggabungkan nama mirip menjadi satu anggota bila dipilih sama', function () {
    $rows = [
        barisPinjaman(1, 'MHD YUSUF', 'L', '2016-01-01'),
        barisPinjaman(2, 'MUHAMMAD YUSUF', 'L', '2017-03-01', lunas: false),
    ];
    $kelompok = $this->service->kandidatGanda($this->desa->id, $rows);
    $g = $kelompok[0];
    $nama = array_column($g['anggota'], 'nama');
    $iMhd = array_search('MHD YUSUF', $nama);
    $iMuh = array_search('MUHAMMAD YUSUF', $nama);

    $keputusan = $this->service->keputusan($kelompok, [$g['kunci'] => [$iMhd => (string) $iMuh, $iMuh => '']], []);
    $hasil = imporBaris($this, $rows, $keputusan);

    expect($hasil['anggota_baru'])->toBe(1)
        ->and(Anggota::withoutGlobalScopes()->pluck('nama')->all())->toBe(['MUHAMMAD YUSUF'])
        ->and(Pinjaman::withoutGlobalScopes()->distinct()->count('anggota_id'))->toBe(1);
});

it('tanpa pilihan, nama mirip tetap menjadi anggota terpisah', function () {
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
    expect($g['anggota'][0]['kunci'])->toBe('db:'.$lama->id)
        ->and($g['anggota'][0]['hanya_sistem'])->toBeTrue();

    $hasil = imporBaris($this, $rows, $this->service->keputusan($kelompok, [$g['kunci'] => [0 => '', 1 => '0']], []));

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

    $hasil = imporBaris($this, $rows, $this->service->keputusan($kelompok->all(), [], [$kelompok[0]['kunci'] => true]));

    expect($hasil['anggota_baru'])->toBe(3)
        ->and(Anggota::withoutGlobalScopes()->where('nama', 'DESI')->count())->toBe(2)
        ->and(Anggota::withoutGlobalScopes()->where('nama', 'RUDI')->count())->toBe(1);
});

it('layar tinjau: keputusan per nama dan perkiraan jumlah orang', function () {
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
        ->set('tujuan', [$mirip['kunci'] => ['', '']])
        ->set('pisah', [$senama['kunci'] => false])
        ->assertSee('Verifikasi nama (2 kelompok perlu dicek)')
        ->assertSee('Sama dengan MUHAMMAD YUSUF')
        ->assertSee('SPPK 4')
        ->assertSet('perkiraanAnggota', 3)
        ->set("tujuan.{$mirip['kunci']}.0", '1')
        ->assertSet('perkiraanAnggota', 2)
        ->set("pisah.{$senama['kunci']}", true)
        ->assertSet('perkiraanAnggota', 3);
});

it('kasus SUHARDI/SUTARDI 2/SUTARDI/SUWARDI: hanya SUTARDI 2 yang digabung ke SUTARDI', function () {
    $rows = [
        barisPinjaman(1, 'SUHARDI', 'L', '2015-01-01'), barisPinjaman(2, 'SUHARDI', 'L', '2016-06-01'),
        barisPinjaman(3, 'SUTARDI 2', 'L', '2015-01-01'),
        barisPinjaman(4, 'SUTARDI', 'L', '2012-01-01'), barisPinjaman(5, 'SUTARDI', 'L', '2013-01-01'),
        barisPinjaman(6, 'SUWARDI', 'L', '2014-01-01'), barisPinjaman(7, 'SUWARDI', 'L', '2016-01-01'),
    ];
    $kelompok = $this->service->kandidatGanda($this->desa->id, $rows);
    $g = collect($kelompok)->firstWhere('jenis', 'mirip');
    $nama = array_column($g['anggota'], 'nama');
    expect($nama)->toHaveCount(4);

    $i = fn ($n) => array_search($n, $nama);
    $sutardi2 = $g['anggota'][$i('SUTARDI 2')];
    expect($sutardi2['normal'])->toBe($g['anggota'][$i('SUTARDI')]['normal']);

    $this->actingAs($this->admin);
    $c = Livewire\Livewire::test(App\Livewire\MasterData\ImportHistoris\Index::class)
        ->set('step', 2)
        ->set('ringkasan', ['jumlah_anggota' => 4])
        ->set('kelompokGanda', $kelompok)
        ->set('tujuan', [$g['kunci'] => array_fill(0, 4, '')])
        ->assertSee('ejaan sama')
        ->set("tujuan.{$g['kunci']}.{$i('SUTARDI 2')}", (string) $i('SUTARDI'))
        ->assertSet('perkiraanAnggota', 3);

    $keputusan = $this->service->keputusan($kelompok, $c->get('tujuan'), []);
    expect($keputusan['alias'])->toHaveCount(1);

    $hasil = imporBaris($this, $rows, $keputusan);
    expect($hasil['anggota_baru'])->toBe(3)
        ->and(App\Models\Anggota::withoutGlobalScopes()->pluck('nama')->sort()->values()->all())->toBe(['SUHARDI', 'SUTARDI', 'SUWARDI']);
});

it('pilihan berantai diratakan dan pilihan melingkar menggantikan yang lama', function () {
    $rows = [
        barisPinjaman(1, 'SUHARDI', 'L', '2015-01-01'),
        barisPinjaman(2, 'SUTARDI', 'L', '2012-01-01'),
        barisPinjaman(3, 'SUWARDI', 'L', '2014-01-01'),
    ];
    $kelompok = $this->service->kandidatGanda($this->desa->id, $rows);
    $g = $kelompok[0];
    $k = $g['kunci'];

    $this->actingAs($this->admin);
    Livewire\Livewire::test(App\Livewire\MasterData\ImportHistoris\Index::class)
        ->set('step', 2)
        ->set('ringkasan', ['jumlah_anggota' => 3])
        ->set('kelompokGanda', $kelompok)
        ->set('tujuan', [$k => ['', '', '']])
        ->set("tujuan.$k.0", '1')        // A sama dengan B
        ->set("tujuan.$k.1", '2')        // B sama dengan C -> A ikut ke C
        ->assertSet("tujuan.$k", ['2', '2', ''])
        ->assertSet('perkiraanAnggota', 1)
        ->set("tujuan.$k.2", '0')        // C sama dengan A (melingkar) -> A dan B jadi tujuan
        ->assertSet("tujuan.$k", ['', '0', '0'])
        ->assertSet('perkiraanAnggota', 1);
});
