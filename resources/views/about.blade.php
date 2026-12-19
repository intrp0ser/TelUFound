@extends('layouts.app')

@section('title', __('Tentang'))
@section('meta_description', __('Tentang TelUFound: cara kerja, privasi foto, dan metode pencocokan barang di lingkungan Telkom University.'))

@section('content')
    <section class="page-head border-b border-line">
        <div class="container-page grid gap-8 py-9 sm:py-12 lg:grid-cols-[1.1fr_0.9fr] lg:items-end">
            <div>
                <p class="eyebrow"><x-icon name="pin" class="size-4" /> {{ __('Tentang') }}</p>
                <h1 class="mt-2 max-w-2xl text-3xl leading-tight sm:text-4xl">
                    {{ __('Papan kampus untuk barang yang ingin pulang') }}
                </h1>
            </div>
            <p class="max-w-lg text-sm leading-relaxed text-muted lg:pb-1">
                {{ __('TelUFound dibuat untuk civitas Telkom University: mahasiswa, dosen, dan staf. Fokusnya sederhana: membuat laporan kehilangan dan temuan mudah ditemukan, aman, dan jelas tindak lanjutnya.') }}
            </p>
            <div class="flex items-start gap-3 border-t border-line pt-5 text-sm font-medium leading-relaxed text-ink lg:col-span-2">
                <svg aria-hidden="true" class="mt-0.5 size-5 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m7 7-5 5 5 5m10-10 5 5-5 5m-3-14-4 18"/>
                </svg>
                <p class="text-pretty">Developed By Dzaki Humam Muhandi, Lakia Raffa Ali, Wikky Fawwaz Al Maki</p>
            </div>
        </div>
    </section>

    <section class="container-page py-12 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
            <div>
                <p class="eyebrow">{{ __('Kenapa TelUFound ada') }}</p>
                <h2 class="mt-2 text-2xl sm:text-3xl">{{ __('Grup chat cepat tenggelam, papan laporan tidak') }}</h2>
            </div>
            <div class="prose-telufound max-w-2xl">
                <p>
                    {{ __('Informasi barang hilang sering tersebar di banyak grup pesan. Laporan yang masuk tenggelam oleh percakapan lain, foto berpindah tanpa konteks, dan kontak pribadi ikut tersebar. Akibatnya, barang yang sudah ditemukan pun sulit bertemu pemiliknya.') }}
                </p>
                <p>
                    {{ __('TelUFound menyimpan laporan dalam satu papan forum yang bisa dicari dan disaring. Setiap laporan punya status, foto publik yang sudah disensor, serta kontak Instagram/Line yang dapat dihubungi langsung.') }}
                </p>
            </div>
        </div>
    </section>

    <section class="border-y border-line bg-surface">
        <div class="container-page py-12 sm:py-16">
            <p class="eyebrow">{{ __('Alur') }}</p>
            <h2 class="mt-1 text-2xl sm:text-3xl">{{ __('Dari unggahan sampai barang kembali') }}</h2>

            <ol class="mt-8 grid gap-x-8 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
                <li class="border-t border-line pt-5">
                    <p class="text-xs text-faint tabular">01</p>
                    <h3 class="mt-2 text-lg">{{ __('Laporan dibuat') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Pengguna mengisi ciri barang, lokasi, waktu, dan foto. Laporan temuan menambahkan lokasi penyimpanan.') }}</p>
                </li>
                <li class="border-t border-line pt-5">
                    <p class="text-xs text-faint tabular">02</p>
                    <h3 class="mt-2 text-lg">{{ __('Foto diproses') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Gambar didekode ulang untuk menghapus EXIF, diperkecil, dikompresi, lalu area sensitif yang ditandai pengguna disensor.') }}</p>
                </li>
                <li class="border-t border-line pt-5">
                    <p class="text-xs text-faint tabular">03</p>
                    <h3 class="mt-2 text-lg">{{ __('Kandidat dicari') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Sistem membandingkan laporan dengan tipe berlawanan menggunakan sinyal visual dan konteks, lalu menampilkan kandidat di halaman detail.') }}</p>
                </li>
                <li class="border-t border-line pt-5">
                    <p class="text-xs text-faint tabular">04</p>
                    <h3 class="mt-2 text-lg">{{ __('Hubungi langsung') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ __('Instagram/Line pelapor tertera di halaman laporan. Pencari atau pemilik barang dapat menghubungi langsung untuk memverifikasi ciri dan mengatur pengambilan.') }}</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="container-page py-12 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
            <div>
                <p class="eyebrow">{{ __('Batasan') }}</p>
                <h2 class="mt-2 text-2xl sm:text-3xl">{{ __('Yang perlu diketahui') }}</h2>
            </div>
            <ul class="max-w-2xl space-y-3 text-sm leading-relaxed text-muted">
                <li class="border-b border-line pb-3">{{ __('Pencocokan foto bersifat heuristik. Kandidat tetap harus diperiksa manusia, dan tidak semua barang akan menemukan pasangan visual yang kuat.') }}</li>
                <li class="border-b border-line pb-3">{{ __('TelUFound hanya mempertemukan laporan. Kontak Instagram/Line tersedia langsung, dan setiap pengguna bertanggung jawab memastikan identitas pihak lain sebelum bertemu.') }}</li>
                <li>{{ __('Barang berharga tetap sebaiknya diserahkan melalui prosedur kampus yang berlaku. TelUFound membantu pertemuan, bukan menggantikan keamanan kampus.') }}</li>
            </ul>
        </div>
    </section>

    <section class="container-page pb-16">
        <div class="panel p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-[1fr_auto] md:items-center">
                <div>
                    <h2 class="text-2xl leading-tight sm:text-3xl">{{ __('Mulai dari satu laporan') }}</h2>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted">{{ __('Barang yang Anda temukan mungkin sedang dicari seseorang. Barang yang Anda laporkan mungkin sudah menunggu di papan kampus.') }}</p>
                </div>
                <div class="flex flex-wrap gap-2 md:justify-end">
                    <a href="{{ route('items.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> {{ __('Buat laporan') }}</a>
                    <a href="{{ route('items.index') }}" class="btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Cari barang') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
