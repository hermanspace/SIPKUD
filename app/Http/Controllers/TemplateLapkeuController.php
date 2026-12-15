<?php

namespace App\Http\Controllers;

use App\Exports\TemplateLapkeu;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduh template standar file LAPKEU (kosong) untuk diunggah desa. */
class TemplateLapkeuController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $spreadsheet = TemplateLapkeu::buat();

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'Template-Standar-LAPKEU-SIPKUD.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
