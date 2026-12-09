<?php

namespace App\Services;

use App\Models\TransaksiKas;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Saldo kas per periode.
 *
 * Saldo awal manual (menu Saldo Awal) diisi sekali saat desa mulai memakai
 * sistem. Setelah itu saldo awal setiap periode dihitung otomatis:
 * saldo awal manual + semua kas masuk - kas keluar sebelum periode itu,
 * atau dengan kata lain saldo akhir periode sebelumnya.
 */
class SaldoKasService
{
    /**
     * @param  array<int, int>|null  $desaIds  null = semua desa
     */
    public function saldoAwal(?array $desaIds, Carbon $mulai, Carbon $akhir, ?int $unitUsahaId = null): float
    {
        // Saldo awal manual berlaku untuk periode yang memuat atau sesudah tanggalnya.
        $manual = (float) $this->query($desaIds, $unitUsahaId)
            ->where('jenis_transaksi', 'saldo_awal')
            ->whereDate('tanggal_transaksi', '<=', $akhir->toDateString())
            ->sum('jumlah');

        $sebelumnya = (float) $this->query($desaIds, $unitUsahaId)
            ->whereIn('jenis_transaksi', ['masuk', 'keluar'])
            ->whereDate('tanggal_transaksi', '<', $mulai->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi = 'masuk' THEN jumlah ELSE -jumlah END), 0) AS saldo")
            ->value('saldo');

        return round($manual + $sebelumnya, 2);
    }

    /**
     * @return array{saldo_awal: float, masuk: float, keluar: float, saldo_akhir: float}
     */
    public function ringkasan(?array $desaIds, Carbon $mulai, Carbon $akhir, ?int $unitUsahaId = null): array
    {
        $saldoAwal = $this->saldoAwal($desaIds, $mulai, $akhir, $unitUsahaId);

        $mutasi = $this->query($desaIds, $unitUsahaId)
            ->whereIn('jenis_transaksi', ['masuk', 'keluar'])
            ->whereDate('tanggal_transaksi', '>=', $mulai->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $akhir->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi = 'masuk' THEN jumlah ELSE 0 END), 0) AS masuk")
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi = 'keluar' THEN jumlah ELSE 0 END), 0) AS keluar")
            ->first();

        $masuk = round((float) $mutasi->masuk, 2);
        $keluar = round((float) $mutasi->keluar, 2);

        return [
            'saldo_awal' => $saldoAwal,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'saldo_akhir' => round($saldoAwal + $masuk - $keluar, 2),
        ];
    }

    private function query(?array $desaIds, ?int $unitUsahaId): Builder
    {
        // Data kas lama tanpa unit dianggap milik unit simpan pinjam.
        $termasukTanpaUnit = $unitUsahaId
            && UnitUsaha::withoutGlobalScopes()->whereKey($unitUsahaId)->value('jenis_unit') === UnitUsaha::JENIS_SIMPAN_PINJAM;

        return TransaksiKas::withoutGlobalScopes()
            ->when($desaIds !== null, fn ($q) => $q->whereIn('desa_id', $desaIds))
            ->when($unitUsahaId, fn ($q) => $q->where(function ($w) use ($unitUsahaId, $termasukTanpaUnit) {
                $w->where('unit_usaha_id', $unitUsahaId);
                if ($termasukTanpaUnit) {
                    $w->orWhereNull('unit_usaha_id');
                }
            }));
    }
}
