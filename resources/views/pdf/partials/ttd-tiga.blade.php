{{-- Tiga tanda tangan: $kiri = [jabatan, nama], $tengah, $kanan; $tempatTanggal opsional di atas kolom kanan.
     Disusun per baris agar nama ketiga penanda tangan selalu sejajar. --}}
@php $kolom = [$kiri, $tengah, $kanan]; @endphp
<table style="width:100%; border-collapse:collapse; margin-top:10px; page-break-inside:avoid; font-size:9px;">
    <tr>
        <td style="border:none; width:33%;"></td>
        <td style="border:none; width:34%;"></td>
        <td style="border:none; width:33%; text-align:center;">{{ $tempatTanggal ?? '' }}</td>
    </tr>
    <tr>
        @foreach($kolom as $t)
            <td style="border:none; text-align:center; vertical-align:top;">{{ $t[0] }},</td>
        @endforeach
    </tr>
    <tr>
        @foreach($kolom as $t)
            <td style="border:none; text-align:center; vertical-align:bottom; padding-top:42px;">( {{ $t[1] ?: '................................' }} )</td>
        @endforeach
    </tr>
</table>
