<?php

namespace App\Http\Controllers;

use App\Models\AngsuranPinjaman;
use App\Models\Bumdes;
use App\Models\UnitUsaha;
use App\Support\JadwalAngsuran;
use App\Support\PenandaCetak;
use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Kwitansi (bukti bayar) satu angsuran, siap cetak (A5 mendatar).
 * Memuat status pinjaman tepat setelah pembayaran ini, jatuh tempo berikutnya,
 * cap LUNAS pada pelunasan, dan tanda "SALINAN" untuk cetak ulang.
 */
class KwitansiAngsuranController extends Controller
{
    public function __invoke(int $angsuran): Response
    {
        $a = AngsuranPinjaman::with(['pinjaman.anggota', 'pinjaman.desa.kecamatan'])->findOrFail($angsuran);
        $pinjaman = $a->pinjaman;

        abort_unless($pinjaman && Auth::user()->canAccessDesa($pinjaman->desa_id), 403);

        $cetak = PenandaCetak::catat('angsuran_pinjaman', 'kwitansi_dicetak_at', $a->id, $a->kwitansi_dicetak_at);

        $data = self::data($a) + [
            'petugas' => Auth::user()->nama,
            'salinan' => $cetak['salinan'],
            'pertamaDicetak' => $cetak['pertama_dicetak'],
        ];

        return Pdf::loadView('pdf.kwitansi-angsuran', $data)
            ->setPaper('a5', 'landscape')
            ->stream(str_replace('/', '-', $data['nomor']).'.pdf');
    }

    /** Data isi kwitansi (tanpa info petugas/salinan). */
    public static function data(AngsuranPinjaman $a): array
    {
        $a->loadMissing(['pinjaman.anggota', 'pinjaman.desa.kecamatan']);
        $pinjaman = $a->pinjaman;

        // Semua angsuran sampai dengan angsuran ini (urut tanggal lalu id).
        $sampaiIni = AngsuranPinjaman::where('pinjaman_id', $pinjaman->id)
            ->where(fn ($q) => $q->where('tanggal_bayar', '<', $a->tanggal_bayar)
                ->orWhere(fn ($w) => $w->where('tanggal_bayar', $a->tanggal_bayar)->where('id', '<=', $a->id)));

        $kaliBayar = (clone $sampaiIni)->count();
        $sisaPokok = max(0, (float) $pinjaman->jumlah_pinjaman - (float) (clone $sampaiIni)->sum('pokok_dibayar'));
        $tenor = (int) $pinjaman->jangka_waktu_bulan;
        $lunas = $sisaPokok < 1;

        $diharapkan = min($tenor, (int) $pinjaman->tanggal_pinjaman->diffInMonths($a->tanggal_bayar));
        $tunggakan = $lunas ? 0 : max(0, $diharapkan - $kaliBayar);

        $jadwal = JadwalAngsuran::rencana($pinjaman);
        $berikutnya = (! $lunas && $kaliBayar < $tenor) ? ($jadwal[$kaliBayar] ?? null) : null;

        $nomor = sprintf('KW/%s/%s/%05d', $pinjaman->desa_id, $a->tanggal_bayar?->format('Ym') ?? now()->format('Ym'), $a->id);
        $bumdes = Bumdes::untukDesa($pinjaman->desa_id);

        return [
            'a' => $a,
            'pinjaman' => $pinjaman,
            'nomor' => $nomor,
            'sisaPokok' => $sisaPokok,
            'lunas' => $lunas,
            'tunggakan' => $tunggakan,
            'sisaKali' => max(0, $tenor - $kaliBayar),
            'berikutnya' => $berikutnya,
            'terbilang' => Terbilang::rupiah((float) $a->total_dibayar),
            'desa' => $pinjaman->desa,
            'bumdes' => $bumdes,
            'unit' => UnitUsaha::simpanPinjamUntuk($pinjaman->desa_id),
        ];
    }
}
