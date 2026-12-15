<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Impor Data Historis</flux:heading>
        <flux:heading size="sm" class="mt-2 text-zinc-600 dark:text-zinc-400">
            Muat riwayat pemanfaat dan pinjaman dari file Excel laporan bulanan (LAPKEU) UED-SP
        </flux:heading>
    </div>

    @if($pesanError)
        <div class="p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 rounded-lg text-sm">
            {{ $pesanError }}
        </div>
    @endif

    {{-- Langkah 1: Unggah --}}
    @if($step === 1)
        <flux:card class="space-y-4">
            <flux:heading size="lg">1. Unggah File Excel</flux:heading>
            <div class="text-sm text-zinc-600 dark:text-zinc-400 space-y-1">
                <p>Gunakan <b>file laporan bulan terakhir</b> desa Anda (format .xls/.xlsx template kabupaten, mis. <i>LAPKEU NOVEMBER 2026.xls</i>). Sheet <b>LPP USP</b> (atau LPP-UEK pada template lama) di dalamnya sudah memuat seluruh riwayat kumulatif, jadi cukup satu file.</p>
                <p>Yang akan diimpor: data anggota (dengan NIK sementara), seluruh pinjaman (aktif dan lunas), riwayat angsuran, serta <b>saldo awal semua akun</b> dari Neraca Percobaan (LKN I): kas, bank, piutang, inventaris, titipan, modal, serta pendapatan dan biaya tahun berjalan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-100">
                <span class="flex-1 min-w-60"><b>Template standar:</b> sheet LPP USP dan LKN I dengan susunan kolom yang sama seperti LAPKEU, dikunci agar seragam, dilengkapi petunjuk dan sheet CEK. File LAPKEU asli desa juga tetap bisa langsung diunggah.</span>
                <flux:button size="sm" icon="arrow-down-tray" :href="route('impor-historis.template')">Unduh template standar (.xlsx)</flux:button>
            </div>
            <div>
                <input type="file" wire:model="uploadFile" accept=".xls,.xlsx"
                    class="block w-full text-sm text-zinc-600 dark:text-zinc-300 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-indigo-700" />
                <flux:error name="uploadFile" />
                <div wire:loading wire:target="uploadFile" class="mt-2 text-sm text-indigo-600">Mengunggah dan membaca file…</div>
            </div>
        </flux:card>
    @endif

    {{-- Langkah 2: Tinjau --}}
    @if($step === 2)
        <flux:card class="space-y-4">
            <flux:heading size="lg">2. Tinjau Hasil Pembacaan @if($periode)<span class="text-zinc-500 font-normal">— periode {{ $periode }}</span>@endif</flux:heading>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="p-4 rounded-lg bg-indigo-50 dark:bg-indigo-900/30">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Pinjaman terbaca</p>
                    <p class="text-2xl font-bold">{{ number_format($ringkasan['jumlah_pinjaman'] ?? 0) }}</p>
                    <p class="text-xs text-zinc-500">{{ number_format($ringkasan['jumlah_aktif'] ?? 0) }} aktif · {{ number_format($ringkasan['jumlah_lunas'] ?? 0) }} lunas</p>
                </div>
                <div class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-900/30">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Anggota (orang)</p>
                    <p class="text-2xl font-bold">{{ number_format($this->perkiraanAnggota) }}</p>
                    <p class="text-xs text-zinc-500">
                        @if($this->perkiraanAnggota !== (int) ($ringkasan['jumlah_anggota'] ?? 0))
                            {{ number_format($ringkasan['jumlah_anggota'] ?? 0) }} nama berbeda di file, disesuaikan verifikasi nama ·
                        @endif
                        NIK sementara, dilengkapi belakangan
                    </p>
                </div>
                <div class="p-4 rounded-lg bg-sky-50 dark:bg-sky-900/30">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Total pokok tersalurkan</p>
                    <p class="text-xl font-bold">Rp {{ number_format($ringkasan['total_pokok'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-4 rounded-lg bg-amber-50 dark:bg-amber-900/30">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Sisa piutang (akan dijurnal)</p>
                    <p class="text-xl font-bold">Rp {{ number_format($ringkasan['total_sisa_pokok'] ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>

            {{-- Kontrol silang LPP vs LKN I --}}
            @if(($kontrol['cocok'] ?? null) === true)
                <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-200">
                    ✔ Pemeriksaan silang <b>COCOK</b>: total sisa pinjaman di sheet LPP sama dengan saldo akun Piutang di Neraca Percobaan (LKN I) — Rp {{ number_format($kontrol['saldo_piutang_lkn'], 0, ',', '.') }}. File sehat.
                </div>
            @elseif(($kontrol['cocok'] ?? null) === false)
                <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-sm text-red-800 dark:text-red-200">
                    ✘ Pemeriksaan silang <b>TIDAK COCOK</b>: sisa pinjaman LPP = Rp {{ number_format($kontrol['sisa_lpp'], 0, ',', '.') }}, saldo Piutang LKN I = Rp {{ number_format($kontrol['saldo_piutang_lkn'], 0, ',', '.') }}
                    (selisih Rp {{ number_format(abs($kontrol['sisa_lpp'] - $kontrol['saldo_piutang_lkn']), 0, ',', '.') }}).
                    File Excel Anda kemungkinan mengandung salah salin saldo. Impor tetap bisa dilanjutkan (memakai angka LPP), tetapi sebaiknya periksa dulu file-nya.
                </div>
            @else
                <div class="p-3 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 text-sm text-zinc-600 dark:text-zinc-300">
                    Sheet LKN I tidak ditemukan — pemeriksaan silang dilewati.
                </div>
            @endif

            @if(count($galat))
                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 text-sm">
                    <p class="font-semibold text-amber-800 dark:text-amber-200 mb-1">{{ count($galat) }} baris dilewati:</p>
                    <ul class="list-disc ml-5 text-amber-700 dark:text-amber-300 max-h-40 overflow-y-auto">
                        @foreach($galat as $g)<li>{{ $g }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- Verifikasi nama: Excel lama tidak punya NIK --}}
            @php
                $grupMirip = collect($kelompokGanda)->where('jenis', 'mirip');
                $grupSenama = collect($kelompokGanda)->where('jenis', 'senama');
            @endphp
            @if($grupMirip->isNotEmpty() || $grupSenama->isNotEmpty())
                <flux:separator />
                <div>
                    <flux:heading size="sm">Verifikasi nama ({{ count($kelompokGanda) }} kelompok perlu dicek)</flux:heading>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">
                        File Excel tidak memuat NIK, jadi sistem mengenali orang dari nama dan jenis kelamin.
                        Periksa kelompok di bawah bersama pengelola yang mengenal pemanfaat. Bila tidak diubah, setiap nama masuk sebagai orang sendiri.
                    </p>
                </div>

                @if($grupMirip->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-sm font-semibold">Nama mirip ({{ $grupMirip->count() }}) — tentukan per nama</p>
                        <p class="text-xs text-zinc-500">
                            Setiap nama diputuskan sendiri: biarkan <em>Orang sendiri</em>, atau pilih <em>Sama dengan …</em> bila itu orang yang sama.
                            Nama lain di kelompok yang sama tidak ikut terpengaruh.
                        </p>
                        <div class="max-h-[32rem] overflow-y-auto space-y-2 pr-1">
                            @foreach($grupMirip as $g)
                                @php
                                    $pilihan = $tujuan[$g['kunci']] ?? [];
                                    $adaGabung = collect($pilihan)->contains(fn ($v) => $v !== '' && $v !== null);
                                    $normalGanda = collect($g['anggota'])->countBy('normal')->filter(fn ($n) => $n > 1);
                                @endphp
                                <div wire:key="grup-{{ $g['kunci'] }}" class="p-3 rounded-lg border {{ $adaGabung ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-900/20' : 'border-zinc-200 dark:border-zinc-700' }}">
                                    <table class="w-full text-sm">
                                        @foreach($g['anggota'] as $i => $a)
                                            <tr wire:key="grup-{{ $g['kunci'] }}-{{ $i }}" class="align-middle">
                                                <td class="py-1 pr-3">
                                                    <span class="font-medium">{{ $a['nama'] }}</span>
                                                    <span class="text-zinc-500">({{ $a['jenis_kelamin'] ?? '-' }})</span>
                                                    @if($a['jumlah_pinjaman']) · {{ $a['jumlah_pinjaman'] }} pinjaman @endif
                                                    @if($a['di_sistem']) <flux:badge size="sm" color="sky">sudah di sistem</flux:badge> @endif
                                                    @if($normalGanda->has($a['normal'])) <flux:badge size="sm" color="amber">ejaan sama</flux:badge> @endif
                                                </td>
                                                <td class="py-1 w-64">
                                                    @if($a['hanya_sistem'])
                                                        <span class="text-xs text-zinc-500">anggota lama, bisa dipilih sebagai tujuan</span>
                                                    @else
                                                        <flux:select wire:model.live="tujuan.{{ $g['kunci'] }}.{{ $i }}" size="sm">
                                                            <option value="">Orang sendiri</option>
                                                            @foreach($g['anggota'] as $j => $b)
                                                                @if($j !== $i)
                                                                    <option value="{{ $j }}">Sama dengan {{ $b['nama'] }}{{ $b['di_sistem'] ? ' (di sistem)' : '' }}</option>
                                                                @endif
                                                            @endforeach
                                                        </flux:select>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($grupSenama->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-sm font-semibold">Nama sama, masa pinjaman tumpang tindih ({{ $grupSenama->count() }}) — centang bila sebenarnya orang berbeda</p>
                        <div class="max-h-96 overflow-y-auto space-y-2 pr-1">
                            @foreach($grupSenama as $g)
                                <div wire:key="grup-{{ $g['kunci'] }}" class="p-3 rounded-lg border {{ ($pisah[$g['kunci']] ?? false) ? 'border-amber-300 bg-amber-50 dark:bg-amber-900/20' : 'border-zinc-200 dark:border-zinc-700' }}">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="text-sm">
                                            <p class="font-medium">{{ $g['anggota'][0]['nama'] }} <span class="text-zinc-500">({{ $g['anggota'][0]['jenis_kelamin'] ?? '-' }})</span></p>
                                            <ul class="text-zinc-600 dark:text-zinc-400">
                                                @foreach($g['pinjaman'] as $p)
                                                    <li>SPPK {{ $p['no_sppk'] }}@if(!empty($p['ke'])) <span class="text-zinc-400">(pinjaman ke-{{ $p['ke'] }} menurut Excel)</span>@endif · {{ \Carbon\Carbon::parse($p['tanggal'])->format('d/m/Y') }} · {{ $p['tenor'] }} bln · Rp {{ number_format($p['pokok'], 0, ',', '.') }} {{ $p['lunas'] ? '(lunas)' : '' }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <flux:checkbox wire:model.live="pisah.{{ $g['kunci'] }}" label="Orang berbeda, pisahkan" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

            <flux:separator />

            <flux:heading size="sm">Pengaturan pembukuan saldo awal</flux:heading>
            <div class="grid gap-4 sm:grid-cols-3">
                @if(\App\Support\UnitAktif::id())
                    @include('partials.unit-aktif-field')
                @else
                <div>
                    <flux:select wire:model="unit_usaha_id" label="Unit Usaha">
                        @foreach($units as $u)<option value="{{ $u->id }}">{{ $u->nama_unit }}</option>@endforeach
                    </flux:select>
                    <flux:error name="unit_usaha_id" />
                </div>
                @endif
                @if($pakaiLkn)
                <div>
                    <flux:input type="date" wire:model="tanggal_saldo" label="Tanggal saldo awal" />
                    <flux:error name="tanggal_saldo" />
                    <p class="mt-1 text-xs text-zinc-500">Akhir bulan laporan. Transaksi berikutnya dicatat di SIPKUD mulai bulan sesudahnya.</p>
                </div>
                @endif
                @unless($pakaiLkn)
                <div>
                    <flux:select wire:model="akun_piutang_id" label="Akun Piutang (Debit)">
                        @foreach($akunAset as $a)<option value="{{ $a->id }}">{{ $a->kode_akun }} - {{ $a->nama_akun }}</option>@endforeach
                    </flux:select>
                    <flux:error name="akun_piutang_id" />
                </div>
                <div>
                    <flux:select wire:model="akun_modal_id" label="Akun Modal (Kredit)">
                        @foreach($akunEkuitas as $a)<option value="{{ $a->id }}">{{ $a->kode_akun }} - {{ $a->nama_akun }}</option>@endforeach
                    </flux:select>
                    <flux:error name="akun_modal_id" />
                </div>
                @endunless
            </div>

            @if(count($lkn))
                @php
                    $sa = $this->saldoAwal;
                    $angka = fn ($n) => number_format((float) $n, fmod((float) $n, 1) != 0 ? 2 : 0, ',', '.');
                @endphp
                <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700 space-y-3">
                    @if($lknSudahAda)
                        <p class="text-sm text-amber-700 dark:text-amber-300">Saldo awal dari Neraca Percobaan sudah pernah dibukukan untuk unit ini, jadi tidak dibukukan lagi. Impor hanya menambah pinjaman yang belum ada.</p>
                    @else
                        <flux:checkbox wire:model.live="pakaiLkn" label="Bukukan saldo awal semua akun dari Neraca Percobaan (LKN I) — disarankan" />
                        <p class="text-xs text-zinc-500">
                            Kas, bank, piutang, inventaris, titipan, modal, serta pendapatan dan biaya Januari s.d. bulan laporan dicatat sekaligus pada tanggal saldo awal,
                            sehingga Neraca dan Laba Rugi SIPKUD langsung sama dengan Excel. Bila tidak dicentang, hanya saldo piutang yang dijurnal (lawan akun modal).
                        </p>
                    @endif

                    @if($pakaiLkn)
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-zinc-200 text-left text-xs text-zinc-500 dark:border-zinc-700">
                                        <th class="py-2 pr-3">Kode</th>
                                        <th class="py-2 pr-3">Akun di Excel (LKN I)</th>
                                        <th class="py-2 pr-3 text-right">Debit</th>
                                        <th class="py-2 pr-3 text-right">Kredit</th>
                                        <th class="py-2">Akun SIPKUD</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lkn as $b)
                                        <tr wire:key="lkn-{{ $b['kode'] }}" class="border-b border-zinc-100 dark:border-zinc-800 {{ empty($petaAkun[$b['kode']]) ? 'bg-red-50 dark:bg-red-900/20' : '' }}">
                                            <td class="py-1.5 pr-3 text-zinc-500">{{ $b['kode'] }}</td>
                                            <td class="py-1.5 pr-3">{{ $b['nama'] }}</td>
                                            <td class="py-1.5 pr-3 text-right tabular-nums">{{ $b['debit'] ? $angka($b['debit']) : '' }}</td>
                                            <td class="py-1.5 pr-3 text-right tabular-nums">{{ $b['kredit'] ? $angka($b['kredit']) : '' }}</td>
                                            <td class="py-1.5 min-w-64">
                                                <flux:select wire:model.live="petaAkun.{{ $b['kode'] }}" size="sm">
                                                    <option value="">— pilih akun —</option>
                                                    @foreach($akunPerTipe[$b['tipe']] ?? [] as $a)
                                                        <option value="{{ $a->id }}">{{ $a->kode_akun }} - {{ $a->nama_akun }}</option>
                                                    @endforeach
                                                </flux:select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="font-semibold">
                                        <td></td>
                                        <td class="py-2 pr-3">Jumlah</td>
                                        <td class="py-2 pr-3 text-right tabular-nums">{{ $angka($sa['total_debit']) }}</td>
                                        <td class="py-2 pr-3 text-right tabular-nums">{{ $angka($sa['total_kredit']) }}</td>
                                        <td class="py-2 text-xs font-normal">
                                            @if(count($sa['belum_dipetakan']))
                                                <span class="text-red-600">{{ count($sa['belum_dipetakan']) }} baris belum dipilih akunnya</span>
                                            @elseif(abs($sa['selisih']) > 1)
                                                <span class="text-red-600">Tidak seimbang: selisih Rp {{ number_format($sa['selisih'], 2, ',', '.') }}</span>
                                            @else
                                                <span class="text-emerald-600">✔ Seimbang{{ abs($sa['selisih']) >= 0.01 ? ' (pembulatan Rp '.number_format(abs($sa['selisih']), 2, ',', '.').' ke akun modal)' : '' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="text-xs text-zinc-500">Hanya bagian Unit Simpan Pinjam (USP) yang dibukukan. Bagian "Simpan Pinjam (SP)" di bawahnya dilewati karena modul simpanan belum tersedia.</p>
                    @endif
                </div>
            @endif

            <div class="flex gap-3">
                <flux:button variant="primary" wire:click="jalankan" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="jalankan">Tulis ke SIPKUD</span>
                    <span wire:loading wire:target="jalankan">Memproses… mohon tunggu</span>
                </flux:button>
                <flux:button variant="ghost" wire:click="batal">Batal</flux:button>
            </div>
            <p class="text-xs text-zinc-500">Aman diulang: pinjaman dengan No SPPK yang sudah pernah diimpor akan dilewati otomatis.</p>
        </flux:card>
    @endif

    {{-- Langkah 3: Hasil --}}
    @if($step === 3)
        <flux:card class="space-y-4">
            <flux:heading size="lg">3. Impor Selesai</flux:heading>
            <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <tbody>
                    <tr><td class="px-4 py-2">Anggota baru dibuat</td><td class="px-4 py-2 text-right font-semibold">{{ number_format($hasil['anggota_baru'] ?? 0) }}</td></tr>
                    <tr><td class="px-4 py-2">Terhubung ke anggota yang sudah ada</td><td class="px-4 py-2 text-right font-semibold">{{ number_format($hasil['anggota_terhubung'] ?? 0) }}</td></tr>
                    <tr><td class="px-4 py-2">Pinjaman diimpor</td><td class="px-4 py-2 text-right font-semibold">{{ number_format($hasil['pinjaman_baru'] ?? 0) }}</td></tr>
                    <tr><td class="px-4 py-2">Pinjaman dilewati (sudah pernah diimpor)</td><td class="px-4 py-2 text-right font-semibold">{{ number_format($hasil['pinjaman_dilewati'] ?? 0) }}</td></tr>
                    <tr><td class="px-4 py-2">Baris riwayat angsuran dibuat</td><td class="px-4 py-2 text-right font-semibold">{{ number_format($hasil['angsuran_dibuat'] ?? 0) }}</td></tr>
                    @if(isset($hasil['saldo_awal_lkn']))
                        <tr class="border-t border-zinc-200 dark:border-zinc-700">
                            <td class="px-4 py-2">Saldo awal semua akun dari Neraca Percobaan @if(!empty($hasil['nomor_jurnal']))<span class="text-xs text-zinc-500">({{ $hasil['nomor_jurnal'] }})</span>@endif</td>
                            <td class="px-4 py-2 text-right font-semibold">Rp {{ number_format($hasil['saldo_awal_lkn'], 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2">Saldo awal kas (Buku Kas)</td>
                            <td class="px-4 py-2 text-right font-semibold">Rp {{ number_format($hasil['saldo_kas_awal'] ?? 0, 2, ',', '.') }}</td>
                        </tr>
                    @else
                        <tr class="border-t border-zinc-200 dark:border-zinc-700">
                            <td class="px-4 py-2">Saldo awal piutang dijurnal @if(!empty($hasil['nomor_jurnal']))<span class="text-xs text-zinc-500">({{ $hasil['nomor_jurnal'] }})</span>@endif</td>
                            <td class="px-4 py-2 text-right font-semibold">Rp {{ number_format($hasil['sisa_pokok_dijurnal'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            </div>
            <div class="p-3 rounded-lg bg-sky-50 dark:bg-sky-900/30 border border-sky-200 dark:border-sky-800 text-sm text-sky-800 dark:text-sky-200">
                <b>Langkah selanjutnya:</b> lengkapi NIK anggota hasil impor secara bertahap di menu Anggota (bertanda "NIK sementara") — pinjaman baru untuk anggota tersebut terbuka setelah NIK diisi. Periksa juga Laporan Kolektibilitas dan Neraca Saldo Anda.
            </div>
            <div class="flex gap-3">
                <flux:button :href="route('anggota.index')" wire:navigate variant="primary">Buka Daftar Anggota</flux:button>
                <flux:button :href="route('laporan.kolektibilitas')" wire:navigate variant="ghost">Lihat Kolektibilitas</flux:button>
                <flux:button wire:click="batal" variant="ghost">Impor File Lain</flux:button>
            </div>
        </flux:card>
    @endif
</div>
