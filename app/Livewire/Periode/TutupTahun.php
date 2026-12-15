<?php

namespace App\Livewire\Periode;

use App\Livewire\Concerns\KunciUnitAktif;
use App\Models\UnitUsaha;
use App\Services\AccountingService;
use App\Services\AlokasiShuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Tutup Buku Tahunan'])]
class TutupTahun extends Component
{
    use KunciUnitAktif;

    public int $tahun;

    public ?int $unitUsahaId = null;

    public string $confirmText = '';

    public function mount(): void
    {
        Gate::authorize('admin_desa');

        $this->tahun = (int) now()->subYear()->format('Y');
    }

    public function tutupTahun(AccountingService $accountingService): void
    {
        Gate::authorize('admin_desa');

        if ($this->confirmText !== 'TUTUP') {
            session()->flash('error', 'Ketik TUTUP (huruf besar) untuk mengonfirmasi.');

            return;
        }

        try {
            $result = $accountingService->closeYear(Auth::user()->desa_id, $this->tahun, $this->unitUsahaId);

            session()->flash('message', sprintf(
                'Tahun buku %d berhasil ditutup. Laba (SHU) bersih: Rp %s dipindahkan ke SHU Tahun Berjalan dan direklasifikasi ke SHU Tahun Lalu per 1 Januari %d.',
                $this->tahun,
                number_format($result['laba_bersih'], 2, ',', '.'),
                $this->tahun + 1
            ));
        } catch (ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->implode(' '));
        } finally {
            $this->confirmText = '';
        }
    }

    public function render(AccountingService $accountingService, AlokasiShuService $alokasiShuService)
    {
        $desaId = Auth::user()->desa_id;

        // Pratinjau laba/rugi tahun terpilih + alokasi SHU
        $labaRugi = $accountingService->getLabaRugiTahunan($desaId, $this->tahun, $this->unitUsahaId);
        $sudahDitutup = $accountingService->isYearClosed($desaId, $this->tahun, $this->unitUsahaId);

        $alokasi = $alokasiShuService->hitung($desaId, $this->tahun, (float) $labaRugi['laba_bersih']);

        return view('livewire.periode.tutup-tahun', [
            'labaRugi' => $labaRugi,
            'sudahDitutup' => $sudahDitutup,
            'alokasi' => $alokasi,
            'units' => UnitUsaha::where('desa_id', $desaId)->where('status', 'aktif')->get(),
        ]);
    }
}
