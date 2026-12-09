<?php

use App\Livewire\Kas\Create as KasCreate;
use App\Livewire\PilihUnit;
use App\Models\Akun;
use App\Models\Desa;
use App\Models\TransaksiKas;
use App\Models\UnitUsaha;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->usp = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'USP', 'jenis_unit' => 'simpan_pinjam']);
    $this->ro = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'RO', 'jenis_unit' => 'jasa']);
    $this->adminUnit = User::factory()->create([
        'role' => 'admin_unit', 'desa_id' => $this->desa->id,
        'kecamatan_id' => $this->desa->kecamatan_id, 'unit_usaha_id' => $this->usp->id,
    ]);
    $this->kas = Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    $this->jasa = Akun::create(['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Jasa Pinjaman', 'tipe_akun' => 'pendapatan', 'status' => 'aktif']);
});

it('admin unit hanya melihat unitnya di layar pilih unit dan tanpa kartu BUMDes', function () {
    $this->actingAs($this->adminUnit)->get(route('pilih-unit'))
        ->assertOk()
        ->assertSee($this->usp->nama_unit)
        ->assertDontSee($this->ro->nama_unit)
        ->assertDontSee('BUMDes (semua unit)');

    Livewire::actingAs($this->adminUnit)->test(PilihUnit::class)->call('masukBumdes')->assertDispatched('error');
});

it('admin unit bisa menginput transaksi unitnya, tapi tidak mengelola BUMDes', function () {
    $this->actingAs($this->adminUnit);

    $this->get(route('kas.index'))->assertOk();
    $this->get(route('anggota.create'))->assertOk();
    $this->get(route('periode.alokasi-shu'))->assertForbidden();
    $this->get(route('unit-usaha.create'))->assertForbidden();
    $this->get(route('pengguna.index'))->assertForbidden();
});

it('transaksi kas dari konteks unit otomatis milik unit aktif', function () {
    $this->actingAs($this->adminUnit)->withSession(['sipkud.unit_aktif' => $this->usp->id]);
    $this->get(route('kas.index'))->assertOk();

    Livewire::test(KasCreate::class)
        ->assertSet('unit_usaha_id', $this->usp->id)
        ->set('unit_usaha_id', $this->ro->id)   // dicoba diubah, tetap dikunci
        ->set('jenis_transaksi', 'masuk')
        ->set('akun_kas_id', $this->kas->id)
        ->set('akun_lawan_id', $this->jasa->id)
        ->set('jumlah', '50000')
        ->set('uraian', 'Jasa')
        ->call('save');

    expect(TransaksiKas::withoutGlobalScopes()->value('unit_usaha_id'))->toBe($this->usp->id);
});

it('Kas Harian hanya menampilkan kas unit aktif; data lama tanpa unit ikut unit simpan pinjam', function () {
    $buat = fn ($unit, $uraian) => TransaksiKas::create([
        'desa_id' => $this->desa->id, 'unit_usaha_id' => $unit, 'tanggal_transaksi' => now()->toDateString(),
        'uraian' => $uraian, 'jenis_transaksi' => 'masuk', 'akun_kas_id' => $this->kas->id,
        'akun_lawan_id' => $this->jasa->id, 'jumlah' => 1000,
    ]);
    $buat($this->usp->id, 'Kas USP');
    $buat(null, 'Kas lama tanpa unit');
    $buat($this->ro->id, 'Kas unit RO');

    $this->actingAs($this->adminUnit)->withSession(['sipkud.unit_aktif' => $this->usp->id])
        ->get(route('kas.index'))
        ->assertSee('Kas USP')
        ->assertSee('Kas lama tanpa unit')
        ->assertDontSee('Kas unit RO');
});

it('laporan admin unit tetap terbatas pada desanya', function () {
    $desaLain = Desa::factory()->create(['nama_desa' => 'Desa Tetangga']);
    $this->actingAs($this->adminUnit);

    expect($this->adminUnit->getAccessibleDesas()->pluck('id')->all())->toBe([$this->desa->id])
        ->and($this->adminUnit->canAccessDesa($desaLain->id))->toBeFalse();

    $this->get(route('laporan.akhir-usp'))->assertOk()->assertDontSee('Desa Tetangga');
});
