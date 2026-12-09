<?php

use App\Livewire\Memorial\Create;
use App\Livewire\Memorial\Index;
use App\Models\Akun;
use App\Models\Desa;
use App\Models\Jurnal;
use App\Models\NeracaSaldo;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\AccountingService;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->unit = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'jenis_unit' => 'simpan_pinjam']);
    $this->piutang = Akun::factory()->create(['kode_akun' => '1-12-001', 'nama_akun' => 'Piutang', 'tipe_akun' => 'aset']);
    $this->modal = Akun::factory()->create(['kode_akun' => '3-10-001', 'nama_akun' => 'Modal', 'tipe_akun' => 'ekuitas']);
    $this->actingAs($this->admin);
});

function buatMemorial($ctx, string $keterangan, float $jumlah = 250000, string $jenis = 'memorial'): Jurnal
{
    return app(AccountingService::class)->createJurnal([
        'desa_id' => $ctx->desa->id,
        'unit_usaha_id' => $ctx->unit->id,
        'tanggal_transaksi' => now()->format('Y-m-d'),
        'jenis_jurnal' => $jenis,
        'keterangan' => $keterangan,
        'status' => 'posted',
        'details' => [
            ['akun_id' => $ctx->piutang->id, 'posisi' => 'debit', 'jumlah' => $jumlah],
            ['akun_id' => $ctx->modal->id, 'posisi' => 'kredit', 'jumlah' => $jumlah],
        ],
    ]);
}

it('jurnal memorial yang disimpan tampil di daftar Buku Memorial', function () {
    Livewire::test(Create::class)
        ->set('keterangan', 'Koreksi saldo piutang')
        ->set('unit_usaha_id', $this->unit->id)
        ->set('details', [
            ['akun_id' => $this->piutang->id, 'posisi' => 'debit', 'jumlah' => '150000', 'keterangan' => ''],
            ['akun_id' => $this->modal->id, 'posisi' => 'kredit', 'jumlah' => '150000', 'keterangan' => ''],
        ])
        ->call('save')
        ->assertNotDispatched('error');

    $this->get(route('memorial.index'))
        ->assertOk()
        ->assertSee('Koreksi saldo piutang')
        ->assertSee('Rp 150.000');
});

it('daftar memorial bisa dicari berdasarkan keterangan dan tidak memuat jurnal kas', function () {
    buatMemorial($this, 'Saldo awal impor historis');
    buatMemorial($this, 'Penyesuaian akhir bulan');
    buatMemorial($this, 'Transaksi kas biasa', jenis: 'kas_harian');

    Livewire::test(Index::class)
        ->assertSee('Saldo awal impor historis')
        ->assertSee('Penyesuaian akhir bulan')
        ->assertDontSee('Transaksi kas biasa')
        ->set('search', 'impor')
        ->assertSee('Saldo awal impor historis')
        ->assertDontSee('Penyesuaian akhir bulan');
});

it('void jurnal memorial mengeluarkan mutasinya dari neraca saldo', function () {
    $jurnal = buatMemorial($this, 'Akan dibatalkan', 400000);

    $saldo = fn () => (float) NeracaSaldo::withoutGlobalScopes()
        ->where('desa_id', $this->desa->id)->where('akun_id', $this->piutang->id)->sum('mutasi_debit');

    expect($saldo())->toBe(400000.0);

    Livewire::test(Index::class)->call('void', $jurnal->id)->assertDispatched('success');

    expect($jurnal->fresh()->status)->toBe('void')
        ->and($saldo())->toBe(0.0);
});

it('jurnal penutup tidak dapat di-void dari Buku Memorial', function () {
    $jurnal = buatMemorial($this, 'Penutup tahun', jenis: 'penutup');

    Livewire::test(Index::class)->call('void', $jurnal->id)->assertDispatched('error');

    expect($jurnal->fresh()->status)->toBe('posted');
});

it('draft memorial yang sudah dihapus tidak menghalangi tutup tahun', function () {
    $tahun = (int) now()->subYear()->format('Y');
    Akun::factory()->tipe('ekuitas')->create(['nama_akun' => 'SHU Tahun Berjalan']);
    Akun::factory()->tipe('ekuitas')->create(['nama_akun' => 'SHU Tahun Lalu']);
    $draft = app(AccountingService::class)->createJurnal([
        'desa_id' => $this->desa->id,
        'unit_usaha_id' => $this->unit->id,
        'tanggal_transaksi' => "{$tahun}-06-01",
        'jenis_jurnal' => 'memorial',
        'keterangan' => 'Draft dibatalkan',
        'status' => 'draft',
        'details' => [
            ['akun_id' => $this->piutang->id, 'posisi' => 'debit', 'jumlah' => 1000],
            ['akun_id' => $this->modal->id, 'posisi' => 'kredit', 'jumlah' => 1000],
        ],
    ]);

    Livewire::test(Index::class)->call('delete', $draft->id)->assertDispatched('success');

    // Tanpa pendapatan/beban, tutup tahun tetap ditolak - tapi bukan karena draft.
    try {
        app(AccountingService::class)->closeYear($this->desa->id, $tahun);
    } catch (Illuminate\Validation\ValidationException $e) {
        expect(collect($e->errors())->flatten()->implode(' '))->not->toContain('draft');
    }
});
