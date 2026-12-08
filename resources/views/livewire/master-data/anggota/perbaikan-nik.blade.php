<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <flux:heading size="xl">Perbaikan NIK Anggota</flux:heading>
            <flux:heading size="sm" class="mt-2 text-zinc-600 dark:text-zinc-400">
                Lengkapi NIK asli secara massal lewat Excel. Anggota dengan NIK sementara tidak dapat mengajukan pinjaman baru.
            </flux:heading>
        </div>
        <flux:button wire:navigate href="{{ route('anggota.index') }}" variant="ghost" icon="arrow-left">Kembali ke Anggota</flux:button>
    </div>

    @if($pesanError)
        <div class="p-4 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700">{{ $pesanError }}</div>
    @endif

    @if($hasil)
        <div class="p-4 rounded-lg border border-green-200 bg-green-50 text-sm text-green-800">
            Selesai: {{ $hasil['diperbarui'] }} NIK diperbarui, {{ $hasil['digabung'] }} anggota ganda digabung
            ({{ $hasil['pinjaman_dipindah'] }} pinjaman dipindahkan).
        </div>
    @endif

    <flux:card class="p-6 space-y-4">
        <flux:heading size="lg">1. Unduh Template</flux:heading>
        <p class="text-sm text-zinc-600 dark:text-zinc-400">
            {{ number_format($jumlahSementara) }} dari {{ number_format($jumlahAnggota) }} anggota masih memakai NIK sementara.
            Isi kolom <strong>NIK BARU</strong> (16 digit, format Teks). Jika dua anggota diberi NIK yang sama,
            sistem menganggapnya orang yang sama dan menggabungkan pinjamannya.
        </p>
        <div class="flex flex-wrap items-center gap-4">
            <flux:checkbox wire:model="hanyaSementara" label="Hanya anggota dengan NIK sementara" />
            <flux:button icon="arrow-down-tray" wire:click="unduhTemplate">Unduh Template Excel</flux:button>
        </div>
    </flux:card>

    <flux:card class="p-6 space-y-4">
        <flux:heading size="lg">2. Unggah File yang Sudah Diisi</flux:heading>
        <input type="file" wire:model="uploadFile" accept=".xlsx,.xls"
            class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-zinc-800 file:px-4 file:py-2 file:text-white dark:file:bg-zinc-200 dark:file:text-zinc-900" />
        <div wire:loading wire:target="uploadFile" class="text-sm text-zinc-500">Membaca file…</div>
        <flux:error name="uploadFile" />

        @if($rencana)
            <div class="grid gap-3 sm:grid-cols-4">
                <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/30"><p class="text-xs text-zinc-500">NIK diperbarui</p><p class="text-xl font-bold">{{ $hitung['perbarui'] }}</p></div>
                <div class="p-3 rounded-lg bg-sky-50 dark:bg-sky-900/30"><p class="text-xs text-zinc-500">Anggota digabung</p><p class="text-xl font-bold">{{ $hitung['gabung'] }}</p></div>
                <div class="p-3 rounded-lg bg-zinc-50 dark:bg-zinc-800"><p class="text-xs text-zinc-500">Tidak berubah</p><p class="text-xl font-bold">{{ $hitung['lewati'] }}</p></div>
                <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/30"><p class="text-xs text-zinc-500">Bermasalah (dilewati)</p><p class="text-xl font-bold">{{ $hitung['galat'] }}</p></div>
            </div>

            <div class="overflow-x-auto max-h-[28rem] overflow-y-auto border rounded-lg border-zinc-200 dark:border-zinc-700">
                <table class="min-w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-800 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 text-left">Baris</th>
                            <th class="px-3 py-2 text-left">Nama</th>
                            <th class="px-3 py-2 text-left">NIK Lama</th>
                            <th class="px-3 py-2 text-left">NIK Baru</th>
                            <th class="px-3 py-2 text-left">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rencana as $r)
                            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                                <td class="px-3 py-1.5">{{ $r['baris'] }}</td>
                                <td class="px-3 py-1.5">{{ $r['nama'] }}</td>
                                <td class="px-3 py-1.5 font-mono text-xs">{{ $r['nik_lama'] ?? '-' }}</td>
                                <td class="px-3 py-1.5 font-mono text-xs">{{ $r['nik_baru'] }}</td>
                                <td class="px-3 py-1.5">
                                    @switch($r['aksi'])
                                        @case('perbarui') <flux:badge size="sm" color="green">Perbarui NIK</flux:badge> @break
                                        @case('gabung') <flux:badge size="sm" color="sky">Gabung ke {{ $r['tujuan_nama'] }}</flux:badge> @break
                                        @case('lewati') <flux:badge size="sm" color="zinc">Tidak berubah</flux:badge> @break
                                        @default <flux:badge size="sm" color="red">Dilewati</flux:badge>
                                    @endswitch
                                    @if($r['pesan'])<p class="mt-0.5 text-xs text-zinc-500">{{ $r['pesan'] }}</p>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex gap-3">
                <flux:button variant="primary" wire:click="terapkan" wire:loading.attr="disabled"
                    wire:confirm="Terapkan {{ $hitung['perbarui'] }} perubahan NIK dan {{ $hitung['gabung'] }} penggabungan anggota?"
                    :disabled="$hitung['perbarui'] + $hitung['gabung'] === 0">
                    Terapkan Perbaikan
                </flux:button>
                <flux:button variant="ghost" wire:click="batal">Batal</flux:button>
            </div>
        @endif
    </flux:card>
</div>
