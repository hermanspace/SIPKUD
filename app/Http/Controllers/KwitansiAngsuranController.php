<?php

namespace App\Http\Controllers;

use App\Models\AngsuranPinjaman;
use App\Models\Pengaturan;
use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Kwitansi (bukti bayar) satu angsuran, siap cetak (A5 mendatar).
 */
class KwitansiAngsuranController extends Controller
{
    public function __invoke(int $angsuran): Response
    {
        $a = AngsuranPinjaman::with(['pinjaman.anggota', 'pinjaman.desa.kecamatan'])->findOrFail($angsuran);
        $pinjaman = $a->pinjaman;

        abort_unless($pinjaman && Auth::user()->canAccessDesa($pinjaman->desa_id), 403);

        // Sisa pokok tepat setelah angsuran ini (urut tanggal lalu id).
        $pokokSampaiIni = (float) AngsuranPinjaman::where('pinjaman_id', $pinjaman->id)
            ->where(fn ($q) => $q->where('tanggal_bayar', '<', $a->tanggal_bayar)
                ->orWhere(fn ($w) => $w->where('tanggal_bayar', $a->tanggal_bayar)->where('id', '<=', $a->id)))
            ->sum('pokok_dibayar');

        $nomor = sprintf('KW/%s/%s/%05d', $pinjaman->desa_id, $a->tanggal_bayar?->format('Ym') ?? now()->format('Ym'), $a->id);

        $pdf = Pdf::loadView('pdf.kwitansi-angsuran', [
            'a' => $a,
            'pinjaman' => $pinjaman,
            'nomor' => $nomor,
            'sisaPokok' => max(0, (float) $pinjaman->jumlah_pinjaman - $pokokSampaiIni),
            'terbilang' => Terbilang::rupiah((float) $a->total_dibayar),
            'pengaturan' => Pengaturan::getSettings(),
            'petugas' => Auth::user()->nama,
        ])->setPaper('a5', 'landscape');

        return $pdf->stream(str_replace('/', '-', $nomor).'.pdf');
    }
}
