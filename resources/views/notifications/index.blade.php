@extends('layouts.app')

@section('title', __('Notifikasi'))
@section('meta_description', __('Notifikasi kandidat barang mirip di TelUFound.'))

@section('content')
    @php($unreadCount = auth()->user()->unreadNotifications()->count())

    <section class="page-head border-b border-line">
        <div class="container-page py-7 sm:py-9">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow"><x-icon name="pin" class="size-4" /> {{ __('Kotak masuk') }}</p>
                    <h1 class="mt-1 text-3xl leading-tight sm:text-4xl">{{ __('Notifikasi') }}</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted">
                        {{ __('Kabar kandidat barang yang mirip dengan laporan Anda.') }}
                    </p>
                </div>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="btn-secondary">{{ __('Tandai semua dibaca') }}</button>
                    </form>
                @endif
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-faint">
                <span class="inline-flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-600" aria-hidden="true"></span>
                    {{ __(':count belum dibaca', ['count' => $unreadCount]) }}
                </span>
                <span>{{ __(':count total notifikasi', ['count' => $notifications->total()]) }}</span>
            </div>
        </div>
    </section>

    <section class="container-page py-7 sm:py-9">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <p class="eyebrow">{{ __('Terbaru dulu') }}</p>
                        <h2 class="mt-1 text-xl">{{ __('Aktivitas akun') }}</h2>
                    </div>
                    @if ($unreadCount > 0)
                        <span class="text-xs font-medium text-accent">{{ __(':count baru', ['count' => $unreadCount]) }}</span>
                    @endif
                </div>

                @if ($notifications->isEmpty())
                    <div class="px-5 py-10">
                        <x-empty-state :title="__('Belum ada notifikasi')" :description="__('Saat ada kandidat barang yang mirip dengan laporan Anda, kabarnya akan muncul di sini.')">
                            <a href="{{ route('items.index') }}" class="btn-secondary">{{ __('Telusuri papan laporan') }}</a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="px-5">
                        @foreach ($notifications as $notification)
                            <x-notification-row :notification="$notification" />
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="space-y-4">
                <div class="card p-5">
                    <p class="eyebrow">{{ __('Jenis kabar') }}</p>
                    <ul class="mt-3 space-y-3 text-sm leading-relaxed text-muted">
                        <li class="flex gap-2.5">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                            <span><span class="font-medium text-ink">{{ __('Kandidat mirip.') }}</span> {{ __('Pencocokan visual menemukan laporan dengan ciri serupa.') }}</span>
                        </li>
                    </ul>
                </div>

                <div class="card p-5">
                    <p class="text-sm font-medium">{{ __('Kontak sosial terbuka') }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-muted">{{ __('Instagram dan Line pelapor/penemu tertera langsung di halaman laporan.') }}</p>
                </div>

                <a href="{{ route('dashboard') }}" class="btn-secondary btn-block">{{ __('Kembali ke dashboard') }}</a>
            </aside>
        </div>

        <x-pagination :paginator="$notifications" :noun="__('notifikasi')" />
    </section>
@endsection
