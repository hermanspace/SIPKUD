<?php

use App\Models\Desa;
use App\Models\Pengaturan;
use App\Support\StatistikPublik;
use Illuminate\Support\Facades\Cache;

it('halaman depan menampilkan fitur, alur, pengguna, dan tombol masuk', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Sistem Informasi Pelaporan')
        ->assertSee('Fitur utama')
        ->assertSee('Alur kerja')
        ->assertSee('Pengelola Unit')
        ->assertSee('LPP UED')
        ->assertSee(route('login'), false);
});

it('menampilkan cakupan desa tanpa angka keuangan', function () {
    Desa::factory()->count(3)->create();
    Cache::forget(StatistikPublik::KUNCI_CACHE);

    expect(StatistikPublik::ambil())->toMatchArray(['desa' => 3]);
    $this->get('/')->assertOk()->assertSee('Pemanfaat terdaftar')->assertDontSee('Rp ');
});

it('nilai bawaan pengaturan tidak ditampilkan dobel', function () {
    Pengaturan::getSettings();

    $this->get('/')->assertOk()->assertDontSee('Pemerintah Kabupaten');

    // Simpan lewat model agar cache pengaturan per-request ikut dibersihkan
    Pengaturan::getSettings()->update(['nama_instansi' => 'Dinas PMD', 'nama_daerah' => 'Kabupaten Bengkalis']);

    $this->get('/')->assertOk()->assertSee('Dinas PMD')->assertSee('Pemerintah Kabupaten Bengkalis');
});

it('pengguna yang sudah masuk diarahkan ke dashboard dari halaman depan', function () {
    $desa = Desa::factory()->create();
    $this->actingAs(App\Models\User::factory()->adminDesa($desa->id, $desa->kecamatan_id)->create())
        ->get('/')->assertOk()->assertSee(route('dashboard'), false)->assertSee('Masuk ke Dashboard');
});
