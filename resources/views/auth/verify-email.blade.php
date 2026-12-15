@extends('layouts.auth')

@section('title', __('Verifikasi email'))
@section('meta_description', __('Verifikasi email kampus untuk mengaktifkan akses penuh ke TelUFound.'))

@section('content')
    <div>
        <p class="eyebrow">{{ __('Verifikasi email') }}</p>
        <h1 class="mt-2 text-3xl leading-tight sm:text-4xl">{{ __('Periksa email kampus Anda') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">
            {{ __('Kami mengirim tautan verifikasi ke :email. Buka tautan itu untuk mengaktifkan akses penuh.', ['email' => auth()->user()->email]) }}
        </p>

        @if (session('status'))
            <x-alert type="success" class="mt-5">{{ session('status') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="btn-primary btn-block">{{ __('Kirim ulang tautan verifikasi') }}</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="text-sm text-muted underline-offset-4 hover:text-ink hover:underline">{{ __('Keluar') }}</button>
        </form>
    </div>
@endsection
