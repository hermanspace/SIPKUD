<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Bagan akun (COA) standar USP/UEK-SP, mengikuti Neraca Percobaan (LKN I)
 * template laporan bulanan kabupaten. Kode LKN dicatat sebagai rujukan.
 *
 * Beberapa nama akun sengaja memakai nama yang dicari kode sistem
 * (mis. "Kas", "Piutang Pinjaman Anggota", "SHU Tahun Berjalan",
 * "Cadangan Kerugian Piutang") agar jurnal otomatis menemukannya.
 */
class CoaStandar
{
    /**
     * @return array<int, array{lkn: string, kode: string, nama: string, tipe: string, alias: array<int, string>}>
     */
    public static function daftar(): array
    {
        return [
            // 1 AKTIVA
            ['lkn' => '11', 'kode' => '1-1000', 'nama' => 'Kas', 'tipe' => 'aset', 'alias' => []],
            ['lkn' => '12', 'kode' => '1-1010', 'nama' => 'Bank', 'tipe' => 'aset', 'alias' => []],
            ['lkn' => '13', 'kode' => '1-1100', 'nama' => 'Piutang Pinjaman Anggota', 'tipe' => 'aset', 'alias' => ['Pinjaman Anggota/Piutang', 'Piutang Pinjaman']],
            ['lkn' => '14', 'kode' => '1-1110', 'nama' => 'Cadangan Kerugian Piutang', 'tipe' => 'aset', 'alias' => ['Cad. Penghapusan Piutang', 'Cadangan Penghapusan Piutang']],
            ['lkn' => '15', 'kode' => '1-1200', 'nama' => 'Sewa Dibayar Dimuka', 'tipe' => 'aset', 'alias' => []],
            ['lkn' => '16', 'kode' => '1-1210', 'nama' => 'Aset yang Dialihkan', 'tipe' => 'aset', 'alias' => ['Amortisasi', 'Asset yang Dialihkan']],
            ['lkn' => '17', 'kode' => '1-1300', 'nama' => 'Inventaris', 'tipe' => 'aset', 'alias' => ['Peralatan Kantor']],
            ['lkn' => '18', 'kode' => '1-1310', 'nama' => 'Akumulasi Penyusutan Inventaris', 'tipe' => 'aset', 'alias' => ['Ak. Penyusutan', 'Akumulasi Penyusutan Aset', 'Akumulasi Penyusutan Peralatan']],

            // 2 HUTANG
            ['lkn' => '21', 'kode' => '2-1000', 'nama' => 'Hutang Pihak Lain', 'tipe' => 'kewajiban', 'alias' => ['Hutang Phk Lain', 'Utang Pihak Lain']],
            ['lkn' => '22', 'kode' => '2-1100', 'nama' => 'Hutang DUD/K', 'tipe' => 'kewajiban', 'alias' => []],
            ['lkn' => '23', 'kode' => '2-1110', 'nama' => 'Hutang Bunga DUD/K', 'tipe' => 'kewajiban', 'alias' => []],
            ['lkn' => '24', 'kode' => '2-1200', 'nama' => 'Titipan', 'tipe' => 'kewajiban', 'alias' => []],
            ['lkn' => '25', 'kode' => '2-1300', 'nama' => 'Laba yang Akan Dibagikan', 'tipe' => 'kewajiban', 'alias' => []],
            ['lkn' => '26', 'kode' => '2-1400', 'nama' => 'Tabungan Tanggung Renteng', 'tipe' => 'kewajiban', 'alias' => ['Tab. Tanggung Renteng']],

            // 3 MODAL
            ['lkn' => '31', 'kode' => '3-1000', 'nama' => 'Modal Bantuan/Akuisisi', 'tipe' => 'ekuitas', 'alias' => ['Bantuan/Akuisisi']],
            ['lkn' => '32', 'kode' => '3-1100', 'nama' => 'Dana Risiko', 'tipe' => 'ekuitas', 'alias' => ['Dana Resiko']],
            ['lkn' => '33', 'kode' => '3-2000', 'nama' => 'Cadangan Modal dari Laba', 'tipe' => 'ekuitas', 'alias' => ['Cadangan Modal dari Laba UEK', 'Modal dari Laba']],
            ['lkn' => '34', 'kode' => '3-3000', 'nama' => 'SHU Tahun Berjalan', 'tipe' => 'ekuitas', 'alias' => ['Akum. laba sd bln berjalan UEK']],
            ['lkn' => '-', 'kode' => '3-3100', 'nama' => 'SHU Tahun Lalu', 'tipe' => 'ekuitas', 'alias' => []],

            // 4 PENDAPATAN
            ['lkn' => '41', 'kode' => '4-1000', 'nama' => 'Pendapatan Jasa Pinjaman', 'tipe' => 'pendapatan', 'alias' => ['Jasa Pinjaman', 'Pendapatan Jasa Pinjaman (Bunga)']],
            ['lkn' => '42', 'kode' => '4-1100', 'nama' => 'Pendapatan Bunga Bank', 'tipe' => 'pendapatan', 'alias' => ['Bunga Bank']],
            ['lkn' => '43', 'kode' => '4-1200', 'nama' => 'Pendapatan Denda', 'tipe' => 'pendapatan', 'alias' => ['Denda', 'Pendapatan Denda Keterlambatan']],
            ['lkn' => '44', 'kode' => '4-1300', 'nama' => 'Pendapatan Provisi/Lain-lain', 'tipe' => 'pendapatan', 'alias' => ['Provisi/pendapatan lain-lain', 'Pendapatan Lain-lain']],

            // 5 BIAYA
            ['lkn' => '51', 'kode' => '5-1000', 'nama' => 'Beban Insentif Pelaku', 'tipe' => 'beban', 'alias' => ['Insentif Pelaku']],
            ['lkn' => '52', 'kode' => '5-1100', 'nama' => 'Beban Administrasi dan Umum', 'tipe' => 'beban', 'alias' => ['Adm dan Umum', 'Beban Administrasi']],
            ['lkn' => '53', 'kode' => '5-1200', 'nama' => 'Beban Transport', 'tipe' => 'beban', 'alias' => ['Transport']],
            ['lkn' => '54', 'kode' => '5-1300', 'nama' => 'Beban Sewa Kantor', 'tipe' => 'beban', 'alias' => ['Sewa Kantor']],
            ['lkn' => '55', 'kode' => '5-1400', 'nama' => 'Beban Sewa Dibayar Dimuka', 'tipe' => 'beban', 'alias' => []],
            ['lkn' => '56', 'kode' => '5-1500', 'nama' => 'Beban Penyusutan', 'tipe' => 'beban', 'alias' => ['Penyusutan', 'Beban Penyusutan Peralatan']],
            ['lkn' => '57', 'kode' => '5-1600', 'nama' => 'Beban Bunga Hutang DUD/K', 'tipe' => 'beban', 'alias' => ['Bunga Hutang DUD/K']],
            ['lkn' => '58', 'kode' => '5-1700', 'nama' => 'Beban Lain-lain', 'tipe' => 'beban', 'alias' => ['Lain-lain']],
            ['lkn' => '59', 'kode' => '5-1800', 'nama' => 'Beban Penyisihan Kerugian Piutang', 'tipe' => 'beban', 'alias' => ['Cadangan Penghapusan Piutang (Biaya)']],
            ['lkn' => '510', 'kode' => '5-1900', 'nama' => 'Beban Administrasi dan Pajak Bank', 'tipe' => 'beban', 'alias' => ['Adm dan Pajak Bank', 'Beban Administrasi Bank']],
        ];
    }

    /**
     * Tambahkan akun standar yang belum ada. Akun yang sudah ada (nama
     * atau alias sama, tidak peka huruf besar) tidak diubah sama sekali.
     * Bila kode standar sudah dipakai akun lain, dipakai kode kosong
     * berikutnya dalam kelompok yang sama.
     *
     * @return array<int, string> nama akun yang ditambahkan
     */
    public static function lengkapi(): array
    {
        // Kode unik juga untuk baris yang sudah dihapus (soft delete);
        // nama hanya dibandingkan dengan akun yang masih ada.
        $ada = DB::table('akun')->get(['kode_akun', 'nama_akun', 'deleted_at']);
        $namaAda = $ada->whereNull('deleted_at')->map(fn ($a) => mb_strtolower(trim($a->nama_akun)))->flip();
        $kodeAda = $ada->pluck('kode_akun')->flip();

        $ditambah = [];
        foreach (self::daftar() as $akun) {
            $nama = array_map(fn ($n) => mb_strtolower(trim($n)), [$akun['nama'], ...$akun['alias']]);
            if (collect($nama)->contains(fn ($n) => $namaAda->has($n))) {
                continue;
            }

            $kode = $akun['kode'];
            [$kepala, $nomor] = explode('-', $kode);
            while ($kodeAda->has($kode)) {
                $nomor = (int) $nomor + 1;
                $kode = $kepala.'-'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
            }

            DB::table('akun')->insert([
                'kode_akun' => $kode,
                'nama_akun' => $akun['nama'],
                'tipe_akun' => $akun['tipe'],
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $kodeAda->put($kode, true);
            $namaAda->put(mb_strtolower($akun['nama']), true);
            $ditambah[] = $akun['nama'];
        }

        return $ditambah;
    }
}
