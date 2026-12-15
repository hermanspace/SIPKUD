<?php

use App\Livewire\MasterData\ImportHistoris\Index as ImportHistorisIndex;
use App\Models\Akun;
use App\Models\Desa;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\TransaksiKas;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\ImportHistorisService;
use App\Support\CoaStandar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

beforeEach(function () {
    Carbon::setTestNow('2026-12-15');

    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->unit = UnitUsaha::simpanPinjamUntuk($this->desa->id);
});

/**
 * Fixture LAPKEU 2026 sintetis: sheet "LPP USP" + LKN I berisi bagian USP
 * (seimbang kecuali pembulatan Rp 0,30) dan bagian SP yang harus dilewati.
 */
function fixtureLapkeu2026(): string
{
    $ss = IOFactory::createReader('Xls')->load(base_path('tests/Fixtures/lapkeu-uek-sample.xls'));
    $ss->getSheetByName('LPP-UEK ')->setTitle('LPP USP');

    $lkn = $ss->getSheetByName('LKN I');
    $lkn->removeRow(1, 100);
    $lkn->fromArray([
        ['NERACA PERCOBAAN'],
        [],
        [],
        ['UNIT SIMPAN PINJAM (USP)', null, 'SALDO AWAL (Rp)', null, 'MUTASI (Rp)', null, 'SALDO AKHIR (Rp)'],
        [null, null, 'D', 'K', 'D', 'K', 'D', 'K'],
        ['1', 'AKTIVA', null, 'x', null, null, null, 'x'],
        ['11', 'Kas', null, 'x', null, null, 500000.5, 'x'],
        ['12', 'Bank ', null, 'x', null, null, 1000000, 'x'],
        ['13', 'Pinjaman Anggota/Piutang ', null, 'x', null, null, 3200000, 'x'],
        ['14', 'Cad. Penghapusan Piutang', null, 'x', null, null, 0, 'x'],
        ['18', 'Ak. Penyusutan', null, 'x', null, null, -200000, 'x'],
        ['2', 'HUTANG'],
        ['24', 'Titipan', 'x', null, null, null, 'x', 300000],
        ['3', 'MODAL'],
        ['31', 'Modal Usp', null, null, null, null, null, 4000000],
        ['4', 'PENDAPATAN'],
        ['41', 'Jasa Pinjaman ', 'x', null, null, null, 'x', 700000.1],
        ['5', 'BIAYA'],
        ['51', 'Insentif Pengelola', null, 'x', null, null, 499999.9, 'x'],
        ['JUMLAH NERACA USP', null, null, null, null, null, 5200000.4, 5200000.1],
        [],
        ['SIMPAN PINJAM (SP)'],
        ['11', 'Kas', null, 'x', null, null, 750000, 'x'],
    ], null, 'A1', true);

    $path = tempnam(sys_get_temp_dir(), 'lapkeu26').'.xls';
    (new Xls($ss))->save($path);

    return $path;
}

it('membaca bagian USP Neraca Percobaan dan tanggal akhir periode', function () {
    $parsed = app(ImportHistorisService::class)->parse(fixtureLapkeu2026());

    expect($parsed['tanggal_saldo'])->toBe('2018-04-30')
        ->and(collect($parsed['lkn'])->pluck('kode')->all())->toBe(['11', '12', '13', '18', '24', '31', '41', '51'])
        ->and(collect($parsed['lkn'])->firstWhere('kode', '18'))->toMatchArray(['tipe' => 'aset', 'debit' => 0.0, 'kredit' => 200000.0])
        ->and(collect($parsed['lkn'])->firstWhere('kode', '41'))->toMatchArray(['tipe' => 'pendapatan', 'kredit' => 700000.1]);
});

it('mencocokkan nama akun LKN 2026 ke bagan akun standar', function () {
    CoaStandar::lengkapi();
    $akun = Akun::aktif()->get(['id', 'nama_akun', 'tipe_akun']);
    $nama = fn (string $lkn, string $tipe) => $akun->firstWhere('id', CoaStandar::cariAkunId($lkn, $tipe, $akun))?->nama_akun;

    expect($nama('Pinjaman Anggota/Piutang ', 'aset'))->toBe('Piutang Pinjaman Anggota')
        ->and($nama('Amortisasi', 'aset'))->toBe('Akumulasi Amortisasi Sewa Dibayar Dimuka')
        ->and($nama('UTANG PAJAK PPH 21', 'kewajiban'))->toBe('Utang Pajak PPh 21')
        ->and($nama('Modal Dari Laba / bunga Bank', 'ekuitas'))->toBe('Cadangan Modal dari Laba')
        ->and($nama('Akum.  laba sd bln berjalan UED', 'ekuitas'))->toBe('SHU Tahun Berjalan')
        ->and($nama('Insentif Pengelola', 'beban'))->toBe('Beban Insentif Pelaku')
        ->and($nama('Cadangan Penghapusan Piutang', 'beban'))->toBe('Beban Penyisihan Kerugian Piutang')
        ->and($nama('Cad. Penghapusan Piutang', 'aset'))->toBe('Cadangan Kerugian Piutang')
        ->and($nama('Akun Tak Dikenal', 'aset'))->toBeNull();
});

it('alur Livewire: saldo awal semua akun dibukukan sesuai LKN I, kas lewat Buku Kas', function () {
    $file = fixtureLapkeu2026();

    $lw = Livewire::actingAs($this->admin)
        ->test(ImportHistorisIndex::class)
        ->set('uploadFile', UploadedFile::fake()->createWithContent('LAPKEU APRIL 2018.xls', file_get_contents($file)))
        ->assertSet('step', 2)
        ->assertSet('pakaiLkn', true)
        ->assertSet('tanggal_saldo', '2018-04-30')
        ->assertSee('Akun SIPKUD')
        ->assertSee('Seimbang');

    $lw->call('jalankan')->assertSet('pesanError', '')->assertSet('step', 3)->assertSee('Neraca Percobaan');

    $saldo = fn (string $namaAkun) => (float) JurnalDetail::query()
        ->whereHas('jurnal', fn ($q) => $q->withoutGlobalScopes()->where('desa_id', $this->desa->id)->where('status', 'posted'))
        ->whereHas('akun', fn ($q) => $q->where('nama_akun', $namaAkun))
        ->get()->sum(fn ($d) => $d->posisi === 'debit' ? $d->jumlah : -$d->jumlah);

    expect($saldo('Kas'))->toEqual(500000.5)
        ->and($saldo('Bank'))->toEqual(1000000.0)
        ->and($saldo('Piutang Pinjaman Anggota'))->toEqual(3200000.0)
        ->and($saldo('Akumulasi Penyusutan Inventaris'))->toEqual(-200000.0)
        ->and($saldo('Titipan'))->toEqual(-300000.0)
        ->and($saldo('Modal Penyertaan Desa'))->toEqual(-4000000.3)   // + pembulatan Rp 0,30
        ->and($saldo('Pendapatan Jasa Pinjaman'))->toEqual(-700000.1)
        ->and($saldo('Beban Insentif Pelaku'))->toEqual(499999.9);

    $kas = TransaksiKas::withoutGlobalScopes()->where('desa_id', $this->desa->id)->where('jenis_transaksi', 'saldo_awal')->sole();
    expect((float) $kas->jumlah)->toEqual(500000.5)
        ->and($kas->tanggal_transaksi->toDateString())->toBe('2018-04-30')
        ->and($kas->unit_usaha_id)->toBe($this->unit->id);

    // Jurnal piutang-modal lama tidak dibuat (piutang sudah termasuk di LKN I)
    expect(Jurnal::withoutGlobalScopes()->where('desa_id', $this->desa->id)->where('keterangan', 'like', 'Saldo awal piutang%')->exists())->toBeFalse();

    // Unggah ulang: saldo awal tidak dibukukan dua kali
    Livewire::actingAs($this->admin)
        ->test(ImportHistorisIndex::class)
        ->set('uploadFile', UploadedFile::fake()->createWithContent('LAPKEU APRIL 2018.xls', file_get_contents($file)))
        ->assertSet('lknSudahAda', true)
        ->assertSet('pakaiLkn', false)
        ->assertSee('sudah pernah dibukukan');
});

it('menolak bila ada baris LKN I yang belum dipilih akunnya', function () {
    Livewire::actingAs($this->admin)
        ->test(ImportHistorisIndex::class)
        ->set('uploadFile', UploadedFile::fake()->createWithContent('lapkeu.xls', file_get_contents(fixtureLapkeu2026())))
        ->set('petaAkun.24', '')
        ->call('jalankan')
        ->assertSet('step', 2)
        ->assertSet('pesanError', 'Pilih akun SIPKUD untuk semua baris Neraca Percobaan: 24 Titipan.');

    expect(Jurnal::withoutGlobalScopes()->where('desa_id', $this->desa->id)->count())->toBe(0);
});

it('file tanpa neraca lengkap tetap memakai jurnal piutang-modal', function () {
    Livewire::actingAs($this->admin)
        ->test(ImportHistorisIndex::class)
        ->set('uploadFile', UploadedFile::fake()->createWithContent('lapkeu.xls', file_get_contents(base_path('tests/Fixtures/lapkeu-uek-sample.xls'))))
        ->assertSet('pakaiLkn', false);
});
