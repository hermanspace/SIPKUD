<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Peran baru: pengelola_bumdes - dibuat Admin Desa; membuka semua unit dan
 * konteks BUMDes seperti Admin Desa, tetapi tidak mengelola akun pengguna.
 */
return new class extends Migration
{
    private const ROLES = ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'admin_desa', 'pengelola_bumdes', 'admin_unit', 'executive_view'];

    private const ROLES_LAMA = ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'admin_desa', 'admin_unit', 'executive_view'];

    public function up(): void
    {
        $this->terapkan(self::ROLES);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'pengelola_bumdes')->update(['role' => 'admin_unit']);
        $this->terapkan(self::ROLES_LAMA);
    }

    private function terapkan(array $roles): void
    {
        $driver = DB::connection()->getDriverName();
        $daftar = implode("', '", $roles);

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('{$daftar}'))");
        } elseif ($driver !== 'sqlite') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('{$daftar}') NOT NULL DEFAULT 'admin_desa'");
        }
    }
};
