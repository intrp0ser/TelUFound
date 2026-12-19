@extends('layouts.auth')

@section('title', __('Daftar'))
@section('meta_description', __('Buat akun TelUFound dengan email kampus Telkom University.'))

@section('content')
    <div>
        <p class="eyebrow">{{ __('Pendaftaran') }}</p>
        <h1 class="mt-2 text-3xl leading-tight sm:text-4xl">{{ __('Buat akun kampus') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">
            {{ __('Satu akun untuk melaporkan barang, menampilkan kontak sosial, dan menerima notifikasi kandidat yang mirip.') }}
        </p>

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="name" class="label">{{ __('Nama lengkap') }}</label>
                <input id="name" name="name" type="text" class="field field-lg" value="{{ old('name') }}" required minlength="3" maxlength="100" autocomplete="name" placeholder="{{ __('Nama sesuai identitas kampus') }}">
                @error('name')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="label">{{ __('Email kampus') }}</label>
                <input id="email" name="email" type="email" class="field field-lg" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@student.telkomuniversity.ac.id">
                <p class="hint">{{ __('Gunakan email aktif berdomain Telkom University.') }}</p>
                @error('email')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="instagram_username" class="label">Instagram</label>
                    <input id="instagram_username" name="instagram_username" type="text" class="field" value="{{ old('instagram_username') }}" maxlength="30" autocomplete="off" placeholder="nama.pengguna">
                    @error('instagram_username')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="line_id" class="label">Line</label>
                    <input id="line_id" name="line_id" type="text" class="field" value="{{ old('line_id') }}" maxlength="32" autocomplete="off" placeholder="line id">
                    @error('line_id')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <p class="hint">{{ __('Isi minimal salah satu media sosial: Instagram atau Line.') }}</p>
            <p class="hint">{{ __('Instagram dan Line tampil publik di setiap laporan Anda agar pencari dapat menghubungi langsung. Isi tanpa tanda @.') }}</p>

            <div>
                <label for="password" class="label">{{ __('Kata sandi') }}</label>
                <div class="relative">
                    <input id="password" name="password" type="password" class="field field-lg pr-12" required minlength="8" autocomplete="new-password" placeholder="{{ __('Minimal 8 karakter') }}">
                    <x-password-toggle />
                </div>
                @error('password')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label">{{ __('Ulangi kata sandi') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field field-lg" required minlength="8" autocomplete="new-password" placeholder="{{ __('Ketik ulang kata sandi') }}">
            </div>

            <button type="submit" class="btn-primary btn-block">{{ __('Buat akun') }}</button>
        </form>

        <p class="mt-6 text-sm text-muted">
            {{ __('Sudah punya akun?') }}
            <a href="{{ route('login') }}" class="link">{{ __('Masuk di sini') }}</a>
        </p>

        <div class="mt-6 rounded-xl bg-raised/70 p-4">
            <p class="text-xs font-medium text-faint">{{ __('Kenapa email kampus?') }}</p>
            <p class="mt-1 text-xs leading-relaxed text-muted">
                {{ __('Domain kampus membantu menjaga papan laporan tetap khusus untuk civitas Telkom University. Email tidak ditampilkan di halaman publik.') }}
            </p>
        </div>
    </div>
@endsection
