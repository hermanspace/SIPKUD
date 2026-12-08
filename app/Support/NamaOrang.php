<?php

namespace App\Support;

/**
 * Normalisasi & kemiripan nama orang untuk mendeteksi penulisan ganda
 * pada data lama tanpa NIK (mis. "MHD. YUSUF" vs "MUHAMMAD YUSUF",
 * "H. ABD RAHMAN" vs "ABDUL RAHMAN", salah ketik satu huruf).
 */
class NamaOrang
{
    /** Gelar/sapaan yang diabaikan saat membandingkan. */
    private const GELAR = [
        'H', 'HJ', 'HJH', 'HAJI', 'HAJAH', 'IBU', 'BU', 'BPK', 'BAPAK', 'PAK',
        'DRS', 'DRA', 'DR', 'IR', 'SE', 'SH', 'SPD', 'SAG', 'SKM', 'ST', 'AMD', 'AMDKEB', 'SSOS', 'SPDI',
    ];

    /** Singkatan umum -> bentuk baku. */
    private const SINGKATAN = [
        'MHD' => 'MUHAMMAD', 'MUH' => 'MUHAMMAD', 'MOH' => 'MUHAMMAD', 'MOHD' => 'MUHAMMAD',
        'MUHD' => 'MUHAMMAD', 'MUHAMAD' => 'MUHAMMAD', 'MOHAMMAD' => 'MUHAMMAD', 'MOHAMAD' => 'MUHAMMAD',
        'MOHAMMED' => 'MUHAMMAD', 'MUHAMMED' => 'MUHAMMAD', 'MUHAMMAT' => 'MUHAMMAD', 'MUHAMAT' => 'MUHAMMAD',
        'ABD' => 'ABDUL', 'ABDL' => 'ABDUL', 'NOOR' => 'NUR', 'NOER' => 'NUR',
    ];

    public static function normal(string $nama): string
    {
        $nama = strtoupper(preg_replace('/[^A-Za-z ]+/', ' ', $nama) ?? '');
        $token = preg_split('/\s+/', trim($nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $hasil = [];
        foreach ($token as $i => $t) {
            if (in_array($t, self::GELAR, true)) {
                continue;
            }
            // "M" di depan nama yang masih berlanjut lazimnya Muhammad.
            if ($t === 'M' && $i < count($token) - 1) {
                $t = 'MUHAMMAD';
            }
            $hasil[] = self::SINGKATAN[$t] ?? $t;
        }

        return implode(' ', $hasil);
    }

    /**
     * Dua nama (sudah dinormalisasi) dianggap mirip bila sama persis
     * atau hanya beda 1 huruf (nama >= 5 huruf) / 2 huruf (>= 10 huruf).
     */
    public static function mirip(string $a, string $b): bool
    {
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }

        $panjang = min(strlen($a), strlen($b));
        $batas = $panjang >= 10 ? 2 : ($panjang >= 5 ? 1 : 0);

        if ($batas === 0 || abs(strlen($a) - strlen($b)) > $batas) {
            return false;
        }

        return levenshtein($a, $b) <= $batas;
    }
}
