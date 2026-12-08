<?php

namespace App\Livewire\MasterData\Anggota;

use App\Models\Anggota;
use App\Models\Desa;
use App\Services\PerbaikanNikService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Perbaikan NIK massal: unduh template, isi NIK BARU, unggah, tinjau, terapkan.
 */
#[Layout('components.layouts.app', ['title' => 'Perbaikan NIK Anggota'])]
class PerbaikanNik extends Component
{
    use WithFileUploads;

    public bool $hanyaSementara = true;

    public $uploadFile;

    public string $storedPath = '';

    public array $rencana = [];

    public array $hasil = [];

    public string $pesanError = '';

    public function mount(): void
    {
        Gate::authorize('admin_desa');
    }

    public function unduhTemplate(PerbaikanNikService $service): StreamedResponse
    {
        Gate::authorize('admin_desa');

        $desa = Desa::find(Auth::user()->desa_id);
        $spreadsheet = $service->template(Auth::user()->desa_id, $this->hanyaSementara, $desa?->nama_desa ?? '');

        $nama = sprintf('perbaikan-nik-%s-%s.xlsx', str($desa?->nama_desa ?? 'desa')->slug(), now()->format('Ymd'));

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $nama,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function updatedUploadFile(PerbaikanNikService $service): void
    {
        $this->pesanError = '';
        $this->hasil = [];
        $this->validate(
            ['uploadFile' => ['required', 'file', 'max:10240']],
            ['uploadFile.max' => 'Ukuran file maksimal 10 MB.'],
        );

        $ext = strtolower($this->uploadFile->getClientOriginalExtension());
        if (! in_array($ext, ['xls', 'xlsx'])) {
            $this->pesanError = 'File harus berformat Excel (.xlsx atau .xls).';
            $this->reset('uploadFile');

            return;
        }

        $this->hapusFile();
        $stored = $this->uploadFile->storeAs(
            'perbaikan-nik',
            sprintf('desa-%d-%s.%s', Auth::user()->desa_id, now()->format('YmdHis'), $ext),
            'local',
        );
        if (! is_string($stored) || $stored === '') {
            $this->reset('uploadFile');
            $this->pesanError = 'File tidak dapat disimpan di server. Hubungi administrator sistem.';

            return;
        }
        $this->storedPath = $stored;

        try {
            $this->rencana = $service->rencana(Auth::user()->desa_id, $service->baca(Storage::path($stored)));
        } catch (\Throwable $e) {
            report($e);
            $this->hapusFile();
            $this->reset('uploadFile', 'rencana');
            $this->pesanError = $e->getMessage();

            return;
        }

        if ($this->rencana === []) {
            $this->pesanError = 'Tidak ada baris dengan kolom NIK BARU terisi.';
        }
    }

    public function terapkan(PerbaikanNikService $service): void
    {
        Gate::authorize('admin_desa');

        if ($this->storedPath === '' || ! Storage::exists($this->storedPath)) {
            $this->pesanError = 'File unggahan tidak ditemukan. Silakan unggah ulang.';
            $this->rencana = [];

            return;
        }

        try {
            // Susun ulang dari file agar data terkini yang dipakai.
            $desaId = Auth::user()->desa_id;
            $rencana = $service->rencana($desaId, $service->baca(Storage::path($this->storedPath)));
            $this->hasil = $service->terapkan($desaId, $rencana, Auth::id());
        } catch (\Throwable $e) {
            report($e);
            $this->pesanError = 'Perbaikan gagal dan seluruh perubahan dibatalkan: '.$e->getMessage();

            return;
        } finally {
            $this->hapusFile();
        }

        $this->reset('uploadFile', 'rencana');
        $this->dispatch('success', message: 'Perbaikan NIK berhasil diterapkan.');
    }

    public function batal(): void
    {
        $this->hapusFile();
        $this->reset('uploadFile', 'rencana', 'hasil', 'pesanError');
    }

    private function hapusFile(): void
    {
        if ($this->storedPath !== '') {
            Storage::delete($this->storedPath);
            $this->storedPath = '';
        }
    }

    public function render()
    {
        $desaId = Auth::user()->desa_id;
        $rencana = collect($this->rencana);

        return view('livewire.master-data.anggota.perbaikan-nik', [
            'jumlahSementara' => Anggota::where('desa_id', $desaId)->where('nik_sementara', true)->count(),
            'jumlahAnggota' => Anggota::where('desa_id', $desaId)->count(),
            'hitung' => [
                'perbarui' => $rencana->where('aksi', 'perbarui')->count(),
                'gabung' => $rencana->where('aksi', 'gabung')->count(),
                'lewati' => $rencana->where('aksi', 'lewati')->count(),
                'galat' => $rencana->where('aksi', 'galat')->count(),
            ],
        ]);
    }
}
