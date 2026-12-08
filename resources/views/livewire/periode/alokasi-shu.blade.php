<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Alokasi SHU</flux:heading>
        <flux:heading size="sm" class="mt-2 text-zinc-600 dark:text-zinc-400">
            Pembagian Sisa Hasil Usaha desa ini sesuai kesepakatan musyawarah. Persentase disimpan per tahun buku
            dan dipakai di Tutup Tahun, Laporan Akhir USP, CALK, dan Laporan Tahunan.
        </flux:heading>
    </div>

    <flux:card class="p-6">
        <div class="mb-4 grid gap-4 md:grid-cols-3">
            <flux:select wire:model.live="tahun" label="Tahun Buku">
                @for($y = (int) now()->format('Y') + 1; $y >= 2018; $y--)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </flux:select>
        </div>

        @if($sumber === 'tahun_sebelumnya')
            <div class="mb-4 p-3 rounded-lg border border-amber-200 bg-amber-50 text-sm text-amber-800">
                Alokasi tahun {{ $tahun }} belum disimpan. Yang tampil adalah alokasi tahun {{ $tahunSumber }}
                dan itu yang dipakai laporan sampai Anda menyimpan alokasi untuk tahun {{ $tahun }}.
            </div>
        @elseif($sumber === 'standar')
            <div class="mb-4 p-3 rounded-lg border border-amber-200 bg-amber-50 text-sm text-amber-800">
                Desa ini belum pernah mengatur alokasi SHU. Yang tampil adalah template standar;
                sesuaikan dengan hasil musyawarah desa lalu simpan.
            </div>
        @else
            <div class="mb-4 p-3 rounded-lg border border-green-200 bg-green-50 text-sm text-green-800">
                Alokasi tahun {{ $tahun }} sudah disimpan.
            </div>
        @endif

        @error('items')
            <div class="mb-4 p-3 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-3 py-2 text-left w-10">No</th>
                        <th class="px-3 py-2 text-left">Komponen</th>
                        <th class="px-3 py-2 text-right w-36">Persen (%)</th>
                        <th class="px-3 py-2 text-right w-48">Simulasi {{ $tahun }}</th>
                        <th class="px-3 py-2 w-12"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $i => $item)
                        <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="alokasi-{{ $i }}">
                            <td class="px-3 py-2 align-top">{{ $i + 1 }}</td>
                            <td class="px-3 py-2 align-top">
                                <flux:input wire:model.blur="items.{{ $i }}.nama" placeholder="mis. Jasa Anggota" />
                                @error("items.$i.nama") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </td>
                            <td class="px-3 py-2 align-top">
                                <flux:input type="number" step="0.01" min="0" max="100" class="text-right"
                                    wire:model.live.debounce.400ms="items.{{ $i }}.persen" />
                                @error("items.$i.persen") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </td>
                            <td class="px-3 py-2 align-top text-right whitespace-nowrap">
                                @if($labaBersih > 0 && is_numeric($item['persen'] ?? null))
                                    Rp {{ number_format($labaBersih * (float) $item['persen'] / 100, 0, ',', '.') }}
                                @else
                                    <span class="text-zinc-400">-</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 align-top text-right">
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="hapus({{ $i }})" aria-label="Hapus komponen" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-zinc-300 dark:border-zinc-600 font-semibold">
                        <td class="px-3 py-2"></td>
                        <td class="px-3 py-2">Total</td>
                        <td class="px-3 py-2 text-right {{ abs($total - 100) > 0.001 ? 'text-red-600' : 'text-green-700' }}">
                            {{ rtrim(rtrim(number_format($total, 2, ',', '.'), '0'), ',') }}%
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            @if($labaBersih > 0)
                                Rp {{ number_format($labaBersih * $total / 100, 0, ',', '.') }}
                            @endif
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <p class="mt-3 text-xs text-zinc-500">
            Laba (SHU) bersih {{ $tahun }} menurut pembukuan saat ini:
            <strong>Rp {{ number_format($labaBersih, 0, ',', '.') }}</strong>.
            @if($labaBersih <= 0) SHU yang rugi atau nol tidak dibagi. @endif
            Total persentase harus tepat 100%.
        </p>

        <div class="mt-6 flex flex-wrap gap-3">
            <flux:button icon="plus" wire:click="tambah">Tambah Komponen</flux:button>
            <flux:button variant="ghost" wire:click="pakaiStandar">Isi dengan Template Standar</flux:button>
            <flux:spacer />
            <flux:button variant="primary" wire:click="simpan" wire:loading.attr="disabled">
                Simpan Alokasi {{ $tahun }}
            </flux:button>
        </div>
    </flux:card>
</div>
