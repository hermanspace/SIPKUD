<?php

namespace App\Livewire\MasterData\Anggota;

use App\Models\Anggota;
use App\Support\RiwayatAnggota;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Kartu riwayat pinjaman anggota: status saat ini, ringkasan, dan setiap
 * pinjaman dengan jadwal vs realisasi angsuran.
 */
#[Layout('components.layouts.app', ['title' => 'Kartu Anggota'])]
class Show extends Component
{
    public Anggota $anggota;

    public function mount(Anggota $anggota): void
    {
        Gate::authorize('view_desa_data');
        abort_unless(Auth::user()->canAccessDesa($anggota->desa_id), 403);

        $this->anggota = $anggota->load(['kelompok', 'desa.kecamatan']);
    }

    public function render()
    {
        return view('livewire.master-data.anggota.show', RiwayatAnggota::untuk($this->anggota));
    }
}
