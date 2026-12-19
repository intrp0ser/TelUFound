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
    <title>@yield('title', __('Beranda')) · TelUFound</title>
    <meta name="description" content="@yield('meta_description', __('TelUFound membantu civitas Telkom University melaporkan barang hilang dan temuan di lingkungan kampus.'))">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-paper text-ink">
    <a href="#main" class="skip-link">{{ __('Lewati ke konten') }}</a>

    <header class="sticky top-0 z-40 border-b border-line bg-surface">
        <div class="container-page flex h-18 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="rounded-md" aria-label="{{ __('TelUFound, kembali ke beranda') }}">
                <x-logo />
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ __('Navigasi utama') }}">
                <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'nav-link-active' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('Beranda') }}</a>
                <a href="{{ route('items.index') }}" class="nav-link {{ request()->routeIs('items.index', 'items.show') ? 'nav-link-active' : '' }}" @if (request()->routeIs('items.index', 'items.show')) aria-current="page" @endif>{{ __('Cari barang') }}</a>
                <a href="{{ route('about') }}" class="nav-link {{ request()->routeIs('about') ? 'nav-link-active' : '' }}" @if (request()->routeIs('about')) aria-current="page" @endif>{{ __('Tentang') }}</a>
                <a href="{{ route('items.create') }}" class="btn-primary ml-2" @if (request()->routeIs('items.create*')) aria-current="page" @endif><x-icon name="plus" class="size-4" /> {{ __('Lapor') }}</a>
            </nav>

            <div class="hidden items-center gap-1.5 lg:flex">
                <x-theme-toggle />
                <x-locale-switcher />

                @auth
                    @php($unreadCount = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-muted transition-colors hover:bg-raised hover:text-ink" aria-label="{{ __('Notifikasi') }}{{ $unreadCount > 0 ? ', '.__(':count belum dibaca', ['count' => $unreadCount]) : '' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-brand-600" aria-hidden="true"></span>
                            <span class="sr-only">{{ __(':count belum dibaca', ['count' => $unreadCount]) }}</span>
                        @endif
                    </a>

                    <div class="relative" data-dropdown>
                        <button type="button" data-dropdown-toggle aria-expanded="false" aria-haspopup="true" class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm font-medium text-ink hover:bg-raised">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-accent" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                            <span class="max-w-32 truncate">{{ auth()->user()->name }}</span>
                            <svg class="h-4 w-4 text-faint" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>

                        <div data-dropdown-panel class="panel absolute right-0 mt-2 hidden w-56 rounded-xl p-2 shadow-lg">
                            <a href="{{ route('dashboard') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Dashboard') }}</a>
                            <a href="{{ route('items.create') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Buat laporan') }}</a>
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Panel admin') }}</a>
                            @endif
                            <div class="my-1 border-t border-line"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex min-h-9 w-full items-center rounded-lg px-3 text-left text-sm font-medium text-accent hover:bg-raised">{{ __('Keluar') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-medium text-muted transition-colors hover:bg-raised hover:text-ink">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="btn-primary">{{ __('Daftar') }}</a>
                @endauth
            </div>

            <div class="flex items-center gap-1 lg:hidden">
                @auth
                    @php($unreadCount = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-muted hover:bg-raised" aria-label="{{ __('Notifikasi') }}{{ $unreadCount > 0 ? ', '.__(':count belum dibaca', ['count' => $unreadCount]) : '' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-brand-600" aria-hidden="true"></span>
                            <span class="sr-only">{{ __(':count belum dibaca', ['count' => $unreadCount]) }}</span>
                        @endif
                    </a>
                @endauth

                <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    {{ __('Menu') }}
                </button>
            </div>
        </div>

        <div id="mobile-menu" class="hidden max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-line bg-surface lg:hidden">
            <div class="container-page space-y-1 py-4">
                <a href="{{ route('home') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Beranda') }}</a>
                <a href="{{ route('items.index') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Cari barang') }}</a>
                <a href="{{ route('items.create') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Buat laporan') }}</a>
                <a href="{{ route('about') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Tentang') }}</a>

                <div class="flex items-center justify-between border-t border-line py-3">
                    <span class="text-xs font-medium text-faint">{{ __('Bahasa') }}</span>
                    <x-locale-switcher />
                </div>

                <div class="flex items-center justify-between border-t border-line py-3">
                    <span class="text-xs font-medium text-faint">{{ __('Tema') }}</span>
                    <x-theme-toggle class="min-h-11 min-w-11" />
                </div>

                @auth
                    <a href="{{ route('dashboard') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Dashboard') }}</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Panel admin') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex min-h-9 w-full items-center rounded-lg px-3 text-left text-sm font-medium text-accent hover:bg-raised">{{ __('Keluar') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-ink hover:bg-raised">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="flex min-h-9 items-center rounded-lg px-3 text-sm font-medium text-accent hover:bg-raised">{{ __('Daftar dengan email kampus') }}</a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('success') || session('error') || session('status'))
        <div class="container-page pt-4">
            @if (session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif
            @if (session('error'))
                <x-alert type="error">{{ session('error') }}</x-alert>
            @endif
            @if (session('status'))
                <x-alert type="success">{{ session('status') }}</x-alert>
            @endif
        </div>
    @endif

    <main id="main">
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-line bg-surface">
        <div class="container-page grid gap-8 py-10 md:grid-cols-[1.2fr_0.8fr]">
            <div>
                <x-logo />
                <p class="mt-3 max-w-md text-sm leading-relaxed text-muted">
                    {{ __('Ruang bersama untuk melaporkan barang hilang dan temuan di lingkungan Telkom University.') }}
                </p>
                <p class="mt-3 text-xs text-faint">{{ __('Dibuat untuk civitas Telkom University.') }}</p>
            </div>

            <nav aria-label="{{ __('Navigasi footer') }}" class="grid grid-cols-2 gap-x-6 gap-y-0.5 text-sm">
                <a href="{{ route('items.index') }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Cari barang') }}</a>
                <a href="{{ route('items.create', ['type' => 'hilang']) }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Lapor hilang') }}</a>
                <a href="{{ route('items.create', ['type' => 'temuan']) }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Lapor temuan') }}</a>
                <a href="{{ route('about') }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Tentang') }}</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Dashboard') }}</a>
                    <a href="{{ route('notifications.index') }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Notifikasi') }}</a>
                @else
                    <a href="{{ route('login') }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="flex min-h-9 items-center text-muted hover:text-ink">{{ __('Daftar') }}</a>
                @endauth
            </nav>
        </div>

        <div class="border-t border-line">
            <div class="container-page py-4 text-xs text-faint">
                <p>&copy; {{ now()->year }} TelUFound.</p>
            </div>
        </div>
    </footer>
</body>
</html>
