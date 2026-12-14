<?php

namespace App\Support;

use App\Models\Anggota;
use App\Models\Pinjaman;
use Illuminate\Support\Collection;

/**
 * Data kartu riwayat pinjaman satu anggota: status saat ini, ringkasan,
 * dan setiap pinjaman beserta jadwal vs realisasi angsuran.
 */
class RiwayatAnggota
{
    public static function untuk(Anggota $anggota): array
    {
        /** @var Collection<int, Pinjaman> $pinjaman */
        $pinjaman = Pinjaman::withoutGlobalScopes()
            ->with(['angsuran' => fn ($q) => $q->orderBy('angsuran_ke')->orderBy('tanggal_bayar'), 'sektorUsaha'])
            ->where('anggota_id', $anggota->id)
            ->orderBy('tanggal_pinjaman')
            ->orderBy('id')
            ->get();

        $daftar = $pinjaman->values()->map(function (Pinjaman $p, int $i) {
            $pokokDibayar = (float) $p->angsuran->sum('pokok_dibayar');
            $sisa = max(0, (float) $p->jumlah_pinjaman - $pokokDibayar);

            return [
                'model' => $p,
                'urutan' => $i + 1,
                'pokok_dibayar' => $pokokDibayar,
                'jasa_dibayar' => (float) $p->angsuran->sum('jasa_dibayar'),
                'denda_dibayar' => (float) $p->angsuran->sum('denda_dibayar'),
                'sisa' => $sisa,
                'progres' => (float) $p->jumlah_pinjaman > 0 ? min(100, round($pokokDibayar / (float) $p->jumlah_pinjaman * 100)) : 100,
                'tunggakan' => $p->status_pinjaman === 'aktif' ? $p->tunggakan_bulan : 0,
                'kolektibilitas' => $p->status_pinjaman === 'aktif' ? $p->kolektibilitas : null,
                'jadwal' => JadwalAngsuran::denganRealisasi($p),
                'jatuh_tempo_berikutnya' => JadwalAngsuran::jatuhTempoBerikutnya($p),
                'impor' => $p->sumber === 'import_excel',
            ];
        });

        $aktif = $daftar->filter(fn ($d) => $d['model']->status_pinjaman === 'aktif');
        $tunggakanTerbesar = (int) $aktif->max('tunggakan');

        $status = match (true) {
            (bool) $anggota->nik_sementara && $aktif->isEmpty() => ['kode' => 'nik', 'label' => 'Belum bisa meminjam', 'keterangan' => 'NIK masih sementara; lengkapi NIK asli dulu.', 'warna' => 'amber'],
            $aktif->isEmpty() => ['kode' => 'bebas', 'label' => 'Bebas pinjaman', 'keterangan' => $daftar->isEmpty() ? 'Belum pernah meminjam.' : 'Semua pinjaman sudah lunas.', 'warna' => 'green'],
            $tunggakanTerbesar === 0 => ['kode' => 'lancar', 'label' => 'Pinjaman berjalan – lancar', 'keterangan' => 'Angsuran sesuai jadwal.', 'warna' => 'sky'],
            default => [
                'kode' => 'menunggak',
                'label' => 'Menunggak '.$tunggakanTerbesar.' bulan',
                'keterangan' => 'Kolektibilitas: '.str_replace('_', ' ', $aktif->firstWhere('tunggakan', $tunggakanTerbesar)['kolektibilitas']).'.',
                'warna' => 'red',
            ],
        };

        return [
            'pinjaman' => $daftar,
            'status' => $status,
            'ringkasan' => [
                'kali_meminjam' => $daftar->count(),
                'total_pokok' => (float) $daftar->sum(fn ($d) => (float) $d['model']->jumlah_pinjaman),
                'total_pokok_dibayar' => (float) $daftar->sum('pokok_dibayar'),
                'total_jasa_dibayar' => (float) $daftar->sum('jasa_dibayar'),
                'sisa_aktif' => (float) $aktif->sum('sisa'),
            ],
        ];
    }
}
