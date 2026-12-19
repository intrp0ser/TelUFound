@extends('layouts.app')

@section('title', $item->title)
@section('meta_description', \Illuminate\Support\Str::limit($item->description, 150))

@section('content')
    @php
        $mainImage = $item->images->first();
        $canManage = auth()->check() && (auth()->id() === $item->user_id || auth()->user()->isAdmin());
        $isOpen = $item->status === \App\Enums\ItemStatus::Active;
        $contactLabel = $item->type === \App\Enums\ItemType::Found ? __('Hubungi penemu') : __('Hubungi pelapor');
    @endphp

    <div class="border-b border-line">
        <div class="container-page py-3">
            <nav aria-label="{{ __('Jejak navigasi') }}">
                <ol class="flex flex-wrap items-center gap-2 text-xs text-faint">
                    <li><a href="{{ route('home') }}" class="hover:text-ink">{{ __('Beranda') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('items.index') }}" class="hover:text-ink">{{ __('Cari barang') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="max-w-full truncate text-muted" aria-current="page">{{ $item->title }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="container-page py-10 sm:py-12">
        @if ($item->is_hidden)
            <x-alert type="error" class="mb-6">
                {{ __('Laporan ini disembunyikan dari halaman publik. Hanya pemilik laporan dan admin yang dapat melihatnya.') }}
            </x-alert>
        @endif

        <div class="grid gap-8 lg:grid-cols-[1.08fr_0.92fr] lg:gap-10">
            <div>
                <div data-gallery>
                    <div class="overflow-hidden rounded-2xl border border-line bg-raised">
                        @if ($mainImage)
                            <img
                                data-gallery-main
                                src="{{ Storage::disk('public')->url($mainImage->public_path) }}"
                                alt="{{ __('Foto :title', ['title' => $item->title]) }}"
                                class="aspect-[4/3] w-full object-contain"
                            >
                        @else
                            <div class="flex aspect-[4/3] flex-col items-center justify-center gap-3 text-muted">
                                <svg class="h-10 w-10" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                    <path d="M7 3.5h12.5L25 9v19.5H7z" stroke="currentColor" stroke-width="1.5"/>
                                    <circle cx="11" cy="9" r="1.75" stroke="currentColor" stroke-width="1.5"/>
                                </svg>
                                <p class="text-sm font-medium">{{ __('Foto tidak tersedia') }}</p>
                            </div>
                        @endif
                    </div>

                    @if ($item->images->count() > 1)
                        <div class="mt-3 grid grid-cols-3 gap-3">
                            @foreach ($item->images as $image)
                                <button
                                    type="button"
                                    data-gallery-thumb
                                    data-src="{{ Storage::disk('public')->url($image->public_path) }}"
                                    data-alt="{{ __('Foto :title :number', ['title' => $item->title, 'number' => $loop->iteration]) }}"
                                    class="overflow-hidden rounded-lg border border-line bg-raised focus:outline-none {{ $loop->first ? 'ring-2 ring-brand-600' : '' }}"
                                    aria-label="{{ __('Tampilkan foto :number', ['number' => $loop->iteration]) }}"
                                    aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                >
                                    <img src="{{ Storage::disk('public')->url($image->thumbnail_path) }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <p class="mt-3 text-xs leading-relaxed text-faint">
                    {{ __('Foto publik telah melalui sensor area sensitif dan watermark. Versi tanpa sensor tidak disimpan oleh sistem.') }}
                </p>
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-type-badge :type="$item->type" />
                    <x-status-badge :status="$item->status" />
                    @if ($item->is_hidden)
                        <span class="badge-closed">{{ __('Disembunyikan') }}</span>
                    @endif
                </div>

                <h1 class="mt-4 text-3xl leading-tight sm:text-4xl">{{ $item->title }}</h1>

                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="tag" class="size-4" /> {{ $item->category->label() }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="pin" class="size-4 text-accent" /> {{ $item->location }}</span>
                    <time class="inline-flex items-center gap-1.5" datetime="{{ $item->occurred_at?->toDateString() }}">
                        <x-icon name="calendar" class="size-4" /> {{ $item->occurred_at?->translatedFormat('j M Y') }}
                    </time>
                </div>

                <p class="rich-text mt-5">{{ $item->description }}</p>

                <div class="card mt-6 p-5">
                    <p class="eyebrow"><x-icon name="mail" class="size-4" /> {{ $contactLabel }}</p>
                    <p class="mt-2 text-lg font-semibold text-ink">{{ $item->user->name }}</p>

                    <div class="mt-3 space-y-1.5 text-sm">
                        @if ($item->user->instagram_username)
                            <p>
                                <span class="text-faint">Instagram:</span>
                                <a href="https://instagram.com/{{ $item->user->instagram_username }}" target="_blank" rel="noopener" class="link">&#64;{{ $item->user->instagram_username }}</a>
                            </p>
                        @endif
                        @if ($item->user->line_id)
                            <p>
                                <span class="text-faint">Line:</span>
                                <span class="font-medium text-ink">{{ $item->user->line_id }}</span>
                            </p>
                        @endif
                        @if (! $item->user->instagram_username && ! $item->user->line_id)
                            <p class="text-sm leading-relaxed text-muted">{{ __('Pengguna ini belum mengisi kontak sosial. Gunakan prosedur keamanan kampus untuk bertemu.') }}</p>
                        @endif
                    </div>

                    <p class="mt-4 border-t border-line pt-3 text-xs leading-relaxed text-faint">{{ __('Hubungi langsung pemilik laporan melalui Instagram/Line.') }}</p>
                </div>

                @if ($canManage && $isOpen)
                    <div class="card mt-6 p-5">
                        <p class="text-sm font-medium">{{ __('Kelola laporan') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @can('update', $item)
                                <a href="{{ route('items.edit', $item) }}" class="btn-secondary">{{ __('Edit laporan') }}</a>
                            @endcan

                            @can('close', $item)
                                <form method="POST" action="{{ route('items.action', $item) }}" data-confirm="{{ __('Tandai laporan ini sebagai selesai? Status tidak dapat dikembalikan dari halaman ini.') }}">
                                    @csrf
                                    <input type="hidden" name="action" value="selesai">
                                    <button type="submit" class="btn-primary">{{ __('Tandai selesai') }}</button>
                                </form>
                                <form method="POST" action="{{ route('items.action', $item) }}" data-confirm="{{ __('Tutup laporan ini? Laporan akan keluar dari daftar aktif.') }}">
                                    @csrf
                                    <input type="hidden" name="action" value="tutup">
                                    <button type="submit" class="btn-secondary">{{ __('Tutup laporan') }}</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-12 grid gap-8 lg:grid-cols-[1.08fr_0.92fr] lg:gap-10">
            <div>
                <section>
                    <h2 class="text-2xl sm:text-3xl">{{ __('Rincian laporan') }}</h2>
                    <dl class="mt-4 divide-y divide-line border-y border-line text-sm">
                        <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-faint">{{ __('Kategori') }}</dt>
                            <dd class="font-medium">{{ $item->category->label() }}</dd>
                        </div>
                        <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-faint">{{ __('Lokasi') }}</dt>
                            <dd class="font-medium">
                                {{ $item->location }}
                                @if ($item->location_detail)
                                    <span class="block font-normal text-muted">{{ $item->location_detail }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-faint">{{ __('Waktu kejadian') }}</dt>
                            <dd class="font-medium tabular">{{ $item->occurred_at?->translatedFormat('l, j F Y · H:i') }}</dd>
                        </div>
                        <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-faint">{{ __('Dilaporkan oleh') }}</dt>
                            <dd class="font-medium">
                                {{ $item->user->name }}
                                <span class="block text-xs font-normal text-faint">{{ $item->created_at->diffForHumans() }}</span>
                            </dd>
                        </div>
                        <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-faint">{{ __('Status') }}</dt>
                            <dd><x-status-badge :status="$item->status" /></dd>
                        </div>

                        @if ($item->type === \App\Enums\ItemType::Found)
                            <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                                <dt class="text-faint">{{ __('Disimpan di') }}</dt>
                                <dd class="rich-text font-medium">{{ $item->storage_location ?: __('Belum diisi') }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                @if ($matches->isNotEmpty())
                    <section class="mt-10">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="eyebrow">{{ __('Pencocokan visual') }}</p>
                                <h2 class="mt-1 text-2xl sm:text-3xl">{{ __('Mungkin cocok dengan') }}</h2>
                            </div>
                            <p class="max-w-xs text-xs leading-relaxed text-faint">{{ __('Skor dihitung dari hash visual, histogram warna, kategori, warna, dan lokasi.') }}</p>
                        </div>

                        <div class="mt-4 space-y-3">
                            @foreach ($matches as $match)
                                @php($candidate = $match->candidateItem)
                                <a href="{{ route('items.show', $candidate) }}" class="group flex gap-4 rounded-xl border border-line bg-surface p-4 transition-colors hover:border-ink/20">
                                    <div class="h-20 w-24 shrink-0 overflow-hidden rounded-lg border border-line bg-raised">
                                        @if ($candidate->images->first())
                                            <img src="{{ Storage::disk('public')->url($candidate->images->first()->thumbnail_path) }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-type-badge :type="$candidate->type" />
                                            <span class="text-xs font-medium text-accent tabular">{{ __(':score% mirip', ['score' => round($match->score * 100)]) }}</span>
                                        </div>
                                        <p class="mt-1 line-clamp-2 text-base font-medium leading-snug group-hover:text-accent">{{ $candidate->title }}</p>
                                        <p class="mt-1 text-xs text-faint">{{ $candidate->category->label() }} · {{ $candidate->location }} · {{ $candidate->occurred_at?->translatedFormat('j M Y') }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="space-y-6">
                <div class="card p-5">
                    <p class="eyebrow">{{ __('Privasi foto') }}</p>
                    <h2 class="mt-1 text-xl">{{ __('Kenapa ada area yang disensor?') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted">
                        {{ __('Foto barang sering memuat nama, NIM, nomor kartu, atau wajah. Area tersebut disensor pada versi publik, dan versi tanpa sensor tidak disimpan oleh sistem.') }}
                    </p>
                    <a href="{{ route('about') }}" class="mt-4 inline-flex min-h-9 items-center text-sm font-medium text-accent hover:text-accent-strong">{{ __('Selengkapnya di halaman Tentang') }}</a>
                </div>

                @auth
                    @if (auth()->id() !== $item->user_id)
                        <details class="card p-5">
                            <summary class="cursor-pointer text-sm font-medium text-ink">{{ __('Laporkan konten ini') }}</summary>
                            <p class="mt-2 text-xs leading-relaxed text-faint">{{ __('Gunakan formulir ini jika laporan berisi informasi palsu, foto tidak pantas, atau indikasi penyalahgunaan.') }}</p>

                            <form method="POST" action="{{ route('reports.store', $item) }}" class="mt-4">
                                @csrf
                                <div>
                                    <label for="reason" class="label">{{ __('Alasan') }}</label>
                                    <select id="reason" name="reason" class="field" required>
                                        <option value="">{{ __('Pilih alasan') }}</option>
                                        <option value="Informasi tidak sesuai" @selected(old('reason') === 'Informasi tidak sesuai')>{{ __('Informasi tidak sesuai') }}</option>
                                        <option value="Foto tidak pantas" @selected(old('reason') === 'Foto tidak pantas')>{{ __('Foto tidak pantas') }}</option>
                                        <option value="Spam atau penipuan" @selected(old('reason') === 'Spam atau penipuan')>{{ __('Spam atau penipuan') }}</option>
                                        <option value="Barang berbahaya" @selected(old('reason') === 'Barang berbahaya')>{{ __('Barang berbahaya') }}</option>
                                        <option value="Lainnya" @selected(old('reason') === 'Lainnya')>{{ __('Lainnya') }}</option>
                                    </select>
                                    @error('reason')
                                        <p class="error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="mt-3">
                                    <label for="details" class="label">{{ __('Keterangan (opsional)') }}</label>
                                    <textarea id="details" name="details" rows="3" class="field" maxlength="2000" placeholder="{{ __('Jelaskan bagian yang perlu ditinjau admin.') }}">{{ old('details') }}</textarea>
                                    @error('details')
                                        <p class="error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" class="btn-secondary mt-3">{{ __('Kirim laporan') }}</button>
                            </form>
                        </details>
                    @endif
                @else
                    <div class="card p-5">
                        <p class="text-sm font-medium">{{ __('Kontak sosial terbuka') }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Instagram/Line pelapor sudah tertera di halaman ini. Anda dapat menghubungi langsung.') }}</p>
                        <a href="{{ route('register') }}" class="btn-secondary mt-4">{{ __('Buat akun kampus') }}</a>
                    </div>
                @endauth

                <div class="card p-5">
                    <p class="eyebrow">{{ __('Tips aman') }}</p>
                    <ul class="mt-3 space-y-2 text-sm leading-relaxed text-muted">
                        <li>{{ __('Bertemu di area kampus yang ramai pada jam layanan.') }}</li>
                        <li>{{ __('Jangan mengirim uang atau kode OTP kepada siapa pun.') }}</li>
                        <li>{{ __('Untuk barang berharga, gunakan prosedur keamanan kampus.') }}</li>
                    </ul>
                </div>
            </aside>
        </div>
    </section>
@endsection
