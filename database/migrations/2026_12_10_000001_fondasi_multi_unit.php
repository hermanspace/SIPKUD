<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fondasi multi-unit:
 * - satu BUMDes per desa, unit usaha di bawahnya dengan jenis unit
 * - pinjaman terikat ke unit (unit simpan pinjam)
 * - peran Admin Unit (pengguna terkunci pada satu unit)
 *
 * Data lama tidak diubah isinya: setiap desa mendapat BUMDes, unit simpan
 * pinjamnya ditandai (atau dibuat bila belum ada), dan semua pinjaman
 * diarahkan ke unit itu. Jurnal/kas/neraca saldo yang belum punya unit
 * dibiarkan; aplikasi memperlakukannya sebagai milik unit simpan pinjam.
 */
return new class extends Migration
{
    private const ROLES = ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'admin_desa', 'admin_unit', 'executive_view'];

    private const ROLES_LAMA = ['super_admin', 'admin_kabupaten', 'admin_kecamatan', 'admin_desa', 'executive_view'];

    public function up(): void
    {
        Schema::create('bumdes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->unique()->constrained('desa')->cascadeOnDelete();
            $table->string('nama');
            $table->string('nomor_badan_hukum')->nullable();
            $table->date('tanggal_berdiri')->nullable();
            $table->text('alamat')->nullable();
            $table->string('nama_direktur')->nullable();
            $table->string('nama_bendahara')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->timestamps();
        });

        Schema::table('unit_usaha', function (Blueprint $table) {
            $table->foreignId('bumdes_id')->nullable()->after('desa_id')->constrained('bumdes')->nullOnDelete();
            $table->string('jenis_unit', 30)->nullable()->after('nama_unit');
        });

        Schema::table('pinjaman', function (Blueprint $table) {
            $table->foreignId('unit_usaha_id')->nullable()->after('desa_id')->constrained('unit_usaha')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('unit_usaha_id')->nullable()->after('desa_id')->constrained('unit_usaha')->nullOnDelete();
        });

        $this->terapkanRole(self::ROLES);
        $this->isiDataLama();
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'admin_unit')->update(['role' => 'admin_desa']);
        $this->terapkanRole(self::ROLES_LAMA);

        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('unit_usaha_id'));
        Schema::table('pinjaman', fn (Blueprint $t) => $t->dropConstrainedForeignId('unit_usaha_id'));
        Schema::table('unit_usaha', function (Blueprint $t) {
            $t->dropConstrainedForeignId('bumdes_id');
            $t->dropColumn('jenis_unit');
        });
        Schema::dropIfExists('bumdes');
    }

    private function isiDataLama(): void
    {
        $sekarang = now();

        foreach (DB::table('desa')->orderBy('id')->get(['id', 'nama_desa']) as $desa) {
            $bumdesId = DB::table('bumdes')->insertGetId([
                'desa_id' => $desa->id,
                'nama' => 'BUMDes '.$desa->nama_desa,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

            DB::table('unit_usaha')->where('desa_id', $desa->id)->update(['bumdes_id' => $bumdesId]);

            $uspId = $this->cariUnitSimpanPinjam($desa->id);
            if ($uspId === null) {
                $kode = DB::table('unit_usaha')->where('desa_id', $desa->id)->where('kode_unit', 'USP')->exists() ? 'USP-1' : 'USP';
                $uspId = DB::table('unit_usaha')->insertGetId([
                    'desa_id' => $desa->id,
                    'bumdes_id' => $bumdesId,
                    'kode_unit' => $kode,
                    'nama_unit' => 'Unit Simpan Pinjam',
                    'deskripsi' => 'Dibuat otomatis saat fondasi multi-unit dipasang.',
                    'status' => 'aktif',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            }

            DB::table('unit_usaha')->where('id', $uspId)->update(['jenis_unit' => 'simpan_pinjam']);
            DB::table('pinjaman')->where('desa_id', $desa->id)->whereNull('unit_usaha_id')->update(['unit_usaha_id' => $uspId]);
        }
    }

    /** Unit simpan pinjam yang sudah ada: kode/nama khas USP, yang paling banyak dipakai. */
    private function cariUnitSimpanPinjam(int $desaId): ?int
    {
        $kandidat = DB::table('unit_usaha')
            ->where('desa_id', $desaId)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereIn(DB::raw('UPPER(kode_unit)'), ['USP', 'UED-SP', 'UEDSP', 'UED SP', 'SP', 'UEK', 'UEK-SP', 'UEKSP'])
                    ->orWhereRaw('LOWER(nama_unit) LIKE ?', ['%simpan%pinjam%'])
                    ->orWhereRaw('LOWER(nama_unit) LIKE ?', ['%usp%'])
                    ->orWhereRaw('LOWER(nama_unit) LIKE ?', ['%ued%'])
                    ->orWhereRaw('LOWER(nama_unit) LIKE ?', ['%uek%']);
            })
            ->pluck('id');

        if ($kandidat->isEmpty()) {
            return null;
        }

        $terpilih = null;
        $terbanyak = -1;
        foreach ($kandidat->sort()->values() as $id) {
            $jumlah = DB::table('transaksi_kas')->where('unit_usaha_id', $id)->count();
            if ($jumlah > $terbanyak) {
                [$terpilih, $terbanyak] = [(int) $id, $jumlah];
            }
        }

        return $terpilih;
    }

    private function terapkanRole(array $roles): void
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
