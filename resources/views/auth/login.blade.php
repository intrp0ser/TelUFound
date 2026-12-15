@extends('layouts.auth')

@section('title', __('Masuk'))
@section('meta_description', __('Masuk ke TelUFound dengan akun email kampus Telkom University.'))

@section('content')
    <div>
        <p class="eyebrow">{{ __('Akun kampus') }}</p>
        <h1 class="mt-2 text-3xl leading-tight sm:text-4xl">{{ __('Masuk dengan email kampus') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">
            {{ __('Gunakan email kampus untuk mengelola laporan, kontak sosial, dan notifikasi Anda.') }}
        </p>

        @if (session('status'))
            <x-alert type="success" class="mt-5">{{ session('status') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="label">{{ __('Email kampus') }}</label>
                <input id="email" name="email" type="email" class="field field-lg" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@student.telkomuniversity.ac.id">
                @error('email')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">{{ __('Kata sandi') }}</label>
                <div class="relative">
                    <input id="password" name="password" type="password" class="field field-lg pr-24" required autocomplete="current-password" placeholder="{{ __('Masukkan kata sandi') }}">
                    <button type="button" data-password-toggle="password" class="absolute inset-y-0 right-1 inline-flex min-h-9 items-center rounded px-3 text-xs font-medium text-accent hover:bg-raised" aria-controls="password" aria-pressed="false">
                        {{ __('Tampilkan') }}
                    </button>
                </div>
                @error('password')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-4">
                <label for="remember" class="flex min-h-10 cursor-pointer items-center gap-2 text-sm text-muted">
                    <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 rounded border-line accent-brand-600" @checked(old('remember'))>
                    {{ __('Ingat saya') }}
                </label>
            </div>

            <button type="submit" class="btn-primary btn-block">{{ __('Masuk ke akun') }}</button>
        </form>

        <p class="mt-6 text-sm text-muted">
            {{ __('Belum punya akun?') }}
            <a href="{{ route('register') }}" class="link">{{ __('Daftar dengan email kampus') }}</a>
        </p>
    </div>
@endsection
