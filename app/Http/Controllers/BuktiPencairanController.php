<?php

namespace App\Http\Controllers;

use App\Models\Bumdes;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Support\JadwalAngsuran;
use App\Support\PenandaCetak;
use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** Bukti Pencairan Pinjaman (A5 tegak) beserta jadwal angsuran. */
class BuktiPencairanController extends Controller
{
    public function __invoke(int $pinjaman): Response
    {
        $p = Pinjaman::withoutGlobalScopes()->with(['anggota.kelompok', 'desa.kecamatan', 'sektorUsaha'])->findOrFail($pinjaman);
        abort_unless(Auth::user()->canAccessDesa($p->desa_id), 403);
        abort_if($p->sumber === 'import_excel', 404, 'Bukti pencairan tidak tersedia untuk pinjaman hasil impor data historis.');

        $cetak = PenandaCetak::catat('pinjaman', 'bukti_dicetak_at', $p->id, $p->bukti_dicetak_at);

        $data = self::data($p) + [
            'petugas' => Auth::user()->nama,
            'salinan' => $cetak['salinan'],
            'pertamaDicetak' => $cetak['pertama_dicetak'],
        ];

        return Pdf::loadView('pdf.bukti-pencairan', $data)
            ->setPaper('a5', 'portrait')
            ->stream(str_replace('/', '-', $data['nomor']).'.pdf');
    }

    /** Data isi bukti pencairan (tanpa info petugas/salinan). */
    public static function data(Pinjaman $p): array
    {
        $p->loadMissing(['anggota.kelompok', 'desa.kecamatan', 'sektorUsaha']);
        $jadwal = JadwalAngsuran::rencana($p);
        $bumdes = Bumdes::untukDesa($p->desa_id);
        $nomor = sprintf('BP/%s/%s/%05d', $p->desa_id, $p->tanggal_pinjaman->format('Ym'), $p->id);

        return [
            'p' => $p,
            'nomor' => $nomor,
            'jadwal' => $jadwal,
            'angsuranPerBulan' => $jadwal[0]['jumlah'] ?? 0,
            'totalJasa' => array_sum(array_column($jadwal, 'jasa')),
            'terbilang' => Terbilang::rupiah((float) $p->jumlah_pinjaman),
            'desa' => $p->desa,
            'bumdes' => $bumdes,
            'unit' => UnitUsaha::simpanPinjamUntuk($p->desa_id),
        ];
    }
}
