<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Bumdes;
use App\Models\UnitUsaha;
use App\Support\RiwayatAnggota;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Cetak Kartu Anggota (riwayat pinjaman) A4. */
class KartuAnggotaController extends Controller
{
    public function __invoke(int $anggota): Response
    {
        $a = Anggota::with(['kelompok', 'desa.kecamatan'])->findOrFail($anggota);
        abort_unless(Auth::user()->canAccessDesa($a->desa_id), 403);

        $pdf = Pdf::loadView('pdf.kartu-anggota', RiwayatAnggota::untuk($a) + [
            'anggota' => $a,
            'desa' => $a->desa,
            'bumdes' => Bumdes::untukDesa($a->desa_id),
            'unit' => UnitUsaha::simpanPinjamUntuk($a->desa_id),
            'petugas' => Auth::user()->nama,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('kartu-anggota-'.Str::slug($a->nama).'.pdf');
    }
}
