<p align="center">
  <img src="public/images/telufound-stacked.png" alt="TelUFound" width="280">
</p>

# TelUFound

TelUFound adalah forum lost & found untuk civitas Telkom University (mahasiswa, dosen, dan staf). Pengguna dapat melaporkan barang hilang, membagikan barang temuan, mencari barang, lalu menghubungi pelapor atau penemu secara langsung melalui username Instagram/Line yang tertera di laporan.

Aplikasi dibangun dengan Laravel, Blade, Tailwind CSS, dan Alpine.js. Fokus utamanya adalah pengolahan media yang benar-benar berjalan: validasi isi berkas, penghapusan metadata EXIF, kompresi, thumbnail, sensor area sensitif, watermark, serta pencocokan foto heuristik berbasis perceptual hash dan histogram warna HSV.

## Fitur

| Area | Fitur |
| --- | --- |
| Autentikasi | Registrasi hanya untuk email `@student.telkomuniversity.ac.id` dan `@telkomuniversity.ac.id`, login session, peran `user`/`admin`, akun nonaktif ditolak saat login. |
| Laporan | Dua tipe laporan (hilang/temuan), kategori, warna utama, lokasi kampus, waktu kejadian, 1–3 foto dan status aktif, selesai, atau ditutup. Lokasi penitipan wajib diisi pada laporan temuan, termasuk saat mengedit. Status selesai dan ditutup bersifat final. |
| Pencarian | Pencarian lintas kolom. Misalnya, “dompet biru TULT” mencocokkan nama, warna, dan gedung. Hasil bisa disaring berdasarkan kategori, lokasi, jenis, status, atau tanggal. |
| Media | Validasi MIME dari isi berkas, batas 5 MB, 3 foto, dan 16 MP per foto, hapus EXIF/GPS dengan decode–re-encode, resize sisi terpanjang 1280 px, WebP kualitas 80, thumbnail 320 px, nama UUID, watermark TelUFound. |
| Sensor | Editor canvas untuk menandai area sensitif. Server menerapkan pixelation kuat; hanya versi publik tersensor dan thumbnail yang disimpan. Kategori kartu identitas wajib disensor pada setiap foto, maksimal 20 area per foto. |
| Pencocokan | dHash 64-bit + histogram HSV 72 bin + sinyal kategori, warna, dan lokasi. Dijalankan lewat queue, menampilkan maksimal 5 kandidat dua arah dan mengirim notifikasi ke kedua pemilik laporan. |
| Kontak | Username Instagram dan Line diisi saat registrasi atau lewat dashboard, minimal salah satu wajib diisi. Keduanya tampil publik di halaman laporan agar pencari dapat menghubungi langsung. |
| Notifikasi | Notifikasi database untuk kandidat barang yang mirip. Ikon lonceng dengan status belum dibaca. |
| Admin | Moderasi laporan (sembunyikan/hapus), aktivasi pengguna, penanganan laporan penyalahgunaan, statistik kategori/lokasi/tingkat penyelesaian/efisiensi kompresi media. |
| UI | Responsif mobile-first, bahasa Indonesia/Inggris, mode terang/gelap, ilustrasi perlengkapan kampus, font Inter dan Space Grotesk, komponen Blade konsisten, halaman beranda/daftar/detail/form/dashboard/admin/auth/tentang, halaman 404/500 kustom, logo resmi TelUFound. |
| Tema | Mode terang/gelap dengan preferensi tersimpan (localStorage + cookie), warna permukaan, teks, border, badge, dan form yang menyesuaikan. |
| Bahasa | Pilihan Bahasa Indonesia / English lewat tombol ID/EN. Seluruh teks antarmuka diterjemahkan; judul/deskripsi laporan pengguna tetap dalam bahasa aslinya. |

## Kebutuhan Sistem

- PHP 8.3 atau lebih baru dengan ekstensi `gd` (dukungan WebP), `exif`, `fileinfo`, `pdo_sqlite`, `mbstring`, `openssl`.
- Batas PHP `upload_max_filesize` minimal 6 MB dan `post_max_size` minimal 20 MB. `composer run serve` menyiapkan ini untuk development; `public/.user.ini` untuk Apache/PHP-FPM.
- Composer 2.
- Node.js 20+ dan npm.
- SQLite untuk development. Konfigurasi MySQL tersedia lewat `.env`.
- Font `LiberationSans-Bold` (opsional) untuk watermark teks. Jika tidak tersedia, watermark memakai font GD bawaan.

## Memperbarui instalasi TelUFound

Versi ini menggunakan skema database dan dependensi yang sama dengan versi redesign. Pertahankan file `.env`, kunci aplikasi, database, dan folder `storage` lama. Gabungkan perubahan kode dan aset hasil build ke proyek. Jalankan perintah berikut dari direktori proyek.

```bash
composer dump-autoload
php artisan config:clear
php artisan view:clear
php artisan queue:restart
```

Pastikan worker berjalan dengan `php artisan queue:work`. Jika worker sebelumnya dijalankan manual, mulai lagi setelah proses lama berhenti. Untuk menyegarkan kandidat lama, jalankan `php artisan telufound:rematch` sekali setelah antrean unggahan selesai. Perintah ini memakai hasil analisis foto yang sudah tersimpan, memperbarui pasangan kandidat melalui antrean, dan tidak mengirim notifikasi. Pemrosesan unggahan baru tetap mengirim notifikasi seperti biasa.

## Instalasi baru

```bash
composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate
php artisan storage:link

npm install
npm run build

composer run serve
```

Gunakan `composer run serve` agar batas upload PHP dinaikkan menjadi 6 MB per file dan 20 MB per request. Perintah `php artisan serve` biasa masih memakai batas default PHP CLI (2 MB), lebih kecil daripada batas aplikasi (5 MB), sehingga foto ponsel 3–5 MB akan gagal sebelum masuk pipeline sensor. Untuk Apache/PHP-FPM, nilai yang sama tersedia di `public/.user.ini`.

Untuk data demo lokal, set `SEED_DEMO_DATA=true` di `.env` lalu jalankan `php artisan db:seed`. Seeder mencetak kata sandi admin dan akun demo ke konsol.

Registrasi baru mengirim tautan verifikasi email. Di lingkungan lokal, `MAIL_MAILER=log` menulis tautan ke `storage/logs/laravel.log`; atur mailer SMTP untuk pengiriman nyata.

Jalankan worker queue di terminal terpisah agar pemrosesan hash/histogram dan pencocokan berjalan:

```bash
php artisan queue:work
```

Buka `http://localhost:8000`.

> Ringkasan: `composer run setup` menyiapkan dependensi dan migrasi dasar. Untuk data demo, set `SEED_DEMO_DATA=true` lalu jalankan `php artisan db:seed`.

## Akun Demo

Seeder melewati database yang sudah memuat pengguna atau laporan. Untuk mencoba versi baru tanpa menghapus demo sebelumnya, buat file SQLite kosong dengan nama baru, misalnya `database/demo.sqlite`. Di `.env`, gunakan `DB_CONNECTION=sqlite`, arahkan `DB_DATABASE` ke path absolut file tersebut, dan set `SEED_DEMO_DATA=true`. Jalankan `php artisan config:clear` lalu `php artisan migrate --seed`. Jalankan `php artisan storage:link` jika tautan `public/storage` belum ada.

Seeder `DemoContentSeeder` membuat 6 laporan (3 hilang dan 3 temuan), masing-masing dengan satu foto ilustratif buatan AI. Dua laporan earbuds menghasilkan satu pasangan kecocokan timbal balik melalui algoritma aplikasi. Tersedia juga 2 laporan moderasi dan 2 notifikasi. Seeder hanya berjalan jika `SEED_DEMO_DATA=true` dan aplikasi berada di lingkungan `local` atau `testing`.

| Peran | Email |
| --- | --- |
| Admin | `admin@telkomuniversity.ac.id` |
| Mahasiswa | `dzaki.muhandi@student.telkomuniversity.ac.id` |
| Mahasiswa | `lakia.raffa@student.telkomuniversity.ac.id` |
| Akun nonaktif | `nonaktif@student.telkomuniversity.ac.id` |

Nilai admin dapat diubah melalui `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env` sebelum menjalankan seeder. Kata sandi admin diambil dari `ADMIN_PASSWORD`. Jika nilainya kosong atau masih `password`, seeder membuat kata sandi acak dan mencetaknya sekali. Kata sandi akun demo juga dicetak saat seeding dan tidak disimpan di repositori.

Akun demo sudah dilengkapi kontak sosial. Contoh: `dzaki.muhandi` (Instagram) dan `dzakimuhandi` (Line) untuk akun `dzaki.muhandi@student.telkomuniversity.ac.id`.

## Variabel Lingkungan Penting

```dotenv
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
TRUSTED_PROXIES=

DB_CONNECTION=sqlite
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_DATABASE=telufound
# DB_USERNAME=root
# DB_PASSWORD=

QUEUE_CONNECTION=database
SESSION_DRIVER=database

ADMIN_NAME="Admin TelUFound"
ADMIN_EMAIL=admin@telkomuniversity.ac.id
ADMIN_PASSWORD=
SEED_DEMO_DATA=false
```

Parameter media dan pencocokan berada di `config/telufound.php` (batas berkas, dimensi, kualitas, bobot kemiripan, ambang batas, jendela waktu, dan daftar lokasi kampus).

## Pengujian

Tes registrasi menyimulasikan respons DNS memakai `Validator::fakeDnsLookups()`. Aplikasi tetap memeriksa domain dan DNS saat registrasi nyata. Tes antrean menggunakan database SQLite pengujian dan penyimpanan foto sementara.

```bash
php artisan test
```

Cakupan test:

- Unit `tests/Unit/Media`: dHash dan jarak Hamming, histogram HSV, pixelation, watermark, pipeline `ImageProcessor` (validasi/ukuran/dimensi/thumbnail/redaksi/batas piksel).
- Feature: registrasi email kampus dan penolakan domain lain, login akun nonaktif, pembuatan laporan + upload foto, filter daftar, otorisasi pemilik laporan, kontak Instagram/Line yang tampil publik, pembaruan kontak sosial, moderasi admin, aturan sensor pada create/edit, serta job pemrosesan gambar dan pencocokan kandidat dua arah.
- UI: pemilihan Bahasa Indonesia/English, mode terang/gelap, dan rendering tema tersimpan.

## Struktur Proyek

```
app/
  Enums/                  ItemType, ItemStatus, Category
  Http/
    Controllers/          Auth, Item, Dashboard, Notification, Profile, Report, Admin/*
    Middleware/           EnsureAdmin, SecurityHeaders, SetLocale
    Requests/             Form Request untuk seluruh endpoint
  Jobs/                   ProcessItemImages, FindSimilarItems
  Models/                 User, Item, ItemImage, ItemMatch, Report
  Notifications/          SimilarItemFound
  Policies/               ItemPolicy
  Rules/                  CampusEmail
  Services/
    Media/                ImageProcessor, ImageRedactor, Watermarker,
                          ImageHasher, ColorHistogram, ImageMatcher
config/telufound.php
database/                 migrations, factories, seeders demo
docs/                     arsitektur, algoritma multimedia, panduan pengguna
lang/en.json              terjemahan antarmuka Bahasa Inggris
public/fonts/             Inter dan Space Grotesk (self-hosted)
public/theme-init.js      penerapan tema sebelum paint
resources/
  css/app.css             tema Tailwind, mode gelap, latar kotak-kotak dan aksen merah
  js/app.js               interaksi UI + editor sensor canvas
  views/                  layouts, components, items, admin, auth
routes/web.php
tests/                    Unit/Media, Feature
```

## Alur Multimedia Singkat

1. Unggahan divalidasi dari isi berkas (`finfo`), ukuran, jumlah, dan batas 16 megapiksel.
2. Gambar didekode lalu dienkode ulang ke WebP kualitas 80; metadata EXIF/GPS hilang pada tahap ini.
3. Sisi terpanjang diperkecil ke 1280 px, lalu gambar dienkode ulang.
4. Kotak sensor dari editor canvas diterapkan sebagai pixelation (maksimal 20 area per foto), lalu watermark publik ditambahkan.
5. Thumbnail 320 px dibuat dari versi publik.
6. Satu job `ProcessItemImages` menganalisis semua foto dari satu unggahan. Job `FindSimilarItems` memeriksa maksimal 200 laporan aktif dari akun lain yang aktif, dengan jenis berlawanan, kategori sama, dan selisih waktu maksimal 45 hari. Lokasi yang sama diprioritaskan.
7. Ambang skor gabungan adalah 0,54. Lintas lokasi juga memerlukan skor visual minimal 0,85 (`matching.cross_location_min_visual`). Ini nilai awal yang bisa disetel, bukan persentase kepastian. Setiap laporan menyimpan maksimal lima pasangan dua arah. Notifikasi untuk pengguna dan kandidat yang sama dibatasi satu kali per 24 jam.

Penjelasan rumus dan alasannya ada di [docs/multimedia.md](docs/multimedia.md).

## Keamanan dan Privasi

- Form Request di setiap endpoint, CSRF token pada semua form, escaping Blade untuk output pengguna.
- Otorisasi Policy: pengguna hanya dapat mengubah laporan miliknya; area admin dipisahkan middleware.
- Rate limiting: login 5/menit, registrasi 3/menit, upload 10/menit.
- Security headers: CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Foto yang disimpan hanya versi publik tersensor dan thumbnail; salinan tanpa sensor tidak dibuat.
- EXIF/GPS dihapus sebelum foto publik disimpan. Kontak Instagram/Line sengaja tampil publik di laporan; email tidak ditampilkan.

## Dokumentasi

- [Arsitektur dan ERD](docs/architecture.md)
- [Algoritma multimedia](docs/multimedia.md)
- [Panduan pengguna](docs/user-manual.md)

## Keterbatasan yang Diketahui

- Pencocokan foto bersifat heuristik, bukan pengenalan objek berbasis machine learning. Kandidat tetap harus diperiksa manusia.
- Peta sebaran barang dengan Leaflet bersifat opsional pada rencana dan belum diimplementasikan. Lokasi laporan berupa pilihan area kampus.
- Setelah menemukan laporan yang cocok, pengguna menghubungi Instagram/Line yang tertera dan memastikan sendiri identitas serta ciri barang sebelum bertemu.
- Pemilihan bahasa hanya mengubah teks antarmuka. Judul, deskripsi, dan pesan laporan pengguna tetap dalam bahasa saat laporan dibuat.
- Verifikasi email menggunakan aturan `email:rfc,dns`, sehingga server yang menjalankan registrasi membutuhkan akses DNS.

## Lisensi

Dikembangkan untuk civitas Telkom University sebagai proyek Sistem Multimedia dan bahan pengajuan hak cipta program komputer. Kode aplikasi ditulis orisinal untuk proyek ini; Laravel dan paket pihak ketiga mengikuti lisensinya masing-masing.
