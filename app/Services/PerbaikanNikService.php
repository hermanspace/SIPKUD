<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Pinjaman;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Perbaikan NIK anggota secara massal lewat Excel:
 * unduh template -> isi kolom NIK BARU -> unggah -> tinjau -> terapkan.
 *
 * Bila dua anggota diberi NIK yang sama (di file, atau sama dengan
 * anggota lain di desa ini), keduanya dianggap orang yang sama: semua
 * pinjaman dipindah ke satu anggota dan duplikatnya dihapus.
 */
class PerbaikanNikService
{
    public const JUDUL = 'PERBAIKAN NIK ANGGOTA';

    private const BARIS_HEADER = 4;

    private const HEADER = ['ID', 'NAMA', 'JK', 'NIK SAAT INI', 'STATUS NIK', 'JUMLAH PINJAMAN', 'PINJAMAN AKTIF', 'NIK BARU'];

    public function template(int $desaId, bool $hanyaSementara, string $namaDesa = ''): Spreadsheet
    {
        $anggota = Anggota::withoutGlobalScope('desa')
            ->where('desa_id', $desaId)
            ->when($hanyaSementara, fn ($q) => $q->where('nik_sementara', true))
            ->withCount([
                'pinjaman as jumlah_pinjaman',
                'pinjaman as pinjaman_aktif' => fn ($q) => $q->where('status_pinjaman', 'aktif'),
            ])
            ->orderBy('nama')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Perbaikan NIK');

        $sheet->setCellValue('A1', self::JUDUL.($namaDesa ? ' - '.mb_strtoupper($namaDesa) : ''));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->setCellValue('A2', 'Isi kolom NIK BARU (16 digit) untuk anggota yang NIK-nya akan diperbaiki, lalu unggah kembali di menu Anggota > Perbaikan NIK. '
            .'Jangan ubah kolom ID. Baris dengan NIK BARU kosong dilewati. Dua anggota dengan NIK BARU yang sama akan digabung menjadi satu.');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(2)->setRowHeight(45);

        foreach (self::HEADER as $i => $judul) {
            $sheet->setCellValue([$i + 1, self::BARIS_HEADER], $judul);
        }
        $sheet->getStyle('A4:H4')->getFont()->setBold(true);
        $sheet->getStyle('A4:H4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
        $sheet->getStyle('H4')->getFill()->getStartColor()->setRGB('FDE68A');

        $baris = self::BARIS_HEADER + 1;
        foreach ($anggota as $a) {
            $sheet->setCellValue([1, $baris], $a->id);
            $sheet->setCellValue([2, $baris], $a->nama);
            $sheet->setCellValue([3, $baris], $a->jenis_kelamin);
            $sheet->setCellValueExplicit([4, $baris], (string) $a->nik, DataType::TYPE_STRING);
            $sheet->setCellValue([5, $baris], $a->nik_sementara ? 'Sementara' : 'Asli');
            $sheet->setCellValue([6, $baris], $a->jumlah_pinjaman);
            $sheet->setCellValue([7, $baris], $a->pinjaman_aktif);
            $baris++;
        }

        // Kolom NIK diformat teks: NIK 16 digit melebihi presisi angka Excel.
        $akhir = max($baris + 200, 500);
        $sheet->getStyle("D5:D{$akhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("H5:H{$akhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("H5:H{$akhir}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');

        foreach (['A' => 8, 'B' => 32, 'C' => 5, 'D' => 20, 'E' => 12, 'F' => 10, 'G' => 10, 'H' => 22] as $kol => $lebar) {
            $sheet->getColumnDimension($kol)->setWidth($lebar);
        }
        $sheet->freezePane('A5');

        return $spreadsheet;
    }

    /**
     * Baca file template yang sudah diisi.
     *
     * @return array<int, array{baris: int, anggota_id: int, nama: string, nik_baru: string, angka: bool}>
     */
    public function baca(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();

        $header = [];
        foreach (self::HEADER as $i => $_) {
            $header[] = mb_strtoupper(trim((string) $sheet->getCell([$i + 1, self::BARIS_HEADER])->getValue()));
        }
        if ($header !== self::HEADER) {
            throw new \RuntimeException('File bukan template Perbaikan NIK. Unduh template dari menu Anggota > Perbaikan NIK, isi kolom NIK BARU, lalu unggah kembali.');
        }

        $hasil = [];
        $tertinggi = $sheet->getHighestDataRow();
        for ($r = self::BARIS_HEADER + 1; $r <= $tertinggi; $r++) {
            $sel = $sheet->getCell([8, $r]);
            $nilai = $sel->getValue();
            if ($nilai === null || trim((string) $nilai) === '') {
                continue;
            }

            $hasil[] = [
                'baris' => $r,
                'anggota_id' => (int) $sheet->getCell([1, $r])->getValue(),
                'nama' => trim((string) $sheet->getCell([2, $r])->getValue()),
                // Spasi/titik pemisah dibuang; angka (bukan teks) ditandai
                // karena Excel membulatkan angka > 15 digit.
                'nik_baru' => preg_replace('/[\s.\-]/', '', is_float($nilai) ? sprintf('%.0f', $nilai) : (string) $nilai),
                'angka' => ! is_string($nilai),
            ];
        }

        return $hasil;
    }

    /**
     * Susun rencana perubahan tanpa menulis apa pun.
     *
     * @return array<int, array<string, mixed>> aksi: perbarui | gabung | lewati | galat
     */
    public function rencana(int $desaId, array $baris): array
    {
        $anggotaFile = Anggota::withoutGlobalScope('desa')
            ->where('desa_id', $desaId)
            ->whereIn('id', array_column($baris, 'anggota_id'))
            ->get()
            ->keyBy('id');

        $hasil = [];
        $sudahDiId = [];
        foreach ($baris as $b) {
            $item = $b + ['aksi' => 'galat', 'pesan' => '', 'tujuan_id' => null, 'tujuan_nama' => null, 'nik_lama' => null];
            $anggota = $anggotaFile->get($b['anggota_id']);

            if (! $anggota) {
                $item['pesan'] = 'ID anggota tidak ditemukan di desa ini.';
            } elseif (isset($sudahDiId[$anggota->id])) {
                $item['pesan'] = 'Anggota ini muncul lebih dari sekali di file.';
            } elseif ($b['angka'] && strlen($b['nik_baru']) > 15) {
                $item['pesan'] = 'NIK tersimpan sebagai angka di Excel sehingga digit terakhir bisa berubah. Format kolom NIK BARU sebagai Teks lalu ketik ulang.';
            } elseif (! preg_match('/^\d{16}$/', $b['nik_baru'])) {
                $item['pesan'] = 'NIK harus 16 digit angka.';
            } else {
                $item['nama'] = $anggota->nama;
                $item['nik_lama'] = $anggota->nik;
                $item['aksi'] = $anggota->nik === $b['nik_baru'] ? 'lewati' : 'perbarui';
                $item['pesan'] = $item['aksi'] === 'lewati' ? 'NIK tidak berubah.' : '';
            }

            if ($anggota) {
                $sudahDiId[$anggota->id] = true;
            }
            $hasil[] = $item;
        }

        // NIK yang sama di file -> baris pertama jadi tujuan, sisanya digabung.
        $pertama = [];
        foreach ($hasil as $i => $item) {
            if (! in_array($item['aksi'], ['perbarui', 'lewati'], true)) {
                continue;
            }
            $nik = $item['nik_baru'];
            if (! isset($pertama[$nik])) {
                $pertama[$nik] = $i;

                continue;
            }
            $tujuan = $hasil[$pertama[$nik]];
            $hasil[$i]['aksi'] = 'gabung';
            $hasil[$i]['tujuan_id'] = $tujuan['anggota_id'];
            $hasil[$i]['tujuan_nama'] = $tujuan['nama'];
            $hasil[$i]['pesan'] = 'NIK sama dengan '.$tujuan['nama'].' (baris '.$tujuan['baris'].') - dianggap orang yang sama.';
        }

        // NIK yang sudah dipakai anggota lain di database.
        $diubahKeluar = collect($hasil)->whereIn('aksi', ['perbarui', 'gabung'])->pluck('anggota_id')->all();
        $pemilik = Anggota::withoutGlobalScope('desa')->withTrashed()
            ->with('desa:id,nama_desa')
            ->whereIn('nik', array_keys($pertama))
            ->get()
            ->keyBy('nik');

        foreach ($hasil as $i => $item) {
            if ($item['aksi'] !== 'perbarui') {
                continue;
            }
            $lain = $pemilik->get($item['nik_baru']);
            if (! $lain || $lain->id === $item['anggota_id']) {
                continue;
            }

            if ($lain->trashed()) {
                $hasil[$i]['aksi'] = 'galat';
                $hasil[$i]['pesan'] = 'NIK ini tercatat pada anggota yang sudah dihapus. Hubungi administrator.';
            } elseif ($lain->desa_id !== $desaId) {
                $hasil[$i]['aksi'] = 'galat';
                $hasil[$i]['pesan'] = 'NIK sudah terdaftar sebagai anggota '.($lain->desa->nama_desa ?? 'desa lain').'.';
            } elseif (in_array($lain->id, $diubahKeluar, true)) {
                $hasil[$i]['aksi'] = 'galat';
                $hasil[$i]['pesan'] = 'NIK sedang dipakai '.$lain->nama.' yang NIK-nya juga diubah di file ini. Perbaiki lewat menu Edit Anggota.';
            } else {
                $hasil[$i]['aksi'] = 'gabung';
                $hasil[$i]['tujuan_id'] = $lain->id;
                $hasil[$i]['tujuan_nama'] = $lain->nama;
                $hasil[$i]['pesan'] = 'NIK sama dengan anggota '.$lain->nama.' yang sudah ada - dianggap orang yang sama.';

                // Baris lain yang menggabung ke baris ini ikut diarahkan ke pemilik NIK.
                foreach ($hasil as $j => $lainItem) {
                    if ($lainItem['aksi'] === 'gabung' && $lainItem['tujuan_id'] === $item['anggota_id']) {
                        $hasil[$j]['tujuan_id'] = $lain->id;
                        $hasil[$j]['tujuan_nama'] = $lain->nama;
                    }
                }
            }
        }

        // Galat pada baris tujuan membatalkan penggabungan ke baris itu.
        $tujuanGagal = collect($hasil)->where('aksi', 'galat')->pluck('anggota_id')->filter()->all();
        foreach ($hasil as $i => $item) {
            if ($item['aksi'] === 'gabung' && in_array($item['tujuan_id'], $tujuanGagal, true)) {
                $hasil[$i]['aksi'] = 'galat';
                $hasil[$i]['pesan'] = 'Tidak dapat digabung karena baris tujuan bermasalah.';
            }
        }

        return $hasil;
    }

    /**
     * @return array{diperbarui: int, digabung: int, pinjaman_dipindah: int}
     */
    public function terapkan(int $desaId, array $rencana, ?int $userId = null): array
    {
        return DB::transaction(function () use ($desaId, $rencana, $userId) {
            $hasil = ['diperbarui' => 0, 'digabung' => 0, 'pinjaman_dipindah' => 0];

            foreach ($rencana as $item) {
                if ($item['aksi'] !== 'gabung') {
                    continue;
                }
                $sumber = Anggota::withoutGlobalScope('desa')->where('desa_id', $desaId)->findOrFail($item['anggota_id']);
                $tujuan = Anggota::withoutGlobalScope('desa')->where('desa_id', $desaId)->findOrFail($item['tujuan_id']);

                $hasil['pinjaman_dipindah'] += Pinjaman::withoutGlobalScopes()
                    ->where('anggota_id', $sumber->id)
                    ->update(['anggota_id' => $tujuan->id]);

                if ($sumber->tanggal_gabung && (! $tujuan->tanggal_gabung || $sumber->tanggal_gabung->lt($tujuan->tanggal_gabung))) {
                    $tujuan->update(['tanggal_gabung' => $sumber->tanggal_gabung]);
                }

                $sumber->update(['updated_by' => $userId]);
                $sumber->delete();
                $hasil['digabung']++;
            }

            foreach ($rencana as $item) {
                if ($item['aksi'] !== 'perbarui') {
                    continue;
                }
                Anggota::withoutGlobalScope('desa')->where('desa_id', $desaId)->findOrFail($item['anggota_id'])->update([
                    'nik' => $item['nik_baru'],
                    'nik_sementara' => false,
                    'updated_by' => $userId,
                ]);
                $hasil['diperbarui']++;
            }

            return $hasil;
        });
    }
}
