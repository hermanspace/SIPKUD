<?php

namespace App\Livewire\Periode;

use App\Services\AccountingService;
use App\Services\AlokasiShuService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Pengaturan pembagian SHU oleh Admin Desa, per tahun buku.
 * Persentase mengikuti kesepakatan musyawarah masing-masing desa.
 */
#[Layout('components.layouts.app', ['title' => 'Alokasi SHU'])]
class AlokasiShu extends Component
{
    public int $tahun;

    /** @var array<int, array{nama: string, persen: mixed}> */
    public array $items = [];

    public string $sumber = '';

    public ?int $tahunSumber = null;

    public function mount(AlokasiShuService $service): void
    {
        Gate::authorize('kelola_bumdes');

        $this->tahun = (int) now()->format('Y');
        $this->muat($service);
    }

    public function updatedTahun(AlokasiShuService $service): void
    {
        $this->resetValidation();
        $this->muat($service);
    }

    public function tambah(): void
    {
        $this->items[] = ['nama' => '', 'persen' => ''];
    }

    public function hapus(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function pakaiStandar(AlokasiShuService $service): void
    {
        $this->resetValidation();
        $this->items = $service->standar();
    }

    public function simpan(AlokasiShuService $service): void
    {
        Gate::authorize('kelola_bumdes');
        $this->resetValidation();

        try {
            $service->simpan(Auth::user()->desa_id, $this->tahun, $this->items, Auth::id());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $this->muat($service);
        $this->dispatch('success', message: "Alokasi SHU tahun {$this->tahun} berhasil disimpan.");
    }

    private function muat(AlokasiShuService $service): void
    {
        $data = $service->untuk(Auth::user()->desa_id, $this->tahun);

        $this->items = $data['items'];
        $this->sumber = $data['sumber'];
        $this->tahunSumber = $data['tahun_sumber'];
    }

    public function render(AccountingService $accounting)
    {
        $labaBersih = (float) $accounting->getLabaRugiTahunan(Auth::user()->desa_id, $this->tahun)['laba_bersih'];

        $total = 0.0;
        foreach ($this->items as $item) {
            $total += is_numeric($item['persen'] ?? null) ? (float) $item['persen'] : 0;
        }

        return view('livewire.periode.alokasi-shu', [
            'labaBersih' => $labaBersih,
            'total' => round($total, 2),
        ]);
    }
}
