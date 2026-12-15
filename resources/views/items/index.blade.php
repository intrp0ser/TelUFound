@extends('layouts.app')

@section('title', __('Cari barang'))
@section('meta_description', __('Telusuri laporan barang hilang dan temuan di lingkungan Telkom University. Saring berdasarkan kategori, lokasi, tipe, status, dan tanggal.'))

@section('content')
    <section class="border-b border-line">
        <div class="container-page py-10 sm:py-12">
            <div class="flex flex-wrap items-end justify-between gap-5">
                <div>
                    <p class="eyebrow">{{ __('Papan kampus') }}</p>
                    <h1 class="mt-1 text-3xl sm:text-4xl">{{ __('Cari barang') }}</h1>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted">
                        {{ __('Telusuri laporan yang masih aktif. Gunakan ciri yang paling mudah dikenali, seperti warna, kategori, atau lokasi terakhir.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('items.create', ['type' => 'hilang']) }}" class="btn-primary">{{ __('Lapor hilang') }}</a>
                    <a href="{{ route('items.create', ['type' => 'temuan']) }}" class="btn-secondary">{{ __('Lapor temuan') }}</a>
                </div>
            </div>
        </div>
    </section>

    <section class="container-page py-10 sm:py-12">
        <form method="GET" action="{{ route('items.index') }}" class="card p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-medium">{{ __('Saring laporan') }}</h2>
                <a href="{{ route('items.index') }}" class="text-xs font-medium text-accent hover:text-accent-strong">{{ __('Reset semua filter') }}</a>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="q" class="label">{{ __('Kata kunci') }}</label>
                    <input id="q" name="q" type="search" class="field" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Contoh: dompet kulit hitam') }}">
                </div>

                <div>
                    <label for="type" class="label">{{ __('Jenis laporan') }}</label>
                    <select id="type" name="type" class="field">
                        <option value="">{{ __('Hilang & temuan') }}</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category" class="label">{{ __('Kategori') }}</label>
                    <select id="category" name="category" class="field">
                        <option value="">{{ __('Semua kategori') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="location" class="label">{{ __('Lokasi') }}</label>
                    <select id="location" name="location" class="field">
                        <option value="">{{ __('Semua lokasi') }}</option>
                        @foreach ($locationGroups as $groupLabel => $groupLocations)
                            <optgroup label="{{ __($groupLabel) }}">
                                @foreach ($groupLocations as $location)
                                    <option value="{{ $location }}" @selected(($filters['location'] ?? '') === $location)>{{ $location }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="label">{{ __('Status') }}</label>
                    <select id="status" name="status" class="field">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="from" class="label">{{ __('Dari tanggal') }}</label>
                    <input id="from" name="from" type="date" class="field" value="{{ $filters['from'] ?? '' }}">
                </div>

                <div>
                    <label for="until" class="label">{{ __('Sampai tanggal') }}</label>
                    <input id="until" name="until" type="date" class="field" value="{{ $filters['until'] ?? '' }}">
                </div>

                <div class="sm:col-span-2 lg:col-span-1">
                    <label for="sort" class="label">{{ __('Urutkan') }}</label>
                    <select id="sort" name="sort" class="field">
                        <option value="terbaru" @selected(($filters['sort'] ?? 'terbaru') === 'terbaru')>{{ __('Terbaru') }}</option>
                        <option value="terlama" @selected(($filters['sort'] ?? '') === 'terlama')>{{ __('Terlama') }}</option>
                        <option value="judul" @selected(($filters['sort'] ?? '') === 'judul')>{{ __('Judul A–Z') }}</option>
                    </select>
                </div>

                <div class="flex items-end sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="btn-primary">{{ __('Terapkan filter') }}</button>
                </div>
            </div>
        </form>

        <div class="mt-7 flex flex-wrap items-baseline justify-between gap-3">
            <p class="text-sm text-muted">
                <span class="font-medium text-ink tabular">{{ number_format($items->total(), 0, ',', '.') }}</span> {{ __('laporan ditemukan') }}
                @if ($items->total() > 0)
                    <span aria-hidden="true">·</span> {{ __('halaman :page dari :last', ['page' => $items->currentPage(), 'last' => $items->lastPage()]) }}
                @endif
            </p>
            <p class="text-xs text-faint">{{ __('Foto publik sudah disensor. Kontak Instagram/Line tertera di setiap laporan.') }}</p>
        </div>

        @if ($items->isEmpty())
            <div class="mt-5">
                <x-empty-state :title="__('Belum ada laporan yang cocok')" :description="__('Coba hapus beberapa filter, gunakan kata kunci yang lebih umum, atau buat laporan baru agar papan kampus bertambah.')">
                    <a href="{{ route('items.index') }}" class="btn-secondary">{{ __('Reset filter') }}</a>
                    <a href="{{ route('items.create') }}" class="btn-primary">{{ __('Buat laporan') }}</a>
                </x-empty-state>
            </div>
        @else
            <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>

            <x-pagination :paginator="$items" />
        @endif
    </section>
@endsection
