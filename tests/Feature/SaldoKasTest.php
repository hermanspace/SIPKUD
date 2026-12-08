<?php

use App\Livewire\Laporan\BukuKas;
use App\Models\Akun;
use App\Models\Desa;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\SaldoKasService;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->kas = Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    $this->lawan = Akun::create(['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Jasa Pinjaman', 'tipe_akun' => 'pendapatan', 'status' => 'aktif']);

    $kas = fn (string $tgl, string $jenis, float $jumlah, string $uraian) => TransaksiKas::create([
        'desa_id' => $this->desa->id, 'tanggal_transaksi' => $tgl, 'uraian' => $uraian, 'jenis_transaksi' => $jenis,
        'akun_kas_id' => $this->kas->id, 'akun_lawan_id' => $this->lawan->id, 'jumlah' => $jumlah,
    ]);
    $kas('2026-01-05', 'saldo_awal', 3000000, 'Saldo awal kas dari sistem manual');
    $kas('2026-01-10', 'masuk', 500000, 'Jasa Januari');
    $kas('2026-01-20', 'keluar', 200000, 'ATK Januari');
    $kas('2026-02-03', 'masuk', 1000000, 'Jasa Februari');

    $this->service = app(SaldoKasService::class);
});

it('saldo awal bulan berikutnya = saldo akhir bulan sebelumnya', function () {
    $jan = $this->service->ringkasan([$this->desa->id], Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31'));
    $feb = $this->service->ringkasan([$this->desa->id], Carbon::parse('2026-02-01'), Carbon::parse('2026-02-28'));

    expect($jan)->toBe(['saldo_awal' => 3000000.0, 'masuk' => 500000.0, 'keluar' => 200000.0, 'saldo_akhir' => 3300000.0])
        ->and($feb['saldo_awal'])->toBe($jan['saldo_akhir'])
        ->and($feb['saldo_akhir'])->toBe(4300000.0);

    // Sebelum mulai memakai sistem, saldo awal manual belum berlaku.
    expect($this->service->saldoAwal([$this->desa->id], Carbon::parse('2025-12-01'), Carbon::parse('2025-12-31')))->toBe(0.0);
});

it('Buku Kas bulan saldo awal tidak mengurangi saldo dengan baris saldo awal', function () {
    $this->actingAs($this->admin);

    $c = Livewire::test(BukuKas::class)->set('tahun', 2026)->set('bulan', 1);
    $transaksi = $c->viewData('transaksi');

    expect($c->viewData('saldoAwal'))->toEqual(3000000)
        ->and($transaksi->pluck('uraian')->all())->toBe(['Jasa Januari', 'ATK Januari'])
        ->and((float) $transaksi->last()->saldo_berjalan)->toBe(3300000.0);
});

it('Kas Harian menampilkan ringkasan saldo periode', function () {
    $this->actingAs($this->admin);

    $this->get(route('kas.index', ['tanggal_dari' => '2026-02-01', 'tanggal_sampai' => '2026-02-28']));
    Livewire::test(App\Livewire\Kas\Index::class)
        ->set('tanggal_dari', '2026-02-01')
        ->set('tanggal_sampai', '2026-02-28')
        ->assertSee('Saldo awal periode')
        ->assertSee('Rp 3.300.000')
        ->assertSee('Rp 4.300.000');
});

it('PDF Buku Kas memuat ringkasan saldo dan blok tanda tangan', function () {
    $this->actingAs($this->admin);

    $c = Livewire::test(BukuKas::class)->set('tahun', 2026)->set('bulan', 1);
    $html = view('pdf.buku-kas', [
        'transaksi' => $c->viewData('transaksi'),
        'saldoAwal' => $c->viewData('saldoAwal'),
        'ringkasan' => app(SaldoKasService::class)->ringkasan([$this->desa->id], Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31')),
        'desa' => $this->desa,
        'periode' => 'Januari 2026',
        'kecamatanNama' => null,
        'desaNama' => $this->desa->nama_desa,
    ])->render();

    expect($html)->toContain('Saldo akhir')->toContain('Rp 3.300.000')->toContain('Mengetahui')->toContain('Bendahara');

    $c->call('exportPdf')->assertFileDownloaded();
});
