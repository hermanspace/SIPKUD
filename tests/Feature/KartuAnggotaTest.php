<?php

use App\Models\Anggota;
use App\Models\AngsuranPinjaman;
use App\Models\Desa;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Support\JadwalAngsuran;
use App\Support\RiwayatAnggota;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-14');
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'USP', 'jenis_unit' => 'simpan_pinjam']);
    $this->anggota = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'SITI AMINAH', 'nik' => '1405015001800001',
        'jenis_kelamin' => 'P', 'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);
});

function pinjamanUntuk($ctx, string $tanggal, float $jumlah, int $tenor, string $status = 'aktif'): Pinjaman
{
    return Pinjaman::create([
        'desa_id' => $ctx->desa->id, 'anggota_id' => $ctx->anggota->id, 'nomor_pinjaman' => 'PJM/'.$tanggal,
        'tanggal_pinjaman' => $tanggal, 'jumlah_pinjaman' => $jumlah, 'jangka_waktu_bulan' => $tenor,
        'jasa_persen' => 1.5, 'status_pinjaman' => $status,
    ]);
}

function bayar(Pinjaman $p, int $ke, string $tanggal, float $pokok, float $jasa): void
{
    AngsuranPinjaman::create([
        'pinjaman_id' => $p->id, 'tanggal_bayar' => $tanggal, 'angsuran_ke' => $ke,
        'pokok_dibayar' => $pokok, 'jasa_dibayar' => $jasa, 'denda_dibayar' => 0, 'total_dibayar' => $pokok + $jasa,
    ]);
}

it('menyusun jadwal angsuran flat dengan sisa pembulatan di angsuran terakhir', function () {
    $p = pinjamanUntuk($this, '2026-01-10', 1000000, 3);
    $j = JadwalAngsuran::rencana($p);

    expect(array_column($j, 'pokok'))->toBe([333333.0, 333333.0, 333334.0])
        ->and(array_column($j, 'jasa'))->toBe([15000.0, 15000.0, 15000.0])
        ->and($j[0]['jatuh_tempo']->toDateString())->toBe('2026-02-10');
});

it('menandai angsuran dibayar, telat, dan tertunggak terhadap jadwal', function () {
    $p = pinjamanUntuk($this, '2026-06-10', 1200000, 12);
    bayar($p, 1, '2026-07-05', 100000, 18000);
    bayar($p, 2, '2026-08-20', 100000, 18000);   // jatuh tempo 10 Agustus -> telat

    $baris = collect(JadwalAngsuran::denganRealisasi($p->fresh('angsuran')))->keyBy('ke');
    expect($baris[1]['status'])->toBe('lunas')
        ->and($baris[2]['status'])->toBe('telat')
        ->and($baris[3]['status'])->toBe('tertunggak')
        ->and($baris[12]['status'])->toBe('belum')
        ->and(JadwalAngsuran::jatuhTempoBerikutnya($p->fresh('angsuran'))->toDateString())->toBe('2026-09-10');
});

it('status anggota: bebas, lancar, menunggak', function () {
    expect(RiwayatAnggota::untuk($this->anggota)['status']['kode'])->toBe('bebas');

    $lama = pinjamanUntuk($this, '2024-01-10', 600000, 6, 'lunas');
    expect(RiwayatAnggota::untuk($this->anggota)['status']['kode'])->toBe('bebas');

    pinjamanUntuk($this, '2026-12-01', 1000000, 10);
    expect(RiwayatAnggota::untuk($this->anggota)['status']['kode'])->toBe('lancar');

    Pinjaman::query()->update(['status_pinjaman' => 'lunas']);
    pinjamanUntuk($this, '2026-06-01', 1000000, 10);
    $r = RiwayatAnggota::untuk($this->anggota);
    expect($r['status']['kode'])->toBe('menunggak')
        ->and($r['ringkasan']['kali_meminjam'])->toBe(3)
        ->and($r['ringkasan']['sisa_aktif'])->toBe(1000000.0);
});

it('halaman kartu anggota tampil dan PDF bisa dicetak', function () {
    $p = pinjamanUntuk($this, '2026-06-10', 1200000, 12);
    bayar($p, 1, '2026-07-05', 100000, 18000);

    $this->actingAs($this->admin)->get(route('anggota.show', $this->anggota))
        ->assertOk()
        ->assertSee('SITI AMINAH')
        ->assertSee('Pinjaman ke-1')
        ->assertSee('Menunggak')
        ->assertSee('Rp 1.100.000');

    $this->get(route('anggota.kartu', $this->anggota->id))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    $this->get(route('anggota.index'))->assertSee(route('anggota.show', $this->anggota->id), false);
});

it('admin desa lain tidak bisa membuka kartu anggota', function () {
    $lain = Desa::factory()->create();
    $adminLain = User::factory()->adminDesa($lain->id, $lain->kecamatan_id)->create();

    $this->actingAs($adminLain)->get(route('anggota.kartu', $this->anggota->id))->assertNotFound();
});
