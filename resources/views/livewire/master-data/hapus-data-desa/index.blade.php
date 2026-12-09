<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Hapus Data Desa</flux:heading>
        <flux:heading size="sm" class="mt-2 text-zinc-600 dark:text-zinc-400">
            Menghapus permanen seluruh data operasional satu desa, misalnya untuk mengulang impor yang salah.
            Data desa, akun pengguna desa, COA, dan audit log tidak ikut terhapus.
        </flux:heading>
    </div>

    @if($pesanError)
        <div class="p-4 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700">{{ $pesanError }}</div>
    @endif

    @if($hasil)
        <div class="p-4 rounded-lg border border-green-200 bg-green-50 text-sm text-green-800">
            Selesai: {{ number_format(array_sum($hasil), 0, ',', '.') }} baris data dihapus.
            @if($fileBackup)
                Backup sebelum penghapusan tersimpan sebagai <strong>{{ $fileBackup }}</strong>
                dan dapat dipulihkan dari menu <a href="{{ route('backup.index') }}" class="underline" wire:navigate>Backup Database</a>.
            @endif
        </div>
    @endif

    <flux:card class="p-6 space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:select wire:model.live="kecamatanId" label="Kecamatan">
                <option value="">Pilih kecamatan</option>
                @foreach($kecamatanList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama_kecamatan }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="desaId" label="Desa" :disabled="! $kecamatanId">
                <option value="">Pilih desa</option>
                @foreach($desaList as $d)
                    <option value="{{ $d->id }}">{{ $d->nama_desa }}</option>
                @endforeach
            </flux:select>
        </div>

        @if($desa)
            <div>
                <p class="text-sm font-semibold mb-2">Data desa {{ $desa->nama_desa }} (Kec. {{ $desa->kecamatan->nama_kecamatan ?? '-' }}) yang akan dihapus</p>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <tbody>
                            @foreach($ringkasan as $tabel => $r)
                                @php $dipertahankan = $r['pengaturan'] && $pertahankanPengaturan; @endphp
                                <tr class="border-t border-zinc-200 dark:border-zinc-700 {{ $dipertahankan ? 'text-zinc-400' : '' }}">
                                    <td class="px-3 py-1.5">{{ $r['label'] }}</td>
                                    <td class="px-3 py-1.5 text-right font-mono">{{ number_format($r['jumlah'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-1.5 text-xs">{{ $dipertahankan ? 'dipertahankan' : 'dihapus' }}</td>
                                </tr>
                            @endforeach
                            <tr class="border-t border-zinc-200 dark:border-zinc-700 text-zinc-400">
                                <td class="px-3 py-1.5">Akun pengguna desa</td>
                                <td class="px-3 py-1.5 text-right font-mono">{{ $jumlahPengguna }}</td>
                                <td class="px-3 py-1.5 text-xs">dipertahankan</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-2">
                <flux:checkbox wire:model.live="pertahankanPengaturan" label="Pertahankan pengaturan desa (unit usaha, sektor usaha, kelompok, alokasi SHU)" />
                <flux:checkbox wire:model="backupDulu" label="Buat backup database otomatis sebelum menghapus (sangat disarankan)" />
            </div>

            <div class="p-4 rounded-lg border border-red-300 bg-red-50 dark:bg-red-900/20 space-y-3">
                <p class="text-sm text-red-800 dark:text-red-200">
                    <strong>Tindakan ini permanen.</strong> Data yang dihapus hanya bisa dikembalikan dengan memulihkan backup,
                    yang juga mengembalikan seluruh database (semua desa) ke kondisi saat backup dibuat.
                </p>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-64">
                        <flux:input wire:model="konfirmasi" label='Ketik nama desa "{{ $desa->nama_desa }}" untuk konfirmasi' autocomplete="off" />
                        <flux:error name="konfirmasi" />
                    </div>
                    <flux:button variant="danger" wire:click="hapus" wire:loading.attr="disabled"
                        wire:confirm="Hapus seluruh data desa {{ $desa->nama_desa }}? Tindakan ini tidak dapat dibatalkan.">
                        <span wire:loading.remove wire:target="hapus">Hapus Semua Data Desa</span>
                        <span wire:loading wire:target="hapus">Memproses…</span>
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:card>
</div>
