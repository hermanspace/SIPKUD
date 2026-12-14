{{-- Kop dokumen unit simpan pinjam. Variabel: $bumdes, $desa, $unit (opsional) --}}
<table style="width:100%; border-bottom:2px solid #111; margin-bottom:8px;">
    <tr>
        <td style="border:none; padding:0 0 6px 0;">
            <div style="font-size:12px; font-weight:bold;">{{ $bumdes->nama ?? 'BUMDes' }}</div>
            <div style="font-size:9px; color:#444;">
                {{ $unit->nama_unit ?? 'Unit Simpan Pinjam' }} · Desa {{ $desa->nama_desa ?? '' }}
                @if($desa?->kecamatan) · Kec. {{ $desa->kecamatan->nama_kecamatan }} @endif
                @if($bumdes?->telepon) · Telp. {{ $bumdes->telepon }} @endif
            </div>
        </td>
    </tr>
</table>
