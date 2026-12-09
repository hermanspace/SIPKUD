<?php

namespace App\Livewire\Laporan;

use App\Exports\BukuKasExport;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\TransaksiKas;
use App\Services\SaldoKasService;
use App\Support\UnitAktif;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app', ['title' => 'Buku Kas USP'])]
class BukuKas extends Component
{
    public ?int $bulan = null;

    public ?int $tahun = null;

    public ?int $kecamatan_id = null;

    public ?int $desa_id = null;

    protected $queryString = [
        'bulan' => ['except' => null],
        'tahun' => ['except' => null],
        'kecamatan_id' => ['except' => null],
        'desa_id' => ['except' => null],
    ];

    public function mount(): void
    {
        // Admin Desa, Admin Kecamatan, dan Super Admin bisa melihat laporan
        Gate::authorize('view_desa_data');

        $user = Auth::user();

        // Set default bulan dan tahun ke bulan/tahun saat ini
        if (! $this->bulan) {
            $this->bulan = (int) now()->format('m');
        }
        if (! $this->tahun) {
            $this->tahun = (int) now()->format('Y');
        }

        // Set default filter berdasarkan role
        if ($user->isAdminKecamatan() && ! $this->kecamatan_id) {
            $this->kecamatan_id = $user->kecamatan_id;
        }
        if ($user->isOperatorDesa()) {
            $this->kecamatan_id = $user->desa->kecamatan_id ?? null;
            $this->desa_id = $user->desa_id;
        }
    }

    public function updatedKecamatanId(): void
    {
        // Reset desa_id saat kecamatan berubah
        $this->desa_id = null;
    }

    public function exportExcel(): StreamedResponse
    {
        $data = $this->getReportData();

        $kecamatanNama = null;
        $desaNama = null;

        if ($this->kecamatan_id) {
            $kecamatan = Kecamatan::find($this->kecamatan_id);
            $kecamatanNama = $kecamatan?->nama_kecamatan;
        }

        if ($this->desa_id) {
            $desa = Desa::find($this->desa_id);
            $desaNama = $desa?->nama_desa;
        }

        $export = new BukuKasExport(
            $data['transaksi'],
            $data['saldoAwal'],
            $this->bulan,
            $this->tahun,
            $kecamatanNama,
            $desaNama
        );

        $fileName = 'buku-kas-'.now()->format('Y-m-d-His').'.xlsx';
        $tempFile = storage_path('app/temp/'.$fileName);

        // Ensure temp directory exists
        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $export->export($tempFile);

        return response()->stream(function () use ($tempFile) {
            echo file_get_contents($tempFile);
            unlink($tempFile);
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function exportPdf()
    {
        $data = $this->getReportData();

        $kecamatanNama = null;
        $desaNama = null;

        if ($this->kecamatan_id) {
            $kecamatan = Kecamatan::find($this->kecamatan_id);
            $kecamatanNama = $kecamatan?->nama_kecamatan;
        }

        if ($this->desa_id) {
            $desa = Desa::find($this->desa_id);
            $desaNama = $desa?->nama_desa;
        }

        $periode = '';
        if ($this->bulan && $this->tahun) {
            $periode = Carbon::create($this->tahun, $this->bulan, 1)->translatedFormat('F Y');
        } elseif ($this->tahun) {
            $periode = "Tahun {$this->tahun}";
        }

        $pdf = Pdf::loadView('pdf.buku-kas', [
            'transaksi' => $data['transaksi'],
            'saldoAwal' => $data['saldoAwal'],
            'ringkasan' => $data['ringkasan'],
            // Blok tanda tangan memakai nama desa bila laporan untuk satu desa.
            'desa' => ($ids = $this->desaTercakup()) !== null && count($ids) === 1 ? Desa::find($ids[0]) : null,
            'periode' => $periode,
            'kecamatanNama' => $kecamatanNama,
            'desaNama' => $desaNama,
        ])->setPaper('a4', 'landscape');

        $fileName = 'buku-kas-'.now()->format('Y-m-d-His').'.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $fileName);
    }

    /**
     * Desa yang tercakup filter: null = semua desa (lingkup kabupaten).
     *
     * @return array<int, int>|null
     */
    protected function desaTercakup(): ?array
    {
        $user = Auth::user();

        if ($this->desa_id) {
            return [$this->desa_id];
        }
        if ($this->kecamatan_id) {
            return Desa::where('kecamatan_id', $this->kecamatan_id)->pluck('id')->all();
        }
        if ($user->isAdminKecamatan()) {
            return Desa::where('kecamatan_id', $user->kecamatan_id)->pluck('id')->all();
        }
        if ($user->desa_id) {
            return [$user->desa_id];
        }

        return null;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function rentangPeriode(): array
    {
        $tahun = $this->tahun ?: now()->year;

        if ($this->bulan) {
            $mulai = Carbon::create($tahun, $this->bulan, 1)->startOfMonth();

            return [$mulai, $mulai->copy()->endOfMonth()];
        }

        return [Carbon::create($tahun, 1, 1)->startOfYear(), Carbon::create($tahun, 12, 31)->endOfYear()];
    }

    protected function getReportData(): array
    {
        $desaIds = $this->desaTercakup();
        [$mulai, $akhir] = $this->rentangPeriode();

        // Baris saldo awal manual tidak ditampilkan sebagai mutasi: nilainya
        // sudah masuk ke SALDO AWAL periode (lihat SaldoKasService).
        $transaksi = TransaksiKas::query()
            ->with(['pinjaman.anggota', 'angsuranPinjaman.pinjaman.anggota', 'desa.kecamatan'])
            ->when($desaIds !== null, fn ($q) => $q->whereIn('desa_id', $desaIds))
            ->whereIn('jenis_transaksi', ['masuk', 'keluar'])
            ->whereDate('tanggal_transaksi', '>=', $mulai->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $akhir->toDateString())
            ->tap(fn ($q) => UnitAktif::terapkan($q))
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        $ringkasan = app(SaldoKasService::class)->ringkasan($desaIds, $mulai, $akhir, UnitAktif::id());
        $saldoAwal = $ringkasan['saldo_awal'];

        // Hitung saldo berjalan
        $saldoBerjalan = $saldoAwal;
        $dataWithSaldo = $transaksi->map(function ($item) use (&$saldoBerjalan) {
            if ($item->jenis_transaksi === 'masuk') {
                $saldoBerjalan += $item->jumlah;
            } else {
                $saldoBerjalan -= $item->jumlah;
            }

            $item->saldo_berjalan = $saldoBerjalan;

            return $item;
        });

        return [
            'transaksi' => $dataWithSaldo,
            'saldoAwal' => $saldoAwal,
            'ringkasan' => $ringkasan,
        ];
    }

    public function render()
    {
        $user = Auth::user();

        $reportData = $this->getReportData();
        $transaksi = $reportData['transaksi'];
        $saldoAwal = $reportData['saldoAwal'];

        // Saldo awal manual (informasi di layar)
        $desaIds = $this->desaTercakup();
        $saldoAwalManual = TransaksiKas::query()
            ->where('jenis_transaksi', 'saldo_awal')
            ->when($desaIds !== null, fn ($q) => $q->whereIn('desa_id', $desaIds))
            ->orderBy('tanggal_transaksi')
            ->first();

        // Generate list bulan untuk dropdown
        $bulanList = collect(range(1, 12))->map(function ($m) {
            return [
                'value' => $m,
                'label' => Carbon::create()->month($m)->translatedFormat('F'),
            ];
        });

        // Generate list tahun (3 tahun terakhir + tahun sekarang + 1 tahun ke depan)
        $tahunSekarang = now()->year;
        $tahunList = range($tahunSekarang - 3, $tahunSekarang + 1);

        // List kecamatan dan desa untuk filter
        $kecamatanList = [];
        $desaList = [];

        if ($user->hasKabupatenScope()) {
            $kecamatanList = Kecamatan::orderBy('nama_kecamatan')->get();
        } elseif ($user->isAdminKecamatan()) {
            $kecamatanList = Kecamatan::where('id', $user->kecamatan_id)->get();
        }

        if ($this->kecamatan_id) {
            $desaList = Desa::where('kecamatan_id', $this->kecamatan_id)->orderBy('nama_desa')->get();
        } elseif ($user->isAdminKecamatan()) {
            $desaList = Desa::where('kecamatan_id', $user->kecamatan_id)->orderBy('nama_desa')->get();
        }

        return view('livewire.laporan.buku-kas', [
            'transaksi' => $transaksi,
            'saldoAwal' => $saldoAwal,
            'saldoAwalManual' => $saldoAwalManual,
            'bulanList' => $bulanList,
            'tahunList' => $tahunList,
            'kecamatanList' => $kecamatanList,
            'desaList' => $desaList,
            'user' => $user,
        ]);
    }
}
