@extends('layouts.app')

@section('content')
    <div class="page-head border-b border-line">
        <div class="container-page py-6 sm:py-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="eyebrow"><x-icon name="pin" class="size-4" /> {{ __('Panel admin') }}</p>
                    <h1 class="mt-1 text-2xl leading-tight sm:text-3xl">@yield('admin_title')</h1>
                    @hasSection('admin_description')
                        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">@yield('admin_description')</p>
                    @endif
                </div>

                <a href="{{ route('home') }}" class="btn-secondary">
                    {{ __('Lihat situs') }}
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M7 4h9v9M16 4 5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>

            <x-admin-nav class="mt-6" />
        </div>
    </div>

    <div class="container-page py-8 sm:py-10">
        @yield('admin')
    </div>
@endsection
