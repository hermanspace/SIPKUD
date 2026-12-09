<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Desa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * Hapus seluruh data operasional satu desa (permanen, bukan soft delete).
 *
 * Yang TIDAK dihapus: data desa itu sendiri, akun pengguna desa, COA
 * (global), pengaturan sistem, dan audit log. Opsional: pengaturan desa
 * (unit usaha, sektor usaha, kelompok, alokasi SHU) dapat dipertahankan
 * supaya desa bisa langsung impor/input ulang.
 */
class HapusDataDesaService
{
    /** Urutan penghapusan mengikuti foreign key (anak lebih dulu). */
    private const DATA = [
        'jurnal_detail' => 'Detail jurnal',
        'jurnal' => 'Jurnal (kas, memorial, penutup)',
        'transaksi_kas' => 'Transaksi kas',
        'angsuran_pinjaman' => 'Angsuran pinjaman',
        'pinjaman' => 'Pinjaman',
        'neraca_saldo' => 'Neraca saldo & status periode',
        'aset_tetap' => 'Aset tetap',
        'anggota' => 'Anggota',
    ];

    private const PENGATURAN = [
        'kelompok' => 'Kelompok',
        'sektor_usaha' => 'Sektor usaha',
        'alokasi_shu' => 'Alokasi SHU',
        'unit_usaha' => 'Unit usaha',
    ];

    /**
     * Jumlah baris per tabel (termasuk yang sudah di-soft-delete).
     *
     * @return array<string, array{label: string, jumlah: int, pengaturan: bool}>
     */
    public function ringkasan(int $desaId): array
    {
        $hasil = [];
        foreach (self::DATA as $tabel => $label) {
            $hasil[$tabel] = ['label' => $label, 'jumlah' => $this->query($tabel, $desaId)->count(), 'pengaturan' => false];
        }
        foreach (self::PENGATURAN as $tabel => $label) {
            $hasil[$tabel] = ['label' => $label, 'jumlah' => $this->query($tabel, $desaId)->count(), 'pengaturan' => true];
        }

        return $hasil;
    }

    /**
     * @return array<string, int> jumlah baris terhapus per tabel
     */
    public function hapus(int $desaId, bool $pertahankanPengaturan = false): array
    {
        $desa = Desa::findOrFail($desaId);
        $tabel = array_keys(self::DATA);
        if (! $pertahankanPengaturan) {
            $tabel = [...$tabel, ...array_keys(self::PENGATURAN)];
        }

        $terhapus = DB::transaction(function () use ($tabel, $desaId) {
            $hasil = [];
            foreach ($tabel as $t) {
                $hasil[$t] = $this->query($t, $desaId)->delete();
            }

            return $hasil;
        });

        AuditLog::create([
            'model_type' => Desa::class,
            'model_id' => $desa->id,
            'action' => 'hapus_data_desa',
            'user_id' => Auth::id(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'old_values' => $terhapus,
            'description' => sprintf(
                'Seluruh data desa %s dihapus%s: %s baris.',
                $desa->nama_desa,
                $pertahankanPengaturan ? ' (pengaturan desa dipertahankan)' : '',
                number_format(array_sum($terhapus), 0, ',', '.')
            ),
        ]);

        return $terhapus;
    }

    private function query(string $tabel, int $desaId)
    {
        return match ($tabel) {
            'jurnal_detail' => DB::table('jurnal_detail')->whereIn(
                'jurnal_id', DB::table('jurnal')->where('desa_id', $desaId)->select('id')
            ),
            'angsuran_pinjaman' => DB::table('angsuran_pinjaman')->whereIn(
                'pinjaman_id', DB::table('pinjaman')->where('desa_id', $desaId)->select('id')
            ),
            default => DB::table($tabel)->where('desa_id', $desaId),
        };
    }
}
