@php($isDark = request()->cookie('theme') === 'dark')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $isDark ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" id="theme-color" content="{{ $isDark ? '#161513' : '#f7f4ee' }}">
    <title>@yield('title', __('Terjadi kesalahan')) · TelUFound</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/favicon.png">
    <link rel="preload" href="/fonts/instrument-sans-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/newsreader-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <script src="/theme-init.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col bg-paper text-ink">
    <header class="border-b border-line">
        <div class="container-page flex h-16 items-center justify-between gap-2">
            <a href="{{ route('home') }}" class="rounded-md" aria-label="{{ __('TelUFound, kembali ke beranda') }}">
                <x-logo />
            </a>
            <div class="flex items-center gap-1.5">
                <x-theme-toggle />
                <x-locale-switcher />
            </div>
        </div>
    </header>

    <main class="flex flex-1 items-center">
        <div class="container-page grid gap-10 py-16 md:grid-cols-[0.8fr_1.2fr] md:items-center">
            <div>
                <p class="font-display text-[5rem] leading-none text-ink/10 sm:text-[7rem]" aria-hidden="true">@yield('code')</p>
            </div>

            <div class="max-w-xl border-t border-line pt-8 md:border-l md:border-t-0 md:pl-10 md:pt-0">
                <p class="eyebrow">TelUFound</p>
                <h1 class="mt-2 text-3xl leading-tight sm:text-4xl">@yield('heading')</h1>
                <p class="mt-4 text-sm leading-relaxed text-muted">@yield('message')</p>

                <div class="mt-7 flex flex-wrap gap-2">
                    <a href="{{ route('home') }}" class="btn-primary">{{ __('Kembali ke beranda') }}</a>
                    <a href="{{ route('items.index') }}" class="btn-secondary">{{ __('Cari barang') }}</a>
                </div>
            </div>
        </div>
    </main>

    <footer class="border-t border-line">
        <div class="container-page py-4 text-xs text-faint">
            &copy; {{ now()->year }} TelUFound.
        </div>
    </footer>
</body>
</html>
