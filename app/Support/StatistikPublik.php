<?php

namespace App\Support;

use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\UnitUsaha;
use Illuminate\Support\Facades\Cache;

/**
 * Angka cakupan untuk halaman depan (publik). Hanya jumlah wilayah, unit,
 * dan pemanfaat - tanpa nilai keuangan. Di-cache agar halaman depan ringan.
 */
class StatistikPublik
{
    public const KUNCI_CACHE = 'sipkud.statistik_publik';

    /** @return array{kecamatan:int, desa:int, unit:int, pemanfaat:int}|null */
    public static function ambil(): ?array
    {
        try {
            return Cache::remember(self::KUNCI_CACHE, now()->addMinutes(10), fn () => [
                'kecamatan' => Kecamatan::withoutGlobalScopes()->where('status', 'aktif')->count(),
                'desa' => Desa::withoutGlobalScopes()->where('status', 'aktif')->count(),
                'unit' => UnitUsaha::withoutGlobalScopes()->whereNull('deleted_at')->where('status', 'aktif')->count(),
                'pemanfaat' => Anggota::withoutGlobalScopes()->whereNull('deleted_at')->count(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
