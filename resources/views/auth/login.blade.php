@extends('layouts.auth')

@section('title', __('Masuk'))
@section('meta_description', __('Masuk ke TelUFound dengan akun email kampus Telkom University.'))

@section('content')
    <div class="login-form">
        <h1>{{ __('Selamat datang') }}<span class="text-accent">!</span></h1>
        <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ __('Masuk ke TelUFound dengan email kampusmu.') }}</p>

        @if (session('status'))
            <x-alert type="success" class="mt-5">{{ session('status') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-8">
            @csrf
            <div>
                <label for="email" class="label">{{ __('Email kampus') }}</label>
                <div class="input-icon">
                    <x-icon name="mail" />
                    <input id="email" name="email" type="email" class="field field-lg" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@student.telkomuniversity.ac.id" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')
                    <p id="email-error" class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="mt-5">
                <label for="password" class="label">{{ __('Kata sandi') }}</label>
                <div class="input-icon">
                    <x-icon name="lock" />
                    <input id="password" name="password" type="password" class="field field-lg pr-12" required autocomplete="current-password" placeholder="{{ __('Masukkan kata sandi') }}">
                    <x-password-toggle />
                </div>
                @error('password')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <label for="remember" class="mt-2 flex min-h-11 w-fit cursor-pointer items-center gap-2.5 text-sm text-muted">
                <input id="remember" name="remember" type="checkbox" value="1" class="size-4 accent-brand-600" @checked(old('remember'))>
                {{ __('Ingat saya') }}
            </label>
            <button type="submit" class="btn-primary btn-block mt-4">{{ __('Masuk') }} <x-icon name="arrow" /></button>
        </form>
        <p class="mt-7 text-center text-sm text-muted">
            {{ __('Belum punya akun?') }}
            <a href="{{ route('register') }}" class="ml-1 font-semibold text-accent hover:underline">{{ __('Daftar sekarang') }}</a>
        </p>
    </div>
@endsection
