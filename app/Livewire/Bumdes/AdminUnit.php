<?php

namespace App\Livewire\Bumdes;

use App\Models\UnitUsaha;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin Desa mengelola akun Admin Unit di desanya: pengguna yang hanya
 * dapat membuka satu unit usaha.
 */
#[Layout('components.layouts.app', ['title' => 'Admin Unit'])]
class AdminUnit extends Component
{
    public ?int $editId = null;

    public bool $formTerbuka = false;

    public string $nama = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?int $unit_usaha_id = null;

    public function mount(): void
    {
        Gate::authorize('kelola_bumdes');
    }

    public function tambah(): void
    {
        $this->resetForm();
        $this->formTerbuka = true;
    }

    public function ubah(int $id): void
    {
        $u = $this->milikDesa($id);
        $this->resetForm();
        $this->editId = $u->id;
        $this->nama = $u->nama;
        $this->email = $u->email;
        $this->unit_usaha_id = $u->unit_usaha_id;
        $this->formTerbuka = true;
    }

    public function batal(): void
    {
        $this->resetForm();
    }

    public function simpan(): void
    {
        Gate::authorize('kelola_bumdes');
        $admin = Auth::user();

        $data = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editId)],
            'unit_usaha_id' => ['required', Rule::exists('unit_usaha', 'id')->where('desa_id', $admin->desa_id)->whereNull('deleted_at')],
            'password' => [$this->editId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'unit_usaha_id.required' => 'Pilih unit yang dikelola.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $isi = [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'unit_usaha_id' => $data['unit_usaha_id'],
        ];
        if (! empty($data['password'])) {
            $isi['password'] = $data['password'];
        }

        if ($this->editId) {
            $this->milikDesa($this->editId)->update($isi);
            $pesan = 'Akun admin unit diperbarui.';
        } else {
            $user = new User($isi + [
                'role' => 'admin_unit',
                'desa_id' => $admin->desa_id,
                'kecamatan_id' => $admin->kecamatan_id,
            ]);
            $user->email_verified_at = now();
            $user->save();
            $pesan = 'Akun admin unit dibuat.';
        }

        $this->resetForm();
        $this->dispatch('success', message: $pesan);
    }

    public function hapus(int $id): void
    {
        Gate::authorize('kelola_bumdes');
        $this->milikDesa($id)->delete();
        $this->dispatch('success', message: 'Akun admin unit dihapus.');
    }

    private function milikDesa(int $id): User
    {
        return User::where('role', 'admin_unit')
            ->where('desa_id', Auth::user()->desa_id)
            ->findOrFail($id);
    }

    private function resetForm(): void
    {
        $this->reset('editId', 'formTerbuka', 'nama', 'email', 'password', 'password_confirmation', 'unit_usaha_id');
        $this->resetValidation();
    }

    public function render()
    {
        $desaId = Auth::user()->desa_id;

        return view('livewire.bumdes.admin-unit', [
            'akun' => User::with('unitUsaha')->where('role', 'admin_unit')->where('desa_id', $desaId)->orderBy('nama')->get(),
            'units' => UnitUsaha::where('desa_id', $desaId)->orderBy('nama_unit')->get(),
        ]);
    }
}
