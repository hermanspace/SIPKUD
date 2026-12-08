<?php

namespace App\Console\Commands;

use App\Support\CoaStandar;
use Illuminate\Console\Command;

/**
 * Tambahkan akun standar LKN I (Neraca Percobaan UEK-SP) yang belum ada.
 * Aman dijalankan berulang; akun yang sudah ada tidak diubah.
 */
class LengkapiCoaStandar extends Command
{
    protected $signature = 'sipkud:coa-standar';

    protected $description = 'Lengkapi bagan akun (COA) standar sesuai Neraca Percobaan LKN I UEK-SP';

    public function handle(): int
    {
        $ditambah = CoaStandar::lengkapi();

        if ($ditambah === []) {
            $this->info('COA standar sudah lengkap, tidak ada akun yang ditambahkan.');

            return self::SUCCESS;
        }

        $this->info(count($ditambah).' akun standar ditambahkan:');
        foreach ($ditambah as $nama) {
            $this->line('  - '.$nama);
        }

        return self::SUCCESS;
    }
}
