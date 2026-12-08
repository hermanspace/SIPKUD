<?php

namespace App\Support;

/** Angka ke kata dalam bahasa Indonesia, untuk kwitansi. */
class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function rupiah(float $nilai): string
    {
        $bulat = (int) round($nilai);
        $kata = $bulat === 0 ? 'nol' : self::kata($bulat);

        return ucfirst(trim(preg_replace('/\s+/', ' ', $kata))).' rupiah';
    }

    private static function kata(int $n): string
    {
        if ($n < 12) {
            return self::SATUAN[$n];
        }
        if ($n < 20) {
            return self::kata($n - 10).' belas';
        }
        if ($n < 100) {
            return self::kata(intdiv($n, 10)).' puluh '.self::kata($n % 10);
        }
        if ($n < 200) {
            return 'seratus '.self::kata($n - 100);
        }
        if ($n < 1000) {
            return self::kata(intdiv($n, 100)).' ratus '.self::kata($n % 100);
        }
        if ($n < 2000) {
            return 'seribu '.self::kata($n - 1000);
        }
        if ($n < 1_000_000) {
            return self::kata(intdiv($n, 1000)).' ribu '.self::kata($n % 1000);
        }
        if ($n < 1_000_000_000) {
            return self::kata(intdiv($n, 1_000_000)).' juta '.self::kata($n % 1_000_000);
        }
        if ($n < 1_000_000_000_000) {
            return self::kata(intdiv($n, 1_000_000_000)).' miliar '.self::kata($n % 1_000_000_000);
        }

        return self::kata(intdiv($n, 1_000_000_000_000)).' triliun '.self::kata($n % 1_000_000_000_000);
    }
}
