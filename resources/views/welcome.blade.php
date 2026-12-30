<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $pengaturan = \App\Models\Pengaturan::getSettings();
            // Nilai bawaan Pengaturan ("SIPKUD", "Kabupaten") dianggap belum diisi.
            $instansi = filled($pengaturan->nama_instansi) && strcasecmp(trim($pengaturan->nama_instansi), 'SIPKUD') !== 0 ? $pengaturan->nama_instansi : null;
            $daerah = filled($pengaturan->nama_daerah) && strcasecmp(trim($pengaturan->nama_daerah), 'Kabupaten') !== 0 ? $pengaturan->nama_daerah : null;
            $title = $pengaturan->base_title ?: ($instansi ? $instansi.' - SIPKUD' : 'SIPKUD - Sistem Informasi Pelaporan Keuangan USP Desa');
            $stat = \App\Support\StatistikPublik::ambil();
            $angka = fn ($n) => number_format((int) $n, 0, ',', '.');

            // Ornamen Melayu (SVG data URI, emas tipis)
            $rebung = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='12' viewBox='0 0 24 12'%3E%3Cpath d='M0 12 12 0 24 12z' fill='none' stroke='%23e9b824' stroke-width='1'/%3E%3Cpath d='M6 12 12 6 18 12' fill='none' stroke='%23e9b824' stroke-width='1'/%3E%3C/svg%3E";
            $cengkih = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Cpath d='M28 16 31 25 40 28 31 31 28 40 25 31 16 28 25 25z' fill='none' stroke='%23e9b824' stroke-width='1'/%3E%3Ccircle cx='28' cy='28' r='1.6' fill='%23e9b824'/%3E%3Ccircle cx='0' cy='0' r='1.2' fill='%23e9b824'/%3E%3Ccircle cx='56' cy='0' r='1.2' fill='%23e9b824'/%3E%3Ccircle cx='0' cy='56' r='1.2' fill='%23e9b824'/%3E%3Ccircle cx='56' cy='56' r='1.2' fill='%23e9b824'/%3E%3C/svg%3E";
            $awan = '<svg class="awan" viewBox="0 0 64 20" aria-hidden="true"><path d="M2 14c6-10 18-10 18-2 0 5-7 5-7 0 0-3 5-3 5 0M20 12c5-11 24-14 30-4 3 5-3 9-7 6-3-3 1-6 4-4M50 8c4-3 9-3 12 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>';

            $ikon = [
                'pinjam' => 'M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'kas' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
                'laporan' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
                'kolek' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
                'unit' => 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z',
                'impor' => 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5',
            ];
            $fitur = [
                ['pinjam', 'Pinjaman & Angsuran', 'Pencairan, jadwal angsuran, pembayaran, kartu riwayat anggota, bukti pencairan dan kwitansi siap cetak.'],
                ['kas', 'Kas Harian & Jurnal Otomatis', 'Setiap transaksi kas langsung membentuk jurnal berpasangan. Tidak perlu menyusun buku besar secara manual.'],
                ['laporan', 'Laporan Keuangan Standar', 'Neraca Saldo, Laba Rugi, Neraca, Arus Kas, Perubahan Ekuitas, dan LPP UED tersusun otomatis tiap bulan.'],
                ['kolek', 'Kolektibilitas & Tunggakan', 'Pemantauan pinjaman lancar, kurang lancar, diragukan, dan macet beserta NPL untuk tindak lanjut lebih cepat.'],
                ['unit', 'BUMDes Multi Unit', 'Satu BUMDes dengan beberapa unit usaha. Setiap unit punya pengelola dan pembukuan sendiri, laporan bisa digabung.'],
                ['impor', 'Impor Data LAPKEU', 'Riwayat pemanfaat, pinjaman, dan saldo awal dimuat dari file laporan bulanan Excel desa dalam sekali unggah.'],
            ];
            $alur = [
                ['Catat', 'Pengelola unit mencatat pinjaman, angsuran, dan kas harian.'],
                ['Jurnal otomatis', 'Sistem membentuk jurnal dan memperbarui saldo setiap akun.'],
                ['Laporan tersusun', 'Laporan bulanan dan tahunan siap dicetak tanpa rekap manual.'],
                ['Dipantau', 'Kecamatan dan kabupaten memantau perkembangan seluruh desa.'],
            ];
            $peran = [
                ['Dinas PMD Kabupaten', 'Memantau seluruh kecamatan dan desa, mengelola bagan akun dan pengaturan.'],
                ['Kecamatan', 'Memantau dan membina desa di wilayahnya.'],
                ['Admin Desa & BUMDes', 'Mengelola profil BUMDes, unit usaha, dan akun pengelola.'],
                ['Pengelola Unit', 'Mencatat transaksi harian dan mencetak laporan unitnya.'],
            ];
            $laporan = ['Neraca Saldo', 'Laba Rugi', 'Neraca', 'Arus Kas', 'Perubahan Ekuitas', 'LPP UED', 'Buku Kas', 'Buku Memorial', 'Laporan Akhir USP', 'Kolektibilitas', 'Kartu Anggota', 'Kwitansi Angsuran'];
        @endphp

        <title>{{ $title }}</title>
        <meta name="description" content="Sistem Informasi Pelaporan Keuangan Unit Simpan Pinjam (USP/UED-SP) dan BUMDes: pinjaman, kas, jurnal otomatis, dan laporan keuangan desa.">

        @if($pengaturan->favicon)
            <link rel="icon" href="{{ asset('storage/' . $pengaturan->favicon) }}" type="image/x-icon">
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            .rebung { height: 12px; background: url("{!! $rebung !!}") repeat-x center / 24px 12px; opacity: .35; }
            .cengkih { background-image: url("{!! $cengkih !!}"); background-size: 56px 56px; }
            .awan { width: 52px; height: 16px; color: #e9b824; opacity: .7; flex: none; }
            .keluang { position: relative; }
            .keluang::before, .keluang::after { content: ""; position: absolute; width: 18px; height: 18px; border-color: rgba(233, 184, 36, .55); pointer-events: none; }
            .keluang::before { top: 8px; left: 8px; border-top: 1.5px solid; border-left: 1.5px solid; border-top-left-radius: 6px; }
            .keluang::after { bottom: 8px; right: 8px; border-bottom: 1.5px solid; border-right: 1.5px solid; border-bottom-right-radius: 6px; }
            @media (prefers-reduced-motion: reduce) { .animate-pulse { animation: none; } }
        </style>
    </head>
    <body class="min-h-screen bg-[#0b1230] text-zinc-100 antialiased">
        {{-- Latar --}}
        <div class="fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-gradient-to-br from-[#0b1230] via-[#111a44] to-[#1d1647]"></div>
            <div class="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-blue-600/20 blur-3xl animate-pulse"></div>
            <div class="absolute -bottom-32 -right-24 h-[28rem] w-[28rem] rounded-full bg-violet-600/20 blur-3xl animate-pulse" style="animation-delay: 1.5s"></div>
        </div>

        {{-- Navigasi --}}
        <header class="sticky top-0 z-30 border-b border-white/5 bg-[#0b1230]/70 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a href="#" class="flex items-center gap-3">
                    @if($pengaturan->logo_instansi)
                        <img src="{{ asset('storage/' . $pengaturan->logo_instansi) }}" alt="" class="h-9 w-auto">
                    @else
                        <span class="flex size-9 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-violet-600 shadow-lg shadow-blue-900/40">
                            <x-app-logo-icon class="size-5 fill-current text-white" />
                        </span>
                    @endif
                    <span class="leading-tight">
                        <span class="block text-sm font-bold tracking-wide">SIPKUD</span>
                        @if($instansi)<span class="block text-xs text-zinc-400">{{ $instansi }}</span>@endif
                    </span>
                </a>
                <nav class="hidden items-center gap-7 text-sm text-zinc-300 md:flex">
                    <a href="#fitur" class="hover:text-white">Fitur</a>
                    <a href="#alur" class="hover:text-white">Alur Kerja</a>
                    <a href="#pengguna" class="hover:text-white">Pengguna</a>
                    <a href="#laporan" class="hover:text-white">Laporan</a>
                </nav>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold hover:bg-white/15">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold hover:bg-white/15">Masuk</a>
                @endauth
            </div>
            <div class="rebung"></div>
        </header>

        <main>
            {{-- Hero --}}
            <section class="relative overflow-hidden">
                <div class="cengkih absolute inset-0 opacity-[0.07]" aria-hidden="true"></div>
                <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-[1.1fr_0.9fr]">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-amber-400/30 bg-amber-400/10 px-3 py-1 text-xs font-medium text-amber-200">
                            <span class="size-1.5 rounded-full bg-amber-300"></span>
                            {{ $daerah ? 'Pemerintah '.$daerah : 'Untuk BUMDes & Unit Simpan Pinjam Desa' }}
                        </span>
                        <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                            Sistem Informasi Pelaporan
                            <span class="bg-gradient-to-r from-blue-400 via-indigo-300 to-violet-400 bg-clip-text text-transparent">Keuangan USP Desa</span>
                        </h1>
                        <p class="mt-5 max-w-xl text-base leading-relaxed text-zinc-300">
                            Satu tempat untuk mencatat pinjaman, angsuran, dan kas harian Unit Simpan Pinjam (USP/UED-SP) serta unit usaha BUMDes.
                            Jurnal terbentuk otomatis dan laporan keuangan siap kapan saja, sehingga desa, kecamatan, dan kabupaten melihat data yang sama.
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-xl bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-600 px-7 py-3 text-sm font-semibold shadow-lg shadow-indigo-900/40 transition hover:brightness-110">Masuk ke Dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-xl bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-600 px-7 py-3 text-sm font-semibold shadow-lg shadow-indigo-900/40 transition hover:brightness-110">Masuk ke SIPKUD</a>
                            @endauth
                            <a href="#fitur" class="rounded-xl border border-white/15 px-6 py-3 text-sm font-semibold text-zinc-200 hover:bg-white/5">Lihat fitur</a>
                        </div>
                        <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-zinc-400">
                            @foreach(['Jurnal otomatis', 'Format laporan LKN', 'Data per unit usaha'] as $poin)
                                <li class="flex items-center gap-2">
                                    <svg class="size-4 text-amber-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/></svg>
                                    {{ $poin }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Ilustrasi alur dokumen (bukan data nyata) --}}
                    <div class="keluang rounded-2xl border border-white/10 bg-white/[0.04] p-6 shadow-2xl shadow-black/30 backdrop-blur" aria-hidden="true">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Satu transaksi, semua laporan</p>
                            <span class="rounded-full bg-emerald-400/10 px-2 py-0.5 text-[11px] font-medium text-emerald-300">otomatis</span>
                        </div>
                        <div class="mt-5 rounded-xl border border-white/10 bg-[#0b1230]/60 p-4">
                            <p class="text-xs text-zinc-400">Transaksi</p>
                            <p class="mt-1 text-sm font-semibold">Pembayaran angsuran ke-6</p>
                            <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                                <div class="rounded-lg bg-white/5 px-3 py-2"><span class="text-zinc-400">Debet</span><br>Kas</div>
                                <div class="rounded-lg bg-white/5 px-3 py-2"><span class="text-zinc-400">Kredit</span><br>Piutang &amp; Pendapatan Jasa</div>
                            </div>
                        </div>
                        <div class="my-3 flex justify-center text-amber-300/70">
                            <svg class="size-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 0 1 .75.75v10.638l3.96-4.158a.75.75 0 1 1 1.08 1.04l-5.25 5.5a.75.75 0 0 1-1.08 0l-5.25-5.5a.75.75 0 1 1 1.08-1.04l3.96 4.158V3.75A.75.75 0 0 1 10 3Z" clip-rule="evenodd"/></svg>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach(['Buku Kas', 'Neraca Saldo', 'Laba Rugi', 'Neraca', 'Kolektibilitas', 'Kartu Anggota'] as $l)
                                <div class="flex items-center gap-2 rounded-lg border border-white/10 bg-white/[0.03] px-3 py-2">
                                    <span class="size-1.5 rotate-45 bg-amber-300"></span>{{ $l }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- Cakupan --}}
            @if($stat)
                <section class="border-y border-white/5 bg-white/[0.02]">
                    <div class="mx-auto grid max-w-6xl grid-cols-2 gap-6 px-4 py-10 sm:px-6 md:grid-cols-4">
                        @foreach([['kecamatan', 'Kecamatan'], ['desa', 'Desa'], ['unit', 'Unit usaha aktif'], ['pemanfaat', 'Pemanfaat terdaftar']] as [$k, $label])
                            <div class="text-center">
                                <p class="text-3xl font-bold tabular-nums text-white">{{ $angka($stat[$k]) }}</p>
                                <p class="mt-1 text-sm text-zinc-400">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Fitur --}}
            <section id="fitur" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
                <div class="flex items-center gap-3">{!! $awan !!}<p class="text-sm font-semibold uppercase tracking-wider text-amber-300">Fitur utama</p></div>
                <h2 class="mt-3 max-w-2xl text-3xl font-bold tracking-tight">Pembukuan unit simpan pinjam dari pencatatan sampai laporan</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($fitur as [$i, $judul, $isi])
                        <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-6 transition hover:border-amber-300/30 hover:bg-white/[0.05]">
                            <span class="flex size-11 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500/20 to-violet-500/20 text-blue-300 ring-1 ring-white/10">
                                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon[$i] }}"/></svg>
                            </span>
                            <h3 class="mt-4 font-semibold text-white">{{ $judul }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ $isi }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Alur kerja --}}
            <section id="alur" class="scroll-mt-20 border-y border-white/5 bg-white/[0.02]">
                <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                    <div class="flex items-center gap-3">{!! $awan !!}<p class="text-sm font-semibold uppercase tracking-wider text-amber-300">Alur kerja</p></div>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight">Dicatat sekali di desa, terbaca sampai kabupaten</h2>
                    <ol class="mt-10 grid gap-5 md:grid-cols-4">
                        @foreach($alur as $n => [$judul, $isi])
                            <li class="relative rounded-2xl border border-white/10 bg-[#0b1230]/50 p-6">
                                <span class="flex size-9 items-center justify-center rounded-full border border-amber-300/50 text-sm font-bold text-amber-200">{{ $n + 1 }}</span>
                                <h3 class="mt-4 font-semibold text-white">{{ $judul }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ $isi }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- Pengguna --}}
            <section id="pengguna" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
                <div class="grid gap-12 lg:grid-cols-2">
                    <div>
                        <div class="flex items-center gap-3">{!! $awan !!}<p class="text-sm font-semibold uppercase tracking-wider text-amber-300">Pengguna</p></div>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight">Setiap tingkat melihat sesuai kewenangannya</h2>
                        <p class="mt-4 leading-relaxed text-zinc-400">
                            Akses diatur per peran dan wilayah. Pengelola unit hanya membuka unitnya sendiri, admin desa mengelola seluruh unit BUMDes,
                            sementara kecamatan dan kabupaten memantau tanpa mengubah pembukuan desa.
                        </p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach($peran as [$judul, $isi])
                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
                                <h3 class="font-semibold text-white">{{ $judul }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ $isi }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Laporan --}}
            <section id="laporan" class="scroll-mt-20 border-t border-white/5 bg-white/[0.02]">
                <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                    <div class="flex items-center gap-3">{!! $awan !!}<p class="text-sm font-semibold uppercase tracking-wider text-amber-300">Keluaran</p></div>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight">Laporan dan dokumen yang dihasilkan</h2>
                    <div class="mt-8 flex flex-wrap gap-3">
                        @foreach($laporan as $l)
                            <span class="rounded-full border border-white/10 bg-white/[0.04] px-4 py-2 text-sm text-zinc-200">{{ $l }}</span>
                        @endforeach
                    </div>

                    <div class="keluang mt-14 flex flex-col items-start justify-between gap-6 rounded-2xl border border-white/10 bg-gradient-to-r from-blue-600/20 via-indigo-600/20 to-violet-600/20 p-8 md:flex-row md:items-center">
                        <div>
                            <h3 class="text-xl font-semibold text-white">Sudah punya akun?</h3>
                            <p class="mt-1 text-sm text-zinc-300">Akun dibuat oleh admin desa atau Dinas PMD kabupaten. Hubungi admin bila belum memiliki akun.</p>
                        </div>
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-xl bg-white px-6 py-3 text-sm font-semibold text-[#111a44] hover:bg-zinc-100">Masuk ke Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-xl bg-white px-6 py-3 text-sm font-semibold text-[#111a44] hover:bg-zinc-100">Masuk</a>
                        @endauth
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-white/5">
            <div class="rebung"></div>
            <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 text-sm text-zinc-400 sm:px-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="font-semibold text-zinc-200">SIPKUD @if($instansi)<span class="font-normal text-zinc-400">· {{ $instansi }}</span>@endif</p>
                    @if($pengaturan->alamat || $pengaturan->telepon)
                        <p class="mt-1">{{ $pengaturan->alamat }}@if($pengaturan->alamat && $pengaturan->telepon) · @endif{{ $pengaturan->telepon ? 'Telp. '.$pengaturan->telepon : '' }}</p>
                    @endif
                </div>
                <p>&copy; {{ now()->year }} {{ $daerah ?? 'SIPKUD' }}. Sistem Informasi Pelaporan Keuangan USP Desa.</p>
            </div>
        </footer>
    </body>
</html>
