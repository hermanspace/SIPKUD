<?php

namespace App\Console\Commands;

use App\Models\Jurnal;
use App\Models\Pinjaman;
use App\Models\TransaksiKas;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Hapus transaksi kas + jurnal pencairan yang keliru terbentuk untuk
 * pinjaman hasil impor historis (versi lama impor memicu event
 * "pinjaman dibuat" sehingga setiap pinjaman lama tercatat sebagai kas
 * keluar). Saldo piutang pinjaman impor sudah dibukukan lewat jurnal
 * memorial saldo awal, jadi catatan kas ini menggandakan piutang.
 */
class BersihkanKasImpor extends Command
{
    protected $signature = 'sipkud:bersihkan-kas-impor {--hapus : Benar-benar menghapus (tanpa opsi ini hanya menampilkan jumlah)}';

    protected $description = 'Hapus transaksi kas & jurnal pencairan yang keliru terbentuk dari impor data historis';

    public function handle(AccountingService $accounting): int
    {
        $pinjamanIds = Pinjaman::withoutGlobalScopes()->where('sumber', 'import_excel')->pluck('id');

        $kas = TransaksiKas::withoutGlobalScopes()->whereIn('pinjaman_id', $pinjamanIds);
        $jurnal = Jurnal::withoutGlobalScope('desa')
            ->where('jenis_jurnal', 'kas_harian')
            ->where(fn ($q) => $q->whereIn('pinjaman_id', $pinjamanIds)
                ->orWhereIn('transaksi_kas_id', (clone $kas)->select('id')));

        $jumlahKas = (clone $kas)->count();
        $jumlahJurnal = (clone $jurnal)->count();

        $this->info("Pinjaman hasil impor: {$pinjamanIds->count()}");
        $this->info("Transaksi kas keliru: {$jumlahKas}");
        $this->info("Jurnal kas keliru: {$jumlahJurnal}");

        if ($jumlahKas === 0 && $jumlahJurnal === 0) {
            $this->info('Tidak ada yang perlu dibersihkan.');

            return self::SUCCESS;
        }

        if (! $this->option('hapus')) {
            $this->warn('Belum ada yang dihapus. Jalankan ulang dengan --hapus (sebaiknya setelah backup).');

            return self::SUCCESS;
        }

        // Periode terdampak per desa, untuk hitung ulang neraca saldo.
        $terdampak = (clone $jurnal)->get(['desa_id', 'tanggal_transaksi'])
            ->groupBy('desa_id')
            ->map(fn ($rows) => $rows->min('tanggal_transaksi'));

        DB::transaction(function () use ($jurnal, $kas) {
            $ids = (clone $jurnal)->pluck('id');
            DB::table('jurnal_detail')->whereIn('jurnal_id', $ids)->delete();
            Jurnal::withoutGlobalScope('desa')->whereIn('id', $ids)->forceDelete();
            (clone $kas)->delete();
        });

        foreach ($terdampak as $desaId => $mulai) {
            $periode = Carbon::parse($mulai)->startOfMonth();
            $akhir = now()->startOfMonth();
            $this->line("Menghitung ulang neraca saldo desa {$desaId} dari ".$periode->format('Y-m').'...');
            while ($periode->lte($akhir)) {
                $accounting->recalculateBalance((int) $desaId, $periode->format('Y-m'));
                $periode->addMonth();
            }
        }

        $this->info("Selesai: {$jumlahKas} transaksi kas dan {$jumlahJurnal} jurnal dihapus.");

        return self::SUCCESS;
    }
}
