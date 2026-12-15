<?php

use App\Http\Controllers\LivewireFileUploadController;
use App\Livewire\Kas\SaldoAwal;
use App\Livewire\Laporan\ArusKas;
use App\Livewire\Laporan\BukuKas;
use App\Livewire\Laporan\Calk;
use App\Livewire\Laporan\Kolektibilitas;
use App\Livewire\Laporan\LabaRugi;
use App\Livewire\Laporan\LaporanAkhirUsp;
use App\Livewire\Laporan\LaporanTahunan;
use App\Livewire\Laporan\LppUed;
use App\Livewire\Laporan\Neraca;
use App\Livewire\Laporan\NeracaSaldo;
use App\Livewire\Laporan\PerubahanEkuitas;
use App\Livewire\Periode\Show;
use App\Livewire\Periode\TutupTahun;
use App\Livewire\Pinjaman\Create;
use App\Livewire\Pinjaman\Edit;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\TwoFactor;
use App\Livewire\UserManual\Index;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

/*
| Custom Livewire upload endpoint - replaces default signed URL endpoint.
| Stabil di belakang Cloudflare/reverse proxy.
*/
Route::post('livewire/upload-file', LivewireFileUploadController::class)
    ->middleware(['web', 'auth'])
    ->name('livewire.upload-file');

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'unit:pilih'])
    ->name('dashboard');

// Layar pilih unit usaha (Admin Desa / Admin Unit) setelah login
Route::get('pilih-unit', App\Livewire\PilihUnit::class)
    ->middleware(['auth', 'tenant'])
    ->name('pilih-unit');

Route::get('user-manual', Index::class)
    ->middleware(['auth'])
    ->name('user-manual.index');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', Profile::class)->name('profile.edit');
    Route::get('settings/password', Password::class)->name('user-password.edit');
    Route::get('settings/appearance', Appearance::class)->name('appearance.edit');

    Route::get('settings/two-factor', TwoFactor::class)
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');

    // Super Admin & Admin Kabupaten (Dinas PMD) - kelola wilayah & pengumuman
    Route::middleware(['can:kelola_kabupaten'])->group(function () {
        // Kecamatan CRUD
        Route::get('kecamatan', App\Livewire\MasterData\Kecamatan\Index::class)->name('kecamatan.index');
        Route::get('kecamatan/create', App\Livewire\MasterData\Kecamatan\Create::class)->name('kecamatan.create');
        Route::get('kecamatan/{kecamatan}/edit', App\Livewire\MasterData\Kecamatan\Edit::class)->name('kecamatan.edit');

        // Desa CRUD
        Route::get('desa', App\Livewire\MasterData\Desa\Index::class)->name('desa.index');
        Route::get('desa/create', App\Livewire\MasterData\Desa\Create::class)->name('desa.create');
        Route::get('desa/{desa}/edit', App\Livewire\MasterData\Desa\Edit::class)->name('desa.edit');

        // Pengumuman CRUD
        Route::get('pengumuman', App\Livewire\MasterData\Pengumuman\Index::class)->name('pengumuman.index');
    });

    // Khusus Super Admin (teknis) - Pengaturan Sistem & Backup
    Route::middleware(['can:super_admin'])->group(function () {
        Route::get('pengaturan', App\Livewire\MasterData\Pengaturan\Edit::class)->name('pengaturan.index');
        Route::get('backup', App\Livewire\MasterData\Backup\Index::class)->name('backup.index');
        Route::get('hapus-data-desa', App\Livewire\MasterData\HapusDataDesa\Index::class)->name('hapus-data-desa.index');
    });

    // Super Admin & Admin Kecamatan Routes - Pengguna CRUD
    Route::middleware(['can:admin_kecamatan', 'tenant'])->group(function () {
        Route::get('pengguna', App\Livewire\MasterData\Pengguna\Index::class)->name('pengguna.index');
        Route::get('pengguna/create', App\Livewire\MasterData\Pengguna\Create::class)->name('pengguna.create');
        Route::get('pengguna/{user}/edit', App\Livewire\MasterData\Pengguna\Edit::class)->name('pengguna.edit');
    });

    // Admin Desa & Admin Kecamatan Routes - Master Data
    // Index routes - bisa diakses oleh admin desa dan admin kecamatan (read-only untuk admin kecamatan)
    Route::middleware(['can:view_desa_data', 'tenant'])->group(function () {
        Route::get('kelompok', App\Livewire\MasterData\Kelompok\Index::class)->name('kelompok.index')->middleware('unit:simpan_pinjam');
        Route::get('anggota', App\Livewire\MasterData\Anggota\Index::class)->name('anggota.index')->middleware('unit:simpan_pinjam');
        Route::get('anggota/{anggota}', App\Livewire\MasterData\Anggota\Show::class)
            ->whereNumber('anggota')->name('anggota.show')->middleware('unit:simpan_pinjam');
        Route::get('anggota/{anggota}/kartu', App\Http\Controllers\KartuAnggotaController::class)
            ->whereNumber('anggota')->name('anggota.kartu')->middleware('unit:simpan_pinjam');
        // Template standar file LAPKEU untuk diunggah (boleh diunduh semua pengguna data desa)
        Route::get('impor-historis/template', App\Http\Controllers\TemplateLapkeuController::class)->name('impor-historis.template');
        Route::get('akun', App\Livewire\MasterData\Akun\Index::class)->name('akun.index')->middleware('unit:semua');
        Route::get('unit-usaha', App\Livewire\MasterData\UnitUsaha\Index::class)->name('unit-usaha.index')->middleware('unit:semua');
        Route::get('sektor-usaha', App\Livewire\MasterData\SektorUsaha\Index::class)->name('sektor-usaha.index')->middleware('unit:simpan_pinjam');
        Route::get('pinjaman', App\Livewire\Pinjaman\Index::class)->name('pinjaman.index')->middleware('unit:simpan_pinjam');
        // whereNumber agar tidak menabrak route pinjaman/create di grup admin_desa
        Route::get('pinjaman/{pinjaman}', App\Livewire\Pinjaman\Show::class)
            ->whereNumber('pinjaman')->name('pinjaman.show')->middleware('unit:simpan_pinjam');
        Route::get('angsuran', App\Livewire\Angsuran\Index::class)->name('angsuran.index')->middleware('unit:simpan_pinjam');
        Route::get('pinjaman/{pinjaman}/bukti-pencairan', App\Http\Controllers\BuktiPencairanController::class)
            ->whereNumber('pinjaman')->name('pinjaman.bukti-pencairan')->middleware('unit:simpan_pinjam');
        Route::get('angsuran/{angsuran}/kwitansi', App\Http\Controllers\KwitansiAngsuranController::class)
            ->whereNumber('angsuran')->name('angsuran.kwitansi')->middleware('unit:simpan_pinjam');

        // Kas Harian
        Route::get('kas', App\Livewire\Kas\Index::class)->name('kas.index')->middleware('unit:unit');

        // Buku Memorial
        Route::get('memorial', App\Livewire\Memorial\Index::class)->name('memorial.index')->middleware('unit:unit');

        // Laporan
        Route::get('laporan/lpp-ued', LppUed::class)->name('laporan.lpp-ued')->middleware('unit:simpan_pinjam');
        Route::get('laporan/buku-kas', BukuKas::class)->name('laporan.buku-kas')->middleware('unit:unit');
        Route::get('laporan/akhir-usp', LaporanAkhirUsp::class)->name('laporan.akhir-usp')->middleware('unit:simpan_pinjam');
        Route::get('laporan/neraca-saldo', NeracaSaldo::class)->name('laporan.neraca-saldo')->middleware('unit:semua');
        Route::get('laporan/laba-rugi', LabaRugi::class)->name('laporan.laba-rugi')->middleware('unit:semua');
        Route::get('laporan/neraca', Neraca::class)->name('laporan.neraca')->middleware('unit:semua');
        Route::get('laporan/arus-kas', ArusKas::class)->name('laporan.arus-kas')->middleware('unit:semua');
        Route::get('laporan/perubahan-ekuitas', PerubahanEkuitas::class)->name('laporan.perubahan-ekuitas')->middleware('unit:semua');
        Route::get('laporan/kolektibilitas', Kolektibilitas::class)->name('laporan.kolektibilitas')->middleware('unit:simpan_pinjam');
        Route::get('laporan/calk', Calk::class)->name('laporan.calk')->middleware('unit:simpan_pinjam');
        Route::get('laporan/tahunan', LaporanTahunan::class)->name('laporan.tahunan')->middleware('unit:simpan_pinjam');
        Route::get('aset-tetap', App\Livewire\MasterData\AsetTetap\Index::class)->name('aset-tetap.index')->middleware('unit:unit');

        // Periode Akuntansi
        Route::get('periode', App\Livewire\Periode\Index::class)->name('periode.index')->middleware('unit:unit');
        Route::get('periode/{desa_id}/{periode}', Show::class)->name('periode.show')->middleware('unit:unit');
    });

    // Master Akun (COA) - hanya Super Admin & Admin Kecamatan
    Route::middleware(['can:manage_akun', 'tenant'])->group(function () {
        Route::get('akun/create', App\Livewire\MasterData\Akun\Create::class)->name('akun.create');
        Route::get('akun/{akun}/edit', App\Livewire\MasterData\Akun\Edit::class)->name('akun.edit');
    });

    // Admin Desa Routes - Create & Edit (admin kecamatan tidak bisa)
    Route::middleware(['can:admin_desa', 'tenant'])->group(function () {
        // Kelompok CRUD
        Route::get('kelompok/create', App\Livewire\MasterData\Kelompok\Create::class)->name('kelompok.create')->middleware('unit:simpan_pinjam');
        Route::get('kelompok/{kelompok}/edit', App\Livewire\MasterData\Kelompok\Edit::class)->name('kelompok.edit')->middleware('unit:simpan_pinjam');

        // Anggota CRUD
        Route::get('anggota/create', App\Livewire\MasterData\Anggota\Create::class)->name('anggota.create')->middleware('unit:simpan_pinjam');
        Route::get('anggota/{anggota}/edit', App\Livewire\MasterData\Anggota\Edit::class)->name('anggota.edit')->middleware('unit:simpan_pinjam');
        Route::get('anggota/perbaikan-nik', App\Livewire\MasterData\Anggota\PerbaikanNik::class)->name('anggota.perbaikan-nik')->middleware('unit:simpan_pinjam');

        // Unit Usaha CRUD
        Route::get('unit-usaha/create', App\Livewire\MasterData\UnitUsaha\Create::class)->name('unit-usaha.create')->middleware('unit:semua');
        Route::get('unit-usaha/{id}/edit', App\Livewire\MasterData\UnitUsaha\Edit::class)->name('unit-usaha.edit')->middleware('unit:semua');

        // Pinjaman CRUD
        Route::get('pinjaman/create', Create::class)->name('pinjaman.create')->middleware('unit:simpan_pinjam');
        Route::get('pinjaman/{pinjaman}/edit', Edit::class)->name('pinjaman.edit')->middleware('unit:simpan_pinjam');

        // Angsuran CRUD
        Route::get('angsuran/create', App\Livewire\Angsuran\Create::class)->name('angsuran.create')->middleware('unit:simpan_pinjam');

        // Kas Harian CRUD
        Route::get('kas/create', App\Livewire\Kas\Create::class)->name('kas.create')->middleware('unit:unit');
        Route::get('kas/{id}/edit', App\Livewire\Kas\Edit::class)->name('kas.edit')->middleware('unit:unit');
        Route::get('kas/saldo-awal', SaldoAwal::class)->name('kas.saldo-awal')->middleware('unit:unit');
        Route::get('periode/tutup-tahun', TutupTahun::class)->name('periode.tutup-tahun')->middleware('unit:unit');
        Route::get('periode/alokasi-shu', App\Livewire\Periode\AlokasiShu::class)->name('periode.alokasi-shu')->middleware('unit:semua');

        // Buku Memorial CRUD
        Route::get('memorial/create', App\Livewire\Memorial\Create::class)->name('memorial.create')->middleware('unit:unit');
        Route::get('memorial/{id}/edit', App\Livewire\Memorial\Edit::class)->name('memorial.edit')->middleware('unit:unit');

        // BUMDes (Admin Desa, konteks BUMDes)
        Route::get('bumdes/profil', App\Livewire\Bumdes\Profil::class)->name('bumdes.profil')->middleware(['can:kelola_bumdes', 'unit:bumdes']);
        Route::get('bumdes/pengguna', App\Livewire\Bumdes\PenggunaDesa::class)->name('bumdes.pengguna')->middleware(['can:kelola_pengguna_desa', 'unit:bumdes']);

        // Impor data historis dari Excel UEK-SP lama
        Route::get('impor-historis', App\Livewire\MasterData\ImportHistoris\Index::class)->name('impor-historis.index')->middleware('unit:simpan_pinjam');
    });
});
