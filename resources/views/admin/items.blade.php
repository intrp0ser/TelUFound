@extends('layouts.admin')

@section('title', __('Kelola laporan'))
@section('admin_title', __('Kelola laporan'))
@section('admin_description', __('Sembunyikan laporan bermasalah dari publik atau hapus beserta media yang tersimpan.'))
@section('admin')
    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-faint">
        <span><span class="font-medium text-ink tabular">{{ number_format($totalItems, 0, ',', '.') }}</span> {{ __('total laporan') }}</span>
        <span><span class="font-medium text-ink tabular">{{ number_format($hiddenItems, 0, ',', '.') }}</span> {{ __('disembunyikan') }}</span>
        <span><span class="font-medium text-ink tabular">{{ number_format($totalItems - $hiddenItems, 0, ',', '.') }}</span> {{ __('tampil publik') }}</span>
    </div>

    <form method="GET" action="{{ route('admin.items.index') }}" class="card mt-5 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-medium">{{ __('Cari dan saring') }}</h2>
            <a href="{{ route('admin.items.index') }}" class="text-xs font-medium text-accent hover:text-accent-strong">{{ __('Reset') }}</a>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_11rem_auto] lg:items-end">
            <div>
                <label for="q" class="label">{{ __('Kata kunci') }}</label>
                <input id="q" name="q" type="search" class="field" value="{{ $filters['q'] }}" placeholder="{{ __('Judul, lokasi, atau nama pelapor') }}">
            </div>
            <div>
                <label for="type" class="label">{{ __('Jenis') }}</label>
                <select id="type" name="type" class="field">
                    <option value="">{{ __('Semua jenis') }}</option>
                    <option value="hilang" @selected($filters['type'] === 'hilang')>{{ __('Hilang') }}</option>
                    <option value="temuan" @selected($filters['type'] === 'temuan')>{{ __('Temuan') }}</option>
                </select>
            </div>
            <div>
                <label for="visibility" class="label">{{ __('Visibilitas') }}</label>
                <select id="visibility" name="visibility" class="field">
                    <option value="">{{ __('Semua') }}</option>
                    <option value="tampil" @selected($filters['visibility'] === 'tampil')>{{ __('Tampil publik') }}</option>
                    <option value="tersembunyi" @selected($filters['visibility'] === 'tersembunyi')>{{ __('Disembunyikan') }}</option>
                </select>
            </div>
            <button type="submit" class="btn-primary">{{ __('Terapkan') }}</button>
        </div>
    </form>

    @if ($items->isEmpty())
        <div class="mt-6">
            <x-empty-state :title="__('Tidak ada laporan')" :description="__('Tidak ada laporan yang cocok dengan filter saat ini. Coba kata kunci lain atau reset filter.')">
                <a href="{{ route('admin.items.index') }}" class="btn-secondary">{{ __('Reset filter') }}</a>
            </x-empty-state>
        </div>
    @else
        <div class="card mt-6 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[54rem] text-left text-sm">
                    <thead class="border-b border-line bg-raised/40 text-xs text-faint">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Laporan') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Kategori') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Visibilitas') }}</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($items as $item)
                            <tr class="align-top hover:bg-raised/40">
                                <td class="px-5 py-4">
                                    <div class="flex gap-3">
                                        <a href="{{ route('items.show', $item) }}" class="block h-14 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-raised">
                                            @if ($item->images->first())
                                                <img src="{{ Storage::disk('public')->url($item->images->first()->thumbnail_path) }}" alt="" class="h-full w-full object-cover" loading="eager">
                                            @else
                                                <span class="flex h-full items-center justify-center text-xs text-faint">{{ __('Tanpa foto') }}</span>
                                            @endif
                                        </a>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <x-type-badge :type="$item->type" />
                                                @if ($item->is_hidden)
                                                    <span class="badge-pending">{{ __('Disembunyikan') }}</span>
                                                @endif
                                            </div>
                                            <a href="{{ route('items.show', $item) }}" class="mt-1 block max-w-80 truncate text-sm font-medium hover:text-accent">{{ $item->title }}</a>
                                            <p class="mt-0.5 text-xs text-faint">{{ $item->user->name }} · {{ $item->created_at->translatedFormat('j M Y, H:i') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium">{{ $item->category->label() }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $item->location }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <x-status-badge :status="$item->status" />
                                </td>
                                <td class="px-4 py-4">
                                    @if ($item->is_hidden)
                                        <span class="badge-pending">{{ __('Disembunyikan') }}</span>
                                    @else
                                        <span class="badge-active">{{ __('Publik') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                        <a href="{{ route('items.show', $item) }}" class="inline-flex min-h-9 items-center rounded px-2.5 text-xs font-medium text-accent hover:bg-raised">{{ __('Lihat') }}</a>

                                        <form method="POST" action="{{ route('admin.items.update', $item) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="is_hidden" value="{{ $item->is_hidden ? 0 : 1 }}">
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded px-2.5 text-xs font-medium text-muted hover:bg-raised hover:text-ink">
                                                {{ $item->is_hidden ? __('Tampilkan') : __('Sembunyikan') }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.items.destroy', $item) }}" data-confirm="{{ __('Hapus laporan ini beserta semua foto dan thumbnail? Tindakan ini tidak dapat dibatalkan.') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded px-2.5 text-xs font-medium text-accent hover:bg-raised">{{ __('Hapus') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <x-pagination :paginator="$items" />
    @endif
@endsection
