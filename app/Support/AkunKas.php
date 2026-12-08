<?php

namespace App\Support;

use App\Models\Akun;
use Illuminate\Support\Collection;

/**
 * Daftar akun untuk form Kas Harian.
 *
 * Akun lawan disaring sesuai jenis transaksi supaya operator tidak salah
 * pilih: kas masuk tidak menawarkan akun beban, kas keluar tidak
 * menawarkan akun pendapatan, dan akun kas/bank sendiri tidak muncul.
 */
class AkunKas
{
    /** Urutan kelompok akun lawan: yang paling sering dipakai lebih dulu. */
    private const URUTAN = [
        'masuk' => ['pendapatan', 'aset', 'kewajiban', 'ekuitas'],
        'keluar' => ['beban', 'aset', 'kewajiban', 'ekuitas'],
    ];

    public const LABEL = [
        'pendapatan' => 'Pendapatan',
        'beban' => 'Beban / Biaya',
        'aset' => 'Aset (piutang, inventaris, dll.)',
        'kewajiban' => 'Hutang / Kewajiban',
        'ekuitas' => 'Modal / Ekuitas',
    ];

    public static function kasBank(): Collection
    {
        return Akun::aktif()
            ->where('tipe_akun', 'aset')
            ->where(function ($q) {
                $q->where('kode_akun', 'like', '1-10%')
                    ->orWhereLike('nama_akun', '%kas%')
                    ->orWhereLike('nama_akun', '%bank%');
            })
            ->orderBy('kode_akun')
            ->get();
    }

    /**
     * @return Collection<string, Collection<int, Akun>> tipe_akun => akun
     */
    public static function lawan(?string $jenis): Collection
    {
        $urutan = self::URUTAN[$jenis] ?? self::URUTAN['masuk'];
        $idKas = self::kasBank()->pluck('id');

        $akun = Akun::aktif()
            ->whereIn('tipe_akun', $urutan)
            ->whereNotIn('id', $idKas)
            ->orderBy('kode_akun')
            ->get()
            ->groupBy('tipe_akun');

        return collect($urutan)
            ->filter(fn ($tipe) => $akun->has($tipe))
            ->mapWithKeys(fn ($tipe) => [$tipe => $akun[$tipe]]);
    }

    /** Akun piutang pinjaman: transaksinya harus lewat menu Pinjaman/Angsuran. */
    public static function adalahPiutangPinjaman(?int $akunId): bool
    {
        return $akunId !== null && Akun::whereKey($akunId)->where('nama_akun', 'Piutang Pinjaman Anggota')->exists();
    }
}
