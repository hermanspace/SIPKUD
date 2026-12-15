<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template standar file unggah "LAPKEU" (laporan bulanan USP/UED-SP).
 *
 * Tata letak sheet LPP USP dan LKN I SAMA dengan file LAPKEU 2026 yang
 * dipakai desa (judul, posisi kolom, kode akun), sehingga baris data lama
 * cukup disalin (Tempel Nilai). Bedanya: hanya sheet yang dibaca SIPKUD,
 * judul/struktur dikunci, kolom wajib ditandai, dan ada sheet CEK.
 */
class TemplateLapkeu
{
    public const VERSI = 'Template Standar LAPKEU SIPKUD v1 (Desember 2026)';

    /** Kata sandi proteksi sheet & struktur buku kerja (penjaga, bukan keamanan). */
    public const KATA_SANDI = 'SIPKUD';

    public const BARIS_DATA = 9;

    /** Baris terakhir yang diberi validasi/rumus pemeriksa. */
    public const BARIS_AKHIR = 20000;

    private const HIJAU = '0B3D2C';

    private const HEADER = 'E2EFDA';

    private const WAJIB = 'FFE699';

    private const ABU = 'EDEDED';

    /** Kolom LPP USP yang dibaca SIPKUD. */
    public const KOLOM_WAJIB = ['B', 'C', 'D', 'E', 'G', 'H', 'J', 'K', 'S', 'T', 'V'];

    /** Kode jenis usaha (kolom E) => nama sektor di SIPKUD. */
    public const KODE_USAHA = [
        'D' => 'Perdagangan', 'T' => 'Pertanian', 'K' => 'Perkebunan', 'I' => 'Perikanan',
        'TR' => 'Peternakan', 'IK' => 'Industri Kecil', 'J' => 'Jasa',
    ];

    /** Akun Neraca Percobaan bagian USP (template LAPKEU 2026). */
    public const AKUN_LKN = [
        ['1', 'AKTIVA', null],
        ['11', 'Kas', 'D'], ['12', 'Bank', 'D'], ['13', 'Pinjaman Anggota/Piutang', 'D'],
        ['14', 'Cad. Penghapusan Piutang', 'D'], ['15', 'Sewa dibayar dimuka', 'D'], ['16', 'Amortisasi', 'D'],
        ['17', 'Inventaris', 'D'], ['18', 'Ak. Penyusutan', 'D'], ['19', 'Piutang Karyawan', 'D'],
        ['2', 'HUTANG', null],
        ['21', 'Hutang Pihak Lain', 'K'], ['22', 'Hutang DUD/K', 'K'], ['23', 'Titipan Hadiah Pemanfaat', 'K'],
        ['24', 'Titipan', 'K'], ['25', 'Laba Anggota YBD', 'K'], ['26', 'Tab. Tanggung Renteng', 'K'],
        ['27', 'SHU (PADES & CAD. MDL PENGEM. USAHA)', 'K'], ['28', 'UTANG PAJAK PPH 21', 'K'], ['29', 'UTANG PAJAK PPN', 'K'],
        ['3', 'MODAL', null],
        ['31', 'Modal Usp', 'K'], ['32', 'Bantuan/Akuisisi', 'K'], ['33', 'Modal Dari Laba / bunga Bank', 'K'],
        ['34', 'Modal dari Cad. Pengemb. Usaha', 'K'], ['35', 'Akum. laba sd bln berjalan UED', 'K'],
        ['4', 'PENDAPATAN', null],
        ['41', 'Jasa Pinjaman', 'K'], ['42', 'Bunga Bank', 'K'], ['43', 'Denda', 'K'], ['44', 'Provisi/pendapatan lain-lain', 'K'],
        ['5', 'BIAYA', null],
        ['51', 'Insentif Pengelola', 'D'], ['52', 'Adm dan Umum', 'D'], ['53', 'Transport', 'D'], ['54', 'Sewa Kantor', 'D'],
        ['55', 'Amortisasi sewa dibayar dimuka', 'D'], ['56', 'Penyusutan', 'D'], ['57', 'Hadiah Pemanfaat', 'D'],
        ['58', 'Lain-lain', 'D'], ['59', 'Cadangan Penghapusan Piutang', 'D'], ['510', 'Adm dan Pajak Bank', 'D'], ['511', 'Pajak PPH', 'D'],
    ];

    /** Baris pertama akun di sheet LKN I. */
    private const LKN_MULAI = 6;

    public static function buat(): Spreadsheet
    {
        $ss = new Spreadsheet;
        $ss->getProperties()->setCreator('SIPKUD')->setTitle('Template Standar LAPKEU')->setDescription(self::VERSI);
        $ss->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        $petunjuk = $ss->getActiveSheet()->setTitle('PETUNJUK');
        $lpp = $ss->createSheet()->setTitle('LPP USP');
        $lkn = $ss->createSheet()->setTitle('LKN I');
        $cek = $ss->createSheet()->setTitle('CEK');

        self::sheetLpp($lpp);
        $barisPiutang = self::sheetLkn($lkn);
        self::sheetCek($cek, $barisPiutang);
        self::sheetPetunjuk($petunjuk);

        foreach ($ss->getAllSheets() as $ws) {
            $ws->getProtection()->setPassword(self::KATA_SANDI)->setSheet(true)
                ->setFormatColumns(false)->setFormatRows(false)->setSelectLockedCells(false)->setSelectUnlockedCells(false);
        }
        $ss->getSecurity()->setLockStructure(true)->setWorkbookPassword(self::KATA_SANDI);
        $ss->setActiveSheetIndex(0);

        return $ss;
    }

    // ---------------------------------------------------------------- LPP USP

    private static function sheetLpp(Worksheet $ws): void
    {
        $ws->getTabColor()->setRGB('2E7D32');

        $ws->setCellValue('A2', 'LAPORAN PERKEMBANGAN PINJAMAN USP');
        $ws->setCellValue('A3', 'DESA ... KEC. ... KAB. BENGKALIS');
        $ws->setCellValue('A4', 'BULAN');
        $ws->setCellValue('B4', ':');
        $ws->setCellValue('C4', 'NOVEMBER 2026');
        $ws->mergeCells('A2:AF2');
        $ws->mergeCells('A3:AF3');
        $ws->getStyle('A2:A3')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('A2:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $ws->getStyle('A4:C4')->getFont()->setBold(true);
        foreach (['A3', 'C4'] as $isian) {
            self::bukaKunci($ws, $isian);
            $ws->getStyle($isian)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WAJIB);
        }
        $ws->getStyle('A3')->getFill()->setFillType(Fill::FILL_NONE);
        $ws->getComment('C4')->getText()->createText('Isi bulan dan tahun laporan, contoh: NOVEMBER 2026');
        $ws->setCellValue('E4', 'Kuning = kolom yang dibaca SIPKUD (wajib). Isi data mulai baris 9; salin dari file lama dengan Tempel Nilai (Paste Values).');
        $ws->getStyle('E4')->getFont()->setItalic(true)->getColor()->setRGB('7F6000');

        // Judul kolom - teks baris 5 harus persis (diperiksa pengimpor)
        $judul = [
            'A5' => 'No', 'B5' => 'No SPPK', 'C5' => 'Nama Pemanfaat', 'D5' => 'JK', 'E5' => 'Jenis Usaha',
            'G5' => 'Tanggal Pinjaman', 'H5' => 'Jangka Waktu (Bln)', 'I5' => 'Jatuh Tempo', 'J5' => 'Pinjaman (Rp)',
            'M5' => 'Angs Bln Ke', 'N5' => 'Target kumulatip', 'O5' => 'Angsuran Bulan Lalu', 'Q5' => 'Angsuran Bulan Ini',
            'S5' => 'Total Angsuran sd Bln ini', 'V5' => 'Sisa Angsuran', 'Y5' => 'Tunggakan', 'Z5' => 'Keterangan',
            'J6' => 'Pokok', 'K6' => 'Jasa', 'L6' => 'Jumlah', 'O6' => 'Pokok', 'P6' => 'Jasa', 'Q6' => 'Pokok', 'R6' => 'Jasa',
            'S6' => 'Pokok', 'T6' => 'Jasa', 'U6' => 'Jumlah', 'V6' => 'Pokok', 'W6' => 'Jasa', 'X6' => 'Jumlah',
            'Z7' => 'BT', 'AA7' => 'KK', 'AB7' => 'S', 'AC7' => 'P', 'AD7' => 'Kategori Masyarakat', 'AE7' => 'pinjaman ke', 'AF7' => 'Penyebab Tunggakan',
        ];
        foreach ($judul as $sel => $teks) {
            $ws->setCellValue($sel, $teks);
        }
        foreach (['A5:A7', 'B5:B7', 'C5:C7', 'D5:D7', 'E5:F7', 'G5:G7', 'H5:H7', 'I5:I7', 'J5:L5', 'M5:M7', 'N5:N7',
            'O5:P5', 'Q5:R5', 'S5:U5', 'V5:X5', 'Y5:Y7', 'Z5:AF6', 'J6:J7', 'K6:K7', 'L6:L7', 'O6:O7', 'P6:P7', 'Q6:Q7',
            'R6:R7', 'S6:S7', 'T6:T7', 'U6:U7', 'V6:V7', 'W6:W7', 'X6:X7', 'E8:F8'] as $gabung) {
            $ws->mergeCells($gabung);
        }
        // Nomor kolom (baris 8) seperti file lama
        $no = 1;
        foreach (['A', 'B', 'C', 'D', 'E', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z', 'AA', 'AB', 'AC', 'AD', 'AE', 'AF'] as $k) {
            $ws->setCellValue($k.'8', $no++);
        }

        $kepala = $ws->getStyle('A5:AF8');
        $kepala->getFont()->setBold(true);
        $kepala->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $kepala->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER);
        $kepala->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (self::KOLOM_WAJIB as $k) {
            $ws->getStyle($k.'5:'.$k.'8')->getFill()->getStartColor()->setRGB(self::WAJIB);
        }
        $ws->getStyle('E5:F8')->getFill()->getStartColor()->setRGB(self::WAJIB);
        $ws->getStyle('A8:AF8')->getFont()->setBold(false)->setItalic(true)->setSize(8);
        $ws->getRowDimension(7)->setRowHeight(34);

        // Lebar kolom seperti file lama
        $lebar = ['A' => 6, 'B' => 8, 'C' => 26, 'D' => 5, 'E' => 5, 'F' => 18, 'G' => 12, 'H' => 9, 'I' => 12,
            'J' => 14, 'K' => 13, 'L' => 14, 'M' => 7, 'N' => 14, 'O' => 14, 'P' => 13, 'Q' => 13, 'R' => 12,
            'S' => 14, 'T' => 13, 'U' => 14, 'V' => 14, 'W' => 13, 'X' => 14, 'Y' => 13, 'Z' => 7, 'AA' => 5,
            'AB' => 5, 'AC' => 5, 'AD' => 10, 'AE' => 9, 'AF' => 16];
        foreach ($lebar as $k => $w) {
            $ws->getColumnDimension($k)->setWidth($w);
        }

        // Area isian: gaya per kolom (berlaku untuk semua baris kosong) - tidak terkunci
        $tanggal = 'dd/mm/yyyy';
        $angka = '#,##0;[Red]-#,##0;"-"';
        foreach (array_keys($lebar) as $k) {
            $format = match (true) {
                in_array($k, ['G', 'I'], true) => $tanggal,
                in_array($k, ['J', 'K', 'L', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y'], true) => $angka,
                $k === 'Z' => '0.0',
                default => null,
            };
            // Satu panggilan: penerapan berurutan pada kolom yang sudah berisi sel judul tidak tersimpan.
            $ws->getStyle($k.':'.$k)->applyFromArray(array_filter([
                'protection' => ['locked' => Protection::PROTECTION_UNPROTECTED],
                'numberFormat' => $format ? ['formatCode' => $format] : null,
            ]));
        }
        // Baris judul tetap terkunci (sel bergaya sendiri)
        for ($r = 1; $r <= 8; $r++) {
            foreach (array_keys($lebar) as $k) {
                if (! in_array($k.$r, ['A3', 'C4'], true)) {
                    $ws->getStyle($k.$r)->getProtection()->setLocked(Protection::PROTECTION_PROTECTED);
                }
            }
        }
        $ws->getStyle('A1:AF8')->getNumberFormat()->setFormatCode('General');

        // Validasi data
        $akhir = self::BARIS_AKHIR;
        $mulai = self::BARIS_DATA;
        self::validasiDaftar($ws, "D{$mulai}:D{$akhir}", '"L,P"', 'Jenis kelamin', 'Isi L atau P.');
        self::validasiDaftar($ws, "E{$mulai}:E{$akhir}", '"'.implode(',', array_keys(self::KODE_USAHA)).'"', 'Kode jenis usaha',
            'D=Perdagangan, T=Pertanian, K=Perkebunan, I=Perikanan, TR=Peternakan, IK=Industri Kecil, J=Jasa');
        self::validasiAngka($ws, "B{$mulai}:B{$akhir}", DataValidation::TYPE_WHOLE, '1', '999999', 'No SPPK', 'Bilangan bulat, unik per pinjaman.');
        self::validasiAngka($ws, "H{$mulai}:H{$akhir}", DataValidation::TYPE_WHOLE, '1', '240', 'Jangka waktu', 'Jumlah bulan (1-240).');
        self::validasiAngka($ws, "G{$mulai}:G{$akhir}", DataValidation::TYPE_DATE, (string) ExcelDate::formattedPHPToExcel(2000, 1, 1),
            (string) ExcelDate::formattedPHPToExcel(2099, 12, 31), 'Tanggal pinjaman', 'Tanggal Excel, contoh 14/06/2012.');
        foreach (['J', 'K', 'S', 'T', 'V'] as $k) {
            self::validasiAngka($ws, "{$k}{$mulai}:{$k}{$akhir}", DataValidation::TYPE_DECIMAL, '0', '100000000000', 'Nilai rupiah', 'Angka saja (tanpa Rp/titik), tidak negatif.');
        }

        $ws->freezePane('D9');
        $ws->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
    }

    // ------------------------------------------------------------------ LKN I

    /** @return int baris akun 13 (piutang) untuk sheet CEK */
    private static function sheetLkn(Worksheet $ws): int
    {
        $ws->getTabColor()->setRGB('1565C0');
        $ws->setCellValue('A1', 'NERACA PERCOBAAN');
        $ws->setCellValue('A2', 'UNIT SIMPAN PINJAM (USP)');
        $ws->setCellValue('A3', "=\": \"&'LPP USP'!C4");
        $ws->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $ws->setCellValue('A4', 'UNIT SIMPAN PINJAM (USP)');
        $ws->setCellValue('C4', 'SALDO AWAL (Rp)');
        $ws->setCellValue('E4', 'MUTASI (Rp)');
        $ws->setCellValue('G4', 'SALDO AKHIR (Rp)');
        foreach (['C', 'E', 'G'] as $k) {
            $ws->setCellValue($k.'5', 'D');
        }
        foreach (['D', 'F', 'H'] as $k) {
            $ws->setCellValue($k.'5', 'K');
        }
        $ws->mergeCells('A4:B5');
        $ws->mergeCells('C4:D4');
        $ws->mergeCells('E4:F4');
        $ws->mergeCells('G4:H4');
        $kepala = $ws->getStyle('A4:H5');
        $kepala->getFont()->setBold(true);
        $kepala->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $kepala->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER);
        $ws->getStyle('G4:H5')->getFill()->getStartColor()->setRGB(self::WAJIB);
        $ws->setCellValue('C2', 'Kuning = kolom yang dibaca SIPKUD (Saldo Akhir). Akumulasi penyusutan dan amortisasi diisi negatif di kolom D, seperti LKN lama.');
        $ws->mergeCells('C2:H3');
        $ws->getStyle('C2')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $ws->getStyle('C2')->getFont()->setItalic(true)->getColor()->setRGB('7F6000');

        $r = self::LKN_MULAI;
        $barisPiutang = 0;
        $pertama = $r;
        foreach (self::AKUN_LKN as [$kode, $nama, $sisi]) {
            $ws->setCellValueExplicit('A'.$r, (int) $kode, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
            $ws->setCellValue('B'.$r, $nama);
            if ($sisi === null) {
                $ws->getStyle("A{$r}:H{$r}")->getFont()->setBold(true);
            } else {
                foreach ([['C', 'D'], ['E', 'F'], ['G', 'H']] as [$d, $k]) {
                    $isi = $sisi === 'D' ? $d : $k;
                    $mati = $sisi === 'D' ? $k : $d;
                    if ($d === 'E') {
                        // Mutasi boleh dua sisi
                        self::bukaKunci($ws, "E{$r}:F{$r}");

                        continue;
                    }
                    self::bukaKunci($ws, $isi.$r);
                    $ws->getStyle($mati.$r)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ABU);
                }
                if ($kode === '13') {
                    $barisPiutang = $r;
                }
            }
            $r++;
        }
        $akhir = $r - 1;

        $ws->setCellValue('A'.$r, 'JUMLAH NERACA USP');
        foreach (['C', 'D', 'E', 'F', 'G', 'H'] as $k) {
            $ws->setCellValue("{$k}{$r}", "=SUM({$k}{$pertama}:{$k}{$akhir})");
        }
        $ws->mergeCells("A{$r}:B{$r}");
        $ws->getStyle("A{$r}:H{$r}")->getFont()->setBold(true);
        $ws->getStyle("A{$r}:H{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER);
        $jumlah = $r;
        $r++;
        $ws->setCellValue('A'.$r, 'SELISIH SALDO AKHIR (harus 0)');
        $ws->mergeCells("A{$r}:F{$r}");
        $ws->setCellValue('G'.$r, "=ROUND(G{$jumlah}-H{$jumlah},2)");
        $ws->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
        self::warnaStatus($ws, 'G'.$r, 'ABS(G'.$r.')<=1');

        $ws->getStyle("A4:H{$jumlah}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getStyle("C{$pertama}:H{$r}")->getNumberFormat()->setFormatCode('#,##0.00;[Red]-#,##0.00;"-"');
        $ws->getStyle("A{$pertama}:A{$akhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        foreach (['A' => 7, 'B' => 38, 'C' => 17, 'D' => 17, 'E' => 17, 'F' => 17, 'G' => 18, 'H' => 18] as $k => $w) {
            $ws->getColumnDimension($k)->setWidth($w);
        }
        $ws->freezePane('C6');
        $ws->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);

        return $barisPiutang;
    }

    // ------------------------------------------------------------------- CEK

    private static function sheetCek(Worksheet $ws, int $barisPiutang): void
    {
        $ws->getTabColor()->setRGB('F9A825');
        $a = self::BARIS_AKHIR;
        $m = self::BARIS_DATA;
        $lpp = "'LPP USP'";
        $jumlahLkn = self::LKN_MULAI + count(self::AKUN_LKN);

        $ws->setCellValue('A1', 'PEMERIKSAAN SEBELUM DIUNGGAH KE SIPKUD');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $ws->setCellValue('A2', 'Sheet ini terisi otomatis. Semua status harus hijau sebelum file diunggah.');
        $ws->getStyle('A2')->getFont()->setItalic(true);

        $baris = [
            ['Bulan laporan', "={$lpp}!C4", null],
            ['Jumlah pinjaman (baris ber-No SPPK)', "=COUNT({$lpp}!B{$m}:B{$a})", 'B5>0'],
            ['Baris bernama tanpa No SPPK (akan dilewati)', "=COUNTA({$lpp}!C{$m}:C{$a})-COUNT({$lpp}!B{$m}:B{$a})", 'B6=0'],
            ['Total pokok pinjaman', "=SUM({$lpp}!J{$m}:J{$a})", null],
            ['Total sisa pokok (LPP USP kolom V)', "=SUM({$lpp}!V{$m}:V{$a})", null],
            ['Saldo piutang di LKN I (akun 13, saldo akhir)', "='LKN I'!G{$barisPiutang}", null],
            ['Sisa pokok LPP = saldo piutang LKN', '=IF(ABS(B8-B9)<1,"COCOK","TIDAK COCOK")', 'B10="COCOK"'],
            ['Total saldo akhir Debet LKN I', "='LKN I'!G{$jumlahLkn}", null],
            ['Total saldo akhir Kredit LKN I', "='LKN I'!H{$jumlahLkn}", null],
            ['Neraca Percobaan seimbang', '=IF(ABS(B11-B12)<=1,"SEIMBANG","TIDAK SEIMBANG")', 'B13="SEIMBANG"'],
        ];
        $r = 4;
        foreach ($baris as [$label, $rumus, $syarat]) {
            $ws->setCellValue('A'.$r, $label);
            $ws->setCellValue('B'.$r, $rumus);
            if ($syarat) {
                self::warnaStatus($ws, 'B'.$r, $syarat);
            }
            $r++;
        }
        $ws->getStyle('B5:B12')->getNumberFormat()->setFormatCode('#,##0.##');
        $ws->getStyle('A4:B13')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getStyle('B4:B13')->getFont()->setBold(true);
        $ws->getColumnDimension('A')->setWidth(48);
        $ws->getColumnDimension('B')->setWidth(24);
        $ws->setCellValue('A15', self::VERSI);
        $ws->getStyle('A15')->getFont()->setSize(8)->getColor()->setRGB('888888');
    }

    // -------------------------------------------------------------- PETUNJUK

    private static function sheetPetunjuk(Worksheet $ws): void
    {
        $ws->getTabColor()->setRGB(self::HIJAU);
        $ws->getColumnDimension('A')->setWidth(4);
        $ws->getColumnDimension('B')->setWidth(26);
        $ws->getColumnDimension('C')->setWidth(62);
        $ws->getColumnDimension('D')->setWidth(16);

        $ws->setCellValue('B1', 'TEMPLATE STANDAR LAPORAN BULANAN USP (LAPKEU) UNTUK DIUNGGAH KE SIPKUD');
        $ws->getStyle('B1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB(self::HIJAU);
        $ws->setCellValue('B2', self::VERSI);
        $ws->getStyle('B2')->getFont()->setItalic(true)->getColor()->setRGB('666666');

        $r = 4;
        $judul = function (string $teks) use ($ws, &$r) {
            $r++;
            $ws->setCellValue('B'.$r, $teks);
            $ws->getStyle('B'.$r)->getFont()->setBold(true)->setSize(11)->getColor()->setRGB(self::HIJAU);
            $r++;
        };
        $teks = function (string $isi, ?string $no = null) use ($ws, &$r) {
            if ($no !== null) {
                $ws->setCellValue('A'.$r, $no);
                $ws->getStyle('A'.$r)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            $ws->setCellValue('B'.$r, $isi);
            $ws->mergeCells("B{$r}:D{$r}");
            $ws->getStyle("B{$r}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $ws->getRowDimension($r)->setRowHeight(max(15, 13 * (int) ceil(mb_strlen($isi) / 95)));
            $r++;
        };
        $tabel = function (array $kepala, array $isi) use ($ws, &$r) {
            $awal = $r;
            $ws->fromArray($kepala, null, 'B'.$r);
            $ws->getStyle("B{$r}:D{$r}")->getFont()->setBold(true);
            $ws->getStyle("B{$r}:D{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER);
            $r++;
            foreach ($isi as $baris) {
                foreach (array_values($baris) as $i => $nilai) {
                    $ws->setCellValueExplicit(['B', 'C', 'D'][$i].$r, (string) $nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $ws->getStyle("C{$r}")->getAlignment()->setWrapText(true);
                $r++;
            }
            $ws->getStyle('B'.$awal.':D'.($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $ws->getStyle('B'.$awal.':D'.($r - 1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $ws->getStyle('D'.$awal.':D'.($r - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        };

        $judul('Kegunaan');
        $teks('File ini adalah bentuk baku laporan bulanan USP yang diunggah desa ke SIPKUD (menu Impor Data Historis). Isinya sama dengan sheet LPP USP dan LKN I pada file LAPKEU yang biasa dipakai — posisi kolom, judul, dan kode akun tidak berubah — sehingga data lama cukup disalin. Judul, nama sheet, dan susunan kolom dikunci agar setiap desa mengirim file yang seragam.');

        $judul('Langkah pengisian');
        $teks('Buka sheet "LPP USP". Isi baris 3 (nama desa, kecamatan, kabupaten) dan sel C4 (bulan laporan, contoh: NOVEMBER 2026).', '1.');
        $teks('Dari file LAPKEU desa, blok baris data pinjaman pada sheet LPP USP mulai baris 9 sampai baris pinjaman terakhir (kolom A s.d. AF, JANGAN ikut baris TOTAL dan statistik di bawahnya). Salin (Ctrl+C).', '2.');
        $teks('Di file ini klik sel A9 sheet "LPP USP", lalu Tempel Nilai: klik kanan > Paste Special > Values (atau Ctrl+Alt+V, pilih Values). Jangan tempel biasa, karena rumus file lama merujuk sheet yang tidak ada di sini.', '3.');
        $teks('Buka sheet "LKN I". Isi Saldo Akhir (kolom G untuk Debet, H untuk Kredit) setiap akun dari Neraca Percobaan bagian USP. Saldo Awal dan Mutasi boleh diisi sebagai arsip (tidak dibaca SIPKUD).', '4.');
        $teks('Buka sheet "CEK". Pastikan "COCOK" dan "SEIMBANG" berwarna hijau, serta tidak ada baris tanpa No SPPK. Bila merah, periksa kembali data yang disalin.', '5.');
        $teks('Simpan dengan nama: LAPKEU <BULAN> <TAHUN> <DESA>.xlsx, lalu unggah di SIPKUD: masuk Unit Simpan Pinjam > Impor Data Historis.', '6.');

        $judul('Isi sheet');
        $tabel(['Sheet', 'Isi', 'Dibaca SIPKUD'], [
            ['PETUNJUK', 'Halaman ini.', 'Tidak'],
            ['LPP USP', 'Daftar seluruh pinjaman (aktif dan lunas), sama dengan sheet LPP USP file LAPKEU.', 'Ya'],
            ['LKN I', 'Neraca Percobaan bagian Unit Simpan Pinjam, untuk saldo awal semua akun.', 'Ya'],
            ['CEK', 'Pemeriksaan otomatis sebelum diunggah.', 'Tidak'],
        ]);

        $judul('Kolom sheet LPP USP yang dibaca SIPKUD (ditandai kuning)');
        $tabel(['Kolom', 'Isi', 'Contoh'], [
            ['B  No SPPK', 'Nomor urut pinjaman, unik. Dipakai agar unggah ulang tidak menggandakan data.', '1765'],
            ['C  Nama Pemanfaat', 'Nama peminjam. Tulis konsisten untuk orang yang sama.', 'Muhammad Fadilah'],
            ['D  JK', 'Jenis kelamin: L atau P.', 'L'],
            ['E  Jenis Usaha', 'Kode usaha (lihat daftar di bawah). Kolom F boleh berisi uraian usaha.', 'D'],
            ['G  Tanggal Pinjaman', 'Tanggal pencairan (format tanggal Excel).', '14/06/2024'],
            ['H  Jangka Waktu', 'Lama pinjaman dalam bulan.', '24'],
            ['J  Pinjaman Pokok', 'Pokok pinjaman (angka saja).', '10000000'],
            ['K  Pinjaman Jasa', 'Total jasa selama jangka waktu.', '1920000'],
            ['S  Total Angsuran Pokok', 'Pokok yang sudah dibayar sampai bulan laporan.', '4170000'],
            ['T  Total Angsuran Jasa', 'Jasa yang sudah dibayar sampai bulan laporan.', '800000'],
            ['V  Sisa Pokok', 'Sisa pokok pinjaman (0 bila lunas).', '5830000'],
            ['AE pinjaman ke', 'Opsional: pinjaman ke berapa bagi pemanfaat ini (membantu verifikasi nama).', '2'],
        ]);
        $teks('Kolom lain (No, Jatuh Tempo, Jumlah, Angsuran Bulan Lalu/Bulan Ini, Tunggakan, Keterangan, dll.) tetap boleh diisi seperti biasa sebagai arsip.');

        $judul('Kode jenis usaha (kolom E)');
        $tabel(['Kode', 'Sektor', ''], array_map(fn ($k, $v) => [$k, $v, ''], array_keys(self::KODE_USAHA), self::KODE_USAHA));

        $judul('Catatan');
        $teks('Angka ditulis tanpa "Rp" dan tanpa titik pemisah ribuan buatan sendiri; tampilan ribuan diatur otomatis.');
        $teks('Nama sheet dan judul kolom dikunci. Bila perlu menambah baris data, cukup isi di bawah baris terakhir — tidak perlu menyisipkan baris.');
        $teks('Bagian "Simpan Pinjam (SP)" pada LKN I file lama tidak perlu disalin; modul simpanan belum tersedia di SIPKUD.');

        $ws->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
    }

    // --------------------------------------------------------------- bantuan

    private static function bukaKunci(Worksheet $ws, string $rentang): void
    {
        $ws->getStyle($rentang)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
    }

    private static function validasiDaftar(Worksheet $ws, string $rentang, string $daftar, string $judul, string $pesan): void
    {
        $v = new DataValidation;
        $v->setType(DataValidation::TYPE_LIST)->setFormula1($daftar)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorStyle(DataValidation::STYLE_STOP)->setErrorTitle($judul)->setError($pesan)
            ->setShowInputMessage(true)->setPromptTitle($judul)->setPrompt($pesan);
        $ws->setDataValidation($rentang, $v);
    }

    private static function validasiAngka(Worksheet $ws, string $rentang, string $tipe, string $min, string $maks, string $judul, string $pesan): void
    {
        $v = new DataValidation;
        $v->setType($tipe)->setOperator(DataValidation::OPERATOR_BETWEEN)->setFormula1($min)->setFormula2($maks)->setAllowBlank(true)
            ->setShowErrorMessage(true)->setErrorStyle(DataValidation::STYLE_STOP)->setErrorTitle($judul)->setError($pesan)
            ->setShowInputMessage(true)->setPromptTitle($judul)->setPrompt($pesan);
        $ws->setDataValidation($rentang, $v);
    }

    /** Hijau bila syarat terpenuhi, merah bila tidak. */
    private static function warnaStatus(Worksheet $ws, string $sel, string $syarat): void
    {
        $ok = (new Conditional)->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition($syarat);
        $ok->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('C6EFCE');
        $ok->getStyle()->getFont()->getColor()->setRGB('006100');
        $salah = (new Conditional)->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('NOT('.$syarat.')');
        $salah->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FFC7CE');
        $salah->getStyle()->getFont()->getColor()->setRGB('9C0006');
        $ws->getStyle($sel)->setConditionalStyles([$ok, $salah]);
    }

    // -------------------------------------------------- konversi file lama

    /**
     * Isi template dari file LAPKEU lama (sheet LPP USP / LPP-UEK dan LKN I):
     * nilai (bukan rumus) baris data A:AF, judul desa, bulan, dan saldo LKN I per kode akun.
     */
    public static function dariFileLama(string $path): Spreadsheet
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $nama = array_values(array_filter($reader->listWorksheetNames($path), fn ($n) => in_array(strtoupper(trim($n)), ['LPP USP', 'LPP-UEK', 'LKN I'], true)));
        $reader->setLoadSheetsOnly($nama);
        $lama = $reader->load($path);

        $cari = fn (array $daftar) => collect($lama->getAllSheets())->first(fn ($s) => in_array(strtoupper(trim($s->getTitle())), $daftar, true));
        $lppLama = $cari(['LPP USP', 'LPP-UEK']);
        $lknLama = $cari(['LKN I']);
        if (! $lppLama) {
            throw new \RuntimeException('Sheet "LPP USP" / "LPP-UEK" tidak ditemukan di file.');
        }

        $nilai = function (Worksheet $s, string $sel) {
            $c = $s->getCell($sel);
            $v = $c->getValue();

            return is_string($v) && str_starts_with($v, '=') ? $c->getOldCalculatedValue() : $v;
        };

        $baru = self::buat();
        $lpp = $baru->getSheetByName('LPP USP');
        $lpp->setCellValue('A3', (string) $nilai($lppLama, 'A3'));
        $lpp->setCellValue('C4', ltrim(trim((string) $nilai($lppLama, 'C4')), ': '));

        $kolomTerakhir = Coordinate::columnIndexFromString('AF');
        $tujuan = self::BARIS_DATA;
        for ($r = self::BARIS_DATA, $max = $lppLama->getHighestRow(); $r <= $max; $r++) {
            $a = $nilai($lppLama, 'A'.$r);
            if (is_string($a) && str_contains(strtoupper($a), 'TOTAL')) {
                break;
            }
            if (trim((string) $nilai($lppLama, 'C'.$r)) === '' && ! is_numeric($nilai($lppLama, 'B'.$r))) {
                continue;
            }
            $baris = [];
            for ($c = 1; $c <= $kolomTerakhir; $c++) {
                $baris[] = $nilai($lppLama, Coordinate::stringFromColumnIndex($c).$r);
            }
            $lpp->fromArray($baris, null, 'A'.$tujuan, true);
            $tujuan++;
        }

        if ($lknLama) {
            $lkn = $baru->getSheetByName('LKN I');
            $perKode = [];
            for ($r = 1, $max = min(200, $lknLama->getHighestRow()); $r <= $max; $r++) {
                $kode = trim((string) $nilai($lknLama, 'A'.$r));
                if (str_starts_with(strtoupper($kode), 'JUMLAH NERACA')) {
                    break;
                }
                if (preg_match('/^\d{2,3}$/', $kode)) {
                    $perKode[$kode] = array_map(fn ($k) => $nilai($lknLama, $k.$r), ['C', 'D', 'E', 'F', 'G', 'H']);
                }
            }
            $r = self::LKN_MULAI;
            foreach (self::AKUN_LKN as [$kode]) {
                foreach ($perKode[$kode] ?? [] as $i => $v) {
                    if (is_numeric($v) && (float) $v != 0.0) {
                        $lkn->setCellValue(['C', 'D', 'E', 'F', 'G', 'H'][$i].$r, (float) $v);
                    }
                }
                $r++;
            }
        }

        return $baru;
    }
}
