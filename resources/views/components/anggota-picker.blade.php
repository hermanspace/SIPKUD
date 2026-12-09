{{-- Searchable dropdown pemilih anggota untuk komponen Livewire.
     Ketik nama atau NIK untuk memfilter.
     Pemakaian: <x-anggota-picker :anggota="$anggota" />  (entangle ke $anggota_id) --}}
@props(['anggota', 'label' => 'Anggota', 'model' => 'anggota_id'])

<div x-data="{
    search: '',
    open: false,
    selectedId: @entangle($model).live,
    daftar: {{ $anggota->map(fn ($a) => [
        'id' => $a->id,
        'nama' => $a->nama,
        'nik' => (string) $a->nik,
        'sementara' => (bool) $a->nik_sementara,
        'kelompok' => $a->kelompok?->nama_kelompok,
    ])->values()->toJson() }},
    get tersaring() {
        const q = this.search.trim().toLowerCase();
        const hasil = q
            ? this.daftar.filter(a => a.nama.toLowerCase().includes(q) || a.nik.includes(q))
            : this.daftar;
        return hasil.slice(0, 100);
    },
    get jumlahCocok() {
        const q = this.search.trim().toLowerCase();
        return q ? this.daftar.filter(a => a.nama.toLowerCase().includes(q) || a.nik.includes(q)).length : this.daftar.length;
    },
    get terpilih() {
        return this.daftar.find(a => a.id == this.selectedId) || null;
    },
    pilih(id) {
        this.selectedId = id;
        this.open = false;
        this.search = '';
    }
}" class="relative" @keydown.escape="open = false">
    <label class="block text-sm font-medium mb-1 text-zinc-700 dark:text-zinc-200">{{ $label }} <span class="text-red-500">*</span></label>
    <button type="button" @click="open = !open; $nextTick(() => $refs.cari?.focus())"
        class="w-full flex items-center justify-between gap-2 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 py-2 text-sm text-left">
        <span class="truncate" :class="terpilih ? '' : 'text-zinc-400'">
            <span x-text="terpilih ? terpilih.nama : 'Pilih anggota...'"></span>
            <span x-show="terpilih" class="text-zinc-500" x-text="terpilih ? ' · ' + terpilih.nik : ''"></span>
        </span>
        <svg class="w-4 h-4 shrink-0 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
        </svg>
    </button>
    <div x-show="open" x-cloak @click.away="open = false"
        class="absolute z-20 mt-1 w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 shadow-lg">
        <div class="p-2 border-b border-zinc-200 dark:border-zinc-700">
            <input type="text" x-ref="cari" x-model="search"
                @keydown.enter.prevent="tersaring.length && pilih(tersaring[0].id)"
                placeholder="Ketik nama atau NIK anggota..."
                class="w-full rounded-md border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm" />
        </div>
        <div class="max-h-64 overflow-y-auto">
            <template x-for="a in tersaring" :key="a.id">
                <button type="button" @click="pilih(a.id)"
                    class="w-full px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-700"
                    :class="a.id == selectedId ? 'bg-indigo-50 dark:bg-indigo-900/40 font-medium' : ''">
                    <span class="flex items-center justify-between gap-2">
                        <span class="truncate" x-text="a.nama"></span>
                        <span x-show="a.sementara" class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">NIK sementara</span>
                    </span>
                    <span class="block text-xs text-zinc-500" x-text="a.nik + (a.kelompok ? ' · ' + a.kelompok : '')"></span>
                </button>
            </template>
            <div x-show="tersaring.length === 0" class="px-3 py-2 text-sm text-zinc-500">Tidak ada anggota yang cocok</div>
            <div x-show="jumlahCocok > tersaring.length" class="px-3 py-2 text-xs text-zinc-500 border-t border-zinc-200 dark:border-zinc-700"
                x-text="'Menampilkan 100 dari ' + jumlahCocok + ' anggota. Ketik lebih spesifik.'"></div>
        </div>
    </div>
</div>
