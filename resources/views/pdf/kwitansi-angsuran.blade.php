@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $tglBayar = $a->tanggal_bayar?->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $nomor }}</title>
    <style>
        @page { margin: 16px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111; }
        .judul { text-align: center; font-size: 13px; font-weight: bold; letter-spacing: 3px; margin: 0 0 1px; }
        .nomor { text-align: center; font-size: 8.5px; margin-bottom: 6px; }
        .salinan { color: #b91c1c; border: 1.5px solid #b91c1c; padding: 1px 6px; font-size: 9px; letter-spacing: 2px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 4px; vertical-align: top; }
        .label { width: 30%; color: #333; }
        .rincian td { border-bottom: 1px dotted #999; }
        .kanan { text-align: right; }
        .total td { font-weight: bold; border-top: 1px solid #111; border-bottom: none; }
        .terbilang { margin-top: 5px; padding: 4px 8px; border: 1px solid #111; font-style: italic; }
        .status { margin-top: 5px; padding: 4px 8px; background: #f3f4f6; }
        .merah { color: #b91c1c; font-weight: bold; }
        .hijau { color: #047857; font-weight: bold; }
        .cap { position: absolute; top: 268px; left: 215px; border: 4px solid #047857; color: #047857;
               font-size: 30px; font-weight: bold; letter-spacing: 8px; padding: 2px 14px; opacity: 0.4;
               transform: rotate(-14deg); }
        .kaki { margin-top: 4px; font-size: 7.5px; color: #666; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-usp')

    @if($lunas)<div class="cap">LUNAS</div>@endif

    <div class="judul">KWITANSI ANGSURAN @if($salinan)&nbsp;<span class="salinan">SALINAN</span>@endif</div>
    <div class="nomor">No. {{ $nomor }}</div>

    <table>
        <tr>
            <td style="width:55%">
                <table>
                    <tr><td class="label">Telah terima dari</td><td>: <strong>{{ $pinjaman->anggota->nama ?? '-' }}</strong></td></tr>
                    <tr><td class="label">NIK</td><td>: {{ $pinjaman->anggota->nik ?? '-' }}{{ ($pinjaman->anggota->nik_sementara ?? false) ? ' (sementara)' : '' }}</td></tr>
                    <tr><td class="label">No. Pinjaman</td><td>: {{ $pinjaman->nomor_pinjaman }}{{ $pinjaman->no_sppk ? ' / SPPK '.$pinjaman->no_sppk : '' }}</td></tr>
                    <tr><td class="label">Untuk pembayaran</td><td>: Angsuran ke-{{ $a->angsuran_ke }} dari {{ $pinjaman->jangka_waktu_bulan }}</td></tr>
                    <tr><td class="label">Tanggal bayar</td><td>: {{ $tglBayar }}</td></tr>
                </table>
            </td>
            <td style="width:45%">
                <table class="rincian">
                    <tr><td>Pokok</td><td class="kanan">{{ $rp($a->pokok_dibayar) }}</td></tr>
                    <tr><td>Jasa</td><td class="kanan">{{ $rp($a->jasa_dibayar) }}</td></tr>
                    <tr><td>Denda</td><td class="kanan">{{ $rp($a->denda_dibayar) }}</td></tr>
                    <tr class="total"><td>Jumlah</td><td class="kanan">{{ $rp($a->total_dibayar) }}</td></tr>
                    <tr><td style="color:#555">Sisa pokok pinjaman</td><td class="kanan" style="color:#555">{{ $rp($sisaPokok) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="terbilang">Terbilang: {{ $terbilang }}</div>

    <div class="status">
        Status setelah pembayaran ini:
        @if($lunas)
            <span class="hijau">PINJAMAN LUNAS</span> — terima kasih.
        @else
            @if($tunggakan > 0)
                <span class="merah">Menunggak {{ $tunggakan }} bulan</span>,
            @else
                <span class="hijau">Lancar</span>,
            @endif
            sisa {{ $sisaKali }} kali angsuran.
            @if($berikutnya)
                Jatuh tempo berikutnya <strong>{{ $berikutnya['jatuh_tempo']->translatedFormat('d F Y') }}</strong>
                ({{ $rp($berikutnya['jumlah']) }}).
            @endif
        @endif
    </div>

    @include('pdf.partials.ttd-tiga', [
        'tempatTanggal' => ($desa->nama_desa ?? '').', '.$tglBayar,
        'kiri' => ['Penyetor', $pinjaman->anggota->nama ?? null],
        'tengah' => ['Penerima / Kasir', $petugas],
        'kanan' => ['Mengetahui, Ketua/Direktur BUMDes', $bumdes->nama_direktur ?? null],
    ])

    <div class="kaki">
        Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ $petugas }}@if($salinan) · SALINAN — cetakan pertama {{ $pertamaDicetak->translatedFormat('d F Y H:i') }}@endif.
    </div>
</body>
</html>
