@php($isDark = request()->cookie('theme') === 'dark')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $isDark ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" id="theme-color" content="{{ $isDark ? '#101522' : '#f6f7fa' }}">
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/favicon.png">
    <link rel="preload" href="/fonts/inter-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/space-grotesk-latin-var.woff2" as="font" type="font/woff2" crossorigin>
    <script src="/theme-init.js"></script>
    <title>@yield('title', __('Masuk')) · TelUFound</title>
    <meta name="description" content="@yield('meta_description', __('Masuk ke TelUFound dengan email kampus Telkom University.'))">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <a href="#auth-main" class="skip-link">{{ __('Lewati ke formulir') }}</a>
    <div class="auth-grid">
        <aside class="campus-poster auth-poster">
            <div class="poster-brand">
                <x-logo />
                <div class="items-center gap-2">
                    <x-theme-toggle />
                    <x-locale-switcher />
                </div>
            </div>
            <img class="kit-art" src="{{ asset('images/campus-kit.svg') }}" alt="" width="640" height="430" fetchpriority="high">
            <div class="auth-intro">
                <p class="poster-title"><x-poster-title /></p>
                <p class="poster-caption">{{ __('Temukan barang yang hilang atau bantu kembalikan barang temuan di Telkom University.') }}</p>
            </div>
        </aside>

        <main id="auth-main" class="auth-main">
            <div class="auth-settings">
                <x-theme-toggle />
                <x-locale-switcher />
            </div>
            <div class="auth-content">
                @yield('content')
            </div>
            <p class="auth-note">{{ __('Dengan masuk, Anda menyetujui penggunaan data untuk keperluan layanan TelUFound.') }}</p>
        </main>
    </div>
</body>
</html>
