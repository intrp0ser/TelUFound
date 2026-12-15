@extends('layouts.app')

@php
    $isEdit = $item->exists;
    $currentType = old('type', $type->value);
    $isFound = $currentType === \App\Enums\ItemType::Found->value;
    $categoryValue = old('category', $item->category?->value);
@endphp

@section('title', $isEdit ? __('Edit laporan') : ($isFound ? __('Lapor barang temuan') : __('Lapor barang hilang')))
@section('meta_description', __('Buat laporan barang hilang atau temuan di TelUFound. Lengkapi ciri barang, lokasi, waktu, dan foto.'))

@section('content')
    <section class="border-b border-line">
        <div class="container-page py-10 sm:py-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">{{ $isEdit ? __('Perbarui laporan') : __('Laporan baru') }}</p>
                    <h1 class="mt-1 text-3xl leading-tight sm:text-4xl" data-type-title data-title-lost="{{ __('Lapor barang hilang') }}" data-title-found="{{ __('Lapor barang temuan') }}">
                        {{ $isEdit ? __('Edit laporan') : ($isFound ? __('Lapor barang temuan') : __('Lapor barang hilang')) }}
                    </h1>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted" data-type-description data-description-lost="{{ __('Tulis ciri barang sejelas mungkin agar orang yang menemukannya dapat mencocokkan laporan Anda.') }}" data-description-found="{{ __('Simpan barang di tempat yang aman, lalu isi detail temuan. Pencari dapat menghubungi kontak sosial Anda.') }}">
                        @if ($isEdit)
                            {{ __('Perbarui informasi yang berubah. Jenis laporan tidak dapat diubah setelah dibuat.') }}
                        @elseif ($isFound)
                            {{ __('Simpan barang di tempat yang aman, lalu isi detail temuan. Pencari dapat menghubungi kontak sosial Anda.') }}
                        @else
                            {{ __('Tulis ciri barang sejelas mungkin agar orang yang menemukannya dapat mencocokkan laporan Anda.') }}
                        @endif
                    </p>
                </div>

                <a href="{{ $isEdit ? route('items.show', $item) : route('items.index') }}" class="btn-secondary">
                    {{ $isEdit ? __('Kembali ke laporan') : __('Lihat papan laporan') }}
                </a>
            </div>
        </div>
    </section>

    <section class="container-page py-10 sm:py-12">
        @if ($errors->any())
            <x-alert type="error" class="mb-6">
                <span class="block font-medium">{{ __('Laporan belum dapat dikirim.') }}</span>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm font-normal">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('items.update', $item) : route('items.store') }}"
            enctype="multipart/form-data"
            data-item-form
            data-type="{{ $currentType }}"
            class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="space-y-6">
                <div class="card card-pad">
                    <h2 class="text-lg font-medium">{{ __('Jenis laporan') }}</h2>

                    @if ($isEdit)
                        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-lg border border-line bg-raised/60 p-4">
                            <x-type-badge :type="$item->type" />
                            <p class="text-sm text-muted">{{ __('Jenis laporan tidak dapat diubah. Jika jenis salah, buat laporan baru.') }}</p>
                        </div>
                    @else
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="hilang" class="peer sr-only" @checked($currentType === 'hilang')>
                                <span class="flex h-full flex-col rounded-lg border border-line bg-surface p-4 transition-colors peer-checked:border-brand-600 peer-checked:bg-raised peer-focus-visible:ring-2 peer-focus-visible:ring-brand-200">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="font-medium">{{ __('Barang hilang') }}</span>
                                        <span class="badge-lost">{{ __('Hilang') }}</span>
                                    </span>
                                    <span class="mt-2 text-sm leading-relaxed text-muted">{{ __('Saya kehilangan barang dan ingin mencari keberadaannya.') }}</span>
                                </span>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="temuan" class="peer sr-only" @checked($currentType === 'temuan')>
                                <span class="flex h-full flex-col rounded-lg border border-line bg-surface p-4 transition-colors peer-checked:border-brand-600 peer-checked:bg-raised peer-focus-visible:ring-2 peer-focus-visible:ring-brand-200">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="font-medium">{{ __('Barang temuan') }}</span>
                                        <span class="badge-found">{{ __('Temuan') }}</span>
                                    </span>
                                    <span class="mt-2 text-sm leading-relaxed text-muted">{{ __('Saya menemukan barang dan ingin mengembalikannya ke pemilik.') }}</span>
                                </span>
                            </label>
                        </div>
                        @error('type')
                            <p class="error">{{ $message }}</p>
                        @enderror
                    @endif
                </div>

                <div class="card card-pad">
                    <h2 class="text-lg font-medium">{{ __('Detail barang') }}</h2>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="category" class="label">{{ __('Kategori') }}</label>
                            <select id="category" name="category" class="field" required data-category-select>
                                <option value="">{{ __('Pilih kategori') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->value }}" @selected($categoryValue === $category->value)>{{ $category->label() }}</option>
                                @endforeach
                            </select>
                            @error('category')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="primary_color" class="label">{{ __('Warna utama') }} <span class="font-normal text-muted">({{ __('opsional') }})</span></label>
                            <input id="primary_color" name="primary_color" type="text" class="field" value="{{ old('primary_color', $item->primary_color) }}" maxlength="60" list="color-options" placeholder="{{ __('Contoh: hitam, biru navy') }}">
                            <datalist id="color-options">
                                <option value="Hitam">
                                <option value="Putih">
                                <option value="Abu-abu">
                                <option value="Merah">
                                <option value="Biru">
                                <option value="Hijau">
                                <option value="Kuning">
                                <option value="Cokelat">
                            </datalist>
                            @error('primary_color')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="title" class="label">{{ __('Judul laporan') }}</label>
                            <input id="title" name="title" type="text" class="field" value="{{ old('title', $item->title) }}" required minlength="4" maxlength="150" placeholder="{{ __('Contoh: Dompet kulit hitam berisi kartu mahasiswa') }}">
                            <p class="hint">{{ __('Sebutkan jenis barang dan ciri yang paling menonjol. Maksimal 150 karakter.') }}</p>
                            @error('title')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="description" class="label">{{ __('Deskripsi') }}</label>
                            <textarea id="description" name="description" rows="5" class="field" required minlength="10" maxlength="5000" placeholder="{{ __('Jelaskan bentuk, merek, warna, isi, atau tanda khusus yang membantu pencocokan.') }}">{{ old('description', $item->description) }}</textarea>
                            <p class="hint">{{ __('Jangan menuliskan data sensitif seperti NIM lengkap atau nomor kartu. Gunakan foto dan area sensor untuk informasi tersebut.') }}</p>
                            @error('description')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="location" class="label">{{ __('Lokasi') }}</label>
                            <select id="location" name="location" class="field" required>
                                <option value="">{{ __('Pilih lokasi') }}</option>
                                @foreach ($locationGroups as $groupLabel => $groupLocations)
                                    <optgroup label="{{ __($groupLabel) }}">
                                        @foreach ($groupLocations as $location)
                                            <option value="{{ $location }}" @selected(old('location', $item->location) === $location)>{{ $location }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('location')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="location_detail" class="label">{{ __('Keterangan lokasi') }} <span class="font-normal text-muted">({{ __('opsional') }})</span></label>
                            <input id="location_detail" name="location_detail" type="text" class="field" value="{{ old('location_detail', $item->location_detail) }}" maxlength="255" placeholder="{{ __('Contoh: lantai 2 dekat lift') }}">
                            @error('location_detail')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 sm:max-w-xs">
                            <label for="occurred_at" class="label">{{ __('Tanggal dan waktu kejadian') }}</label>
                            <input id="occurred_at" name="occurred_at" type="datetime-local" class="field" value="{{ old('occurred_at', $item->occurred_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" required>
                            <p class="hint">{{ __('Perkiraan waktu saat barang hilang atau ditemukan.') }}</p>
                            @error('occurred_at')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div data-found-fields class="{{ $isFound ? '' : 'hidden' }} mt-6 border-t border-line pt-6">
                        <div class="flex items-start gap-3 rounded-lg border border-line bg-raised/60 p-4">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 8v5m0 3h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <div>
                                <p class="text-sm font-medium">{{ __('Khusus laporan temuan') }}</p>
                                <p class="mt-1 text-sm leading-relaxed text-muted">{{ __('Isi lokasi penyimpanan barang. Kontak Instagram/Line Anda tampil publik agar pemilik dapat menghubungi.') }}</p>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label for="storage_location" class="label">{{ __('Barang sekarang disimpan di mana?') }}</label>
                            <textarea id="storage_location" name="storage_location" rows="3" class="field" maxlength="2000" placeholder="{{ __('Contoh: dititipkan di resepsionis Gedung Bangkit, lantai 1.') }}" data-required-when-found @if ($isFound) required @endif>{{ old('storage_location', $item->storage_location) }}</textarea>
                            <p class="hint">{{ __('Tuliskan lokasi yang dapat dijangkau pemilik saat mengambil barang.') }}</p>
                            @error('storage_location')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="text-lg font-medium">{{ __('Foto barang') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        {{ __('Unggah 1–3 foto. Format JPEG, PNG, atau WebP, maksimal 5 MB dan 16 MP per foto. Foto akan dikompresi, dibersihkan dari metadata, dan diberi watermark.') }}
                    </p>

                    @if ($isEdit && $item->images->isNotEmpty())
                        <div class="mt-4">
                            <p class="text-xs font-medium text-faint">{{ __('Foto yang sudah tersimpan') }}</p>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                @foreach ($item->images as $image)
                                    <a href="{{ Storage::disk('public')->url($image->public_path) }}" target="_blank" rel="noopener" class="overflow-hidden rounded-lg border border-line bg-raised">
                                        <img src="{{ Storage::disk('public')->url($image->thumbnail_path) }}" alt="{{ __('Foto laporan :number', ['number' => $loop->iteration]) }}" class="aspect-[4/3] w-full object-cover">
                                    </a>
                                @endforeach
                            </div>
                            <p class="hint">{{ __('Menambahkan foto baru tidak menghapus foto lama. Setiap laporan maksimal tiga foto.') }}</p>
                        </div>
                    @endif

                    <div
                        class="mt-4"
                        data-redaction-editor
                        data-max-files="{{ config('telufound.media.max_files') }}"
                        data-max-bytes="{{ config('telufound.media.max_bytes') }}"
                        data-require-redaction="true"
                        data-label-photo="{{ __('Foto') }}"
                        data-label-no-area="{{ __('Belum ada area sensor.') }}"
                        data-label-remove="{{ __('Hapus') }}"
                        data-label-full="{{ __('Sensor seluruh foto') }}"
                        data-label-clear="{{ __('Hapus area') }}"
                        data-label-help="{{ __('Tarik kotak pada nama, NIM, nomor kartu, atau wajah yang ingin disensor.') }}"
                        data-label-limit="{{ __('Pilih maksimal {count} foto.') }}"
                        data-label-invalid="{{ __('Setiap foto harus JPEG, PNG, atau WebP dengan ukuran maksimal 5 MB.') }}"
                        data-label-required="{{ __('Setiap foto kartu identitas wajib memiliki minimal satu area sensor sebelum dikirim.') }}"
                        data-label-image-error="{{ __('Foto tidak dapat dibaca. Gunakan JPEG, PNG, atau WebP.') }}"
                    >
                        <label for="images" class="label">{{ __('Tambah foto') }}</label>
                        <input
                            id="images"
                            name="images[]"
                            type="file"
                            class="field file:mr-3 file:rounded-md file:border-0 file:bg-raised file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            data-image-input
                            @if (! $isEdit) required @endif
                        >
                        <p class="hint">{{ __('Pilih beberapa foto sekaligus. Setelah dipilih, gambar akan muncul di editor sensor di bawah.') }}</p>

                        <div class="mt-4 rounded-lg border border-line bg-raised/60 p-4">
                            <p class="text-sm font-medium">{{ __('Editor sensor') }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-muted">
                                {{ __('Tarik kotak pada area yang ingin diblur. Gunakan tombol “Sensor seluruh foto” jika foto hanya berisi dokumen identitas.') }}
                            </p>
                            <div data-image-previews class="mt-3 grid gap-3"></div>
                            <div data-redactions></div>
                            <p data-redaction-error class="error hidden" role="alert"></p>
                        </div>

                        @error('images')
                            <p class="error">{{ $message }}</p>
                        @enderror
                        @error('images.*')
                            <p class="error">{{ $message }}</p>
                        @enderror
                        @error('redactions')
                            <p class="error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div data-identity-warning class="{{ $categoryValue === \App\Enums\Category::IdentityCard->value ? '' : 'hidden' }} mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm font-medium text-amber-900">{{ __('Kartu identitas wajib disensor') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-amber-900/80">{{ __('Tandai minimal satu area pada setiap foto, misalnya nama, NIM, atau nomor kartu. Laporan tidak dapat dikirim jika ada foto yang belum disensor.') }}</p>
                    </div>
                </div>
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <div class="card card-pad">
                    <h2 class="text-lg font-medium">{{ $isEdit ? __('Simpan perubahan') : __('Kirim laporan') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        @if ($isEdit)
                            {{ __('Perubahan langsung terlihat setelah disimpan. Foto yang sudah ada tetap dapat diakses.') }}
                        @else
                            {{ __('Laporan akan tampil di papan kampus setelah diproses. Anda dapat menutup atau menandainya selesai nanti.') }}
                        @endif
                    </p>

                    <button type="submit" class="btn-primary btn-block mt-5">
                        {{ $isEdit ? __('Simpan perubahan') : __('Publikasikan laporan') }}
                    </button>

                    <a href="{{ $isEdit ? route('items.show', $item) : route('dashboard') }}" class="btn-ghost btn-block mt-2">{{ __('Batal') }}</a>
                </div>

                <div class="card p-5">
                    <p class="eyebrow">{{ __('Sebelum mengirim') }}</p>
                    <ul class="mt-3 space-y-2 text-sm leading-relaxed text-muted">
                        <li>{{ __('Gunakan foto yang jelas dan tidak menggabungkan beberapa barang.') }}</li>
                        <li>{{ __('Sensor nama, NIM, nomor kartu, dan wajah pada foto.') }}</li>
                        <li>{{ __('Tulis lokasi serta waktu sedekat mungkin dengan kejadian.') }}</li>
                        <li>{{ __('Jangan mencantumkan kata sandi atau kode OTP.') }}</li>
                    </ul>
                </div>

                <div class="card p-5">
                    <p class="text-sm font-medium">{{ __('Hanya versi tersensor yang disimpan') }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-muted">{{ __('Foto publik adalah versi yang sudah melalui sensor dan watermark. Versi tanpa sensor tidak disimpan oleh sistem.') }}</p>
                </div>
            </aside>
        </form>
    </section>
@endsection
