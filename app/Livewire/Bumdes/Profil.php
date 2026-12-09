<?php

namespace App\Livewire\Bumdes;

use App\Models\Bumdes;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Profil BUMDes desa (Admin Desa) beserta ringkasan unit usahanya.
 */
#[Layout('components.layouts.app', ['title' => 'Profil BUMDes'])]
class Profil extends Component
{
    public string $nama = '';

    public ?string $nomor_badan_hukum = null;

    public ?string $tanggal_berdiri = null;

    public ?string $alamat = null;

    public ?string $nama_direktur = null;

    public ?string $nama_bendahara = null;

    public ?string $telepon = null;

    public function mount(): void
    {
        Gate::authorize('kelola_bumdes');

        $b = Bumdes::untukDesa(Auth::user()->desa_id);
        $this->fill($b->only(['nama', 'nomor_badan_hukum', 'alamat', 'nama_direktur', 'nama_bendahara', 'telepon']));
        $this->tanggal_berdiri = $b->tanggal_berdiri?->format('Y-m-d');
    }

    public function simpan(): void
    {
        Gate::authorize('kelola_bumdes');

        $data = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nomor_badan_hukum' => ['nullable', 'string', 'max:255'],
            'tanggal_berdiri' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'nama_direktur' => ['nullable', 'string', 'max:255'],
            'nama_bendahara' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
        ], ['nama.required' => 'Nama BUMDes wajib diisi.']);

        Bumdes::untukDesa(Auth::user()->desa_id)->update($data);
        $this->dispatch('success', message: 'Profil BUMDes berhasil disimpan.');
    }

    public function render()
    {
        $desaId = Auth::user()->desa_id;
        UnitUsaha::simpanPinjamUntuk($desaId);

        $units = UnitUsaha::where('desa_id', $desaId)->orderBy('nama_unit')->get()->map(function (UnitUsaha $u) {
            $u->jumlah_admin = User::where('role', 'admin_unit')->where('unit_usaha_id', $u->id)->count();
            $u->jumlah_pinjaman = $u->isSimpanPinjam()
                ? Pinjaman::withoutGlobalScopes()->where('unit_usaha_id', $u->id)->count()
                : null;

            return $u;
        });

        return view('livewire.bumdes.profil', ['units' => $units]);
    }
}
