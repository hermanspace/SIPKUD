<?php

use App\Livewire\PilihUnit;
use App\Models\Anggota;
use App\Models\Bumdes;
use App\Models\Desa;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Support\UnitAktif;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create(['nama_desa' => 'Kelapapati']);
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->usp = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'USP', 'nama_unit' => 'Unit Simpan Pinjam']);
    $this->ketapang = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'KTP', 'nama_unit' => 'Unit Ketapang', 'jenis_unit' => 'produksi']);
});

it('menandai unit USP yang sudah ada sebagai simpan pinjam dan membuat BUMDes', function () {
    $unit = UnitUsaha::simpanPinjamUntuk($this->desa->id);

    expect($unit->id)->toBe($this->usp->id)
        ->and($unit->fresh()->jenis_unit)->toBe('simpan_pinjam')
        ->and(Bumdes::where('desa_id', $this->desa->id)->count())->toBe(1)
        ->and($unit->fresh()->bumdes_id)->toBe(Bumdes::where('desa_id', $this->desa->id)->value('id'));

    // Desa tanpa unit simpan pinjam: dibuatkan.
    $desaBaru = Desa::factory()->create();
    $baru = UnitUsaha::simpanPinjamUntuk($desaBaru->id);
    expect($baru->nama_unit)->toBe('Unit Simpan Pinjam')->and($baru->isSimpanPinjam())->toBeTrue();
});

it('setelah login Admin Desa diarahkan ke layar pilih unit', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect(route('pilih-unit'));

    $this->actingAs($this->admin)->get(route('pilih-unit'))
        ->assertOk()
        ->assertSee('Pilih unit yang akan dikerjakan')
        ->assertSee('Unit Simpan Pinjam')
        ->assertSee('Unit Ketapang')
        ->assertSee('Segera hadir')
        ->assertSee('BUMDes (semua unit)');
});

it('unit simpan pinjam bisa dimasuki, unit lain belum', function () {
    $this->actingAs($this->admin);

    Livewire::test(PilihUnit::class)->call('masuk', $this->ketapang->id)->assertDispatched('error');
    expect(session('sipkud.unit_aktif'))->toBeNull();

    UnitUsaha::simpanPinjamUntuk($this->desa->id);
    Livewire::test(PilihUnit::class)->call('masuk', $this->usp->id)->assertRedirect(route('dashboard'));
    expect(session('sipkud.unit_aktif'))->toBe($this->usp->id);

    $this->get(route('dashboard'))->assertOk()->assertSee('Unit Simpan Pinjam');
});

it('konteks BUMDes hanya untuk Admin Desa dan menolak halaman khusus simpan pinjam', function () {
    $this->actingAs($this->admin);
    Livewire::test(PilihUnit::class)->call('masukBumdes')->assertRedirect(route('dashboard'));
    expect(session('sipkud.unit_aktif'))->toBe(UnitAktif::BUMDES);

    $this->get(route('dashboard'))->assertOk()->assertSee('Laporan Gabungan');
    $this->get(route('anggota.index'))->assertRedirect(route('pilih-unit'));
    $this->get(route('laporan.neraca'))->assertOk();
});

it('tautan langsung tanpa memilih unit otomatis masuk ke unit simpan pinjam', function () {
    $this->actingAs($this->admin)->get(route('kas.index'))->assertOk();
    expect(session('sipkud.unit_aktif'))->toBe(UnitUsaha::simpanPinjamUntuk($this->desa->id)->id);
});

it('pinjaman baru otomatis milik unit simpan pinjam', function () {
    $this->actingAs($this->admin);
    $anggota = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'SITI', 'nik' => '1405015001800001',
        'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);
    $pinjaman = Pinjaman::create([
        'desa_id' => $this->desa->id, 'anggota_id' => $anggota->id, 'nomor_pinjaman' => 'PJM/1',
        'tanggal_pinjaman' => '2024-02-01', 'jumlah_pinjaman' => 1000000, 'jangka_waktu_bulan' => 10,
        'jasa_persen' => 1, 'status_pinjaman' => 'aktif',
    ]);

    expect($pinjaman->unit_usaha_id)->toBe($this->usp->id);
});

it('pengguna kabupaten dan kecamatan tidak melewati layar pilih unit', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get(route('dashboard'))->assertOk();
    $this->actingAs(User::factory()->adminKecamatan($this->desa->kecamatan_id)->create())->get(route('dashboard'))->assertOk();
    $this->actingAs(User::factory()->superAdmin()->create())->get(route('pilih-unit'))->assertRedirect(route('dashboard'));
});

it('admin desa menentukan jenis unit; hanya boleh satu unit simpan pinjam', function () {
    UnitUsaha::simpanPinjamUntuk($this->desa->id);
    $ro = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'RO', 'nama_unit' => 'Air RO']);
    $this->actingAs($this->admin)->withSession(['sipkud.unit_aktif' => UnitAktif::BUMDES]);

    Livewire::test(App\Livewire\MasterData\UnitUsaha\Edit::class, ['id' => $ro->id])
        ->set('jenis_unit', 'simpan_pinjam')
        ->call('update')
        ->assertHasErrors('jenis_unit');

    Livewire::test(App\Livewire\MasterData\UnitUsaha\Edit::class, ['id' => $ro->id])
        ->set('jenis_unit', 'jasa')
        ->call('update')
        ->assertHasNoErrors();
    expect($ro->fresh()->jenis_unit)->toBe('jasa');

    Livewire::test(App\Livewire\MasterData\UnitUsaha\Create::class)
        ->set('kode_unit', 'LPG')->set('nama_unit', 'Unit LPG')->set('jenis_unit', 'perdagangan')
        ->call('save')
        ->assertHasNoErrors();
    expect(UnitUsaha::where('kode_unit', 'LPG')->value('jenis_unit'))->toBe('perdagangan');
});

it('kartu BUMDes tampil paling depan sebagai induk', function () {
    $this->actingAs($this->admin)->get(route('pilih-unit'))
        ->assertSeeInOrder(['BUMDes (semua unit)', 'Unit Simpan Pinjam', 'Unit Ketapang']);
});
