<?php

use App\Livewire\Bumdes\AdminUnit;
use App\Livewire\Bumdes\Profil;
use App\Models\Bumdes;
use App\Models\Desa;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Support\UnitAktif;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create(['nama_desa' => 'Kelapapati']);
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->usp = UnitUsaha::simpanPinjamUntuk($this->desa->id);
    $this->ro = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'RO', 'nama_unit' => 'Air RO', 'jenis_unit' => 'jasa']);
});

it('halaman BUMDes hanya dalam konteks BUMDes dan hanya untuk Admin Desa', function () {
    $this->actingAs($this->admin)->withSession(['sipkud.unit_aktif' => $this->usp->id])
        ->get(route('bumdes.profil'))->assertRedirect(route('pilih-unit'));

    $this->actingAs($this->admin)->withSession(['sipkud.unit_aktif' => UnitAktif::BUMDES])
        ->get(route('bumdes.profil'))->assertOk()->assertSee('Profil BUMDes')->assertSee('Air RO');

    $adminUnit = User::factory()->create(['role' => 'admin_unit', 'desa_id' => $this->desa->id, 'unit_usaha_id' => $this->usp->id]);
    $this->actingAs($adminUnit)->get(route('bumdes.admin-unit'))->assertForbidden();
});

it('Admin Desa menyimpan profil BUMDes', function () {
    $this->actingAs($this->admin);

    Livewire::test(Profil::class)
        ->set('nama', 'BUMDes Maju Bersama')
        ->set('nama_direktur', 'Rahmat')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(Bumdes::where('desa_id', $this->desa->id)->value('nama'))->toBe('BUMDes Maju Bersama');
});

it('Admin Desa membuat, mengubah, dan menghapus akun Admin Unit', function () {
    $this->actingAs($this->admin);

    Livewire::test(AdminUnit::class)
        ->call('tambah')
        ->set('nama', 'Pengelola USP')
        ->set('email', 'usp@desa.id')
        ->set('unit_usaha_id', $this->usp->id)
        ->set('password', 'rahasia123')
        ->set('password_confirmation', 'rahasia123')
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertSee('Pengelola USP');

    $akun = User::where('email', 'usp@desa.id')->first();
    expect($akun->role)->toBe('admin_unit')
        ->and($akun->desa_id)->toBe($this->desa->id)
        ->and($akun->unit_usaha_id)->toBe($this->usp->id)
        ->and(Hash::check('rahasia123', $akun->password))->toBeTrue();

    Livewire::test(AdminUnit::class)
        ->call('ubah', $akun->id)
        ->set('unit_usaha_id', $this->ro->id)
        ->call('simpan')
        ->assertHasNoErrors();
    expect($akun->fresh()->unit_usaha_id)->toBe($this->ro->id);

    Livewire::test(AdminUnit::class)->call('hapus', $akun->id);
    expect(User::find($akun->id))->toBeNull();
});

it('tidak bisa memilih unit desa lain atau mengelola admin unit desa lain', function () {
    $desaLain = Desa::factory()->create();
    $unitLain = UnitUsaha::simpanPinjamUntuk($desaLain->id);
    $akunLain = User::factory()->create(['role' => 'admin_unit', 'desa_id' => $desaLain->id, 'unit_usaha_id' => $unitLain->id]);
    $this->actingAs($this->admin);

    Livewire::test(AdminUnit::class)
        ->call('tambah')
        ->set('nama', 'X')->set('email', 'x@desa.id')->set('unit_usaha_id', $unitLain->id)
        ->set('password', 'rahasia123')->set('password_confirmation', 'rahasia123')
        ->call('simpan')
        ->assertHasErrors('unit_usaha_id');

    expect(fn () => Livewire::test(AdminUnit::class)->call('hapus', $akunLain->id))
        ->toThrow(Illuminate\Database\Eloquent\ModelNotFoundException::class);
    expect($this->admin->canManageUser($akunLain))->toBeFalse();
});

it('Admin Unit yang dibuat bisa login dan langsung terkunci pada unitnya', function () {
    $akun = User::factory()->create(['role' => 'admin_unit', 'desa_id' => $this->desa->id, 'unit_usaha_id' => $this->usp->id]);

    $this->actingAs($akun)->get(route('kas.index'))->assertOk();
    expect(session('sipkud.unit_aktif'))->toBe($this->usp->id);
});
