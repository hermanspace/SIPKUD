<?php

use App\Livewire\Laporan\NeracaSaldo;
use App\Livewire\Periode\Index as PeriodeIndex;
use App\Models\Akun;
use App\Models\Desa;
use App\Models\TransaksiKas;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\AccountingService;
use App\Support\UnitAktif;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->usp = UnitUsaha::simpanPinjamUntuk($this->desa->id);
    $this->toko = UnitUsaha::factory()->create(['desa_id' => $this->desa->id, 'kode_unit' => 'TK', 'nama_unit' => 'Unit Toko', 'jenis_unit' => 'perdagangan']);
});

dataset('halaman unit', [
    'neraca saldo' => ['laporan.neraca-saldo'],
    'laba rugi' => ['laporan.laba-rugi'],
    'neraca' => ['laporan.neraca'],
    'arus kas' => ['laporan.arus-kas'],
    'perubahan ekuitas' => ['laporan.perubahan-ekuitas'],
    'periode' => ['periode.index'],
    'tutup tahun' => ['periode.tutup-tahun'],
]);

it('di dalam unit, field unit terkunci ke unit aktif', function (string $route) {
    $this->actingAs($this->admin)->withSession(['sipkud.unit_aktif' => $this->usp->id])
        ->get(route($route))
        ->assertOk()
        ->assertSee('Unit Simpan Pinjam')
        ->assertDontSee('Semua Unit');
})->with('halaman unit');

it('di konteks BUMDes, laporan tetap bisa memilih semua unit', function () {
    $this->actingAs($this->admin)->withSession(['sipkud.unit_aktif' => UnitAktif::BUMDES])
        ->get(route('laporan.neraca-saldo'))
        ->assertOk()
        ->assertSee('Semua Unit');
});

it('unit tidak bisa diganti lewat URL atau permintaan Livewire', function () {
    $this->actingAs($this->admin);
    session(['sipkud.unit_aktif' => $this->usp->id]);

    Livewire::withQueryParams(['unitUsahaId' => $this->toko->id])
        ->test(NeracaSaldo::class)
        ->assertSet('unitUsahaId', $this->usp->id)
        ->set('unitUsahaId', $this->toko->id)
        ->assertSet('unitUsahaId', $this->usp->id)
        ->set('unitUsahaId', null)
        ->assertSet('unitUsahaId', $this->usp->id);

    Livewire::test(PeriodeIndex::class)->assertSet('selectedUnitUsahaId', $this->usp->id);
});

it('migrasi mengisi unit simpan pinjam untuk data akuntansi lama tanpa unit', function () {
    $kas = Akun::factory()->create(['kode_akun' => '1-9001', 'nama_akun' => 'Kas Uji', 'tipe_akun' => 'aset']);
    $modal = Akun::factory()->create(['kode_akun' => '3-9001', 'nama_akun' => 'Modal Uji', 'tipe_akun' => 'ekuitas']);
    $acc = app(AccountingService::class);
    $jurnal = fn (?int $unit, float $n) => $acc->createJurnal([
        'desa_id' => $this->desa->id, 'unit_usaha_id' => $unit, 'tanggal_transaksi' => '2026-03-10',
        'jenis_jurnal' => 'memorial', 'keterangan' => 'uji', 'status' => 'posted',
        'details' => [
            ['akun_id' => $kas->id, 'posisi' => 'debit', 'jumlah' => $n],
            ['akun_id' => $modal->id, 'posisi' => 'kredit', 'jumlah' => $n],
        ],
    ]);

    $jurnal(null, 1000000);          // data lama tanpa unit
    $jurnal($this->usp->id, 250000); // data baru unit simpan pinjam (akun & periode sama)
    $trx = TransaksiKas::create([
        'desa_id' => $this->desa->id, 'tanggal_transaksi' => '2026-03-10', 'uraian' => 'lama',
        'jenis_transaksi' => 'masuk', 'akun_kas_id' => $kas->id, 'akun_lawan_id' => $modal->id, 'jumlah' => 5000,
    ]);

    $kasUsp = fn () => collect($acc->getNeracaSaldoFromLedger($this->desa->id, '2026-03', $this->usp->id))->firstWhere('akun_id', $kas->id);
    expect($kasUsp()['saldo_akhir_debit'])->toEqual(250000.0);

    (require database_path('migrations/2026_12_15_000001_isi_unit_data_akuntansi_lama.php'))->up();

    expect($kasUsp()['saldo_akhir_debit'])->toEqual(1250000.0)
        ->and($kasUsp()['mutasi_debit'])->toEqual(1250000.0)
        ->and(DB::table('jurnal')->where('desa_id', $this->desa->id)->whereNull('unit_usaha_id')->count())->toBe(0)
        ->and(DB::table('neraca_saldo')->where('desa_id', $this->desa->id)->whereNull('unit_usaha_id')->count())->toBe(0)
        ->and($trx->fresh()->unit_usaha_id)->toBe($this->usp->id);

    // Unit lain tidak tersentuh, dan menjalankan ulang aman
    (require database_path('migrations/2026_12_15_000001_isi_unit_data_akuntansi_lama.php'))->up();
    expect($kasUsp()['saldo_akhir_debit'])->toEqual(1250000.0);
});
