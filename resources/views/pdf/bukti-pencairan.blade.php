@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => number_format((float) $n, 0, ',', '.');
    $a = $p->anggota;
    $tanggal = $p->tanggal_pinjaman->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Pencairan {{ $nomor }}</title>
    <style>
        @page { margin: 20px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 2px 4px; vertical-align: top; }
        .judul { text-align: center; font-size: 12px; font-weight: bold; letter-spacing: 2px; margin-top: 2px; }
        .nomor { text-align: center; font-size: 8.5px; margin-bottom: 8px; }
        .salinan { color: #b91c1c; border: 1.5px solid #b91c1c; padding: 1px 6px; font-size: 9px; letter-spacing: 2px; font-weight: bold; }
        .label { width: 34%; color: #333; }
        .kotak { border: 1px solid #111; padding: 6px 8px; margin: 6px 0; }
        .besar { font-size: 13px; font-weight: bold; }
        .jadwal th { background: #eee; border: 1px solid #999; font-size: 8px; }
        .jadwal td { border: 1px solid #bbb; font-size: 8px; padding: 1.5px 4px; }
        .jadwal tfoot td { font-weight: bold; background: #f5f5f5; }
        .kanan { text-align: right; }
        .tengah { text-align: center; }
        .pernyataan { margin-top: 6px; text-align: justify; line-height: 1.35; }
        .kaki { margin-top: 8px; font-size: 7.5px; color: #666; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-usp')

    <div class="judul">BUKTI PENCAIRAN PINJAMAN @if($salinan)&nbsp;<span class="salinan">SALINAN</span>@endif</div>
    <div class="nomor">No. {{ $nomor }}</div>

    <table>
        <tr><td class="label">Nama peminjam</td><td>: <strong>{{ $a->nama ?? '-' }}</strong></td></tr>
        <tr><td class="label">NIK</td><td>: {{ $a->nik ?? '-' }}{{ ($a->nik_sementara ?? false) ? ' (sementara)' : '' }}</td></tr>
        @if($a?->kelompok)<tr><td class="label">Kelompok</td><td>: {{ $a->kelompok->nama_kelompok }}</td></tr>@endif
        @if($a?->alamat)<tr><td class="label">Alamat</td><td>: {{ $a->alamat }}</td></tr>@endif
        <tr><td class="label">No. pinjaman</td><td>: {{ $p->nomor_pinjaman }}{{ $p->no_sppk ? ' / SPPK '.$p->no_sppk : '' }}</td></tr>
        @if($p->sektorUsaha)<tr><td class="label">Sektor usaha</td><td>: {{ $p->sektorUsaha->nama }}</td></tr>@endif
        <tr><td class="label">Tanggal pencairan</td><td>: {{ $tanggal }}</td></tr>
    </table>

    <div class="kotak">
        <table>
            <tr>
                <td style="width:50%">Pokok pinjaman<br><span class="besar">{{ $rp($p->jumlah_pinjaman) }}</span></td>
                <td style="width:50%">Angsuran per bulan<br><span class="besar">{{ $rp($angsuranPerBulan) }}</span></td>
            </tr>
            <tr>
                <td>Jangka waktu: <strong>{{ $p->jangka_waktu_bulan }} bulan</strong></td>
                <td>Jasa: <strong>{{ rtrim(rtrim(number_format((float) $p->jasa_persen, 2, ',', '.'), '0'), ',') }}% per bulan</strong></td>
            </tr>
            <tr>
                <td>Total jasa: {{ $rp($totalJasa) }}</td>
                <td>Total kewajiban: <strong>{{ $rp($p->jumlah_pinjaman + $totalJasa) }}</strong></td>
            </tr>
        </table>
        <div style="margin-top:3px; font-style:italic;">Terbilang: {{ $terbilang }}</div>
    </div>

    <table class="jadwal">
        <thead>
            <tr><th style="width:8%">Ke</th><th>Jatuh tempo</th><th class="kanan">Pokok</th><th class="kanan">Jasa</th><th class="kanan">Jumlah</th></tr>
        </thead>
        <tbody>
            @foreach($jadwal as $j)
                <tr>
                    <td class="tengah">{{ $j['ke'] }}</td>
                    <td>{{ $j['jatuh_tempo']->format('d/m/Y') }}</td>
                    <td class="kanan">{{ $angka($j['pokok']) }}</td>
                    <td class="kanan">{{ $angka($j['jasa']) }}</td>
                    <td class="kanan">{{ $angka($j['jumlah']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Jumlah</td>
                <td class="kanan">{{ $angka($p->jumlah_pinjaman) }}</td>
                <td class="kanan">{{ $angka($totalJasa) }}</td>
                <td class="kanan">{{ $angka($p->jumlah_pinjaman + $totalJasa) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="pernyataan">
        Saya yang bertanda tangan di bawah ini menyatakan telah menerima uang pinjaman sebesar&nbsp;<strong>{{ $rp($p->jumlah_pinjaman) }}</strong> dari {{ $unit->nama_unit ?? 'Unit Simpan Pinjam' }} {{ $bumdes->nama ?? '' }}, dan bersedia mengangsur setiap bulan sesuai jadwal di atas.
    </div>

    @include('pdf.partials.ttd-tiga', [
        'tempatTanggal' => ($desa->nama_desa ?? '').', '.$tanggal,
        'kiri' => ['Penerima / Peminjam', $a->nama ?? null],
        'tengah' => ['Kasir / Pengelola', $petugas],
        'kanan' => ['Mengetahui, Ketua/Direktur BUMDes', $bumdes->nama_direktur ?? null],
    ])

    <div class="kaki">
        Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ $petugas }}@if($salinan) · SALINAN — cetakan pertama {{ $pertamaDicetak->translatedFormat('d F Y H:i') }}@endif.
        Jadwal: pokok dibagi rata per bulan, jasa tetap per bulan.
    </div>
</body>
</html>
