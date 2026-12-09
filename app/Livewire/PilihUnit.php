<?php

namespace App\Livewire;

use App\Models\Anggota;
use App\Models\Bumdes;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Support\UnitAktif;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Layar pilih unit: tampil setelah login untuk Admin Desa / Admin Unit.
 * Unit yang modulnya belum tersedia tampil sebagai "Segera hadir".
 */
#[Layout('components.layouts.polos', ['title' => 'Pilih Unit Usaha'])]
class PilihUnit extends Component
{
    public function mount()
    {
        $user = Auth::user();

        // Pengguna kabupaten/kecamatan tidak memakai konteks unit.
        if (! $user->pakaiKonteksUnit()) {
            return redirect()->route('dashboard');
        }
    }

    public function masuk(int $unitId)
    {
        $user = Auth::user();
        $unit = UnitUsaha::withoutGlobalScopes()->whereNull('deleted_at')->find($unitId);

        if (! $unit || ! UnitAktif::bolehMasuk($user, $unit)) {
            $this->dispatch('error', message: 'Unit ini belum bisa dimasuki.');

            return;
        }

        UnitAktif::pilih($unit->id);

        return $this->redirectRoute('dashboard', navigate: false);
    }

    public function masukBumdes()
    {
        if (! UnitAktif::bolehBumdes(Auth::user())) {
            $this->dispatch('error', message: 'Hanya Admin Desa yang dapat membuka BUMDes.');

            return;
        }

        UnitAktif::pilih(UnitAktif::BUMDES);

        return $this->redirectRoute('dashboard', navigate: false);
    }

    public function render()
    {
        $user = Auth::user();
        $units = UnitAktif::daftarUntuk($user);
        $bumdes = Bumdes::untukDesa($user->desa_id);

        $statistik = [];
        foreach ($units as $unit) {
            if ($unit->isSimpanPinjam()) {
                $statistik[$unit->id] = [
                    [number_format(Pinjaman::withoutGlobalScopes()->where('desa_id', $user->desa_id)
                        ->where(fn ($q) => $q->where('unit_usaha_id', $unit->id)->orWhereNull('unit_usaha_id'))
                        ->where('status_pinjaman', 'aktif')->count(), 0, ',', '.'), 'pinjaman aktif'],
                    [number_format(Anggota::withoutGlobalScopes()->whereNull('deleted_at')->where('desa_id', $user->desa_id)->count(), 0, ',', '.'), 'anggota'],
                ];
            }
        }

        return view('livewire.pilih-unit', [
            'user' => $user,
            'bumdes' => $bumdes,
            'units' => $units,
            'statistik' => $statistik,
            'unitAktifId' => UnitAktif::id(),
            'bolehBumdes' => UnitAktif::bolehBumdes($user),
        ]);
    }
}
