<?php

use App\Livewire\Kas\Create as KasCreate;
use App\Livewire\Pinjaman\Create as PinjamanCreate;
use App\Models\Akun;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\TransaksiKas;
use App\Models\UnitUsaha;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'USP']);
    $this->kas = Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    $this->piutang = Akun::create(['kode_akun' => '1-1100', 'nama_akun' => 'Piutang Pinjaman Anggota', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    $this->jasa = Akun::create(['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Jasa Pinjaman', 'tipe_akun' => 'pendapatan', 'status' => 'aktif']);
    $this->beban = Akun::create(['kode_akun' => '5-1100', 'nama_akun' => 'Beban Administrasi dan Umum', 'tipe_akun' => 'beban', 'status' => 'aktif']);
    $this->actingAs($this->admin);
});

it('akun lawan kas masuk tidak menawarkan beban, kas keluar tidak menawarkan pendapatan', function () {
    $lawan = fn ($c) => $c->viewData('akunLawanList')->flatten()->pluck('nama_akun')->all();

    $c = Livewire::test(KasCreate::class)->set('jenis_transaksi', 'masuk');
    expect($lawan($c))->toContain('Pendapatan Jasa Pinjaman')->not->toContain('Beban Administrasi dan Umum')->not->toContain('Kas');

    $c->set('jenis_transaksi', 'keluar');
    expect($lawan($c))->toContain('Beban Administrasi dan Umum')->not->toContain('Pendapatan Jasa Pinjaman');
});

it('mengosongkan akun lawan yang tidak cocok saat jenis transaksi diganti', function () {
    Livewire::test(KasCreate::class)
        ->set('jenis_transaksi', 'masuk')
        ->set('akun_lawan_id', $this->jasa->id)
        ->set('jenis_transaksi', 'keluar')
        ->assertSet('akun_lawan_id', null);
});

it('memberi arahan bila akun lawan adalah piutang pinjaman anggota', function () {
    Livewire::test(KasCreate::class)
        ->set('jenis_transaksi', 'keluar')
        ->set('akun_lawan_id', $this->piutang->id)
        ->assertSee('Cairkan Pinjaman')
        ->assertSee('Bayar Angsuran');
});

it('Kas Harian punya tombol bayar angsuran dan cairkan pinjaman', function () {
    $this->get(route('kas.index'))
        ->assertOk()
        ->assertSee('Bayar Angsuran')
        ->assertSee('Cairkan Pinjaman')
        ->assertSee(route('pinjaman.create', ['kembali' => 'kas']), false);
});

it('pinjaman yang dicairkan dari Kas Harian kembali ke Kas Harian dan tercatat sebagai kas keluar', function () {
    $anggota = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'SITI', 'nik' => '1405015001800001',
        'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);

    $komponen = Livewire::withQueryParams(['kembali' => 'kas'])->test(PinjamanCreate::class)
        ->assertSet('kembaliKeKas', true)
        ->set('anggota_id', $anggota->id)
        ->set('jumlah_pinjaman', '2000000')
        ->set('jangka_waktu_bulan', '10')
        ->set('jasa_persen', '1')
        ->call('save');

    $komponen->assertRedirect(route('kas.index'));
    expect(TransaksiKas::withoutGlobalScopes()->where('jenis_transaksi', 'keluar')->sum('jumlah'))->toEqual(2000000);
});
