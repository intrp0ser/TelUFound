@extends('layouts.admin')

@section('title', __('Kelola pengguna'))
@section('admin_title', __('Kelola pengguna'))
@section('admin_description', __('Nonaktifkan akun yang melanggar aturan. Akun nonaktif tidak dapat membuat laporan atau mengubah profil.'))
@section('admin')
    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-faint">
        <span><span class="font-medium text-ink tabular">{{ number_format($totalUsers, 0, ',', '.') }}</span> {{ __('pengguna') }}</span>
        <span><span class="font-medium text-ink tabular">{{ number_format($adminUsers, 0, ',', '.') }}</span> {{ __('admin') }}</span>
        <span><span class="font-medium text-ink tabular">{{ number_format($inactiveUsers, 0, ',', '.') }}</span> {{ __('nonaktif') }}</span>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="card mt-5 p-4 sm:p-5">
        <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            <div>
                <label for="q" class="label">{{ __('Cari pengguna') }}</label>
                <input id="q" name="q" type="search" class="field" value="{{ $query }}" placeholder="{{ __('Nama atau email kampus') }}">
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn-primary">{{ __('Cari') }}</button>
                @if ($query !== '')
                    <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('Reset') }}</a>
                @endif
            </div>
        </div>
    </form>

    @if ($users->isEmpty())
        <div class="mt-6">
            <x-empty-state :title="__('Pengguna tidak ditemukan')" :description="__('Tidak ada akun yang cocok dengan kata kunci tersebut. Coba nama atau email lain.')">
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">{{ __('Reset pencarian') }}</a>
            </x-empty-state>
        </div>
    @else
        <div class="card mt-6 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[46rem] text-left text-sm">
                    <thead class="border-b border-line bg-raised/40 text-xs text-faint">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Pengguna') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Peran') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Bergabung') }}</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($users as $user)
                            <tr class="hover:bg-raised/40">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-raised text-xs font-semibold text-ink" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium">{{ $user->name }}</p>
                                            <p class="truncate text-xs text-faint">{{ $user->email }}</p>
                                            @if ($user->phone)
                                                <p class="mt-0.5 text-xs text-faint">{{ $user->phone }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    @if ($user->role === 'admin')
                                        <span class="badge-lost">{{ __('Admin') }}</span>
                                    @else
                                        <span class="badge-found">{{ __('User') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    @if ($user->is_active)
                                        <span class="badge-active">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge-closed">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-xs text-faint tabular">{{ $user->created_at->translatedFormat('j M Y') }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex justify-end">
                                        @if ($user->id === auth()->id())
                                            <span class="inline-flex min-h-9 items-center px-2 text-xs text-faint">{{ __('Akun Anda') }}</span>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.update', $user) }}" data-confirm="{{ $user->is_active ? __('Nonaktifkan akun ini? Pengguna tidak dapat masuk atau membuat laporan.') : __('Aktifkan kembali akun ini?') }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                                <button type="submit" class="inline-flex min-h-9 items-center rounded px-2.5 text-xs font-medium {{ $user->is_active ? 'text-accent hover:bg-raised' : 'text-moss-700 hover:bg-raised' }}">
                                                    {{ $user->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <x-pagination :paginator="$users" :noun="__('pengguna')" />
    @endif
@endsection
