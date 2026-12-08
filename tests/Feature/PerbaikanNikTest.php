<?php

use App\Livewire\MasterData\Anggota\PerbaikanNik;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Pinjaman;
use App\Models\User;
use App\Services\PerbaikanNikService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->desa = Desa::factory()->create();
    $this->admin = User::factory()->adminDesa($this->desa->id, $this->desa->kecamatan_id)->create();
    $this->service = app(PerbaikanNikService::class);

    $buat = function (string $nama, string $nik, bool $sementara, int $pinjaman = 1) {
        $a = Anggota::create([
            'desa_id' => $this->desa->id, 'nama' => $nama, 'nik' => $nik, 'nik_sementara' => $sementara,
            'jenis_kelamin' => 'L', 'tanggal_gabung' => '2018-01-01', 'status' => 'aktif',
        ]);
        for ($i = 0; $i < $pinjaman; $i++) {
            Pinjaman::create([
                'desa_id' => $this->desa->id, 'anggota_id' => $a->id,
                'nomor_pinjaman' => 'PJM/'.$a->id.'/'.$i, 'tanggal_pinjaman' => '2018-02-01',
                'jumlah_pinjaman' => 1000000, 'jangka_waktu_bulan' => 10, 'jasa_persen' => 1, 'status_pinjaman' => 'lunas',
            ]);
        }

        return $a;
    };

    $this->yusuf = $buat('MHD YUSUF', '9900001000000001', true);
    $this->yusuf2 = $buat('MUHAMMAD YUSUF', '9900001000000002', true, 2);
    $this->budi = $buat('BUDI', '9900001000000003', true);
    $this->asli = $buat('SITI AMINAH', '1405015001800001', false);
});

/** Isi kolom NIK BARU pada template untuk anggota tertentu lalu simpan ke file sementara. */
function templateTerisi($ctx, array $nikBaru, bool $sebagaiAngka = false): string
{
    $spreadsheet = $ctx->service->template($ctx->desa->id, false);
    $sheet = $spreadsheet->getActiveSheet();
    for ($r = 5; $r <= $sheet->getHighestDataRow(); $r++) {
        $id = (int) $sheet->getCell([1, $r])->getValue();
        if (isset($nikBaru[$id])) {
            $sebagaiAngka
                ? $sheet->setCellValueExplicit([8, $r], (float) $nikBaru[$id], DataType::TYPE_NUMERIC)
                : $sheet->setCellValueExplicit([8, $r], $nikBaru[$id], DataType::TYPE_STRING);
        }
    }
    $path = tempnam(sys_get_temp_dir(), 'nik').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

it('memperbarui NIK dan menghapus status NIK sementara', function () {
    $path = templateTerisi($this, [$this->budi->id => '1405010101900003']);

    $rencana = $this->service->rencana($this->desa->id, $this->service->baca($path));
    expect($rencana)->toHaveCount(1)->and($rencana[0]['aksi'])->toBe('perbarui');

    $hasil = $this->service->terapkan($this->desa->id, $rencana, $this->admin->id);

    expect($hasil['diperbarui'])->toBe(1)
        ->and($this->budi->fresh()->nik)->toBe('1405010101900003')
        ->and($this->budi->fresh()->nik_sementara)->toBeFalse();
});

it('NIK yang sama untuk dua anggota menggabungkan keduanya beserta pinjamannya', function () {
    $nik = '1405010101850001';
    $path = templateTerisi($this, [$this->yusuf->id => $nik, $this->yusuf2->id => $nik]);

    $rencana = collect($this->service->rencana($this->desa->id, $this->service->baca($path)));
    expect($rencana->pluck('aksi')->sort()->values()->all())->toBe(['gabung', 'perbarui']);

    $hasil = $this->service->terapkan($this->desa->id, $rencana->all(), $this->admin->id);

    $tetap = Anggota::withoutGlobalScopes()->where('nik', $nik)->first();
    expect($hasil['digabung'])->toBe(1)
        ->and($hasil['pinjaman_dipindah'])->toBeGreaterThan(0)
        ->and(Pinjaman::withoutGlobalScopes()->where('anggota_id', $tetap->id)->count())->toBe(3)
        ->and(Anggota::withoutGlobalScope('desa')->whereIn('nama', ['MHD YUSUF', 'MUHAMMAD YUSUF'])->count())->toBe(1);
});

it('NIK yang sudah dimiliki anggota lain di desa ini menggabungkan ke anggota itu', function () {
    $path = templateTerisi($this, [$this->budi->id => $this->asli->nik]);

    $rencana = $this->service->rencana($this->desa->id, $this->service->baca($path));
    expect($rencana[0]['aksi'])->toBe('gabung')->and($rencana[0]['tujuan_id'])->toBe($this->asli->id);

    $this->service->terapkan($this->desa->id, $rencana);

    expect(Anggota::withoutGlobalScopes()->find($this->budi->id)->trashed())->toBeTrue()
        ->and(Pinjaman::withoutGlobalScopes()->where('anggota_id', $this->asli->id)->count())->toBe(2);
});

it('menolak NIK yang terdaftar di desa lain, NIK tidak valid, dan NIK berformat angka', function () {
    $desaLain = Desa::factory()->create();
    Anggota::create([
        'desa_id' => $desaLain->id, 'nama' => 'ORANG LAIN', 'nik' => '1405019999990001',
        'tanggal_gabung' => '2018-01-01', 'status' => 'aktif',
    ]);

    $path = templateTerisi($this, [$this->budi->id => '1405019999990001', $this->yusuf->id => '12345']);
    $rencana = collect($this->service->rencana($this->desa->id, $this->service->baca($path)))->keyBy('anggota_id');

    expect($rencana[$this->budi->id]['aksi'])->toBe('galat')
        ->and($rencana[$this->budi->id]['pesan'])->toContain($desaLain->nama_desa)
        ->and($rencana[$this->yusuf->id]['aksi'])->toBe('galat');

    $angka = templateTerisi($this, [$this->budi->id => '1405010101900003'], sebagaiAngka: true);
    expect($this->service->rencana($this->desa->id, $this->service->baca($angka))[0]['pesan'])->toContain('Teks');
});

it('menolak file yang bukan template', function () {
    $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet;
    $spreadsheet->getActiveSheet()->setCellValue('A1', 'bukan template');
    $path = tempnam(sys_get_temp_dir(), 'nik').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    $this->service->baca($path);
})->throws(RuntimeException::class, 'bukan template');

it('alur halaman: unduh template, unggah, terapkan', function () {
    $this->actingAs($this->admin);
    $path = templateTerisi($this, [$this->budi->id => '1405010101900003']);

    Livewire::test(PerbaikanNik::class)
        ->call('unduhTemplate')
        ->assertFileDownloaded()
        ->set('uploadFile', UploadedFile::fake()->createWithContent('perbaikan.xlsx', file_get_contents($path)))
        ->assertSet('pesanError', '')
        ->assertSee('Perbarui NIK')
        ->call('terapkan')
        ->assertDispatched('success')
        ->assertSee('1 NIK diperbarui');

    expect($this->budi->fresh()->nik_sementara)->toBeFalse();
});

it('halaman perbaikan NIK hanya untuk admin desa', function () {
    $this->actingAs($this->admin)->get(route('anggota.perbaikan-nik'))->assertOk();

    $kecamatan = User::factory()->adminKecamatan($this->desa->kecamatan_id)->create();
    $this->actingAs($kecamatan)->get(route('anggota.perbaikan-nik'))->assertForbidden();
});
