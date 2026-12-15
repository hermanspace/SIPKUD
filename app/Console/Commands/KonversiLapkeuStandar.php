<?php

namespace App\Console\Commands;

use App\Exports\TemplateLapkeu;
use App\Services\ImportHistorisService;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ubah file LAPKEU desa (format lama) ke template standar SIPKUD, lalu
 * pastikan hasilnya terbaca sama oleh pengimpor.
 */
class KonversiLapkeuStandar extends Command
{
    protected $signature = 'sipkud:lapkeu-standar {sumber : File LAPKEU asli (.xls/.xlsx)} {tujuan? : File hasil (.xlsx)}';

    protected $description = 'Konversi file LAPKEU desa ke template standar SIPKUD';

    public function handle(ImportHistorisService $pengimpor): int
    {
        @ini_set('memory_limit', '1G');
        $sumber = (string) $this->argument('sumber');
        if (! is_file($sumber)) {
            $this->error("File tidak ditemukan: {$sumber}");

            return self::FAILURE;
        }
        $tujuan = (string) ($this->argument('tujuan') ?: preg_replace('/\.xlsx?$/i', '', $sumber).'-standar.xlsx');

        (new Xlsx(TemplateLapkeu::dariFileLama($sumber)))->save($tujuan);

        $asli = $pengimpor->parse($sumber);
        $baru = $pengimpor->parse($tujuan);
        $sama = $asli['ringkasan'] === $baru['ringkasan'] && $asli['lkn'] === $baru['lkn'];

        $this->table(['', 'File asli', 'Template standar'], [
            ['Pinjaman', $asli['ringkasan']['jumlah_pinjaman'], $baru['ringkasan']['jumlah_pinjaman']],
            ['Sisa pokok', number_format($asli['ringkasan']['total_sisa_pokok'], 0, ',', '.'), number_format($baru['ringkasan']['total_sisa_pokok'], 0, ',', '.')],
            ['Akun LKN I', count($asli['lkn']), count($baru['lkn'])],
        ]);

        if (! $sama) {
            $this->error('Hasil pembacaan berbeda dengan file asli - periksa file sebelum dipakai.');

            return self::FAILURE;
        }

        $this->info("Tersimpan: {$tujuan}");

        return self::SUCCESS;
    }
}
