<?php

use App\Livewire\MasterData\HapusDataDesa\Index;
use App\Models\Akun;
use App\Models\Anggota;
use App\Models\AngsuranPinjaman;
use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\Jurnal;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\HapusDataDesaService;
use Livewire\Livewire;

/** Isi satu desa dengan anggota, pinjaman (memicu kas + jurnal), dan angsuran. */
function isiDesa(Desa $desa, string $nik): void
{
    UnitUsaha::factory()->create(['desa_id' => $desa->id, 'kode_unit' => 'USP']);
    $anggota = Anggota::create([
        'desa_id' => $desa->id, 'nama' => 'ANGGOTA '.$desa->id, 'nik' => $nik,
        'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);
    $pinjaman = Pinjaman::create([
        'desa_id' => $desa->id, 'anggota_id' => $anggota->id, 'nomor_pinjaman' => 'PJM/'.$desa->id,
        'tanggal_pinjaman' => '2024-02-01', 'jumlah_pinjaman' => 1000000, 'jangka_waktu_bulan' => 10,
        'jasa_persen' => 1, 'status_pinjaman' => 'aktif',
    ]);
    AngsuranPinjaman::create([
        'pinjaman_id' => $pinjaman->id, 'tanggal_bayar' => '2024-03-01', 'angsuran_ke' => 1,
        'pokok_dibayar' => 100000, 'jasa_dibayar' => 10000, 'denda_dibayar' => 0, 'total_dibayar' => 110000,
    ]);
}

beforeEach(function () {
    Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    Akun::create(['kode_akun' => '1-1100', 'nama_akun' => 'Piutang Pinjaman Anggota', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    Akun::create(['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Jasa Pinjaman', 'tipe_akun' => 'pendapatan', 'status' => 'aktif']);

    $this->desa = Desa::factory()->create(['nama_desa' => 'Kelapapati']);
    $this->lain = Desa::factory()->create(['nama_desa' => 'Moradua']);
    $this->adminDesa = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    isiDesa($this->desa, '1405010101010001');
    isiDesa($this->lain, '1405010101010002');

    $this->super = User::factory()->superAdmin()->create();
});

function hitung(int $desaId): array
{
    return collect(app(HapusDataDesaService::class)->ringkasan($desaId))->map(fn ($r) => $r['jumlah'])->all();
}

it('menghapus semua data desa terpilih tanpa menyentuh desa lain, pengguna, dan COA', function () {
    $sebelumLain = hitung($this->lain->id);
    expect(hitung($this->desa->id)['jurnal'])->toBeGreaterThan(0)
        ->and(hitung($this->desa->id)['transaksi_kas'])->toBeGreaterThan(0);

    $hasil = app(HapusDataDesaService::class)->hapus($this->desa->id);

    expect(array_sum(hitung($this->desa->id)))->toBe(0)
        ->and(array_sum($hasil))->toBeGreaterThan(0)
        ->and(hitung($this->lain->id))->toBe($sebelumLain)
        ->and(Desa::find($this->desa->id))->not->toBeNull()
        ->and($this->adminDesa->fresh())->not->toBeNull()
        ->and(Akun::count())->toBe(3)
        ->and(AuditLog::where('action', 'hapus_data_desa')->count())->toBe(1);

    // NIK anggota yang dihapus bisa dipakai lagi (hapus permanen, bukan soft delete).
    expect(Anggota::withoutGlobalScopes()->withTrashed()->where('nik', '1405010101010001')->exists())->toBeFalse();
});

it('dapat mempertahankan pengaturan desa', function () {
    app(HapusDataDesaService::class)->hapus($this->desa->id, pertahankanPengaturan: true);

    $sisa = hitung($this->desa->id);
    expect($sisa['unit_usaha'])->toBe(1)
        ->and($sisa['anggota'] + $sisa['pinjaman'] + $sisa['jurnal'] + $sisa['transaksi_kas'])->toBe(0);
});

it('halaman meminta konfirmasi nama desa dan membuat backup lebih dulu', function () {
    $backup = Mockery::mock(DatabaseBackupService::class);
    $backup->shouldReceive('create')->once()->with('sebelum-hapus-desa')->andReturn(['filename' => 'sipkud-sebelum-hapus-desa-x.dump']);
    $this->app->instance(DatabaseBackupService::class, $backup);

    $this->actingAs($this->super);

    $c = Livewire::test(Index::class)
        ->set('kecamatanId', $this->desa->kecamatan_id)
        ->set('desaId', $this->desa->id)
        ->assertSee('Anggota')
        ->set('konfirmasi', 'salah')
        ->call('hapus')
        ->assertHasErrors('konfirmasi');
    expect(hitung($this->desa->id)['anggota'])->toBe(1);

    $c->set('konfirmasi', 'kelapapati')
        ->call('hapus')
        ->assertDispatched('success')
        ->assertSee('sipkud-sebelum-hapus-desa-x.dump');
    expect(hitung($this->desa->id)['anggota'])->toBe(0);
});

it('tidak menghapus apa pun bila backup otomatis gagal', function () {
    $backup = Mockery::mock(DatabaseBackupService::class);
    $backup->shouldReceive('create')->andThrow(new RuntimeException('pg_dump tidak ada'));
    $this->app->instance(DatabaseBackupService::class, $backup);

    $this->actingAs($this->super);
    Livewire::test(Index::class)
        ->set('kecamatanId', $this->desa->kecamatan_id)
        ->set('desaId', $this->desa->id)
        ->set('konfirmasi', 'Kelapapati')
        ->call('hapus')
        ->assertSet('pesanError', 'Backup otomatis gagal, data TIDAK dihapus: pg_dump tidak ada');

    expect(hitung($this->desa->id)['anggota'])->toBe(1);
});

it('hanya Super Admin yang dapat membuka halaman', function () {
    $this->actingAs($this->super)->get(route('hapus-data-desa.index'))->assertOk();
    $this->actingAs($this->adminDesa)->get(route('hapus-data-desa.index'))->assertForbidden();
    $this->actingAs(User::factory()->adminKabupaten()->create())->get(route('hapus-data-desa.index'))->assertForbidden();
});
