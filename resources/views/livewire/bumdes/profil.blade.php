<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Profil BUMDes</flux:heading>
        <flux:heading size="sm" class="mt-2 text-zinc-600 dark:text-zinc-400">
            Badan usaha induk desa. Unit usaha berada di bawahnya dan dikelola dari menu Unit Usaha.
        </flux:heading>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <flux:card class="p-6 lg:col-span-3">
            <form wire:submit="simpan" class="space-y-4">
                <flux:input wire:model="nama" label="Nama BUMDes" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="nomor_badan_hukum" label="Nomor badan hukum" placeholder="Nomor sertifikat Kemenkumham" />
                    <flux:input wire:model="tanggal_berdiri" type="date" label="Tanggal berdiri" />
                    <flux:input wire:model="nama_direktur" label="Direktur / Ketua" />
                    <flux:input wire:model="nama_bendahara" label="Bendahara" />
                    <flux:input wire:model="telepon" label="Telepon" />
                </div>
                <flux:textarea wire:model="alamat" label="Alamat" rows="2" />
                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary">Simpan Profil</flux:button>
                </div>
            </form>
        </flux:card>

        <flux:card class="p-6 lg:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <flux:heading size="lg">Unit usaha</flux:heading>
                <flux:button size="sm" :href="route('unit-usaha.create')" wire:navigate icon="plus">Tambah</flux:button>
            </div>
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach($units as $u)
                    <li class="flex items-center gap-3 py-2.5">
                        <span class="size-3 shrink-0 rotate-45" style="background: {{ $u->warna() }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium">{{ $u->nama_unit }}</div>
                            <div class="text-xs text-zinc-500">
                                {{ $u->labelJenis() }}
                                · {{ $u->bisaDimasuki() ? 'bisa dibuka' : ($u->status !== 'aktif' ? 'nonaktif' : 'segera hadir') }}
                                @if(! is_null($u->jumlah_pinjaman)) · {{ number_format($u->jumlah_pinjaman, 0, ',', '.') }} pinjaman @endif
                                · {{ $u->jumlah_admin }} pengelola unit
                            </div>
                        </div>
                        <flux:button size="sm" variant="ghost" :href="route('unit-usaha.edit', $u->id)" wire:navigate>Ubah</flux:button>
                    </li>
                @endforeach
            </ul>
        </flux:card>
    </div>
</div>
