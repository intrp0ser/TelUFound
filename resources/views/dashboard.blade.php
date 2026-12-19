@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
    @php
        $activeCount = $items->where('status', \App\Enums\ItemStatus::Active)->count();
        $completedCount = $items->where('status', \App\Enums\ItemStatus::Completed)->count();
    @endphp

    <section class="page-head border-b border-line">
        <div class="container-page py-7 sm:py-9">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow"><x-icon name="pin" class="size-4" /> {{ __('Dashboard') }}</p>
                    <h1 class="mt-1 text-3xl leading-tight sm:text-4xl">{{ __('Halo, :name!', ['name' => auth()->user()->name]) }}</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted">
                        {{ __('Ringkasan laporan, kontak sosial, dan notifikasi Anda di satu tempat.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('items.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> {{ __('Buat laporan') }}</a>
                    <a href="{{ route('items.index') }}" class="btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Cari barang') }}</a>
                </div>
            </div>
        </div>
    </section>

    <section class="container-page py-7 sm:py-9">
        <div class="report-counts grid grid-cols-3 gap-2 sm:gap-5">
            <div class="card flex flex-col p-3 sm:p-5">
                <span class="count-icon"><x-icon name="tag" /></span>
                <p class="min-h-8 text-[11px] font-semibold leading-snug text-muted sm:min-h-0 sm:text-sm">{{ __('Laporan saya') }}</p>
                <p class="mt-1 font-display text-2xl font-bold leading-none tabular sm:text-4xl">{{ $items->count() }}</p>
                <a href="#laporan-saya" class="mt-2 hidden text-xs font-medium text-accent hover:text-accent-strong sm:inline-flex sm:min-h-9 sm:items-center">{{ __('Lihat daftar') }}</a>
            </div>
            <div class="card flex flex-col p-3 sm:p-5">
                <span class="count-icon"><x-icon name="search" /></span>
                <p class="min-h-8 text-[11px] font-semibold leading-snug text-muted sm:min-h-0 sm:text-sm">{{ __('Masih aktif') }}</p>
                <p class="mt-1 font-display text-2xl font-bold leading-none tabular sm:text-4xl">{{ $activeCount }}</p>
                <p class="mt-2 hidden text-xs leading-relaxed text-faint sm:block">{{ __('Tampil di papan forum sampai ditandai selesai.') }}</p>
            </div>
            <div class="card flex flex-col p-3 sm:p-5">
                <span class="count-icon"><x-icon name="check" /></span>
                <p class="min-h-8 text-[11px] font-semibold leading-snug text-muted sm:min-h-0 sm:text-sm">{{ __('Sudah selesai') }}</p>
                <p class="mt-1 font-display text-2xl font-bold leading-none tabular sm:text-4xl">{{ $completedCount }}</p>
                <p class="mt-2 hidden text-xs leading-relaxed text-faint sm:block">{{ __('Laporan yang barangnya sudah kembali.') }}</p>
            </div>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1.25fr_0.75fr] lg:items-start">
            <section id="laporan-saya">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="eyebrow">{{ __('Laporan saya') }}</p>
                        <h2 class="mt-1 text-xl sm:text-2xl">{{ __('Barang yang Anda laporkan') }}</h2>
                    </div>
                    <a href="{{ route('items.create') }}" class="text-sm font-medium text-accent hover:text-accent-strong">{{ __('Tambah laporan') }}</a>
                </div>

                @if ($items->isEmpty())
                    <div class="mt-4">
                        <x-empty-state :title="__('Belum ada laporan')" :description="__('Mulai dengan melaporkan barang yang hilang atau barang temuan yang Anda simpan.')">
                            <a href="{{ route('items.create') }}" class="btn-primary">{{ __('Buat laporan') }}</a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($items as $item)
                            @php($isOpen = $item->status === \App\Enums\ItemStatus::Active)
                            <article class="card p-4 sm:p-5">
                                <div class="flex flex-col gap-4 sm:flex-row">
                                    <a href="{{ route('items.show', $item) }}" class="block h-28 w-full shrink-0 overflow-hidden rounded-lg border border-line bg-raised sm:h-20 sm:w-28">
                                        @if ($item->images->first())
                                            <img src="{{ Storage::disk('public')->url($item->images->first()->thumbnail_path) }}" alt="" class="h-full w-full object-cover">
                                        @else
                                            <span class="flex h-full items-center justify-center text-xs text-muted">{{ __('Tanpa foto') }}</span>
                                        @endif
                                    </a>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-type-badge :type="$item->type" />
                                            <x-status-badge :status="$item->status" />
                                            @if ($item->is_hidden)
                                                <span class="badge-closed">{{ __('Disembunyikan admin') }}</span>
                                            @endif
                                        </div>

                                        <h3 class="mt-1.5 text-base font-medium leading-snug">
                                            <a href="{{ route('items.show', $item) }}" class="hover:text-accent">{{ $item->title }}</a>
                                        </h3>
                                        <p class="mt-1 text-xs text-faint">{{ $item->category->label() }} · {{ $item->location }} · {{ $item->occurred_at?->translatedFormat('j M Y') }}</p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1 sm:max-w-40 sm:justify-end">
                                        <a href="{{ route('items.show', $item) }}" class="inline-flex min-h-9 items-center rounded px-2 text-xs font-medium text-accent hover:bg-raised">{{ __('Lihat') }}</a>
                                        <a href="{{ route('items.edit', $item) }}" class="inline-flex min-h-9 items-center rounded px-2 text-xs font-medium text-muted hover:bg-raised hover:text-ink">{{ __('Edit') }}</a>

                                        @if ($isOpen)
                                            @can('close', $item)
                                                <form method="POST" action="{{ route('items.action', $item) }}" data-confirm="{{ __('Tandai laporan ini selesai?') }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="selesai">
                                                    <button type="submit" class="inline-flex min-h-9 items-center rounded px-2 text-xs font-medium text-muted hover:bg-raised hover:text-ink">{{ __('Tandai selesai') }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('items.action', $item) }}" data-confirm="{{ __('Tutup laporan ini?') }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="tutup">
                                                    <button type="submit" class="inline-flex min-h-9 items-center rounded px-2 text-xs font-medium text-muted hover:bg-raised hover:text-ink">{{ __('Tutup') }}</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <p class="eyebrow">{{ __('Notifikasi') }}</p>
                        <h2 class="mt-1 text-xl">{{ __('Terbaru') }}</h2>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-accent hover:text-accent-strong">{{ __('Semua') }}</a>
                </div>

                <div class="px-5">
                    @forelse ($notifications->take(4) as $notification)
                        <x-notification-row :notification="$notification" />
                    @empty
                        <div class="py-8 text-center">
                            <p class="text-sm font-medium">{{ __('Belum ada notifikasi') }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ __('Kabar kandidat barang mirip akan muncul di sini.') }}</p>
                        </div>
                    @endforelse
                </div>
            </aside>
        </div>

        <section id="kontak-sosial" class="card mt-8 scroll-mt-24 p-5 sm:p-6">
            <div class="grid gap-6 lg:grid-cols-[0.85fr_1.15fr] lg:items-start">
                <div>
                    <p class="eyebrow">{{ __('Kontak sosial') }}</p>
                    <h2 class="mt-1 text-xl sm:text-2xl">Instagram &amp; Line</h2>
                    <p class="mt-2 max-w-md text-sm leading-relaxed text-muted">
                        {{ __('Username ini tampil publik di setiap laporan Anda. Pencari atau pemilik barang dapat menghubungi langsung. Isi tanpa tanda @.') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('profile.contact.update') }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="instagram_username" class="label">Instagram</label>
                        <input id="instagram_username" name="instagram_username" type="text" class="field" value="{{ old('instagram_username', auth()->user()->instagram_username) }}" maxlength="30" placeholder="nama.pengguna">
                        @error('instagram_username')
                            <p class="error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="line_id" class="label">Line</label>
                        <input id="line_id" name="line_id" type="text" class="field" value="{{ old('line_id', auth()->user()->line_id) }}" maxlength="32" placeholder="line id">
                        @error('line_id')
                            <p class="error">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="hint sm:col-span-2">{{ __('Isi minimal salah satu media sosial: Instagram atau Line.') }}</p>

                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary">{{ __('Simpan kontak') }}</button>
                    </div>
                </form>
            </div>
        </section>
    </section>
@endsection
