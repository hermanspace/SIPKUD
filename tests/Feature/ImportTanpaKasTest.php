<?php

use App\Models\Akun;
use App\Models\Desa;
use App\Models\Jurnal;
use App\Models\TransaksiKas;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\ImportHistorisService;
use Illuminate\Support\Carbon;

it('impor historis tidak membuat transaksi kas walau akun Kas dan Piutang Pinjaman Anggota ada', function () {
    Carbon::setTestNow('2026-08-26');
    $desa = Desa::factory()->create();
    $admin = User::factory()->adminDesa($desa->id, $desa->kecamatan_id)->create();
    $unit = UnitUsaha::factory()->create(['desa_id' => $desa->id, 'kode_unit' => 'USP']);
    Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    $piutang = Akun::create(['kode_akun' => '1-1100', 'nama_akun' => 'Piutang Pinjaman Anggota', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    Akun::create(['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Jasa Pinjaman', 'tipe_akun' => 'pendapatan', 'status' => 'aktif']);
    $modal = Akun::create(['kode_akun' => '3-1000', 'nama_akun' => 'Modal', 'tipe_akun' => 'ekuitas', 'status' => 'aktif']);

    $this->actingAs($admin);
    $service = app(ImportHistorisService::class);
    $service->import($desa->id, $service->parse(base_path('tests/Fixtures/lapkeu-uek-sample.xls')), $unit->id, $piutang->id, $modal->id, $admin->id);

    expect(TransaksiKas::withoutGlobalScopes()->count())->toBe(0)
        ->and(Jurnal::withoutGlobalScopes()->count())->toBe(1);
});

it('perintah pembersihan menghapus kas keliru dari impor versi lama dan menghitung ulang neraca saldo', function () {
    Carbon::setTestNow('2026-08-26');
    $desa = Desa::factory()->create();
    UnitUsaha::factory()->create(['desa_id' => $desa->id, 'kode_unit' => 'USP']);
    $kas = Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    Akun::create(['kode_akun' => '1-1100', 'nama_akun' => 'Piutang Pinjaman Anggota', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    $anggota = App\Models\Anggota::create([
        'desa_id' => $desa->id, 'nama' => 'LAMA', 'nik' => '9900001000000001', 'nik_sementara' => true,
        'tanggal_gabung' => '2017-01-01', 'status' => 'aktif',
    ]);

    // Perilaku impor versi lama: Pinjaman::create memicu kas keluar + jurnal.
    App\Models\Pinjaman::create([
        'desa_id' => $desa->id, 'anggota_id' => $anggota->id, 'nomor_pinjaman' => 'IMP/1/1', 'no_sppk' => 1,
        'tanggal_pinjaman' => '2026-05-10', 'jumlah_pinjaman' => 5000000, 'jangka_waktu_bulan' => 10,
        'jasa_persen' => 1, 'status_pinjaman' => 'aktif', 'sumber' => 'import_excel',
    ]);
    $saldoKas = fn () => (float) App\Models\NeracaSaldo::withoutGlobalScopes()
        ->where('akun_id', $kas->id)->where('periode', '2026-05')->sum('mutasi_kredit');
    expect(TransaksiKas::withoutGlobalScopes()->count())->toBe(1)->and($saldoKas())->toBe(5000000.0);

    $this->artisan('sipkud:bersihkan-kas-impor')->assertSuccessful();
    expect(TransaksiKas::withoutGlobalScopes()->count())->toBe(1);

    $this->artisan('sipkud:bersihkan-kas-impor --hapus')->assertSuccessful();
    expect(TransaksiKas::withoutGlobalScopes()->count())->toBe(0)
        ->and(Jurnal::withoutGlobalScopes()->count())->toBe(0)
        ->and($saldoKas())->toBe(0.0);
});
