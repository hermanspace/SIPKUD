<?php

namespace App\Providers;

use App\Models\Pengaturan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama bulan/hari pada laporan & PDF (translatedFormat) dalam bahasa
        // Indonesia, terlepas dari APP_LOCALE untuk pesan sistem.
        Carbon::setLocale('id');

        // Memaksa skema URL ke HTTPS di production untuk mencegah mixed content
        // (di belakang proxy/SSL termination). Tidak dipaksakan di local/testing.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Define gates for role-based access.
        // super_admin = urusan TEKNIS saja: Pengaturan Sistem & Backup/Restore.
        Gate::define('super_admin', function ($user) {
            return $user->isSuperAdmin();
        });

        // Kelola wilayah, pengumuman, dan urusan fungsional tingkat kabupaten:
        // Super Admin + Admin Kabupaten (Dinas PMD).
        Gate::define('kelola_kabupaten', function ($user) {
            return $user->hasKabupatenScope();
        });

        Gate::define('admin_kecamatan', function ($user) {
            return $user->isAdminKecamatan() || $user->hasKabupatenScope();
        });

        // Operator desa: Admin Desa (semua unit) dan Admin Unit (unitnya saja)
        Gate::define('admin_desa', function ($user) {
            return $user->isOperatorDesa();
        });

        // Pengelolaan tingkat BUMDes (profil, unit usaha, alokasi SHU)
        Gate::define('kelola_bumdes', function ($user) {
            return $user->isAdminDesa() || $user->isPengelolaBumdes();
        });

        // Membuat & mengelola akun Pengelola BUMDes / Pengelola Unit: Admin Desa saja
        Gate::define('kelola_pengguna_desa', function ($user) {
            return $user->isAdminDesa();
        });

        // Gate untuk manage master akun (COA)
        Gate::define('manage_akun', function ($user) {
            return $user->hasKabupatenScope() || $user->isAdminKecamatan();
        });

        // Gate untuk read-only access - admin kecamatan bisa melihat data di kecamatannya
        Gate::define('view_desa_data', function ($user) {
            return $user->isOperatorDesa() || $user->isAdminKecamatan() || $user->hasKabupatenScope();
        });

        // Share pengaturan globally to all views
        View::composer('*', function ($view) {
            try {
                $pengaturan = Pengaturan::getSettings();
                $view->with('pengaturan', $pengaturan);
            } catch (\Exception $e) {
                // If table doesn't exist yet, use defaults
                $view->with('pengaturan', (object) [
                    'nama_instansi' => 'SIPKUD',
                    'nama_daerah' => 'Kabupaten',
                    'base_title' => 'SIPKUD - Sistem Informasi Pelaporan Keuangan USP Desa',
                    'logo_instansi' => null,
                    'favicon' => null,
                ]);
            }
        });
    }
}
