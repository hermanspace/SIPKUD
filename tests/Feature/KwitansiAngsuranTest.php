<?php

use App\Models\Anggota;
use App\Models\AngsuranPinjaman;
use App\Models\Desa;
use App\Models\Pinjaman;
use App\Models\User;
use App\Support\Terbilang;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $anggota = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'HASAN BASRI', 'nik' => '1111222233334444',
        'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);
    $this->pinjaman = Pinjaman::create([
        'desa_id' => $this->desa->id, 'anggota_id' => $anggota->id, 'nomor_pinjaman' => 'PJM/2024/001',
        'tanggal_pinjaman' => '2024-02-01', 'jumlah_pinjaman' => 1200000, 'jangka_waktu_bulan' => 12,
        'jasa_persen' => 1, 'status_pinjaman' => 'aktif',
    ]);
    $this->angsuran = AngsuranPinjaman::create([
        'pinjaman_id' => $this->pinjaman->id, 'tanggal_bayar' => '2024-03-01', 'angsuran_ke' => 1,
        'pokok_dibayar' => 100000, 'jasa_dibayar' => 12000, 'denda_dibayar' => 0, 'total_dibayar' => 112000,
    ]);
});

it('mengubah angka menjadi terbilang rupiah', function () {
    expect(Terbilang::rupiah(112000))->toBe('Seratus dua belas ribu rupiah')
        ->and(Terbilang::rupiah(1010000))->toBe('Satu juta sepuluh ribu rupiah')
        ->and(Terbilang::rupiah(2500750))->toBe('Dua juta lima ratus ribu tujuh ratus lima puluh rupiah')
        ->and(Terbilang::rupiah(11))->toBe('Sebelas rupiah');
});

it('mencetak kwitansi angsuran sebagai PDF', function () {
    $this->actingAs($this->admin)
        ->get(route('angsuran.kwitansi', $this->angsuran->id))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $html = view('pdf.kwitansi-angsuran', App\Http\Controllers\KwitansiAngsuranController::data($this->angsuran)
        + ['petugas' => 'Kasir', 'salinan' => false, 'pertamaDicetak' => now()])->render();
    expect($html)->toContain('HASAN BASRI')->toContain('Angsuran ke-1')->toContain('Rp 112.000')->toContain('Rp 1.100.000')
        ->toContain('Lancar')->toContain('sisa 11 kali angsuran')->toContain('01 April 2024')
        ->toContain('Penyetor')->toContain('Ketua/Direktur BUMDes')->not->toContain('SALINAN');
});

it('admin desa lain tidak bisa mencetak kwitansi', function () {
    $desaLain = Desa::factory()->create();
    $lain = User::factory()->adminDesa($desaLain->id, $desaLain->kecamatan_id)->create();

    $this->actingAs($lain)->get(route('angsuran.kwitansi', $this->angsuran->id))->assertForbidden();
});

it('tombol kwitansi tampil di detail pinjaman dan daftar angsuran', function () {
    $this->actingAs($this->admin);
    $url = route('angsuran.kwitansi', $this->angsuran->id);

    $this->get(route('pinjaman.show', $this->pinjaman))->assertSee($url, false);
    $this->get(route('angsuran.index'))->assertSee($url, false);
});

it('kwitansi pelunasan memuat cap LUNAS dan cetak ulang ditandai SALINAN', function () {
    $lunas = AngsuranPinjaman::create([
        'pinjaman_id' => $this->pinjaman->id, 'tanggal_bayar' => '2024-04-01', 'angsuran_ke' => 2,
        'pokok_dibayar' => 1100000, 'jasa_dibayar' => 12000, 'denda_dibayar' => 0, 'total_dibayar' => 1112000,
    ]);
    $html = view('pdf.kwitansi-angsuran', App\Http\Controllers\KwitansiAngsuranController::data($lunas)
        + ['petugas' => 'Kasir', 'salinan' => false, 'pertamaDicetak' => now()])->render();
    expect($html)->toContain('class="cap">LUNAS')->toContain('PINJAMAN LUNAS');

    // Cetak pertama: asli, waktu cetak dicatat
    $this->actingAs($this->admin)->get(route('angsuran.kwitansi', $lunas->id))->assertOk();
    expect($lunas->fresh()->kwitansi_dicetak_at)->not->toBeNull();

    // Dalam masa tenggang masih asli; setelahnya SALINAN
    $a = App\Support\PenandaCetak::catat('angsuran_pinjaman', 'kwitansi_dicetak_at', $lunas->id, now()->subMinutes(5));
    $b = App\Support\PenandaCetak::catat('angsuran_pinjaman', 'kwitansi_dicetak_at', $lunas->id, now()->subHour());
    expect($a['salinan'])->toBeFalse()->and($b['salinan'])->toBeTrue();
});

it('menunggak tampil di kwitansi bila pembayaran terlambat', function () {
    $telat = AngsuranPinjaman::create([
        'pinjaman_id' => $this->pinjaman->id, 'tanggal_bayar' => '2024-07-15', 'angsuran_ke' => 2,
        'pokok_dibayar' => 100000, 'jasa_dibayar' => 12000, 'denda_dibayar' => 0, 'total_dibayar' => 112000,
    ]);
    $d = App\Http\Controllers\KwitansiAngsuranController::data($telat);
    expect($d['tunggakan'])->toBe(3)->and($d['sisaKali'])->toBe(10)->and($d['lunas'])->toBeFalse();
});

it('setelah simpan angsuran muncul ajakan cetak kwitansi', function () {
    Livewire\Livewire::actingAs($this->admin)
        ->withQueryParams(['pinjaman' => $this->pinjaman->id])
        ->test(App\Livewire\Angsuran\Create::class)
        ->set('tanggal_bayar', '2024-04-01')
        ->set('pokok_dibayar', '100000')
        ->set('jasa_dibayar', '12000')
        ->set('denda_dibayar', '0')
        ->call('save')
        ->assertHasNoErrors();

    $baru = AngsuranPinjaman::latest('id')->first();
    expect(session('cetak.url'))->toBe(route('angsuran.kwitansi', $baru->id))
        ->and(session('cetak.judul'))->toContain('Angsuran ke-2')->toContain('HASAN BASRI');
});
