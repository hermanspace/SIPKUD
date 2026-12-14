<?php

use App\Http\Controllers\BuktiPencairanController;
use App\Livewire\Pinjaman\Create;
use App\Models\Anggota;
use App\Models\Bumdes;
use App\Models\Desa;
use App\Models\Pinjaman;
use App\Models\UnitUsaha;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create(['nama' => 'Kasir Desa']);
    $this->unit = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'USP', 'jenis_unit' => 'simpan_pinjam']);
    Bumdes::untukDesa($this->desa->id)->update(['nama' => 'BUMDes Maju', 'nama_direktur' => 'H. RAHMAT']);
    $this->anggota = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'ZAINAL ARIFIN', 'nik' => '1405010101800009',
        'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);
    $this->pinjaman = Pinjaman::create([
        'desa_id' => $this->desa->id, 'anggota_id' => $this->anggota->id, 'nomor_pinjaman' => 'PINJ-20261201-001',
        'tanggal_pinjaman' => '2026-12-01', 'jumlah_pinjaman' => 2000000, 'jangka_waktu_bulan' => 10,
        'jasa_persen' => 1.5, 'status_pinjaman' => 'aktif',
    ]);
});

it('isi bukti pencairan memuat data peminjam, jadwal, terbilang dan tiga tanda tangan', function () {
    $html = view('pdf.bukti-pencairan', BuktiPencairanController::data($this->pinjaman)
        + ['petugas' => 'Kasir Desa', 'salinan' => false, 'pertamaDicetak' => now()])->render();

    expect($html)->toContain('BUKTI PENCAIRAN PINJAMAN')
        ->toContain('ZAINAL ARIFIN')
        ->toContain('BP/'.$this->desa->id.'/202612/'.sprintf('%05d', $this->pinjaman->id))
        ->toContain('Rp 230.000')            // angsuran per bulan: 200.000 + 30.000
        ->toContain('Rp 2.300.000')          // total kewajiban
        ->toContain('Dua juta rupiah')
        ->toContain('01/10/2027')            // jatuh tempo ke-10
        ->toContain('H. RAHMAT')->toContain('Kasir Desa')->toContain('BUMDes Maju')
        ->not->toContain('SALINAN');
});

it('mencetak PDF bukti pencairan dan mencatat waktu cetak pertama', function () {
    $this->actingAs($this->admin)->get(route('pinjaman.bukti-pencairan', $this->pinjaman->id))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    expect($this->pinjaman->fresh()->bukti_dicetak_at)->not->toBeNull();
    $this->get(route('pinjaman.show', $this->pinjaman))->assertSee(route('pinjaman.bukti-pencairan', $this->pinjaman->id), false);
});

it('pinjaman hasil impor tidak punya bukti pencairan', function () {
    $this->pinjaman->forceFill(['sumber' => 'import_excel'])->saveQuietly();

    $this->actingAs($this->admin)->get(route('pinjaman.bukti-pencairan', $this->pinjaman->id))->assertNotFound();
    $this->get(route('pinjaman.show', $this->pinjaman))->assertDontSee('bukti-pencairan', false);
});

it('desa lain tidak bisa mencetak bukti pencairan', function () {
    $lain = Desa::factory()->create();
    $adminLain = User::factory()->adminDesa($lain->id, $lain->kecamatan_id)->create();

    $this->actingAs($adminLain)->get(route('pinjaman.bukti-pencairan', $this->pinjaman->id))->assertForbidden();
});

it('setelah simpan pinjaman muncul ajakan cetak bukti pencairan', function () {
    $this->actingAs($this->admin)->withSession(['sipkud.unit_aktif' => $this->unit->id]);

    $baruAnggota = Anggota::create([
        'desa_id' => $this->desa->id, 'nama' => 'RAHMAH', 'nik' => '1405010101800010',
        'tanggal_gabung' => '2024-01-01', 'status' => 'aktif',
    ]);

    Livewire::test(Create::class)
        ->set('anggota_id', $baruAnggota->id)
        ->set('tanggal_pinjaman', '2026-12-14')
        ->set('jumlah_pinjaman', '1000000')
        ->set('jangka_waktu_bulan', '10')
        ->set('jasa_persen', '1.5')
        ->call('save')
        ->assertHasNoErrors();

    $baru = Pinjaman::latest('id')->first();
    expect(session('cetak.url'))->toBe(route('pinjaman.bukti-pencairan', $baru->id));

    $this->get(route('pinjaman.index'))->assertSee('Cetak Bukti Pencairan');
});
