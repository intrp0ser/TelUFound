@extends('layouts.app')

@section('title', __('Beranda'))
@section('meta_description', __('TelUFound mempertemukan laporan barang hilang dan temuan di lingkungan Telkom University. Foto publik disensor dan kontak sosial tertera langsung.'))

@section('content')
    <section class="border-b border-line">
        <div class="container-page py-12 sm:py-16 lg:py-20">
            <p class="eyebrow">{{ __('Papan kampus Telkom University') }}</p>

            <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)] lg:items-start lg:gap-16">
                <h1 class="max-w-4xl text-4xl leading-[1.02] sm:text-5xl lg:text-[4.25rem]">
                    {{ __('Barang hilang punya jalan pulang') }}
                </h1>

                <div>
                    <p class="max-w-md text-base leading-relaxed text-muted sm:text-lg">
                        {{ __('Laporan barang hilang dan temuan di satu papan kampus. Foto disensor sebelum tampil, dan kontak Instagram/Line tertera di setiap laporan.') }}
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('items.create', ['type' => 'hilang']) }}" class="btn-primary">
                            {{ __('Lapor barang hilang') }}
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M4 10h12M11 5l5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                        <a href="{{ route('items.index') }}" class="btn-secondary">{{ __('Cari barang temuan') }}</a>
                    </div>

                    <dl class="mt-8 flex gap-10 border-t border-line pt-5">
                        <div>
                            <dt class="text-xs text-faint">{{ __('Laporan aktif') }}</dt>
                            <dd class="mt-1 text-2xl font-medium tabular">{{ number_format($activeCount, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-faint">{{ __('Sudah kembali') }}</dt>
                            <dd class="mt-1 text-2xl font-medium tabular">{{ number_format($reunitedCount, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <section class="border-b border-line bg-surface">
        <div class="container-page py-5">
            <form method="GET" action="{{ route('items.index') }}" class="grid gap-3 md:grid-cols-[1fr_14rem_11rem_auto] md:items-end">
                <div>
                    <label for="home-q" class="mb-1.5 block text-xs font-medium text-faint">{{ __('Cari cepat') }}</label>
                    <input id="home-q" name="q" type="search" class="field" placeholder="{{ __('Nama barang atau ciri khas') }}" value="{{ request('q') }}">
                </div>

                <div>
                    <label for="home-category" class="mb-1.5 block text-xs font-medium text-faint">{{ __('Kategori') }}</label>
                    <select id="home-category" name="category" class="field">
                        <option value="">{{ __('Semua kategori') }}</option>
                        @foreach (\App\Enums\Category::cases() as $category)
                            <option value="{{ $category->value }}" @selected(request('category') === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home-type" class="mb-1.5 block text-xs font-medium text-faint">{{ __('Jenis') }}</label>
                    <select id="home-type" name="type" class="field">
                        <option value="">{{ __('Hilang & temuan') }}</option>
                        @foreach (\App\Enums\ItemType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn-secondary">{{ __('Cari laporan') }}</button>
            </form>
        </div>
    </section>

    <section class="container-page py-14 sm:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-3xl sm:text-4xl">{{ __('Laporan terbaru') }}</h2>
            <a href="{{ route('items.index') }}" class="text-sm font-medium text-muted hover:text-ink">{{ __('Lihat semua laporan') }}</a>
        </div>

        @if ($recentItems->isEmpty())
            <div class="mt-7">
                <x-empty-state :title="__('Belum ada laporan')" :description="__('Papan kampus masih tenang. Buat laporan pertama untuk membantu civitas lain menemukan barangnya.')">
                    <a href="{{ route('items.create') }}" class="btn-primary">{{ __('Buat laporan') }}</a>
                    <a href="{{ route('about') }}" class="btn-secondary">{{ __('Pelajari cara kerja') }}</a>
                </x-empty-state>
            </div>
        @else
            <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($recentItems as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>
        @endif
    </section>

    <section class="container-page">
        <div class="overflow-hidden rounded-2xl border border-line bg-surface">
            <a href="{{ route('items.create', ['type' => 'hilang']) }}" class="group grid gap-5 p-6 transition-colors hover:bg-raised/40 focus-visible:outline-offset-[-2px] sm:p-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center md:gap-10">
                <div>
                    <h2 class="text-2xl sm:text-3xl">{{ __('Saya kehilangan barang') }}</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">
                        {{ __('Tulis ciri barang, lokasi terakhir, dan waktu kejadian. Tambahkan foto agar laporan lebih mudah dikenali.') }}
                    </p>
                </div>
                <span class="btn-secondary justify-self-start group-hover:border-ink/20 group-hover:bg-raised md:justify-self-end">
                    {{ __('Buat laporan hilang') }}
                </span>
            </a>

            <a href="{{ route('items.create', ['type' => 'temuan']) }}" class="group grid gap-5 border-t border-line p-6 transition-colors hover:bg-raised/40 focus-visible:outline-offset-[-2px] sm:p-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center md:gap-10">
                <div>
                    <h2 class="text-2xl sm:text-3xl">{{ __('Saya menemukan barang') }}</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">
                        {{ __('Simpan barang di tempat yang aman, lalu buat laporan temuan. Pencari dapat menghubungi kontak Instagram/Line Anda.') }}
                    </p>
                </div>
                <span class="btn-secondary justify-self-start group-hover:border-ink/20 group-hover:bg-raised md:justify-self-end">
                    {{ __('Buat laporan temuan') }}
                </span>
            </a>
        </div>
    </section>
@endsection
