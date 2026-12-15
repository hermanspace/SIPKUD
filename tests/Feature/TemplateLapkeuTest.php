<?php

use App\Exports\TemplateLapkeu;
use App\Models\Desa;
use App\Models\User;
use App\Services\ImportHistorisService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function simpanSementara($spreadsheet): string
{
    $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

it('template bisa diunduh: sheet jelas, judul kolom baku, terkunci', function () {
    $desa = Desa::factory()->create();
    $admin = User::factory()->adminDesa($desa->id, $desa->kecamatan_id)->create();

    $res = $this->actingAs($admin)->get(route('impor-historis.template'));
    $res->assertOk()->assertDownload('Template-Standar-LAPKEU-SIPKUD.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'dl').'.xlsx';
    file_put_contents($path, $res->streamedContent());
    $ss = IOFactory::load($path);

    expect($ss->getSheetNames())->toBe(['PETUNJUK', 'LPP USP', 'LKN I', 'CEK'])
        ->and($ss->getSecurity()->getLockStructure())->toBeTrue();

    $lpp = $ss->getSheetByName('LPP USP');
    expect($lpp->getProtection()->getSheet())->toBeTrue()
        ->and($lpp->getCell('A5')->getValue())->toBe('No')
        ->and($lpp->getCell('J5')->getValue())->toBe('Pinjaman (Rp)')
        ->and($lpp->getCell('AE7')->getValue())->toBe('pinjaman ke')
        ->and($lpp->getStyle('A5')->getProtection()->getLocked())->toBe('protected')
        // Area isian memakai gaya kolom (sel kosong belum ada setelah dibaca ulang)
        ->and($ss->getCellXfByIndex($lpp->getColumnDimension('C')->getXfIndex())->getProtection()->getLocked())->toBe('unprotected')
        ->and($ss->getCellXfByIndex($lpp->getColumnDimension('G')->getXfIndex())->getNumberFormat()->getFormatCode())->toBe('dd/mm/yyyy');
});

it('template kosong terbaca pengimpor tanpa galat', function () {
    $parsed = app(ImportHistorisService::class)->parse(simpanSementara(TemplateLapkeu::buat()));

    expect($parsed['periode'])->toBe('NOVEMBER 2026')
        ->and($parsed['rows'])->toBe([])
        ->and($parsed['lkn'])->toBe([]);
});

it('template yang diisi terbaca lengkap: pinjaman, pinjaman ke, dan saldo LKN I', function () {
    $ss = TemplateLapkeu::buat();
    $lpp = $ss->getSheetByName('LPP USP');
    $lpp->setCellValue('C4', 'MARET 2026');
    $lpp->fromArray([
        [1, 101, 'Siti Aminah', 'P', 'D', 'Dagang', 45292, 12, null, 1200000, 144000, null, null, null, null, null, null, null, 1200000, 144000, null, 0],
        [2, 102, 'Ahmad', 'L', 'Tr', 'Ternak', 45658, 10, null, 2000000, 300000, null, null, null, null, null, null, null, 400000, 60000, null, 1600000],
    ], null, 'A9');
    $lpp->setCellValue('AE10', 2);

    $lkn = $ss->getSheetByName('LKN I');
    $baris = fn (string $kode) => 6 + array_search($kode, array_column(TemplateLapkeu::AKUN_LKN, 0), true);
    $lkn->setCellValue('G'.$baris('11'), 400000);
    $lkn->setCellValue('G'.$baris('13'), 1600000);
    $lkn->setCellValue('G'.$baris('18'), -100000);
    $lkn->setCellValue('H'.$baris('31'), 1900000);

    $parsed = app(ImportHistorisService::class)->parse(simpanSementara($ss));

    expect($parsed['tanggal_saldo'])->toBe('2026-03-31')
        ->and($parsed['ringkasan']['jumlah_pinjaman'])->toBe(2)
        ->and($parsed['ringkasan']['jumlah_lunas'])->toBe(1)
        ->and($parsed['rows'][1])->toMatchArray(['no_sppk' => 102, 'sektor' => 'Peternakan', 'tenor' => 10, 'sisa_pokok' => 1600000.0, 'pinjaman_ke' => 2])
        ->and($parsed['kontrol']['cocok'])->toBeTrue()
        ->and(collect($parsed['lkn'])->pluck('kode')->all())->toBe(['11', '13', '18', '31'])
        ->and(collect($parsed['lkn'])->firstWhere('kode', '18')['kredit'])->toEqual(100000.0);
});

it('file LAPKEU lama dikonversi ke template tanpa mengubah isi', function () {
    $service = app(ImportHistorisService::class);
    $asli = $service->parse(base_path('tests/Fixtures/lapkeu-uek-sample.xls'));
    $baru = $service->parse(simpanSementara(TemplateLapkeu::dariFileLama(base_path('tests/Fixtures/lapkeu-uek-sample.xls'))));

    $tanpaBaris = fn ($rows) => array_map(fn ($r) => array_diff_key($r, ['baris' => 1]), $rows);
    expect($baru['periode'])->toBe($asli['periode'])
        ->and($baru['ringkasan'])->toBe($asli['ringkasan'])
        ->and($tanpaBaris($baru['rows']))->toBe($tanpaBaris($asli['rows']))
        ->and($baru['lkn'])->toBe($asli['lkn']);
});

it('perintah konversi menghasilkan file standar yang terbaca sama', function () {
    $tujuan = tempnam(sys_get_temp_dir(), 'konv').'.xlsx';

    $this->artisan('sipkud:lapkeu-standar', ['sumber' => base_path('tests/Fixtures/lapkeu-uek-sample.xls'), 'tujuan' => $tujuan])
        ->assertSuccessful();

    expect(IOFactory::load($tujuan)->getSheetNames())->toBe(['PETUNJUK', 'LPP USP', 'LKN I', 'CEK']);
});
