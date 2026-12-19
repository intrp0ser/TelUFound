@extends('layouts.app')

@section('title', __('Beranda'))
@section('meta_description', __('TelUFound mempertemukan laporan barang hilang dan temuan di lingkungan Telkom University. Foto publik disensor dan kontak sosial tertera langsung.'))

@section('content')
    <section class="container-page pt-5 sm:pt-8">
        <div class="campus-poster board-poster">
            <div class="board-intro">
                <p class="flex items-center gap-2 text-sm font-semibold">
                    <x-icon name="pin" /> Telkom University
                </p>
                <h1 class="poster-title"><x-poster-title /></h1>
                <div class="report-actions">
                    <a href="{{ route('items.create', ['type' => 'hilang']) }}" class="btn report-lost">
                        <x-icon name="search" /> {{ __('Lapor hilang') }}
                    </a>
                    <a href="{{ route('items.create', ['type' => 'temuan']) }}" class="btn report-found">
                        <x-icon name="tag" /> {{ __('Lapor temuan') }}
                    </a>
                </div>
            </div>
            <img class="kit-art" src="{{ asset('images/campus-kit.svg') }}" alt="" width="640" height="430" fetchpriority="high">
        </div>

        <form method="GET" action="{{ route('items.index') }}" class="quick-search" role="search">
            <div class="input-icon">
                <x-icon name="search" />
                <label for="home-q" class="sr-only">{{ __('Cari cepat') }}</label>
                <input id="home-q" name="q" type="search" maxlength="100" class="field" placeholder="{{ __('Cari nama atau ciri barang…') }}" value="{{ request('q') }}">
            </div>
            <div>
                <label for="home-category" class="sr-only">{{ __('Kategori') }}</label>
                <select id="home-category" name="category" class="field">
                    <option value="">{{ __('Semua kategori') }}</option>
                    @foreach (\App\Enums\Category::cases() as $category)
                        <option value="{{ $category->value }}" @selected(request('category') === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="home-type" class="sr-only">{{ __('Jenis') }}</label>
                <select id="home-type" name="type" class="field">
                    <option value="">{{ __('Hilang & temuan') }}</option>
                    @foreach (\App\Enums\ItemType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">{{ __('Cari barang') }} <x-icon name="arrow" /></button>
        </form>
    </section>

    <section class="container-page mt-9 sm:mt-12">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl sm:text-3xl">{{ __('Laporan terbaru') }}</h2>
            <a href="{{ route('items.index') }}" class="flex items-center gap-1.5 text-sm font-semibold text-accent hover:underline">{{ __('Lihat semua') }} <x-icon name="arrow" class="size-4" /></a>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-muted sm:text-sm">
            <span class="inline-flex items-center gap-1.5"><span class="pin-dot"></span>{{ __(':count laporan aktif', ['count' => number_format($activeCount, 0, ',', '.')]) }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="check" class="size-4 text-moss-700" />{{ __(':count sudah kembali', ['count' => number_format($reunitedCount, 0, ',', '.')]) }}</span>
        </div>

        @if ($recentItems->isEmpty())
            <div class="mt-6">
                <x-empty-state :title="__('Belum ada laporan')" :description="__('Papan kampus masih tenang. Buat laporan pertama untuk membantu civitas lain menemukan barangnya.')">
                    <a href="{{ route('items.create') }}" class="btn-primary">{{ __('Buat laporan') }}</a>
                    <a href="{{ route('about') }}" class="btn-secondary">{{ __('Pelajari cara kerja') }}</a>
                </x-empty-state>
            </div>
        @else
            <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3">
                @foreach ($recentItems as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
