<x-layouts.app.sidebar :title="$title ?? null">
    <flux:main>
        @include('partials.banner-cetak')
        {{ $slot }}
    </flux:main>
</x-layouts.app.sidebar>
