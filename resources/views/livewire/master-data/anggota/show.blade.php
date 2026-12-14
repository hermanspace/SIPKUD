@php
    $warnaStatus = [
        'green' => 'bg-green-50 border-green-200 text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-200',
        'sky' => 'bg-sky-50 border-sky-200 text-sky-800 dark:bg-sky-900/20 dark:border-sky-800 dark:text-sky-200',
        'red' => 'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-200',
        'amber' => 'bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-900/20 dark:border-amber-800 dark:text-amber-200',
    ];
    $labelBaris = [
        'lunas' => ['Dibayar', 'text-green-700 dark:text-green-400'],
        'telat' => ['Dibayar telat', 'text-amber-700 dark:text-amber-400'],
        'tertunggak' => ['Tertunggak', 'text-red-700 dark:text-red-400 font-semibold'],
        'belum' => ['Belum jatuh tempo', 'text-zinc-500'],
    ];
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    {{-- Identitas --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <flux:heading size="xl">{{ $anggota->nama }}</flux:heading>
                @if($anggota->nik_sementara)
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">NIK sementara</span>
                @endif
            </div>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                NIK {{ $anggota->nik }}
                · {{ $anggota->jenis_kelamin === 'L' ? 'Laki-laki' : ($anggota->jenis_kelamin === 'P' ? 'Perempuan' : 'JK -') }}
                · Kelompok {{ $anggota->kelompok->nama_kelompok ?? '-' }}
                · Anggota sejak {{ $anggota->tanggal_gabung?->translatedFormat('d F Y') ?? '-' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('anggota.kartu', $anggota->id)" target="_blank" icon="printer">Cetak Kartu Anggota</flux:button>
            @if(auth()->user()->isOperatorDesa() && $status['kode'] === 'bebas' && ! $anggota->nik_sementara)
                <flux:button variant="primary" :href="route('pinjaman.create', ['anggota' => $anggota->id])" wire:navigate icon="plus">Pinjaman Baru</flux:button>
            @endif
        </div>
    </div>

    {{-- Status + ringkasan --}}
    <div class="grid gap-4 lg:grid-cols-4">
        <div class="rounded-xl border p-4 {{ $warnaStatus[$status['warna']] }}">
            <p class="text-xs opacity-80">Status saat ini</p>
            <p class="text-lg font-bold leading-tight">{{ $status['label'] }}</p>
            <p class="mt-1 text-sm">{{ $status['keterangan'] }}</p>
        </div>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:col-span-3">
            <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800">
                <p class="text-xs text-zinc-500">Sudah meminjam</p>
                <p class="text-lg font-bold">{{ $ringkasan['kali_meminjam'] }} kali</p>
            </div>
            <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800">
                <p class="text-xs text-zinc-500">Total pokok dipinjam</p>
                <p class="text-lg font-bold tabular-nums">{{ $rp($ringkasan['total_pokok']) }}</p>
            </div>
            <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800">
                <p class="text-xs text-zinc-500">Pokok + jasa dibayar</p>
                <p class="text-lg font-bold tabular-nums">{{ $rp($ringkasan['total_pokok_dibayar'] + $ringkasan['total_jasa_dibayar']) }}</p>
            </div>
            <div class="rounded-xl bg-indigo-50 p-4 dark:bg-indigo-900/30">
                <p class="text-xs text-zinc-500">Sisa pinjaman aktif</p>
                <p class="text-lg font-bold tabular-nums">{{ $rp($ringkasan['sisa_aktif']) }}</p>
            </div>
        </div>
    </div>

    {{-- Riwayat per pinjaman --}}
    <div class="space-y-4">
        <flux:heading size="lg">Riwayat pinjaman</flux:heading>
        @forelse($pinjaman->reverse() as $d)
            @php $p = $d['model']; @endphp
            <flux:card class="p-0 overflow-hidden" wire:key="pj-{{ $p->id }}">
                <div x-data="{ buka: {{ $p->status_pinjaman === 'aktif' ? 'true' : 'false' }} }">
                    <div class="flex flex-wrap items-center gap-4 p-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">Pinjaman ke-{{ $d['urutan'] }}</span>
                                <a href="{{ route('pinjaman.show', $p->id) }}" wire:navigate class="text-sm text-indigo-600 hover:underline">{{ $p->nomor_pinjaman }}</a>
                                @if($p->status_pinjaman === 'lunas')
                                    <flux:badge size="sm" color="green">Lunas</flux:badge>
                                @elseif($d['tunggakan'] > 0)
                                    <flux:badge size="sm" color="red">Menunggak {{ $d['tunggakan'] }} bln · {{ str_replace('_', ' ', $d['kolektibilitas']) }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="sky">Aktif · lancar</flux:badge>
                                @endif
                                @if($d['impor'])<span class="text-xs text-zinc-500">data dari Excel lama</span>@endif
                            </div>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $p->tanggal_pinjaman?->translatedFormat('d M Y') }} · {{ $rp($p->jumlah_pinjaman) }} · {{ $p->jangka_waktu_bulan }} bulan · jasa {{ rtrim(rtrim(number_format((float) $p->jasa_persen, 2, ',', '.'), '0'), ',') }}%/bln
                                @if($p->sektorUsaha) · {{ $p->sektorUsaha->nama }} @endif
                                @if($d['jatuh_tempo_berikutnya']) · jatuh tempo berikutnya <b>{{ $d['jatuh_tempo_berikutnya']->translatedFormat('d M Y') }}</b> @endif
                            </p>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="h-2 flex-1 rounded-full bg-zinc-200 dark:bg-zinc-700">
                                    <div class="h-2 rounded-full {{ $d['tunggakan'] > 0 ? 'bg-red-500' : 'bg-green-600' }}" style="width: {{ $d['progres'] }}%"></div>
                                </div>
                                <span class="whitespace-nowrap text-xs text-zinc-500">{{ $d['progres'] }}% pokok · sisa {{ $rp($d['sisa']) }}</span>
                            </div>
                        </div>
                        <flux:button size="sm" variant="ghost" x-on:click="buka = !buka">
                            <span x-text="buka ? 'Tutup angsuran' : 'Lihat angsuran'"></span>
                        </flux:button>
                    </div>

                    <div x-show="buka" x-cloak class="border-t border-zinc-200 dark:border-zinc-700 overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-zinc-50 text-xs text-zinc-500 dark:bg-zinc-800">
                                <tr>
                                    <th class="px-3 py-2 text-left">Ke</th>
                                    <th class="px-3 py-2 text-left">Jatuh tempo</th>
                                    <th class="px-3 py-2 text-right">Pokok</th>
                                    <th class="px-3 py-2 text-right">Jasa</th>
                                    <th class="px-3 py-2 text-left">Dibayar</th>
                                    <th class="px-3 py-2 text-right">Jumlah dibayar</th>
                                    <th class="px-3 py-2 text-left">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($d['jadwal'] as $j)
                                    <tr class="border-t border-zinc-100 dark:border-zinc-800">
                                        <td class="px-3 py-1.5">{{ $j['ke'] }}</td>
                                        <td class="px-3 py-1.5 whitespace-nowrap">{{ $j['jatuh_tempo']->format('d/m/Y') }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ number_format($j['pokok'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ number_format($j['jasa'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-1.5 whitespace-nowrap">{{ $j['tanggal_bayar']?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ $j['dibayar'] ? number_format($j['dibayar'], 0, ',', '.') : '-' }}</td>
                                        <td class="px-3 py-1.5 {{ $labelBaris[$j['status']][1] }}">{{ $labelBaris[$j['status']][0] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </flux:card>
        @empty
            <p class="rounded-xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">Anggota ini belum pernah meminjam.</p>
        @endforelse
    </div>
</div>
