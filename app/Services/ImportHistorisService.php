<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\AngsuranPinjaman;
use App\Models\Pinjaman;
use App\Models\SektorUsaha;
use App\Support\CoaStandar;
use App\Support\NamaOrang;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Impor data historis pemanfaat dan pinjaman dari file Excel UEK-SP warisan
 * (template kabupaten 2005, sheet "LPP-UEK"). Satu file bulanan terakhir per
 * desa sudah memuat seluruh posisi kumulatif.
 *
 * Prinsip:
 * - Anggota dibuat dengan NIK placeholder (nik_sementara) bila belum ada.
 * - Pinjaman diberi kunci no_sppk unik per desa (unggah ulang tidak duplikat).
 * - Riwayat angsuran dipecah sintetis per bulan dari kumulatif terbayar agar
 *   perhitungan kolektibilitas/NPL langsung akurat - TANPA jurnal per baris.
 * - Satu jurnal memorial saldo awal (Debit Piutang, Kredit Modal) senilai
 *   total sisa pokok pinjaman yang baru diimpor. Kas tidak tersentuh.
 */
class ImportHistorisService
{
    /**
     * Nama sheet LPP yang dikenali: "LPP-UEK" (template lama UEK-SP) dan
     * "LPP USP" (template LAPKEU 2026 UED-SP/USP). Tata letak kolomnya sama.
     */
    public const SHEET_LPP = ['LPP-UEK', 'LPP USP'];

    /** Kolom (1-based) pada sheet LPP - template seragam kabupaten. */
    private const KOL_NO = 1;

    private const KOL_SPPK = 2;

    private const KOL_NAMA = 3;

    private const KOL_JK = 4;

    private const KOL_USAHA = 5;

    private const KOL_TANGGAL = 7;

    private const KOL_TENOR = 8;

    private const KOL_POKOK = 10;

    private const KOL_JASA = 11;

    private const KOL_BAYAR_POKOK = 19;

    private const KOL_BAYAR_JASA = 20;

    private const KOL_SISA_POKOK = 22;

    private const KOL_SISA_JASA = 23;

    /** Kolom "pinjaman ke" (urutan pinjaman pemanfaat) - hanya template LAPKEU 2026. */
    private const KOL_PINJAMAN_KE = 31;

    /** Penanda jurnal saldo awal dari Neraca Percobaan (untuk mencegah dobel). */
    public const KETERANGAN_SALDO_LKN = 'Saldo awal dari Neraca Percobaan (LKN I)';

    private const BULAN = [
        'JANUARI' => 1, 'FEBRUARI' => 2, 'MARET' => 3, 'APRIL' => 4, 'MEI' => 5, 'JUNI' => 6,
        'JULI' => 7, 'AGUSTUS' => 8, 'SEPTEMBER' => 9, 'OKTOBER' => 10, 'NOVEMBER' => 11, 'DESEMBER' => 12,
    ];

    private const BARIS_HEADER = 5;

    private const BARIS_DATA_MULAI = 9;

    private const SEKTOR_MAP = [
        'D' => 'Perdagangan',
        'T' => 'Pertanian',
        'K' => 'Perkebunan',
        'I' => 'Perikanan',
        'TR' => 'Peternakan',
        'IK' => 'Industri Kecil',
        'J' => 'Jasa',
    ];

    public function __construct(private AccountingService $accountingService) {}

    /**
     * Baca dan validasi file. Mengembalikan ringkasan + baris siap impor.
     *
     * @return array{periode: ?string, rows: array, errors: array, ringkasan: array, kontrol: array}
     */
    public function parse(string $path): array
    {
        // Default php.ini produksi (128M / 30 detik) terlalu sempit untuk
        // file laporan bulanan yang besar; kehabisan memori/waktu adalah
        // fatal error yang tidak bisa ditangkap try/catch (-> "server error").
        $this->longgarkanBatas();

        $reader = IOFactory::createReaderForFile($path);
        // Data saja: style/format sel tidak dipakai, dan memuatnya memakan
        // memori besar. Nilai ter-cache sel berumus tetap terbaca.
        $reader->setReadDataOnly(true);

        // Muat hanya sheet yang dibutuhkan - file asli berisi belasan sheet
        // besar (Monitoring 1200+ baris x 59 kolom) yang tidak relevan.
        $dibutuhkan = [];
        foreach ($reader->listWorksheetNames($path) as $sheetName) {
            if (in_array(strtoupper(trim($sheetName)), self::SHEET_LPP, true)
                || strcasecmp(trim($sheetName), 'LKN I') === 0) {
                $dibutuhkan[] = $sheetName;
            }
        }
        if ($dibutuhkan !== []) {
            $reader->setLoadSheetsOnly($dibutuhkan);
        }

        $spreadsheet = $reader->load($path);

        $lpp = null;
        foreach (self::SHEET_LPP as $namaSheet) {
            $lpp ??= $this->cariSheet($spreadsheet, $namaSheet);
        }
        if (! $lpp) {
            throw new \RuntimeException('Sheet "LPP USP" / "LPP-UEK" tidak ditemukan di file. Pastikan file adalah laporan keuangan bulanan (LAPKEU) UED-SP template kabupaten.');
        }

        $this->verifikasiTemplate($lpp);

        $rows = [];
        $errors = [];
        $maxRow = $lpp->getHighestRow();
        $adaKolomKe = str_contains(mb_strtolower((string) $this->nilai($lpp, 7, self::KOL_PINJAMAN_KE)), 'pinjaman ke');

        for ($r = self::BARIS_DATA_MULAI; $r <= $maxRow; $r++) {
            $no = $this->angka($lpp, $r, self::KOL_NO);
            $nama = trim((string) $this->nilai($lpp, $r, self::KOL_NAMA));

            // Data berhenti saat nomor urut tidak lagi numerik (masuk blok TOTAL/statistik)
            if ($no === null) {
                if (strtoupper($nama) === '' && strtoupper((string) $this->nilai($lpp, $r, self::KOL_SPPK)) === 'TOTAL') {
                    break;
                }
                if (str_contains(strtoupper((string) $this->nilai($lpp, $r, 1)), 'TOTAL')) {
                    break;
                }

                continue;
            }

            if ($nama === '') {
                $errors[] = "Baris {$r}: nama pemanfaat kosong - dilewati.";

                continue;
            }

            $sppk = $this->angka($lpp, $r, self::KOL_SPPK);
            $pokok = $this->angka($lpp, $r, self::KOL_POKOK) ?? 0.0;
            $tenor = (int) ($this->angka($lpp, $r, self::KOL_TENOR) ?? 0);
            $tanggal = $this->tanggal($lpp, $r, self::KOL_TANGGAL);

            if ($sppk === null || $sppk <= 0) {
                $errors[] = "Baris {$r} ({$nama}): No SPPK kosong/tidak valid - dilewati.";

                continue;
            }
            if ($tanggal === null) {
                $errors[] = "Baris {$r} ({$nama}): tanggal pinjaman tidak terbaca - dilewati.";

                continue;
            }
            if ($pokok <= 0 || $tenor <= 0) {
                $errors[] = "Baris {$r} ({$nama}): pokok/tenor tidak valid - dilewati.";

                continue;
            }

            $jasa = $this->angka($lpp, $r, self::KOL_JASA) ?? 0.0;
            $bayarPokok = $this->angka($lpp, $r, self::KOL_BAYAR_POKOK) ?? 0.0;
            $bayarJasa = $this->angka($lpp, $r, self::KOL_BAYAR_JASA) ?? 0.0;
            $sisaPokok = $this->angka($lpp, $r, self::KOL_SISA_POKOK);
            $sisaPokok = $sisaPokok !== null ? $sisaPokok : max(0, $pokok - $bayarPokok);

            $jk = strtoupper(trim((string) $this->nilai($lpp, $r, self::KOL_JK)));
            $kodeUsaha = strtoupper(trim((string) $this->nilai($lpp, $r, self::KOL_USAHA)));

            $rows[] = [
                'baris' => $r,
                'no_sppk' => (int) $sppk,
                'nama' => $nama,
                'jenis_kelamin' => in_array($jk, ['L', 'P']) ? $jk : null,
                'sektor' => self::SEKTOR_MAP[$kodeUsaha] ?? null,
                'tanggal_pinjaman' => $tanggal->toDateString(),
                'tenor' => $tenor,
                'pokok' => round($pokok, 2),
                'jasa' => round($jasa, 2),
                'jasa_persen' => round($jasa / $pokok / $tenor * 100, 2),
                'bayar_pokok' => round($bayarPokok, 2),
                'bayar_jasa' => round($bayarJasa, 2),
                'sisa_pokok' => round($sisaPokok, 2),
                'lunas' => $sisaPokok <= 0.01,
                'pinjaman_ke' => $adaKolomKe ? (int) ($this->angka($lpp, $r, self::KOL_PINJAMAN_KE) ?? 0) ?: null : null,
            ];
        }

        $totalSisa = round(array_sum(array_column($rows, 'sisa_pokok')), 2);
        $saldoPiutangLkn = $this->saldoPiutangLkn($spreadsheet);

        $namaUnik = [];
        foreach ($rows as $row) {
            $namaUnik[mb_strtolower($row['nama']).'|'.($row['jenis_kelamin'] ?? '')] = true;
        }

        $periode = $this->periodeLaporan($lpp);
        $lkn = $this->bacaLkn($spreadsheet);

        return [
            'periode' => $periode,
            'tanggal_saldo' => $this->akhirPeriode($periode),
            'lkn' => $lkn,
            'rows' => $rows,
            'errors' => $errors,
            'ringkasan' => [
                'jumlah_pinjaman' => count($rows),
                'jumlah_aktif' => count(array_filter($rows, fn ($x) => ! $x['lunas'])),
                'jumlah_lunas' => count(array_filter($rows, fn ($x) => $x['lunas'])),
                'jumlah_anggota' => count($namaUnik),
                'total_pokok' => round(array_sum(array_column($rows, 'pokok')), 2),
                'total_sisa_pokok' => $totalSisa,
            ],
            'kontrol' => [
                'sisa_lpp' => $totalSisa,
                'saldo_piutang_lkn' => $saldoPiutangLkn,
                'cocok' => $saldoPiutangLkn === null
                    ? null
                    : abs($totalSisa - $saldoPiutangLkn) < 1,
            ],
        ];
    }

    /**
     * Tulis hasil parse ke database untuk satu desa. Idempoten per no_sppk.
     *
     * @return array{anggota_baru:int, anggota_terhubung:int, pinjaman_baru:int, pinjaman_dilewati:int, angsuran_dibuat:int, sisa_pokok_dijurnal:float, nomor_jurnal:?string}
     */
    public function import(
        int $desaId,
        array $parsed,
        int $unitUsahaId,
        ?int $akunPiutangId,
        ?int $akunModalId,
        ?int $userId = null,
        array $keputusan = [],
        ?array $saldoAwal = null,
    ): array {
        $alias = $keputusan['alias'] ?? [];
        $pisah = $keputusan['pisah'] ?? [];

        return DB::transaction(function () use ($desaId, $parsed, $unitUsahaId, $akunPiutangId, $akunModalId, $userId, $alias, $pisah, $saldoAwal) {
            $hasil = [
                'anggota_baru' => 0,
                'anggota_terhubung' => 0,
                'pinjaman_baru' => 0,
                'pinjaman_dilewati' => 0,
                'angsuran_dibuat' => 0,
                'sisa_pokok_dijurnal' => 0.0,
                'nomor_jurnal' => null,
            ];

            $cacheAnggota = [];
            $cacheSektor = [];

            foreach ($parsed['rows'] as $row) {
                $sudahAda = Pinjaman::withoutGlobalScopes()
                    ->where('desa_id', $desaId)
                    ->where('no_sppk', $row['no_sppk'])
                    ->exists();
                if ($sudahAda) {
                    $hasil['pinjaman_dilewati']++;

                    continue;
                }

                // Keputusan verifikasi nama: "orang berbeda" -> setiap
                // pinjaman jadi anggota sendiri; "orang yang sama" -> pakai
                // nama tujuan agar tergabung ke satu anggota.
                $kunci = $this->kunciNama($row['nama'], $row['jenis_kelamin']);
                $terpisah = isset($pisah[$kunci]);
                if (! $terpisah && isset($alias[$kunci])) {
                    $row['nama'] = $alias[$kunci]['nama'];
                    $row['jenis_kelamin'] ??= $alias[$kunci]['jenis_kelamin'] ?? null;
                }

                $anggota = $this->anggotaUntuk($desaId, $row, $userId, $cacheAnggota, $hasil, $terpisah);
                $sektorId = $this->sektorUntuk($desaId, $row['sektor'], $cacheSektor);

                // createQuietly: event "created" Pinjaman membuat transaksi
                // kas keluar + jurnal pencairan. Pinjaman historis sudah
                // dicairkan bertahun-tahun lalu; saldonya cukup dibukukan
                // lewat satu jurnal memorial saldo awal di bawah.
                $pinjaman = Pinjaman::createQuietly([
                    'desa_id' => $desaId,
                    'unit_usaha_id' => $unitUsahaId,
                    'anggota_id' => $anggota->id,
                    'sektor_usaha_id' => $sektorId,
                    'nomor_pinjaman' => sprintf('IMP/%d/%d', $desaId, $row['no_sppk']),
                    'no_sppk' => $row['no_sppk'],
                    'tanggal_pinjaman' => $row['tanggal_pinjaman'],
                    'jumlah_pinjaman' => $row['pokok'],
                    'jangka_waktu_bulan' => $row['tenor'],
                    'jasa_persen' => $row['jasa_persen'],
                    'status_pinjaman' => $row['lunas'] ? 'lunas' : 'aktif',
                    'sumber' => 'import_excel',
                ]);

                $hasil['pinjaman_baru']++;
                $hasil['angsuran_dibuat'] += $this->buatAngsuranSintetis($pinjaman, $row);
                $hasil['sisa_pokok_dijurnal'] += $row['sisa_pokok'];
            }

            $hasil['sisa_pokok_dijurnal'] = round($hasil['sisa_pokok_dijurnal'], 2);

            // Mode saldo awal lengkap dari LKN I: piutang sudah termasuk di
            // dalamnya, jadi jurnal piutang-modal terpisah tidak dibuat.
            if ($saldoAwal !== null) {
                $hasil['sisa_pokok_dijurnal'] = 0.0;
                $hasil = array_replace($hasil, $this->bukukanSaldoAwalLkn($desaId, $unitUsahaId, $saldoAwal));

                return $hasil;
            }

            if ($hasil['sisa_pokok_dijurnal'] > 0) {
                $jurnal = $this->accountingService->createJurnal([
                    'desa_id' => $desaId,
                    'unit_usaha_id' => $unitUsahaId,
                    'tanggal_transaksi' => now()->toDateString(),
                    'jenis_jurnal' => 'memorial',
                    'keterangan' => sprintf(
                        'Saldo awal piutang - impor data historis Excel LAPKEU%s',
                        $parsed['periode'] ? ' ('.$parsed['periode'].')' : ''
                    ),
                    'status' => 'posted',
                    'details' => [
                        [
                            'akun_id' => $akunPiutangId,
                            'posisi' => 'debit',
                            'jumlah' => $hasil['sisa_pokok_dijurnal'],
                            'keterangan' => 'Saldo awal piutang pinjaman (impor historis)',
                        ],
                        [
                            'akun_id' => $akunModalId,
                            'posisi' => 'kredit',
                            'jumlah' => $hasil['sisa_pokok_dijurnal'],
                            'keterangan' => 'Saldo awal piutang pinjaman (impor historis)',
                        ],
                    ],
                ], allowClosedPeriod: true);

                $hasil['nomor_jurnal'] = $jurnal->nomor_jurnal;
            }

            return $hasil;
        });
    }

    /**
     * Kelompok nama yang perlu diverifikasi operator sebelum impor.
     *
     * - "mirip": beberapa penulisan nama yang mirip (mis. MHD/MUHAMMAD,
     *   salah ketik 1-2 huruf) dengan jenis kelamin yang tidak bertentangan,
     *   termasuk anggota yang sudah ada di sistem. Operator memilih apakah
     *   mereka orang yang sama (digabung) dan nama mana yang dipakai.
     * - "senama": satu nama dengan beberapa pinjaman yang masa pinjamnya
     *   tumpang tindih - bisa jadi dua orang berbeda bernama sama.
     *
     * @return array<int, array<string, mixed>>
     */
    public function kandidatGanda(int $desaId, array $rows): array
    {
        $identitas = [];
        foreach ($rows as $row) {
            $k = $this->kunciNama($row['nama'], $row['jenis_kelamin']);
            $identitas[$k] ??= [
                'kunci_nama' => $k,
                'nama' => $row['nama'],
                'jenis_kelamin' => $row['jenis_kelamin'],
                'di_sistem' => false,
                'pinjaman' => [],
            ];
            $identitas[$k]['pinjaman'][] = [
                'no_sppk' => $row['no_sppk'],
                'tanggal' => $row['tanggal_pinjaman'],
                'tenor' => $row['tenor'],
                'pokok' => $row['pokok'],
                'lunas' => $row['lunas'],
                'ke' => $row['pinjaman_ke'] ?? null,
            ];
        }

        // Anggota yang sudah ada di sistem. Yang namanya persis sama akan
        // otomatis tersambung saat impor, cukup ditandai "sudah di sistem".
        $perNama = [];
        foreach ($identitas as $k => $id) {
            $perNama[mb_strtolower(trim($id['nama']))][] = $k;
        }
        $anggotaLama = Anggota::withoutGlobalScope('desa')
            ->where('desa_id', $desaId)
            ->get(['id', 'nama', 'jenis_kelamin']);
        foreach ($anggotaLama as $a) {
            $namaKecil = mb_strtolower(trim($a->nama));
            $tersambung = false;
            foreach ($perNama[$namaKecil] ?? [] as $k) {
                $jk = $identitas[$k]['jenis_kelamin'];
                if ($a->jenis_kelamin === null || $jk === null || $a->jenis_kelamin === $jk) {
                    $identitas[$k]['di_sistem'] = true;
                    $tersambung = true;
                }
            }
            if (! $tersambung) {
                $k = 'db:'.$a->id;
                $identitas[$k] = [
                    'kunci_nama' => $this->kunciNama($a->nama, $a->jenis_kelamin),
                    'nama' => $a->nama,
                    'jenis_kelamin' => $a->jenis_kelamin,
                    'di_sistem' => true,
                    'hanya_sistem' => true,
                    'pinjaman' => [],
                ];
            }
        }

        // Kelompokkan nama mirip (union-find).
        $kunci = array_keys($identitas);
        $normal = array_map(fn ($k) => NamaOrang::normal($identitas[$k]['nama']), $kunci);
        $induk = range(0, count($kunci) - 1);
        $akar = function (int $i) use (&$induk): int {
            while ($induk[$i] !== $i) {
                $i = $induk[$i] = $induk[$induk[$i]];
            }

            return $i;
        };
        for ($i = 0, $n = count($kunci); $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $jkA = $identitas[$kunci[$i]]['jenis_kelamin'];
                $jkB = $identitas[$kunci[$j]]['jenis_kelamin'];
                if ($jkA !== null && $jkB !== null && $jkA !== $jkB) {
                    continue;
                }
                if (NamaOrang::mirip($normal[$i], $normal[$j])) {
                    $induk[$akar($j)] = $akar($i);
                }
            }
        }

        $kelompok = [];
        foreach ($kunci as $i => $k) {
            $kelompok[$akar($i)][] = $k;
        }

        $hasil = [];
        foreach ($kelompok as $anggotaKelompok) {
            $dariFile = array_filter($anggotaKelompok, fn ($k) => empty($identitas[$k]['hanya_sistem']));
            if (count($anggotaKelompok) < 2 || $dariFile === []) {
                continue;
            }
            sort($anggotaKelompok);

            // Urutkan: yang sudah di sistem dulu, lalu yang pinjamannya paling banyak.
            usort($anggotaKelompok, fn ($a, $b) => [$identitas[$b]['di_sistem'], count($identitas[$b]['pinjaman']), $identitas[$a]['nama']]
                <=> [$identitas[$a]['di_sistem'], count($identitas[$a]['pinjaman']), $identitas[$b]['nama']]);

            $anggota = array_map(fn ($k) => [
                'kunci' => $k,
                'nama' => $identitas[$k]['nama'],
                'jenis_kelamin' => $identitas[$k]['jenis_kelamin'],
                'jumlah_pinjaman' => count($identitas[$k]['pinjaman']),
                'di_sistem' => $identitas[$k]['di_sistem'],
                // Anggota lama yang tidak ada di file: hanya bisa jadi tujuan.
                'hanya_sistem' => ! empty($identitas[$k]['hanya_sistem']),
                // Ejaan sama persis setelah dibakukan (mis. "SUTARDI 2" = "SUTARDI").
                'normal' => NamaOrang::normal($identitas[$k]['nama']),
            ], $anggotaKelompok);

            $hasil[] = [
                'kunci' => 'm-'.substr(sha1(implode('#', $anggotaKelompok)), 0, 16),
                'jenis' => 'mirip',
                'anggota' => $anggota,
            ];
        }

        foreach ($identitas as $k => $id) {
            if (count($id['pinjaman']) < 2) {
                continue;
            }
            $pinjaman = collect($id['pinjaman'])->sortBy('tanggal')->values()->all();
            $tumpang = false;
            for ($i = 1; $i < count($pinjaman); $i++) {
                $selesaiSebelumnya = Carbon::parse($pinjaman[$i - 1]['tanggal'])->addMonths($pinjaman[$i - 1]['tenor']);
                if (Carbon::parse($pinjaman[$i]['tanggal'])->lt($selesaiSebelumnya)) {
                    $tumpang = true;
                    break;
                }
            }
            if (! $tumpang) {
                continue;
            }

            $hasil[] = [
                'kunci' => 's-'.substr(sha1($k), 0, 16),
                'jenis' => 'senama',
                'anggota' => [[
                    'kunci' => $k,
                    'nama' => $id['nama'],
                    'jenis_kelamin' => $id['jenis_kelamin'],
                    'jumlah_pinjaman' => count($pinjaman),
                    'di_sistem' => $id['di_sistem'],
                ]],
                'pinjaman' => $pinjaman,
                'selisih' => count($pinjaman) - 1,
            ];
        }

        return $hasil;
    }

    /**
     * Nama "akar" anggota ke-$i dalam kelompok mirip: ikuti pilihan
     * "sama dengan" sampai ke nama yang berdiri sendiri. Pilihan yang
     * melingkar dianggap orang sendiri.
     *
     * @param  array<int|string, mixed>  $tujuanGrup  indeks anggota => indeks tujuan ('' = orang sendiri)
     */
    public function akar(array $g, array $tujuanGrup, int $i): int
    {
        $dilalui = [$i => true];
        $kini = $i;
        while (($t = $tujuanGrup[$kini] ?? '') !== '' && $t !== null && isset($g['anggota'][(int) $t])
            && empty($g['anggota'][$kini]['hanya_sistem'])) {
            $kini = (int) $t;
            if (isset($dilalui[$kini])) {
                return $i;
            }
            $dilalui[$kini] = true;
        }

        return $kini;
    }

    /** Perubahan jumlah orang dari file akibat pilihan pada satu kelompok "mirip". */
    public function selisihMirip(array $g, array $tujuanGrup): int
    {
        $dariFile = [];
        $akar = [];
        foreach ($g['anggota'] as $i => $a) {
            if (! $a['hanya_sistem']) {
                $dariFile[] = $i;
                $akar[$this->akar($g, $tujuanGrup, $i)] = true;
            }
        }

        return count($akar) - count($dariFile);
    }

    /**
     * Ubah pilihan operator menjadi keputusan untuk import().
     *
     * @param  array<int, array<string, mixed>>  $kelompok  hasil kandidatGanda()
     * @param  array<string, array<int|string, mixed>>  $tujuan  kunci kelompok "mirip" => [indeks anggota => indeks tujuan atau '']
     * @param  array<string, bool>  $pisah  kunci kelompok "senama" => dipisah?
     * @return array{alias: array<string, array{nama: string, jenis_kelamin: ?string}>, pisah: array<string, bool>}
     */
    public function keputusan(array $kelompok, array $tujuan, array $pisah): array
    {
        $hasil = ['alias' => [], 'pisah' => []];

        foreach ($kelompok as $g) {
            if ($g['jenis'] === 'mirip') {
                $tujuanGrup = $tujuan[$g['kunci']] ?? [];
                foreach ($g['anggota'] as $i => $a) {
                    $akar = $this->akar($g, $tujuanGrup, $i);
                    if ($akar !== $i && ! $a['hanya_sistem']) {
                        $hasil['alias'][$a['kunci']] = [
                            'nama' => $g['anggota'][$akar]['nama'],
                            'jenis_kelamin' => $g['anggota'][$akar]['jenis_kelamin'],
                        ];
                    }
                }
            }

            if ($g['jenis'] === 'senama' && ! empty($pisah[$g['kunci']])) {
                $hasil['pisah'][$g['anggota'][0]['kunci']] = true;
            }
        }

        return $hasil;
    }

    /**
     * Susun baris saldo awal LKN I per akun (bersih), siap dibukukan.
     * Baris yang dipetakan ke akun yang sama digabung. Selisih pembulatan
     * sampai Rp 1 dibebankan ke baris ekuitas terbesar.
     *
     * @param  array<int, array{kode:string, nama:string, debit:float, kredit:float}>  $lkn
     * @param  array<string, int|string|null>  $peta  kode LKN => akun_id
     * @return array{baris: array<int, array{akun_id:int, debit:float, kredit:float, nama:string}>, selisih: float, belum_dipetakan: array<int, string>}
     */
    public function susunSaldoAwal(array $lkn, array $peta): array
    {
        $bersih = [];
        $nama = [];
        $belum = [];
        foreach ($lkn as $b) {
            $akunId = (int) ($peta[$b['kode']] ?? 0);
            if ($akunId <= 0) {
                $belum[] = $b['kode'].' '.$b['nama'];

                continue;
            }
            $bersih[$akunId] = ($bersih[$akunId] ?? 0) + $b['debit'] - $b['kredit'];
            $nama[$akunId][] = $b['kode'].' '.$b['nama'];
        }

        $baris = [];
        foreach ($bersih as $akunId => $saldo) {
            $saldo = round($saldo, 2);
            if (abs($saldo) < 0.005) {
                continue;
            }
            $baris[] = [
                'akun_id' => $akunId,
                'debit' => $saldo > 0 ? $saldo : 0.0,
                'kredit' => $saldo < 0 ? -$saldo : 0.0,
                'nama' => implode(', ', $nama[$akunId]),
            ];
        }

        $selisih = round(array_sum(array_column($baris, 'debit')) - array_sum(array_column($baris, 'kredit')), 2);

        return ['baris' => $baris, 'selisih' => $selisih, 'belum_dipetakan' => $belum];
    }

    /** Sudah pernah dibukukan saldo awal LKN I untuk desa + unit ini? */
    public function saldoAwalLknAda(int $desaId, ?int $unitUsahaId): bool
    {
        return \App\Models\Jurnal::withoutGlobalScopes()
            ->where('desa_id', $desaId)
            ->where('unit_usaha_id', $unitUsahaId)
            ->where('keterangan', 'like', self::KETERANGAN_SALDO_LKN.'%')
            ->where('status', '!=', 'void')
            ->exists();
    }

    /**
     * Bukukan saldo awal: Kas lewat transaksi kas "saldo awal" (agar Buku Kas
     * ikut benar), sisanya satu jurnal memorial. Lawan kas = baris ekuitas
     * terbesar, yang di jurnal memorial dikurangi sebesar saldo kas.
     *
     * @param  array{tanggal:string, baris:array, akun_kas_id:?int, periode:?string}  $saldoAwal
     * @return array{saldo_awal_lkn: float, nomor_jurnal: ?string, saldo_kas_awal: float}
     */
    private function bukukanSaldoAwalLkn(int $desaId, int $unitUsahaId, array $saldoAwal): array
    {
        if ($this->saldoAwalLknAda($desaId, $unitUsahaId)) {
            throw new \RuntimeException('Saldo awal dari Neraca Percobaan sudah pernah dibukukan untuk unit ini.');
        }

        $baris = $saldoAwal['baris'];
        $selisih = round(array_sum(array_column($baris, 'debit')) - array_sum(array_column($baris, 'kredit')), 2);
        if (abs($selisih) > 1) {
            throw new \RuntimeException('Neraca Percobaan tidak seimbang (selisih Rp '.number_format($selisih, 2, ',', '.').').');
        }

        // Baris ekuitas (kredit) terbesar menampung pembulatan dan menjadi lawan kas.
        $tipe = \App\Models\Akun::whereIn('id', array_column($baris, 'akun_id'))->pluck('tipe_akun', 'id');
        $iLawan = null;
        foreach ($baris as $i => $b) {
            if (($tipe[$b['akun_id']] ?? null) === 'ekuitas' && $b['kredit'] > 0
                && ($iLawan === null || $b['kredit'] > $baris[$iLawan]['kredit'])) {
                $iLawan = $i;
            }
        }
        if ($iLawan === null) {
            throw new \RuntimeException('Neraca Percobaan tidak memuat akun modal (ekuitas) bersaldo kredit.');
        }
        $baris[$iLawan]['kredit'] = round($baris[$iLawan]['kredit'] + $selisih, 2);

        $tanggal = $saldoAwal['tanggal'];
        $label = self::KETERANGAN_SALDO_LKN.($saldoAwal['periode'] ? ' '.$saldoAwal['periode'] : '');

        // Kas
        $saldoKas = 0.0;
        $akunKasId = $saldoAwal['akun_kas_id'] ?? null;
        foreach ($baris as $i => $b) {
            if ($akunKasId && $b['akun_id'] === (int) $akunKasId && $b['debit'] > 0) {
                $saldoKas = $b['debit'];
                unset($baris[$i]);
            }
        }
        if ($saldoKas > 0) {
            $sudahAda = \App\Models\TransaksiKas::withoutGlobalScopes()
                ->where('desa_id', $desaId)->where('unit_usaha_id', $unitUsahaId)
                ->where('jenis_transaksi', 'saldo_awal')->exists();
            if ($sudahAda) {
                throw new \RuntimeException('Saldo awal kas unit ini sudah diisi. Hapus dulu di menu Saldo Awal Kas, atau impor tanpa saldo awal LKN I.');
            }

            $lawanId = $baris[$iLawan]['akun_id'];
            $baris[$iLawan]['kredit'] = round($baris[$iLawan]['kredit'] - $saldoKas, 2);

            $trx = \App\Models\TransaksiKas::create([
                'desa_id' => $desaId,
                'unit_usaha_id' => $unitUsahaId,
                'tanggal_transaksi' => $tanggal,
                'uraian' => $label.' - kas',
                'jenis_transaksi' => 'saldo_awal',
                'akun_kas_id' => $akunKasId,
                'akun_lawan_id' => $lawanId,
                'jumlah' => $saldoKas,
            ]);
            $this->accountingService->createJurnal([
                'desa_id' => $desaId,
                'unit_usaha_id' => $unitUsahaId,
                'tanggal_transaksi' => $tanggal,
                'jenis_jurnal' => 'kas_harian',
                'keterangan' => $label.' - kas',
                'status' => 'posted',
                'transaksi_kas_id' => $trx->id,
                'details' => [
                    ['akun_id' => $akunKasId, 'posisi' => 'debit', 'jumlah' => $saldoKas, 'keterangan' => 'Saldo awal kas'],
                    ['akun_id' => $lawanId, 'posisi' => 'kredit', 'jumlah' => $saldoKas, 'keterangan' => 'Saldo awal kas'],
                ],
            ], allowClosedPeriod: true);
        }

        $details = [];
        foreach ($baris as $b) {
            foreach (['debit', 'kredit'] as $posisi) {
                if ($b[$posisi] > 0.004) {
                    $details[] = ['akun_id' => $b['akun_id'], 'posisi' => $posisi, 'jumlah' => $b[$posisi], 'keterangan' => 'LKN I: '.$b['nama']];
                }
            }
        }

        $jurnal = $this->accountingService->createJurnal([
            'desa_id' => $desaId,
            'unit_usaha_id' => $unitUsahaId,
            'tanggal_transaksi' => $tanggal,
            'jenis_jurnal' => 'memorial',
            'keterangan' => $label,
            'status' => 'posted',
            'details' => $details,
        ], allowClosedPeriod: true);

        return [
            'saldo_awal_lkn' => round(array_sum(array_column($saldoAwal['baris'], 'debit')), 2),
            'saldo_kas_awal' => $saldoKas,
            'nomor_jurnal' => $jurnal->nomor_jurnal,
        ];
    }

    // ------------------------------------------------------------- internal

    /**
     * Baca bagian USP Neraca Percobaan (LKN I): saldo akhir per kode akun.
     * Berhenti di baris "JUMLAH NERACA" pertama (bagian SP di bawahnya dilewati).
     *
     * @return array<int, array{kode:string, nama:string, tipe:string, debit:float, kredit:float}>
     */
    private function bacaLkn($spreadsheet): array
    {
        $lkn = $this->cariSheet($spreadsheet, 'LKN I');
        if (! $lkn) {
            return [];
        }

        $hasil = [];
        $maxRow = min(200, $lkn->getHighestRow());
        for ($r = 1; $r <= $maxRow; $r++) {
            $a = trim((string) $this->nilai($lkn, $r, 1));
            if (str_starts_with(strtoupper($a), 'JUMLAH NERACA')) {
                break;
            }
            if (! preg_match('/^\d{2,3}$/', $a)) {
                continue;
            }
            $tipe = CoaStandar::tipeDariKodeLkn($a);
            $debit = $this->angka($lkn, $r, 7) ?? 0.0;   // G = saldo akhir debet
            $kredit = $this->angka($lkn, $r, 8) ?? 0.0;  // H = saldo akhir kredit
            if ($tipe === null || (abs($debit) < 0.005 && abs($kredit) < 0.005)) {
                continue;
            }
            // Nilai negatif di sisi debet (mis. akumulasi penyusutan) = saldo kredit.
            $bersih = $debit - $kredit;
            $hasil[] = [
                'kode' => $a,
                'nama' => trim(preg_replace('/\s+/', ' ', (string) $this->nilai($lkn, $r, 2))),
                'tipe' => $tipe,
                'debit' => round(max(0, $bersih), 2),
                'kredit' => round(max(0, -$bersih), 2),
            ];
        }

        return $hasil;
    }

    /** "NOVEMBER 2026" -> "2026-11-30". */
    private function akhirPeriode(?string $periode): ?string
    {
        if ($periode && preg_match('/([A-Za-z]+)\s+(\d{4})/', $periode, $m) && isset(self::BULAN[strtoupper($m[1])])) {
            return Carbon::create((int) $m[2], self::BULAN[strtoupper($m[1])], 1)->endOfMonth()->toDateString();
        }

        return null;
    }

    private function anggotaUntuk(int $desaId, array $row, ?int $userId, array &$cache, array &$hasil, bool $terpisah = false): Anggota
    {
        $kunci = $this->kunciNama($row['nama'], $row['jenis_kelamin']);
        if (! $terpisah && isset($cache[$kunci])) {
            return $cache[$kunci];
        }

        // Excel lama tidak punya NIK: pengenal yang tersedia hanya nama dan
        // jenis kelamin. Cocokkan keduanya (anggota lama tanpa JK tetap
        // boleh cocok) agar dua orang senama beda JK tidak tergabung.
        // Pinjaman yang ditandai "orang berbeda" selalu jadi anggota baru.
        $anggota = $terpisah ? null : Anggota::withoutGlobalScope('desa')
            ->where('desa_id', $desaId)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($row['nama'])])
            ->when($row['jenis_kelamin'], fn ($q, $jk) => $q->where(
                fn ($w) => $w->where('jenis_kelamin', $jk)->orWhereNull('jenis_kelamin')
            ))
            ->first();

        if ($anggota) {
            $hasil['anggota_terhubung']++;
        } else {
            $anggota = Anggota::create([
                'desa_id' => $desaId,
                'nama' => $row['nama'],
                // NIK placeholder unik global: 99 + desa (5 digit) + sppk (9 digit)
                'nik' => sprintf('99%05d%09d', $desaId % 100000, $row['no_sppk'] % 1000000000),
                'nik_sementara' => true,
                'jenis_kelamin' => $row['jenis_kelamin'],
                'tanggal_gabung' => $row['tanggal_pinjaman'],
                'status' => 'aktif',
                'created_by' => $userId,
            ]);
            $hasil['anggota_baru']++;
        }

        if ($terpisah) {
            return $anggota;
        }

        return $cache[$kunci] = $anggota;
    }

    private function kunciNama(string $nama, ?string $jk): string
    {
        return mb_strtolower(trim($nama)).'|'.($jk ?? '');
    }

    private function sektorUntuk(int $desaId, ?string $nama, array &$cache): ?int
    {
        if ($nama === null) {
            return null;
        }
        if (! isset($cache[$nama])) {
            $cache[$nama] = SektorUsaha::withoutGlobalScopes()->firstOrCreate(
                ['desa_id' => $desaId, 'nama' => $nama],
                ['status' => 'aktif'],
            )->id;
        }

        return $cache[$nama];
    }

    /**
     * Pecah total terbayar kumulatif menjadi baris angsuran bulanan sintetis
     * (LPP hanya menyimpan kumulatif, bukan rincian per bulan). Jumlah baris
     * menentukan perhitungan kolektibilitas, jadi harus mendekati jumlah
     * bulan angsuran yang benar-benar dibayar.
     */
    private function buatAngsuranSintetis(Pinjaman $pinjaman, array $row): int
    {
        $totalPokok = $row['bayar_pokok'];
        $totalJasa = $row['bayar_jasa'];
        if ($totalPokok <= 0 && $totalJasa <= 0) {
            return 0;
        }

        $pokokPerBulan = $row['pokok'] / $row['tenor'];
        $n = $row['lunas']
            ? $row['tenor']
            : max(1, min($row['tenor'], (int) round($totalPokok / max($pokokPerBulan, 0.01))));

        $mulai = Carbon::parse($row['tanggal_pinjaman']);
        $sisaP = round($totalPokok, 2);
        $sisaJ = round($totalJasa, 2);

        $baris = [];
        for ($i = 1; $i <= $n; $i++) {
            $p = $i === $n ? $sisaP : round($totalPokok / $n, 2);
            $j = $i === $n ? $sisaJ : round($totalJasa / $n, 2);
            $sisaP = round($sisaP - $p, 2);
            $sisaJ = round($sisaJ - $j, 2);

            $baris[] = [
                'pinjaman_id' => $pinjaman->id,
                'tanggal_bayar' => $mulai->copy()->addMonthsNoOverflow($i)->toDateString(),
                'angsuran_ke' => $i,
                'pokok_dibayar' => $p,
                'jasa_dibayar' => $j,
                'denda_dibayar' => 0,
                'total_dibayar' => round($p + $j, 2),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        AngsuranPinjaman::insert($baris);

        return count($baris);
    }

    private function cariSheet($spreadsheet, string $nama): ?Worksheet
    {
        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            if (strcasecmp(trim($sheetName), $nama) === 0) {
                return $spreadsheet->getSheetByName($sheetName);
            }
        }

        return null;
    }

    private function verifikasiTemplate(Worksheet $lpp): void
    {
        $cek = [
            [self::BARIS_HEADER, self::KOL_NO, 'No'],
            [self::BARIS_HEADER, self::KOL_SPPK, 'No SPPK'],
            [self::BARIS_HEADER, self::KOL_NAMA, 'Nama Pemanfaat'],
            [self::BARIS_HEADER, self::KOL_POKOK, 'Pinjaman (Rp)'],
        ];

        foreach ($cek as [$r, $c, $harap]) {
            $nilai = trim((string) $this->nilai($lpp, $r, $c));
            if (strcasecmp($nilai, $harap) !== 0) {
                throw new \RuntimeException(sprintf(
                    'Template tidak sesuai: sel baris %d kolom %d seharusnya "%s", terbaca "%s". '.
                    'File ini tampaknya bukan template LPP standar kabupaten.',
                    $r, $c, $harap, $nilai
                ));
            }
        }
    }

    private function periodeLaporan(Worksheet $lpp): ?string
    {
        // Baris 4: "Bulan" | "" | ": APRIL 2018"
        $v = trim((string) $this->nilai($lpp, 4, 3));

        return $v !== '' ? ltrim($v, ': ') : null;
    }

    private function saldoPiutangLkn($spreadsheet): ?float
    {
        $lkn = $this->cariSheet($spreadsheet, 'LKN I');
        if (! $lkn) {
            return null;
        }

        $maxRow = min(90, $lkn->getHighestRow());
        for ($r = 1; $r <= $maxRow; $r++) {
            $kode = $this->angka($lkn, $r, 1);
            $nama = (string) $this->nilai($lkn, $r, 2);
            if ($kode === 13.0 && stripos($nama, 'Piutang') !== false) {
                return $this->angka($lkn, $r, 7); // kolom G = saldo akhir debet
            }
        }

        return null;
    }

    private function longgarkanBatas(): void
    {
        $limit = ini_get('memory_limit');
        if ($limit !== false && $limit !== '-1') {
            $bytes = (int) $limit;
            $satuan = strtolower(substr(trim($limit), -1));
            $bytes *= match ($satuan) {
                'g' => 1024 ** 3,
                'm' => 1024 ** 2,
                'k' => 1024,
                default => 1,
            };
            if ($bytes < 512 * 1024 ** 2) {
                @ini_set('memory_limit', '512M');
            }
        }

        if ((int) ini_get('max_execution_time') !== 0) {
            @set_time_limit(180);
        }
    }

    private function nilai(Worksheet $sheet, int $row, int $col)
    {
        $cell = $sheet->getCell([$col, $row]);
        $v = $cell->getValue();

        // Sel berumus: pakai hasil ter-cache dari Excel, JANGAN hitung ulang
        // (mesin kalkulasi sangat lambat dan rumusnya merujuk sheet yang
        // sengaja tidak dimuat).
        if (is_string($v) && str_starts_with($v, '=')) {
            return $cell->getOldCalculatedValue();
        }

        return $v;
    }

    private function angka(Worksheet $sheet, int $row, int $col): ?float
    {
        $v = $this->nilai($sheet, $row, $col);
        if (is_numeric($v)) {
            return (float) $v;
        }

        return null;
    }

    private function tanggal(Worksheet $sheet, int $row, int $col): ?Carbon
    {
        $v = $this->nilai($sheet, $row, $col);
        if (is_numeric($v) && $v > 1000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $v));
            } catch (\Throwable) {
                return null;
            }
        }
        if (is_string($v) && trim($v) !== '') {
            try {
                return Carbon::parse(trim($v));
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
