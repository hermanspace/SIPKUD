@php
    $rebung = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='18' viewBox='0 0 28 18'%3E%3Cpath d='M0 18 14 1 28 18z' fill='%23e9b824'/%3E%3Cpath d='M6 18 14 8.5 22 18z' fill='%230b3d2c'/%3E%3Cpath d='M11 18 14 14.5 17 18z' fill='%23f6d77a'/%3E%3C/svg%3E";
    $rebungDn = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='18' viewBox='0 0 28 18'%3E%3Cpath d='M0 0 14 17 28 0z' fill='%23e9b824'/%3E%3Cpath d='M6 0 14 9.5 22 0z' fill='%230b3d2c'/%3E%3Cpath d='M11 0 14 3.5 17 0z' fill='%23f6d77a'/%3E%3C/svg%3E";
    $cengkih = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='26' viewBox='0 0 26 26'%3E%3Cpath d='M13 3 16 10 23 13 16 16 13 23 10 16 3 13 10 10z' fill='none' stroke='%23ffffff' stroke-opacity='.16' stroke-width='1.2'/%3E%3Ccircle cx='13' cy='13' r='1.6' fill='%23ffffff' fill-opacity='.22'/%3E%3C/svg%3E";
    $glyph = [
        'simpan_pinjam' => '<svg viewBox="0 0 56 52" aria-hidden="true"><ellipse cx="22" cy="40" rx="15" ry="5" fill="rgba(255,255,255,.35)"/><rect x="7" y="30" width="30" height="10" fill="rgba(255,255,255,.35)"/><ellipse cx="22" cy="30" rx="15" ry="5" fill="#fff"/><rect x="7" y="20" width="30" height="10" fill="rgba(255,255,255,.6)"/><ellipse cx="22" cy="20" rx="15" ry="5" fill="#fff"/><circle cx="42" cy="15" r="10" fill="#e9b824"/><path d="M42 10v10M39 13h5a2 2 0 0 1 0 4h-4" stroke="#7a5200" stroke-width="2" fill="none"/></svg>',
        'perdagangan' => '<svg viewBox="0 0 56 52" aria-hidden="true"><rect x="18" y="4" width="12" height="7" rx="2" fill="#fff"/><path d="M14 14q10-6 20 0v30q-10 5-20 0z" fill="#fff"/><path d="M14 24h20" stroke="rgba(0,0,0,.18)" stroke-width="3"/><rect x="35" y="30" width="16" height="16" rx="2" fill="rgba(255,255,255,.45)"/><path d="M35 36h16" stroke="rgba(255,255,255,.8)" stroke-width="2"/></svg>',
        'produksi' => '<svg viewBox="0 0 56 52" aria-hidden="true"><path d="M44 14c-14-8-34 2-30 18 2 8 12 12 20 8" fill="none" stroke="#fff" stroke-width="8" stroke-linecap="round"/><path d="M34 40l6 6M34 40l8-1" stroke="#fff" stroke-width="3" stroke-linecap="round"/><circle cx="40" cy="16" r="2.5" fill="#7a3300"/><path d="M46 12l8-6M46 15l9-1" stroke="#ffd9b0" stroke-width="2" stroke-linecap="round"/></svg>',
        'jasa' => '<svg viewBox="0 0 56 52" aria-hidden="true"><rect x="8" y="16" width="22" height="32" rx="5" fill="rgba(255,255,255,.4)"/><rect x="13" y="10" width="12" height="7" rx="2" fill="#fff"/><path d="M8 30h22v13a5 5 0 0 1-5 5H13a5 5 0 0 1-5-5z" fill="#fff"/><path d="M42 6c6 9 9 14 9 19a9 9 0 0 1-18 0c0-5 3-10 9-19z" fill="#fff"/></svg>',
        '' => '<svg viewBox="0 0 56 52" aria-hidden="true"><rect x="10" y="14" width="36" height="30" rx="4" fill="rgba(255,255,255,.45)"/><path d="M10 22h36M24 14v8M32 14v8" stroke="#fff" stroke-width="3"/></svg>',
    ];
    $rumah = '<svg viewBox="0 0 56 52" aria-hidden="true"><path d="M6 24 28 7l22 17z" fill="#e9b824"/><path d="M28 7l-6-5M28 7l6-5M6 24q-5 0-5-6M50 24q5 0 5-6" fill="none" stroke="#f6d77a" stroke-width="2.4" stroke-linecap="round"/><path d="M11 24h34v20H11z" fill="#f4ead2"/><path d="M24 44V32h8v12" fill="#8c1d2f"/></svg>';
    $awan = '<svg class="pu-awan" viewBox="0 0 60 34" aria-hidden="true"><path d="M2 30c6-14 22-14 22-2 0 6-8 6-8 0 0-4 6-4 6 0M24 28c4-16 26-22 32-8 3 7-4 11-8 7-3-3 1-7 4-4" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/></svg>';
@endphp

<div class="pu">
    <style>
        .pu{--bm:#0b3d2c;--gold:#e9b824;--gold2:#f6d77a;--line:#e3e5ea;--muted:#5b6170;--panel:#f5f6f8;--ink:#14161c;--bg:#fff;min-height:100vh;background:var(--bg);color:var(--ink)}
        .dark .pu{--line:#2a2f38;--muted:#a3a9b8;--panel:#171a21;--ink:#eceef3;--bg:#0f1115}
        .pu-serif{font-family:Marcellus,Georgia,serif;font-weight:400}
        .pu-rebung{height:18px;background:url("{!! $rebung !!}") repeat-x left bottom/28px 18px}
        .pu-rebung.dn{background-image:url("{!! $rebungDn !!}");background-position:left top}
        .pu-roof{background:var(--bm);color:#fff}
        .pu-roof-in{max-width:1180px;margin:0 auto;padding:22px max(4vw,16px);display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:18px;align-items:center}
        .pu-roof svg.rumah{width:76px;height:60px}
        .pu-main{max-width:1180px;margin:0 auto;padding:28px max(4vw,16px) 48px}
        .pu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:16px}
        .pu-card{position:relative;text-align:left;border:2px solid var(--line);border-radius:6px 22px 6px 22px;background:var(--bg);overflow:hidden;display:flex;flex-direction:column;transition:transform .15s,border-color .15s;cursor:pointer;width:100%;color:inherit}
        .pu-card:hover{transform:translateY(-2px);border-color:var(--gold)}
        .pu-card.aktif{border-color:var(--gold);box-shadow:0 0 0 2px var(--c)}
        .pu-card[disabled]{cursor:default}
        .pu-card[disabled]:hover{transform:none;border-color:var(--line)}
        .pu-sign{position:relative;background-color:var(--c);background-image:url("{!! $cengkih !!}");background-size:26px 26px;color:#fff;display:flex;align-items:center;justify-content:space-between;padding:12px 14px 20px;min-height:88px}
        .pu-sign::after{content:"";position:absolute;left:0;right:0;bottom:0;height:9px;background:url("{!! $rebung !!}") repeat-x left bottom/14px 9px}
        .pu-sign svg{width:56px;height:52px;flex:none}
        .pu-awan{position:absolute;right:120px;top:8px;width:60px!important;height:34px!important;opacity:.28}
        .pu-jenis{position:relative;z-index:1;font-size:12px;font-weight:700;background:var(--bg);color:var(--c);padding:3px 10px;border-radius:999px;white-space:nowrap}
        .pu-txt{padding:12px 14px 16px;flex:1;display:flex;flex-direction:column;gap:6px}
        .pu-nm{font-size:19px;line-height:1.25}
        .pu-fg{display:flex;gap:14px;flex-wrap:wrap;font-size:13px;color:var(--muted)}
        .pu-fg span{white-space:nowrap}
        .pu-fg b{color:var(--ink)}
        .pu-cta{margin-top:auto;padding-top:8px;font-size:14px;font-weight:700;color:var(--c)}
        .pu-segera{position:absolute;inset:auto 12px 12px auto;font-size:12px;font-weight:700;background:var(--panel);color:var(--muted);padding:4px 10px;border-radius:999px;border:1px solid var(--line)}
        .pu-card[disabled] .pu-sign{filter:saturate(.55)}
        .pu-head{display:flex;flex-wrap:wrap;gap:8px 24px;align-items:end;justify-content:space-between;margin-bottom:18px}
        .pu-out{font-size:14px;color:var(--muted);text-decoration:underline;background:none;border:0;cursor:pointer}
        @media(max-width:640px){.pu-roof-in{grid-template-columns:auto minmax(0,1fr)}.pu-roof-stat{grid-column:1/-1}}
        @media(prefers-reduced-motion:reduce){.pu-card{transition:none}.pu-card:hover{transform:none}}
    </style>

    <header class="pu-roof">
        <div class="pu-rebung dn" aria-hidden="true"></div>
        <div class="pu-roof-in">
            <svg class="rumah" viewBox="0 0 76 60" aria-hidden="true"><path d="M8 28 38 6l30 22z" fill="#e9b824"/><path d="M16 27 38 11l22 16z" fill="#0b3d2c"/><path d="M38 6 30 0M38 6l8-6" stroke="#f6d77a" stroke-width="3" stroke-linecap="round"/><path d="M8 28q-6-1-7-8q4 3 9 3M68 28q6-1 7-8q-4 3-9 3" fill="none" stroke="#f6d77a" stroke-width="2.6" stroke-linecap="round"/><path d="M14 28h48v22H14z" fill="#f4ead2"/><path d="M14 50h48v4H14z" fill="#8c1d2f"/><path d="M33 50V35h10v15" fill="#8c1d2f"/><path d="M19 33h8v8h-8zM49 33h8v8h-8z" fill="#0f6b45"/><path d="M18 54v6M58 54v6M38 54v6" stroke="#f4ead2" stroke-width="3"/></svg>
            <div>
                <div class="text-sm opacity-85">Selamat datang, {{ $user->nama }} · {{ \App\Models\User::ROLE_LABELS[$user->role] ?? $user->role }}</div>
                <div class="pu-serif text-2xl leading-tight">{{ $bumdes->nama }} · Desa {{ $user->desa?->nama_desa }}</div>
            </div>
            <div class="pu-roof-stat text-right text-sm opacity-90 max-sm:text-left">
                <div class="text-xl font-bold" style="color:var(--gold2)">{{ $units->count() }} unit usaha</div>
                {{ $units->filter->bisaDimasuki()->count() }} sudah bisa dibuka
            </div>
        </div>
        <div class="pu-rebung" aria-hidden="true"></div>
    </header>

    <main class="pu-main">
        @if(session('pesan_unit'))
            <div class="mb-4 p-3 rounded-lg border border-amber-200 bg-amber-50 text-sm text-amber-800">{{ session('pesan_unit') }}</div>
        @endif

        <div class="pu-head">
            <div>
                <h1 class="pu-serif text-3xl">Pilih unit yang akan dikerjakan</h1>
                <p class="text-sm" style="color:var(--muted)">Unit lain akan bisa dibuka setelah modulnya siap.</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="pu-out">Keluar</button>
            </form>
        </div>

        <div class="pu-grid">
            @if($bolehBumdes)
                <button type="button" class="pu-card {{ \App\Support\UnitAktif::isBumdes() ? 'aktif' : '' }}" style="--c:var(--bm)" wire:click="masukBumdes">
                    <span class="pu-sign">{!! $awan !!}{!! $rumah !!}<span class="pu-jenis">BUMDes</span></span>
                    <span class="pu-txt">
                        <span class="pu-nm pu-serif">BUMDes (semua unit)</span>
                        <span class="pu-fg" style="white-space:normal">Profil BUMDes, unit usaha, pengguna desa, laporan gabungan</span>
                        <span class="pu-cta">Buka BUMDes &rarr;</span>
                    </span>
                </button>
            @endif

            @foreach($units as $u)
                @php $boleh = \App\Support\UnitAktif::bolehMasuk($user, $u); @endphp
                <button type="button" wire:key="unit-{{ $u->id }}" class="pu-card {{ $unitAktifId === $u->id ? 'aktif' : '' }}" style="--c:{{ $u->warna() }}"
                    @if($boleh) wire:click="masuk({{ $u->id }})" @else disabled aria-disabled="true" @endif>
                    <span class="pu-sign">{!! $awan !!}{!! $glyph[$u->jenis_unit ?? ''] ?? $glyph[''] !!}<span class="pu-jenis">{{ $u->labelJenis() }}</span></span>
                    <span class="pu-txt">
                        <span class="pu-nm pu-serif">{{ $u->nama_unit }}</span>
                        @if(isset($statistik[$u->id]))
                            <span class="pu-fg">@foreach($statistik[$u->id] as [$angka, $label])<span><b>{{ $angka }}</b> {{ $label }}</span>@endforeach</span>
                        @elseif($u->deskripsi)
                            <span class="pu-fg">{{ \Illuminate\Support\Str::limit($u->deskripsi, 70) }}</span>
                        @endif
                        @if($boleh)
                            <span class="pu-cta">{{ $unitAktifId === $u->id ? 'Sedang dibuka · lanjutkan' : 'Masuk ke unit' }} &rarr;</span>
                        @endif
                    </span>
                    @unless($boleh)
                        <span class="pu-segera">{{ $u->status !== 'aktif' ? 'Nonaktif' : ($u->jenis_unit ? 'Segera hadir' : 'Atur jenis di BUMDes') }}</span>
                    @endunless
                </button>
            @endforeach

        </div>
    </main>
</div>
