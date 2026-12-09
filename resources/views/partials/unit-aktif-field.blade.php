{{-- Unit usaha terkunci ke unit aktif (konteks unit pengguna desa) --}}
@php $u = \App\Support\UnitAktif::get(); @endphp
<div>
    <flux:label>Unit Usaha</flux:label>
    <div class="mt-2 flex items-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
        <span class="size-2.5 rotate-45" style="background: {{ $u?->warna() ?? '#5b6170' }}"></span>
        {{ $nama ?? $u?->nama_unit ?? '-' }}
    </div>
</div>
