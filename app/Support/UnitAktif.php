<?php

namespace App\Support;

use App\Models\UnitUsaha;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Unit usaha yang sedang dikerjakan pengguna tingkat desa (Admin Desa,
 * Admin Unit), dipilih di layar pilih unit dan disimpan di sesi.
 *
 * Nilai sesi: id unit, atau "bumdes" untuk konteks BUMDes (gabungan
 * semua unit, hanya Admin Desa). Pengguna kabupaten/kecamatan tidak
 * memakai konteks unit: semua penyaring di sini tidak berlaku bagi mereka.
 */
class UnitAktif
{
    public const BUMDES = 'bumdes';

    private const KUNCI = 'sipkud.unit_aktif';

    /** Unit yang tampil di layar pilih unit untuk pengguna ini. */
    public static function daftarUntuk(User $user): Collection
    {
        if (! $user->desa_id) {
            return collect();
        }

        UnitUsaha::simpanPinjamUntuk($user->desa_id);

        return UnitUsaha::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('desa_id', $user->desa_id)
            ->when($user->isAdminUnit(), fn ($q) => $q->where('id', $user->unit_usaha_id))
            ->orderByRaw("CASE WHEN jenis_unit = 'simpan_pinjam' THEN 0 ELSE 1 END")
            ->orderBy('status')
            ->orderBy('nama_unit')
            ->get();
    }

    public static function bolehMasuk(User $user, UnitUsaha $unit): bool
    {
        if ($unit->desa_id !== $user->desa_id || ! $unit->bisaDimasuki()) {
            return false;
        }

        return ! $user->isAdminUnit() || $user->unit_usaha_id === $unit->id;
    }

    public static function bolehBumdes(User $user): bool
    {
        return $user->isAdminDesa() || $user->isPengelolaBumdes();
    }

    public static function pilih(int|string $nilai): void
    {
        Session::put(self::KUNCI, $nilai);
        app()->forgetInstance('sipkud.unit_aktif');
    }

    public static function lupakan(): void
    {
        Session::forget(self::KUNCI);
    }

    public static function sudahDipilih(): bool
    {
        return self::isBumdes() || self::get() !== null;
    }

    public static function isBumdes(): bool
    {
        $user = Auth::user();

        return $user && Session::get(self::KUNCI) === self::BUMDES && self::bolehBumdes($user);
    }

    /** Unit aktif yang sah untuk pengguna saat ini, atau null. */
    public static function get(): ?UnitUsaha
    {
        // Cache per request (container di-reset tiap request/tes).
        $cache = app()->bound('sipkud.unit_aktif') ? app('sipkud.unit_aktif') : [];

        $user = Auth::user();
        $nilai = Session::get(self::KUNCI);
        if (! $user || ! $user->pakaiKonteksUnit() || $nilai === null || $nilai === self::BUMDES) {
            return null;
        }

        $kunci = $user->id.':'.$nilai;
        if (! array_key_exists($kunci, $cache)) {
            $unit = UnitUsaha::withoutGlobalScopes()->whereNull('deleted_at')->find((int) $nilai);
            $cache[$kunci] = $unit && self::bolehMasuk($user, $unit) ? $unit : null;
            app()->instance('sipkud.unit_aktif', $cache);
        }

        return $cache[$kunci];
    }

    public static function id(): ?int
    {
        return self::get()?->id;
    }

    /**
     * Batasi query ke unit aktif. Data lama yang belum punya unit dianggap
     * milik unit simpan pinjam desa. Tanpa konteks unit (pengguna
     * kabupaten/kecamatan, atau konteks BUMDes) query tidak diubah.
     */
    public static function terapkan(EloquentBuilder|QueryBuilder $query, string $kolom = 'unit_usaha_id'): EloquentBuilder|QueryBuilder
    {
        $unit = self::get();
        if (! $unit) {
            return $query;
        }

        return $query->where(function ($q) use ($unit, $kolom) {
            $q->where($kolom, $unit->id);
            if ($unit->isSimpanPinjam()) {
                $q->orWhereNull($kolom);
            }
        });
    }
}
