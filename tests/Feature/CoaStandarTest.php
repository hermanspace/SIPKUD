<?php

use App\Models\Akun;
use App\Support\CoaStandar;

it('menambahkan seluruh akun standar LKN I pada COA kosong', function () {
    $this->artisan('sipkud:coa-standar')->assertSuccessful();

    expect(Akun::count())->toBe(count(CoaStandar::daftar()))
        ->and(Akun::where('nama_akun', 'SHU Tahun Berjalan')->value('tipe_akun'))->toBe('ekuitas')
        ->and(Akun::where('nama_akun', 'Beban Insentif Pelaku')->value('kode_akun'))->toBe('5-1000');
});

it('tidak menduplikasi akun yang sudah ada dengan nama atau alias sama, dan aman diulang', function () {
    Akun::create(['kode_akun' => '1-1000', 'nama_akun' => 'Kas', 'tipe_akun' => 'aset', 'status' => 'aktif']);
    Akun::create(['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Jasa Pinjaman (Bunga)', 'tipe_akun' => 'pendapatan', 'status' => 'aktif']);
    // Kode standar 2-1000 sudah dipakai akun lain -> akun standar pakai kode kosong berikutnya.
    Akun::create(['kode_akun' => '2-1000', 'nama_akun' => 'Hutang Usaha', 'tipe_akun' => 'kewajiban', 'status' => 'aktif']);

    CoaStandar::lengkapi();
    $jumlah = Akun::count();
    CoaStandar::lengkapi();

    expect(Akun::count())->toBe($jumlah)
        ->and(Akun::where('nama_akun', 'Kas')->count())->toBe(1)
        ->and(Akun::whereLike('nama_akun', 'Pendapatan Jasa Pinjaman%')->count())->toBe(1)
        ->and(Akun::where('nama_akun', 'Hutang Pihak Lain')->value('kode_akun'))->toBe('2-1001')
        ->and(Akun::where('kode_akun', '2-1000')->value('nama_akun'))->toBe('Hutang Usaha');
});
