{{-- Tiga tanda tangan: $kiri = [jabatan, nama], $tengah, $kanan; $tempatTanggal opsional di atas kolom kanan --}}
<table style="width:100%; border-collapse:collapse; margin-top:12px; page-break-inside:avoid;">
    <tr>
        @foreach([$kiri, $tengah, $kanan] as $i => $t)
            <td style="border:none; width:33%; text-align:center; font-size:9.5px; vertical-align:top;">
                @if($i === 2 && !empty($tempatTanggal)){{ $tempatTanggal }}<br>@else<br>@endif
                {{ $t[0] }},
                <div style="margin-top:44px;">( {{ $t[1] ?: '................................' }} )</div>
            </td>
        @endforeach
    </tr>
</table>
