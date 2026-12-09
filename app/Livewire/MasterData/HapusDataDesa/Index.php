<?php

namespace App\Livewire\MasterData\HapusDataDesa;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Services\DatabaseBackupService;
use App\Services\HapusDataDesaService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super Admin: hapus seluruh data operasional satu desa (mis. setelah impor
 * salah desa). Didahului backup otomatis dan konfirmasi nama desa.
 */
#[Layout('components.layouts.app', ['title' => 'Hapus Data Desa'])]
class Index extends Component
{
    public ?int $kecamatanId = null;

    public ?int $desaId = null;

    public bool $pertahankanPengaturan = false;

    public bool $backupDulu = true;

    public string $konfirmasi = '';

    public array $hasil = [];

    public ?string $fileBackup = null;

    public string $pesanError = '';

    public function mount(): void
    {
        Gate::authorize('super_admin');
    }

    public function updatedKecamatanId(): void
    {
        $this->reset('desaId', 'konfirmasi', 'hasil', 'fileBackup', 'pesanError');
    }

    public function updatedDesaId(): void
    {
        $this->reset('konfirmasi', 'hasil', 'fileBackup', 'pesanError');
    }

    public function hapus(HapusDataDesaService $service, DatabaseBackupService $backup): void
    {
        Gate::authorize('super_admin');
        $this->reset('hasil', 'fileBackup', 'pesanError');

        $desa = $this->desaId ? Desa::find($this->desaId) : null;
        if (! $desa) {
            $this->pesanError = 'Pilih desa terlebih dahulu.';

            return;
        }

        if (mb_strtolower(trim($this->konfirmasi)) !== mb_strtolower(trim($desa->nama_desa))) {
            $this->addError('konfirmasi', 'Ketik nama desa persis "'.$desa->nama_desa.'" untuk mengonfirmasi.');

            return;
        }

        if ($this->backupDulu) {
            try {
                $this->fileBackup = $backup->create('sebelum-hapus-desa')['filename'];
            } catch (\Throwable $e) {
                report($e);
                $this->pesanError = 'Backup otomatis gagal, data TIDAK dihapus: '.$e->getMessage();

                return;
            }
        }

        try {
            $this->hasil = $service->hapus($desa->id, $this->pertahankanPengaturan);
        } catch (\Throwable $e) {
            report($e);
            $this->pesanError = 'Penghapusan gagal dan seluruh perubahan dibatalkan: '.$e->getMessage();

            return;
        }

        $this->konfirmasi = '';
        $this->dispatch('success', message: "Seluruh data desa {$desa->nama_desa} berhasil dihapus.");
    }

    public function render(HapusDataDesaService $service)
    {
        $desa = $this->desaId ? Desa::with('kecamatan')->find($this->desaId) : null;

        return view('livewire.master-data.hapus-data-desa.index', [
            'kecamatanList' => Kecamatan::orderBy('nama_kecamatan')->get(),
            'desaList' => $this->kecamatanId
                ? Desa::where('kecamatan_id', $this->kecamatanId)->orderBy('nama_desa')->get()
                : collect(),
            'desa' => $desa,
            'ringkasan' => $desa ? $service->ringkasan($desa->id) : [],
            'jumlahPengguna' => $desa ? $desa->users()->count() : 0,
        ]);
    }
}
