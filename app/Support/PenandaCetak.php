<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menentukan apakah sebuah dokumen dicetak sebagai ASLI atau SALINAN.
 *
 * Cetakan pertama dianggap asli. Cetakan ulang dalam masa tenggang
 * (mis. pratinjau dibuka dua kali / printer macet) masih dianggap asli;
 * setelah itu ditandai SALINAN.
 */
class PenandaCetak
{
    public const MENIT_TENGGANG = 15;

    /**
     * @return array{salinan: bool, pertama_dicetak: Carbon}
     */
    public static function catat(string $tabel, string $kolom, int $id, mixed $nilaiSaatIni): array
    {
        $sekarang = now();

        if ($nilaiSaatIni === null) {
            // Query builder: tanpa event model (tidak memicu jurnal/observer).
            DB::table($tabel)->where('id', $id)->whereNull($kolom)->update([$kolom => $sekarang]);

            return ['salinan' => false, 'pertama_dicetak' => $sekarang];
        }

        $pertama = Carbon::parse($nilaiSaatIni);

        return [
            'salinan' => $pertama->lt($sekarang->copy()->subMinutes(self::MENIT_TENGGANG)),
            'pertama_dicetak' => $pertama,
        ];
    }
}
