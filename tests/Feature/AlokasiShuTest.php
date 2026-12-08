<?php

use App\Livewire\Periode\AlokasiShu as AlokasiShuPage;
use App\Models\AlokasiShu;
use App\Models\Desa;
use App\Models\User;
use App\Services\AlokasiShuService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->service = app(AlokasiShuService::class);
});

it('memakai template standar bila desa belum mengatur alokasi', function () {
    $data = $this->service->untuk($this->desa->id, 2025);

    expect($data['sumber'])->toBe(AlokasiShuService::SUMBER_STANDAR)
        ->and($data['items'])->toBe($this->service->standar());
});

it('menyimpan alokasi per desa dan per tahun', function () {
    $this->service->simpan($this->desa->id, 2025, [
        ['nama' => 'Jasa Anggota', 'persen' => 50],
        ['nama' => 'Pengurus', 'persen' => 30],
        ['nama' => 'PADes', 'persen' => 20],
    ]);

    $data = $this->service->untuk($this->desa->id, 2025);

    expect($data['sumber'])->toBe(AlokasiShuService::SUMBER_TAHUN_INI)
        ->and($data['items'])->toBe([
            ['nama' => 'Jasa Anggota', 'persen' => 50.0],
            ['nama' => 'Pengurus', 'persen' => 30.0],
            ['nama' => 'PADes', 'persen' => 20.0],
        ]);

    // Desa lain tetap memakai template standar.
    $desaLain = Desa::factory()->create();
    expect($this->service->untuk($desaLain->id, 2025)['sumber'])->toBe(AlokasiShuService::SUMBER_STANDAR);
});

it('tahun tanpa alokasi memakai alokasi tahun terakhir sebelumnya, tahun lama tidak berubah', function () {
    $this->service->simpan($this->desa->id, 2024, [
        ['nama' => 'Jasa Anggota', 'persen' => 60],
        ['nama' => 'Cadangan', 'persen' => 40],
    ]);
    $this->service->simpan($this->desa->id, 2026, [
        ['nama' => 'Jasa Anggota', 'persen' => 70],
        ['nama' => 'Cadangan', 'persen' => 30],
    ]);

    $tahun2025 = $this->service->untuk($this->desa->id, 2025);
    expect($tahun2025['sumber'])->toBe(AlokasiShuService::SUMBER_TAHUN_SEBELUMNYA)
        ->and($tahun2025['tahun_sumber'])->toBe(2024)
        ->and($tahun2025['items'][0]['persen'])->toBe(60.0);

    expect($this->service->untuk($this->desa->id, 2024)['items'][0]['persen'])->toBe(60.0)
        ->and($this->service->untuk($this->desa->id, 2027)['items'][0]['persen'])->toBe(70.0);
});

it('menghitung jumlah rupiah per komponen dan tidak membagi rugi', function () {
    $this->service->simpan($this->desa->id, 2025, [
        ['nama' => 'Jasa Anggota', 'persen' => 40],
        ['nama' => 'Pengurus', 'persen' => 60],
    ]);

    expect(array_column($this->service->hitung($this->desa->id, 2025, 1_000_000), 'jumlah'))->toBe([400000.0, 600000.0])
        ->and(array_column($this->service->hitung($this->desa->id, 2025, -500_000), 'jumlah'))->toBe([0.0, 0.0]);
});

it('menolak total persentase yang bukan 100', function () {
    $this->service->simpan($this->desa->id, 2025, [
        ['nama' => 'Jasa Anggota', 'persen' => 40],
        ['nama' => 'Pengurus', 'persen' => 50],
    ]);
})->throws(ValidationException::class, 'Total persentase harus 100%');

it('menolak nama komponen ganda atau kosong', function (array $items) {
    expect(fn () => $this->service->simpan($this->desa->id, 2025, $items))->toThrow(ValidationException::class);
    expect(AlokasiShu::withoutGlobalScopes()->count())->toBe(0);
})->with([
    'ganda' => [[['nama' => 'Pengurus', 'persen' => 50], ['nama' => 'pengurus', 'persen' => 50]]],
    'kosong' => [[['nama' => ' ', 'persen' => 100]]],
    'persen nol' => [[['nama' => 'A', 'persen' => 0], ['nama' => 'B', 'persen' => 100]]],
]);

it('admin desa dapat mengatur alokasi lewat halaman', function () {
    $this->actingAs($this->admin);

    Livewire::test(AlokasiShuPage::class)
        ->set('tahun', 2025)
        ->set('items', [
            ['nama' => 'Jasa Anggota', 'persen' => '45'],
            ['nama' => 'Dana Sosial', 'persen' => '55'],
        ])
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertDispatched('success')
        ->assertSet('sumber', AlokasiShuService::SUMBER_TAHUN_INI);

    expect(AlokasiShu::withoutGlobalScopes()->where('desa_id', $this->desa->id)->where('tahun', 2025)->pluck('persen', 'nama')->map(fn ($p) => (float) $p)->all())
        ->toBe(['Jasa Anggota' => 45.0, 'Dana Sosial' => 55.0]);
});

it('halaman menampilkan galat bila total tidak 100', function () {
    $this->actingAs($this->admin);

    Livewire::test(AlokasiShuPage::class)
        ->set('items', [['nama' => 'Jasa Anggota', 'persen' => '90']])
        ->call('simpan')
        ->assertHasErrors('items');

    expect(AlokasiShu::withoutGlobalScopes()->count())->toBe(0);
});

it('hanya admin desa yang dapat membuka halaman alokasi', function () {
    $this->actingAs($this->admin)->get(route('periode.alokasi-shu'))->assertOk()->assertSee('Alokasi SHU');

    $kecamatan = User::factory()->adminKecamatan($this->desa->kecamatan_id)->create();
    $this->actingAs($kecamatan)->get(route('periode.alokasi-shu'))->assertForbidden();
});

it('CALK memakai alokasi milik desa', function () {
    $this->service->simpan($this->desa->id, 2025, [
        ['nama' => 'Insentif Pengelola Khusus', 'persen' => 100],
    ]);

    $this->actingAs($this->admin)
        ->get(route('laporan.calk', ['tahun' => 2025]))
        ->assertOk()
        ->assertSee('Insentif Pengelola Khusus 100%');
});
