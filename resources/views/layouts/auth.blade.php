@php($isDark = request()->cookie('theme') === 'dark')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $isDark ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" id="theme-color" content="{{ $isDark ? '#161513' : '#f7f4ee' }}">
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/favicon.png">
    <link rel="preload" href="/fonts/instrument-sans-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/newsreader-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <script src="/theme-init.js"></script>
    <title>@yield('title', __('Masuk')) · TelUFound</title>
    <meta name="description" content="@yield('meta_description', __('Masuk ke TelUFound dengan email kampus Telkom University.'))">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-paper text-ink">
    <a href="#auth-main" class="skip-link">{{ __('Lewati ke formulir') }}</a>

    <div class="grid min-h-dvh lg:grid-cols-[1fr_1fr]">
        <aside class="hidden flex-col justify-between border-r border-line bg-raised p-10 lg:flex xl:p-14">
            <a href="{{ route('home') }}" class="w-fit" aria-label="{{ __('TelUFound, kembali ke beranda') }}">
                <x-logo />
            </a>

            <div class="max-w-md">
                <p class="eyebrow flex items-center gap-2">
                    <span class="pin-dot" aria-hidden="true"></span>
                    {{ __('Ruang temu kampus') }}
                </p>
                <p class="mt-4 font-display text-4xl leading-tight text-ink xl:text-5xl">
                    {{ __('Barang hilang punya jalan pulang') }}
                </p>
                <p class="mt-5 text-sm leading-relaxed text-muted">
                    {{ __('Satu papan untuk laporan kehilangan dan temuan di Telkom University. Foto disensor, kontak pelapor tertera langsung.') }}
                </p>
            </div>

            <p class="text-xs text-faint">Telkom University</p>
        </aside>

        <main id="auth-main" class="flex min-h-dvh flex-col">
            <div class="flex items-center justify-between gap-2 px-5 py-4 sm:px-6 lg:px-10">
                <a href="{{ route('home') }}" class="lg:hidden" aria-label="{{ __('TelUFound, kembali ke beranda') }}">
                    <x-logo />
                </a>

                <div class="ml-auto flex items-center gap-1.5">
                    <x-theme-toggle />
                    <x-locale-switcher />
                    <a href="{{ route('home') }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg px-3 text-sm font-medium text-muted hover:bg-raised hover:text-ink" aria-label="{{ __('Kembali ke beranda') }}">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M12.5 4.5 7 10l5.5 5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="hidden sm:inline">{{ __('Kembali ke beranda') }}</span>
                    </a>
                </div>
            </div>

            <div class="flex flex-1 items-center justify-center px-5 py-8 sm:px-6 lg:px-10">
                <div class="w-full max-w-md">
                    @yield('content')
                </div>
            </div>

            <p class="px-5 pb-6 text-center text-xs text-faint sm:px-6">
                {{ __('Dengan masuk, Anda menyetujui penggunaan data untuk keperluan layanan TelUFound.') }}
            </p>
        </main>
    </div>
</body>
</html>
