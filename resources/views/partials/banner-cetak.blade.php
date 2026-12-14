{{-- Banner ajakan cetak dokumen setelah transaksi disimpan. Session flash 'cetak' = [judul, keterangan, url, label] --}}
@if(is_array($cetak = session('cetak')))
    <div x-data="{ tampil: true }" x-show="tampil"
         class="mb-6 flex flex-wrap items-center gap-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-100">
        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
            <flux:icon.printer class="size-5" />
        </div>
        <div class="min-w-0 flex-1">
            <p class="font-semibold">{{ $cetak['judul'] ?? 'Transaksi tersimpan.' }}</p>
            @if(!empty($cetak['keterangan']))
                <p class="text-sm opacity-90">{{ $cetak['keterangan'] }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <flux:button variant="primary" icon="printer" :href="$cetak['url']" target="_blank">{{ $cetak['label'] ?? 'Cetak' }}</flux:button>
            <flux:button variant="ghost" size="sm" x-on:click="tampil = false">Tutup</flux:button>
        </div>
    </div>
@endif
