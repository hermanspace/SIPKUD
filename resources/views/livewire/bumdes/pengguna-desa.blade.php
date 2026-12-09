<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <flux:heading size="xl">Pengguna Desa</flux:heading>
            <flux:heading size="sm" class="mt-2 text-zinc-600 dark:text-zinc-400">
                <strong>Pengelola BUMDes</strong> membuka semua unit dan BUMDes, tanpa mengelola akun.
                <strong>Pengelola Unit</strong> hanya membuka satu unit; untuk unit yang modulnya belum tersedia, baru bisa bekerja setelah modul itu siap.
            </flux:heading>
        </div>
        @unless($formTerbuka)
            <flux:button variant="primary" icon="plus" wire:click="tambah">Tambah Pengguna</flux:button>
        @endunless
    </div>

    @if($formTerbuka)
        <flux:card class="p-6">
            <flux:heading size="lg" class="mb-4">{{ $editId ? 'Ubah pengguna' : 'Pengguna baru' }}</flux:heading>
            <form wire:submit="simpan" class="grid gap-4 sm:grid-cols-2">
                <div><flux:input wire:model="nama" label="Nama" required /><flux:error name="nama" /></div>
                <div><flux:input wire:model="email" type="email" label="Email (untuk login)" required /><flux:error name="email" /></div>
                <div>
                    <flux:select wire:model.live="role" label="Jenis akun" required>
                        <option value="admin_unit">Pengelola Unit (satu unit)</option>
                        <option value="pengelola_bumdes">Pengelola BUMDes (semua unit & BUMDes)</option>
                    </flux:select>
                    <flux:error name="role" />
                </div>
                @if($role === 'admin_unit')
                <div>
                    <flux:select wire:model="unit_usaha_id" label="Unit yang dikelola" required>
                        <option value="">Pilih unit</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->nama_unit }} ({{ $u->labelJenis() }}{{ $u->bisaDimasuki() ? '' : ', segera hadir' }})</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="unit_usaha_id" />
                </div>
                @else
                <div class="text-sm text-zinc-500 sm:pt-7">Mengelola semua unit dan BUMDes.</div>
                @endif
                <div>
                    <flux:input wire:model="password" type="password" :label="$editId ? 'Kata sandi baru (kosongkan bila tidak diganti)' : 'Kata sandi'" autocomplete="new-password" />
                    <flux:error name="password" />
                </div>
                <div><flux:input wire:model="password_confirmation" type="password" label="Ulangi kata sandi" autocomplete="new-password" /></div>
                <div class="flex gap-3 sm:col-span-2 sm:justify-end">
                    <flux:button variant="ghost" wire:click="batal">Batal</flux:button>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:card>
    @endif

    <flux:card class="p-0 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left">Nama</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Jenis akun</th>
                        <th class="px-4 py-3 text-left">Unit</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($akun as $a)
                        <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="au-{{ $a->id }}">
                            <td class="px-4 py-3 font-medium">{{ $a->nama }}</td>
                            <td class="px-4 py-3">{{ $a->email }}</td>
                            <td class="px-4 py-3">{{ \App\Models\User::ROLE_LABELS[$a->role] ?? $a->role }}</td>
                            <td class="px-4 py-3">
                                @if($a->isPengelolaBumdes())
                                    <span class="text-zinc-500">Semua unit & BUMDes</span>
                                @elseif($a->unitUsaha)
                                    <span class="inline-flex items-center gap-2">
                                        <span class="size-2.5 rotate-45" style="background: {{ $a->unitUsaha->warna() }}"></span>
                                        {{ $a->unitUsaha->nama_unit }}
                                    </span>
                                @else
                                    <span class="text-zinc-500">Unit sudah dihapus</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <flux:button size="sm" variant="ghost" wire:click="ubah({{ $a->id }})">Ubah</flux:button>
                                <flux:button size="sm" variant="ghost" class="text-red-600" wire:click="hapus({{ $a->id }})"
                                    wire:confirm="Hapus akun {{ $a->nama }}?">Hapus</flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada pengguna. Admin Desa tetap dapat mengelola semua unit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </flux:card>
</div>
