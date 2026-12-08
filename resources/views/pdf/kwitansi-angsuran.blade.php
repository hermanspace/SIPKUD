<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $nomor }}</title>
    <style>
        @page { margin: 18px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        .kepala { border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 8px; }
        .kepala h1 { font-size: 13px; margin: 0; }
        .kepala p { margin: 1px 0; font-size: 9px; color: #444; }
        .judul { text-align: center; font-size: 14px; font-weight: bold; letter-spacing: 3px; margin: 4px 0 2px; }
        .nomor { text-align: center; font-size: 9px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2.5px 4px; vertical-align: top; }
        .label { width: 28%; color: #333; }
        .rincian td { border-bottom: 1px dotted #999; }
        .kanan { text-align: right; }
        .total td { font-weight: bold; border-top: 1px solid #111; border-bottom: none; }
        .terbilang { margin-top: 6px; padding: 5px 8px; border: 1px solid #111; font-style: italic; }
        .ttd td { text-align: center; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="kepala">
        <h1>{{ $pengaturan->nama_instansi ?? 'SIPKUD' }} — USP/UED-SP {{ $pinjaman->desa->nama_desa ?? '' }}</h1>
        <p>Kecamatan {{ $pinjaman->desa->kecamatan->nama_kecamatan ?? '-' }} · {{ $pengaturan->nama_daerah ?? '' }}</p>
    </div>

    <div class="judul">KWITANSI</div>
    <div class="nomor">No. {{ $nomor }}</div>

    <table>
        <tr>
            <td style="width:55%">
                <table>
                    <tr><td class="label">Telah terima dari</td><td>: <strong>{{ $pinjaman->anggota->nama ?? '-' }}</strong></td></tr>
                    <tr><td class="label">NIK</td><td>: {{ $pinjaman->anggota->nik ?? '-' }}{{ ($pinjaman->anggota->nik_sementara ?? false) ? ' (sementara)' : '' }}</td></tr>
                    <tr><td class="label">No. Pinjaman</td><td>: {{ $pinjaman->nomor_pinjaman }}{{ $pinjaman->no_sppk ? ' / SPPK '.$pinjaman->no_sppk : '' }}</td></tr>
                    <tr><td class="label">Untuk pembayaran</td><td>: Angsuran ke-{{ $a->angsuran_ke }} dari {{ $pinjaman->jangka_waktu_bulan }}</td></tr>
                    <tr><td class="label">Tanggal bayar</td><td>: {{ $a->tanggal_bayar?->translatedFormat('d F Y') }}</td></tr>
                </table>
            </td>
            <td style="width:45%">
                <table class="rincian">
                    <tr><td>Pokok</td><td class="kanan">Rp {{ number_format($a->pokok_dibayar, 0, ',', '.') }}</td></tr>
                    <tr><td>Jasa</td><td class="kanan">Rp {{ number_format($a->jasa_dibayar, 0, ',', '.') }}</td></tr>
                    <tr><td>Denda</td><td class="kanan">Rp {{ number_format($a->denda_dibayar, 0, ',', '.') }}</td></tr>
                    <tr class="total"><td>Jumlah</td><td class="kanan">Rp {{ number_format($a->total_dibayar, 0, ',', '.') }}</td></tr>
                    <tr><td style="color:#555">Sisa pokok pinjaman</td><td class="kanan" style="color:#555">Rp {{ number_format($sisaPokok, 0, ',', '.') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="terbilang">Terbilang: {{ $terbilang }}</div>

    <table class="ttd" style="margin-top:10px">
        <tr>
            <td style="width:50%">Penyetor,</td>
            <td style="width:50%">{{ $pinjaman->desa->nama_desa ?? '' }}, {{ $a->tanggal_bayar?->translatedFormat('d F Y') }}<br>Penerima / Kasir,</td>
        </tr>
        <tr>
            <td style="padding-top:42px">( {{ $pinjaman->anggota->nama ?? '................................' }} )</td>
            <td style="padding-top:42px">( {{ $petugas ?: '................................' }} )</td>
        </tr>
    </table>
</body>
</html>
