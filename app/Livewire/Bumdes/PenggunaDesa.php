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
 * Admin Desa mengelola akun pengguna desanya:
 * - Pengelola BUMDes: membuka semua unit dan BUMDes (tanpa kelola akun)
 * - Pengelola Unit (admin_unit): hanya satu unit usaha
 */
#[Layout('components.layouts.app', ['title' => 'Pengguna Desa'])]
class PenggunaDesa extends Component
{
    public ?int $editId = null;

    public bool $formTerbuka = false;

    public string $nama = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?int $unit_usaha_id = null;

    public string $role = 'admin_unit';

    public const ROLES = ['pengelola_bumdes', 'admin_unit'];

    public function mount(): void
    {
        Gate::authorize('kelola_pengguna_desa');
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
        $this->role = $u->role;
        $this->formTerbuka = true;
    }

    public function batal(): void
    {
        $this->resetForm();
    }

    public function simpan(): void
    {
        Gate::authorize('kelola_pengguna_desa');
        $admin = Auth::user();

        $data = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editId)],
            'role' => ['required', Rule::in(self::ROLES)],
            'unit_usaha_id' => [
                Rule::requiredIf($this->role === 'admin_unit'),
                'nullable',
                Rule::exists('unit_usaha', 'id')->where('desa_id', $admin->desa_id)->whereNull('deleted_at'),
            ],
            'password' => [$this->editId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'unit_usaha_id.required' => 'Pilih unit yang dikelola.',
            'role.required' => 'Pilih jenis akun.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $isi = [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'role' => $data['role'],
            'unit_usaha_id' => $data['role'] === 'admin_unit' ? $data['unit_usaha_id'] : null,
        ];
        if (! empty($data['password'])) {
            $isi['password'] = $data['password'];
        }

        if ($this->editId) {
            $this->milikDesa($this->editId)->update($isi);
            $pesan = 'Akun pengguna diperbarui.';
        } else {
            $user = new User($isi + [
                'desa_id' => $admin->desa_id,
                'kecamatan_id' => $admin->kecamatan_id,
            ]);
            $user->email_verified_at = now();
            $user->save();
            $pesan = 'Akun pengguna dibuat.';
        }

        $this->resetForm();
        $this->dispatch('success', message: $pesan);
    }

    public function hapus(int $id): void
    {
        Gate::authorize('kelola_pengguna_desa');
        $this->milikDesa($id)->delete();
        $this->dispatch('success', message: 'Akun pengguna dihapus.');
    }

    private function milikDesa(int $id): User
    {
        return User::whereIn('role', self::ROLES)
            ->where('desa_id', Auth::user()->desa_id)
            ->findOrFail($id);
    }

    private function resetForm(): void
    {
        $this->reset('editId', 'formTerbuka', 'nama', 'email', 'password', 'password_confirmation', 'unit_usaha_id', 'role');
        $this->resetValidation();
    }

    public function render()
    {
        $desaId = Auth::user()->desa_id;

        return view('livewire.bumdes.pengguna-desa', [
            'akun' => User::with('unitUsaha')->whereIn('role', self::ROLES)->where('desa_id', $desaId)
                ->orderByRaw("CASE WHEN role = 'pengelola_bumdes' THEN 0 ELSE 1 END")->orderBy('nama')->get(),
            'units' => UnitUsaha::where('desa_id', $desaId)->orderBy('nama_unit')->get(),
        ]);
    }
}
