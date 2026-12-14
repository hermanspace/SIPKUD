<?php

namespace App\Support;

use App\Models\Pinjaman;
use Carbon\Carbon;

/**
 * Jadwal angsuran flat seperti di Excel UEK-SP: pokok dibagi rata per
 * bulan (sisa pembulatan di angsuran terakhir) dan jasa tetap per bulan
 * = pokok x jasa% . Jatuh tempo = tanggal pinjaman + n bulan.
 */
class JadwalAngsuran
{
    /**
     * @return array<int, array{ke: int, jatuh_tempo: Carbon, pokok: float, jasa: float, jumlah: float}>
     */
    public static function rencana(Pinjaman $p): array
    {
        $tenor = max(1, (int) $p->jangka_waktu_bulan);
        $pokokTotal = (float) $p->jumlah_pinjaman;
        $pokokBulan = floor($pokokTotal / $tenor);
        $jasaBulan = round($pokokTotal * (float) $p->jasa_persen / 100);

        $hasil = [];
        for ($ke = 1; $ke <= $tenor; $ke++) {
            $pokok = $ke === $tenor ? $pokokTotal - $pokokBulan * ($tenor - 1) : $pokokBulan;
            $hasil[] = [
                'ke' => $ke,
                'jatuh_tempo' => Carbon::parse($p->tanggal_pinjaman)->addMonthsNoOverflow($ke),
                'pokok' => (float) $pokok,
                'jasa' => (float) $jasaBulan,
                'jumlah' => (float) ($pokok + $jasaBulan),
            ];
        }

        return $hasil;
    }

    /**
     * Rencana dipasangkan dengan realisasi (angsuran yang dibayar, per
     * angsuran_ke). Status baris: lunas, telat (dibayar setelah jatuh
     * tempo), tertunggak (lewat jatuh tempo belum dibayar), belum.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function denganRealisasi(Pinjaman $p, ?Carbon $hariIni = null): array
    {
        $hariIni ??= now();
        $bayar = $p->angsuran->groupBy('angsuran_ke');

        return array_map(function (array $r) use ($bayar, $hariIni, $p) {
            $a = $bayar->get($r['ke']);
            $tanggalBayar = $a?->max('tanggal_bayar');
            $status = match (true) {
                $a !== null => $tanggalBayar && Carbon::parse($tanggalBayar)->gt($r['jatuh_tempo']->copy()->endOfDay()) ? 'telat' : 'lunas',
                $p->status_pinjaman === 'lunas' => 'lunas',
                $r['jatuh_tempo']->lt($hariIni->copy()->startOfDay()) => 'tertunggak',
                default => 'belum',
            };

            return $r + [
                'tanggal_bayar' => $tanggalBayar ? Carbon::parse($tanggalBayar) : null,
                'dibayar' => (float) ($a?->sum('total_dibayar') ?? 0),
                'status' => $status,
            ];
        }, self::rencana($p));
    }

    /** Jatuh tempo angsuran berikutnya yang belum dibayar, atau null bila tuntas. */
    public static function jatuhTempoBerikutnya(Pinjaman $p): ?Carbon
    {
        if ($p->status_pinjaman === 'lunas') {
            return null;
        }
        $sudah = $p->angsuran->pluck('angsuran_ke')->map(fn ($k) => (int) $k)->all();
        foreach (self::rencana($p) as $r) {
            if (! in_array($r['ke'], $sudah, true)) {
                return $r['jatuh_tempo'];
            }
        }

        return null;
    }
}
