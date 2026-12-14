<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Anggota {{ $anggota->nama }}</title>
    <style>
        @page { margin: 22px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111; }
        h1 { font-size: 13px; margin: 2px 0 6px; text-align: center; letter-spacing: 2px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 3px 5px; vertical-align: top; }
        .grid td { border: 1px solid #bbb; }
        .grid th { border: 1px solid #999; background: #eee; font-size: 8.5px; }
        .r { text-align: right; } .c { text-align: center; }
        .box { border: 1px solid #111; padding: 6px 8px; margin-bottom: 8px; }
        .pj { margin-top: 10px; page-break-inside: avoid; }
        .pj-head { background: #f3f3f3; border: 1px solid #999; padding: 4px 6px; font-weight: bold; }
        .tertunggak { color: #b00020; font-weight: bold; } .telat { color: #a15c00; }
        .foot { margin-top: 10px; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-usp')
    <h1>KARTU ANGGOTA &amp; RIWAYAT PINJAMAN</h1>

    <table>
        <tr>
            <td style="width:58%">
                <table>
                    <tr><td style="width:32%">Nama</td><td>: <b>{{ $anggota->nama }}</b></td></tr>
                    <tr><td>NIK</td><td>: {{ $anggota->nik }}{{ $anggota->nik_sementara ? ' (sementara)' : '' }}</td></tr>
                    <tr><td>Jenis kelamin</td><td>: {{ $anggota->jenis_kelamin === 'L' ? 'Laki-laki' : ($anggota->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</td></tr>
                    <tr><td>Kelompok</td><td>: {{ $anggota->kelompok->nama_kelompok ?? '-' }}</td></tr>
                    <tr><td>Anggota sejak</td><td>: {{ $anggota->tanggal_gabung?->translatedFormat('d F Y') ?? '-' }}</td></tr>
                </table>
            </td>
            <td style="width:42%">
                <div class="box">
                    <div style="font-size:8.5px; color:#444;">Status per {{ now()->translatedFormat('d F Y') }}</div>
                    <div style="font-size:12px; font-weight:bold;">{{ $status['label'] }}</div>
                    <div>{{ $status['keterangan'] }}</div>
                </div>
                <table>
                    <tr><td>Sudah meminjam</td><td class="r">{{ $ringkasan['kali_meminjam'] }} kali</td></tr>
                    <tr><td>Total pokok dipinjam</td><td class="r">Rp {{ number_format($ringkasan['total_pokok'], 0, ',', '.') }}</td></tr>
                    <tr><td>Pokok + jasa dibayar</td><td class="r">Rp {{ number_format($ringkasan['total_pokok_dibayar'] + $ringkasan['total_jasa_dibayar'], 0, ',', '.') }}</td></tr>
                    <tr><td><b>Sisa pinjaman aktif</b></td><td class="r"><b>Rp {{ number_format($ringkasan['sisa_aktif'], 0, ',', '.') }}</b></td></tr>
                </table>
            </td>
        </tr>
    </table>

    @forelse($pinjaman as $d)
        @php $p = $d['model']; @endphp
        <div class="pj">
            <div class="pj-head">
                Pinjaman ke-{{ $d['urutan'] }} · {{ $p->nomor_pinjaman }}{{ $p->no_sppk ? ' / SPPK '.$p->no_sppk : '' }}
                · {{ $p->tanggal_pinjaman?->format('d/m/Y') }} · Rp {{ number_format($p->jumlah_pinjaman, 0, ',', '.') }}
                · {{ $p->jangka_waktu_bulan }} bln · jasa {{ rtrim(rtrim(number_format((float) $p->jasa_persen, 2, ',', '.'), '0'), ',') }}%/bln
                · <span style="font-weight:normal">{{ $p->status_pinjaman === 'lunas' ? 'LUNAS' : ($d['tunggakan'] > 0 ? 'MENUNGGAK '.$d['tunggakan'].' BLN' : 'AKTIF') }}
                · sisa Rp {{ number_format($d['sisa'], 0, ',', '.') }}{{ $d['impor'] ? ' · data Excel lama' : '' }}</span>
            </div>
            <table class="grid">
                <thead>
                    <tr><th>Ke</th><th>Jatuh tempo</th><th class="r">Pokok</th><th class="r">Jasa</th><th>Tgl bayar</th><th class="r">Dibayar</th><th>Ket.</th></tr>
                </thead>
                <tbody>
                    @foreach($d['jadwal'] as $j)
                        <tr>
                            <td class="c">{{ $j['ke'] }}</td>
                            <td>{{ $j['jatuh_tempo']->format('d/m/Y') }}</td>
                            <td class="r">{{ number_format($j['pokok'], 0, ',', '.') }}</td>
                            <td class="r">{{ number_format($j['jasa'], 0, ',', '.') }}</td>
                            <td>{{ $j['tanggal_bayar']?->format('d/m/Y') ?? '' }}</td>
                            <td class="r">{{ $j['dibayar'] ? number_format($j['dibayar'], 0, ',', '.') : '' }}</td>
                            <td class="{{ $j['status'] }}">{{ ['lunas' => 'Dibayar', 'telat' => 'Telat', 'tertunggak' => 'Tertunggak', 'belum' => ''][$j['status']] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p style="margin-top:12px;">Anggota ini belum pernah meminjam.</p>
    @endforelse

    <div class="foot">Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ $petugas }}. Jadwal: pokok dibagi rata per bulan, jasa tetap per bulan.</div>
</body>
</html>
