@extends('layouts.admin')

@section('title', __('Panel admin'))
@section('admin_title', __('Ringkasan'))
@section('admin_description', __('Pantau aktivitas papan laporan, kesehatan media, dan antrean moderasi kampus.'))
@section('admin')
    @php
        $maxCategory = max(1, (int) $byCategory->max('total'));
        $maxLocation = max(1, (int) $byLocation->max('total'));
        $categoryTotal = max(1, (int) $byCategory->sum('total'));
        $savings = $media['original_bytes'] > 0
            ? max(0, (int) round((1 - ($media['processed_bytes'] / $media['original_bytes'])) * 100))
            : 0;
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="card p-5">
            <p class="text-xs text-faint">{{ __('Total laporan') }}</p>
            <p class="mt-1 text-3xl font-medium tabular">{{ number_format($totalItems, 0, ',', '.') }}</p>
            <p class="mt-3 text-xs leading-relaxed text-faint">{{ __('Disembunyikan: :count', ['count' => $hiddenItems]) }}</p>
        </article>

        <article class="card p-5">
            <p class="text-xs text-faint">{{ __('Pengguna') }}</p>
            <p class="mt-1 text-3xl font-medium tabular">{{ number_format($totalUsers, 0, ',', '.') }}</p>
            <p class="mt-3 text-xs leading-relaxed text-faint">{{ __('Akun civitas dengan email kampus.') }}</p>
        </article>

        <article class="card p-5">
            <p class="text-xs text-faint">{{ __('Moderasi terbuka') }}</p>
            <p class="mt-1 text-3xl font-medium tabular">{{ number_format($openReports, 0, ',', '.') }}</p>
            <a href="{{ route('admin.reports.index', ['status' => 'terbuka']) }}" class="mt-2 inline-flex min-h-9 items-center text-xs font-medium text-accent hover:text-accent-strong">{{ __('Tinjau antrean') }}</a>
        </article>

        <article class="card p-5">
            <p class="text-xs text-faint">{{ __('Tingkat selesai') }}</p>
            <p class="mt-1 text-3xl font-medium tabular">{{ $completionRate }}%</p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-line">
                <div class="h-full rounded-full bg-brand-600" style="width: {{ max(2, $completionRate) }}%"></div>
            </div>
        </article>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.35fr_0.65fr]">
        <section class="card min-w-0 p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ __('Distribusi') }}</p>
                    <h2 class="mt-1 text-xl">{{ __('Laporan per kategori') }}</h2>
                </div>
                <span class="text-xs text-faint tabular">{{ __(':count laporan', ['count' => $categoryTotal]) }}</span>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($byCategory as $row)
                    @php($category = $row->category instanceof \App\Enums\Category ? $row->category : \App\Enums\Category::from($row->category))
                    <div>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="font-medium">{{ $category->label() }}</span>
                            <span class="text-xs text-faint tabular">{{ __(':count laporan', ['count' => $row->total]) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-line">
                            <div class="h-full rounded-full bg-brand-600" style="width: {{ max(4, round(($row->total / $maxCategory) * 100)) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-muted">{{ __('Belum ada laporan untuk dihitung.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="card min-w-0 p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="eyebrow">{{ __('Sebaran') }}</p>
                    <h2 class="mt-1 text-xl">{{ __('Lokasi tersibuk') }}</h2>
                </div>
                <span class="text-xs text-faint">{{ __('8 teratas') }}</span>
            </div>

            <ol class="mt-5 divide-y divide-line">
                @forelse ($byLocation as $index => $row)
                    <li class="flex items-center gap-3 py-2.5">
                        <span class="w-5 shrink-0 text-xs text-faint tabular">{{ $index + 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="truncate font-medium">{{ $row->location }}</span>
                                <span class="shrink-0 text-xs text-faint tabular">{{ $row->total }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-line">
                                <div class="h-full rounded-full bg-stone-400" style="width: {{ max(4, round(($row->total / $maxLocation) * 100)) }}%"></div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-sm text-muted">{{ __('Belum ada sebaran lokasi.') }}</li>
                @endforelse
            </ol>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <div>
                <p class="eyebrow">{{ __('Multimedia') }}</p>
                <h2 class="mt-1 text-xl">{{ __('Efisiensi pengolahan gambar') }}</h2>
            </div>
            <div class="text-right">
                <p class="text-2xl font-medium text-moss-700 tabular">{{ $savings }}%</p>
                <p class="text-xs text-faint">{{ __('ukuran berkas berkurang') }}</p>
            </div>
        </div>

        <div class="grid gap-6 px-5 py-5 sm:px-6 lg:grid-cols-[1fr_auto] lg:items-center">
            <div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                    <span class="font-medium">{{ __('Sebelum dan sesudah kompresi') }}</span>
                    <span class="text-xs text-faint tabular">{{ __(':count foto terproses', ['count' => number_format($media['count'], 0, ',', '.')]) }}</span>
                </div>
                <div class="mt-2 flex h-2.5 overflow-hidden rounded-full bg-line">
                    <div class="h-full bg-stone-400" style="width: {{ 100 - $savings }}%"></div>
                    <div class="h-full bg-moss-700" style="width: {{ $savings }}%"></div>
                </div>
                <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-xs text-faint">
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-stone-400" aria-hidden="true"></span>{{ __('Asli:') }} <x-file-size :bytes="$media['original_bytes']" /></span>
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-moss-700" aria-hidden="true"></span>{{ __('Setelah proses:') }} <x-file-size :bytes="$media['processed_bytes']" /></span>
                </div>
            </div>

            <div class="grid gap-2 sm:grid-cols-3 lg:w-80">
                <div class="rounded-lg border border-line bg-raised/50 p-3">
                    <p class="text-xs text-faint">{{ __('Metadata') }}</p>
                    <p class="mt-1 text-sm font-medium">{{ __('Dibersihkan') }}</p>
                </div>
                <div class="rounded-lg border border-line bg-raised/50 p-3">
                    <p class="text-xs text-faint">{{ __('Maks sisi') }}</p>
                    <p class="mt-1 text-sm font-medium tabular">{{ config('telufound.media.max_dimension') }} px</p>
                </div>
                <div class="rounded-lg border border-line bg-raised/50 p-3">
                    <p class="text-xs text-faint">{{ __('Watermark') }}</p>
                    <p class="mt-1 text-sm font-medium">{{ __('Aktif') }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.35fr_0.65fr] lg:items-start">
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-4">
                <div>
                    <p class="eyebrow">{{ __('Terbaru') }}</p>
                    <h2 class="mt-1 text-xl">{{ __('Laporan masuk') }}</h2>
                </div>
                <a href="{{ route('admin.items.index') }}" class="text-xs font-medium text-accent hover:text-accent-strong">{{ __('Kelola semua') }}</a>
            </div>

            <div class="divide-y divide-line">
                @forelse ($recentItems as $item)
                    <article class="flex gap-3 px-5 py-3">
                        <a href="{{ route('items.show', $item) }}" class="block h-14 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-raised">
                            @if ($item->images->first())
                                <img src="{{ Storage::disk('public')->url($item->images->first()->thumbnail_path) }}" alt="" class="h-full w-full object-cover" loading="eager">
                            @endif
                        </a>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-type-badge :type="$item->type" />
                                <x-status-badge :status="$item->status" />
                                @if ($item->is_hidden)
                                    <span class="badge-closed">{{ __('Disembunyikan') }}</span>
                                @endif
                            </div>
                            <a href="{{ route('items.show', $item) }}" class="mt-1 block truncate text-sm font-medium hover:text-accent">{{ $item->title }}</a>
                            <p class="mt-0.5 text-xs text-faint">{{ $item->user->name }} · {{ $item->category->label() }} · {{ $item->created_at->diffForHumans() }}</p>
                        </div>
                    </article>
                @empty
                    <p class="px-5 py-8 text-sm text-muted">{{ __('Belum ada laporan masuk.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-4">
                <div>
                    <p class="eyebrow">{{ __('Antrean') }}</p>
                    <h2 class="mt-1 text-xl">{{ __('Moderasi') }}</h2>
                </div>
                <a href="{{ route('admin.reports.index') }}" class="text-xs font-medium text-accent hover:text-accent-strong">{{ __('Semua') }}</a>
            </div>

            @if ($recentReports->isEmpty())
                <div class="px-5 py-8 text-center">
                    <p class="text-sm font-medium">{{ __('Antrean bersih') }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Tidak ada laporan moderasi yang menunggu.') }}</p>
                </div>
            @else
                <div class="divide-y divide-line">
                    @foreach ($recentReports as $report)
                        <article class="px-5 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge-pending">{{ $report->reason }}</span>
                                <span class="text-xs text-faint">{{ $report->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-2 line-clamp-2 text-sm font-medium">{{ $report->item?->title ?? __('Laporan telah dihapus') }}</p>
                            <p class="mt-1 text-xs text-faint">{{ __('Dilaporkan oleh :name', ['name' => $report->reporter->name]) }}</p>
                            <a href="{{ route('admin.reports.index', ['status' => 'terbuka']) }}" class="mt-2 inline-flex min-h-9 items-center text-xs font-medium text-accent hover:text-accent-strong">{{ __('Tinjau laporan') }}</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.items.index') }}" class="btn-primary">{{ __('Kelola laporan') }}</a>
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('Kelola pengguna') }}</a>
        <a href="{{ route('admin.reports.index') }}" class="btn-secondary">{{ __('Moderasi konten') }}</a>
        <a href="{{ route('home') }}" class="btn-ghost">{{ __('Buka situs publik') }}</a>
    </div>
@endsection
