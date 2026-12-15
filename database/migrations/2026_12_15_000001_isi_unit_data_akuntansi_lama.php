<?php

use App\Models\UnitUsaha;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data akuntansi dari sebelum fondasi multi-unit belum punya unit usaha
 * (unit_usaha_id NULL). Sistem selama ini menganggapnya milik unit simpan
 * pinjam desa; migrasi ini menuliskannya secara eksplisit agar laporan per
 * unit (Neraca Saldo, Laba Rugi, Neraca, Arus Kas, Perubahan Ekuitas,
 * tutup periode/tahun) memuat seluruh data unit simpan pinjam.
 *
 * Baris neraca_saldo yang bertabrakan (akun + periode yang sama sudah ada
 * untuk unit simpan pinjam) digabung: nilai dijumlahkan, status closed
 * dipertahankan bila salah satunya closed.
 */
return new class extends Migration
{
    private const TABEL_SEDERHANA = ['jurnal', 'transaksi_kas', 'aset_tetap'];

    private const KOLOM_NILAI = [
        'saldo_awal_debit', 'saldo_awal_kredit', 'mutasi_debit', 'mutasi_kredit',
        'saldo_akhir_debit', 'saldo_akhir_kredit',
    ];

    public function up(): void
    {
        $desaIds = collect([...self::TABEL_SEDERHANA, 'neraca_saldo'])
            ->flatMap(fn ($t) => DB::table($t)->whereNull('unit_usaha_id')->whereNotNull('desa_id')->distinct()->pluck('desa_id'))
            ->unique()
            ->values();

        foreach ($desaIds as $desaId) {
            $uspId = UnitUsaha::simpanPinjamUntuk((int) $desaId)->id;

            DB::transaction(function () use ($desaId, $uspId) {
                foreach (self::TABEL_SEDERHANA as $tabel) {
                    DB::table($tabel)->where('desa_id', $desaId)->whereNull('unit_usaha_id')
                        ->update(['unit_usaha_id' => $uspId]);
                }

                $this->pindahkanNeracaSaldo((int) $desaId, $uspId);
            });
        }
    }

    private function pindahkanNeracaSaldo(int $desaId, int $uspId): void
    {
        $tanpaUnit = DB::table('neraca_saldo')->where('desa_id', $desaId)->whereNull('unit_usaha_id')->get();

        foreach ($tanpaUnit as $baris) {
            $sasaran = DB::table('neraca_saldo')
                ->where('desa_id', $desaId)
                ->where('unit_usaha_id', $uspId)
                ->where('akun_id', $baris->akun_id)
                ->where('periode', $baris->periode)
                ->first();

            if (! $sasaran) {
                DB::table('neraca_saldo')->where('id', $baris->id)->update(['unit_usaha_id' => $uspId]);

                continue;
            }

            $gabung = [];
            foreach (self::KOLOM_NILAI as $kolom) {
                $gabung[$kolom] = round((float) $sasaran->{$kolom} + (float) $baris->{$kolom}, 2);
            }
            if ($baris->status_periode === 'closed' && $sasaran->status_periode !== 'closed') {
                $gabung['status_periode'] = 'closed';
                $gabung['closed_at'] = $baris->closed_at;
                $gabung['closed_by'] = $baris->closed_by;
            }
            $gabung['updated_at'] = now();

            DB::table('neraca_saldo')->where('id', $sasaran->id)->update($gabung);
            DB::table('neraca_saldo')->where('id', $baris->id)->delete();
        }
    }

    public function down(): void
    {
        // Perbaikan data satu arah: unit yang sudah diisi tidak dikosongkan kembali.
    }
};
