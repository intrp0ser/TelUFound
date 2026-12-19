# Arsitektur TelUFound

Dokumen ini menjelaskan pembagian lapisan, model data, alur request penting, otorisasi, penyimpanan media, dan pemrosesan latar belakang.

## 1. Prinsip Desain

- **MVC dengan lapisan service.** Controller mengatur HTTP, Form Request memvalidasi, service/job menangani logika bisnis dan media. Model Eloquent hanya untuk relasi, scope, dan cast.
- **Satu tanggung jawab per kelas media.** `ImageProcessor`, `ImageHasher`, `ColorHistogram`, `ImageRedactor`, `Watermarker`, dan `ImageMatcher` dapat diuji terpisah.
- **Hanya versi publik tersensor yang disimpan.** Setiap foto diproses sekali; salinan tanpa sensor tidak dibuat atau disimpan.
- **Proses berat masuk queue.** Perhitungan dHash, histogram, dan pencocokan tidak memperlambat request upload.
- **Otorisasi di server.** Policy dan middleware memeriksa setiap aksi; tampilan hanya menyembunyikan tombol, bukan menjadi pengaman.

## 2. Diagram Lapisan

```mermaid
flowchart TD
    Browser["Browser: Blade + Alpine.js + Tailwind"] --> Web["routes/web.php"]
    Web --> MW["Middleware: auth, guest, admin, throttle, SecurityHeaders"]
    MW --> FR["Form Request: validasi + otorisasi awal"]
    FR --> Ctrl["Controller"]
    Ctrl --> Policy["Policy: ItemPolicy"]
    Ctrl --> Service["Service: Media/*"]
    Ctrl --> Model["Eloquent Model"]
    Service --> Model
    Ctrl --> Storage["Storage: public + thumbnail"]
    Ctrl --> Queue["Queue (database)"]
    Queue --> Job1["ProcessItemImages"]
    Job1 --> Job2["FindSimilarItems"]
    Job2 --> Notif["Notifications (database)"]
    Model --> DB[(SQLite / MySQL)]
    Service --> Notif
```

## 3. Alur Request

### 3.1 Membuat Laporan dengan Foto

```mermaid
sequenceDiagram
    actor U as Pengguna
    participant R as Route /barang
    participant FR as StoreItemRequest
    participant C as ItemController
    participant P as ImageProcessor
    participant D as Database
    participant Q as Queue
    participant S as Storage

    U->>R: POST laporan + 1–3 foto + redactions
    R->>FR: validasi field, MIME, ukuran, wajib sensor KTM
    FR->>C: data tervalidasi
    C->>P: process(foto, kotak sensor)
    P->>S: simpan publik (pixelation + watermark)
    P->>S: simpan thumbnail 320 px
    C->>D: ReportWriter menyimpan Item dan ItemImage dalam satu transaksi
    C->>Q: dispatch ProcessItemImages setelah commit
    C-->>U: redirect ke detail laporan
```

### 3.2 Pemrosesan dan Pencocokan

```mermaid
sequenceDiagram
    participant Q as Queue worker
    participant P as ProcessItemImages
    participant H as ImageHasher
    participant C as ColorHistogram
    participant F as FindSimilarItems
    participant M as ImageMatcher
    participant N as Notification

    Q->>P: proses ID foto dalam satu unggahan
    P->>P: baca foto publik
    P->>H: hash(binary)
    P->>C: extract(binary)
    P->>P: update ItemImage
    P->>F: dispatch(itemId)
    F->>F: ambil kandidat lawan tipe (kategori sama, ±45 hari, pengguna berbeda dan aktif)
    F->>M: score(source, candidate)
    M-->>F: skor + sinyal
    F->>F: saring skor ≥ 0,54 dan visual ≥ 0,85 bila berbeda lokasi
    F->>F: simpan maksimal 5 pasangan per laporan
    F->>F: simpan match balik untuk pasangan yang sama
    F->>N: SimilarItemFound untuk kedua pemilik pada match baru
```

### 3.3 Kontak Langsung

1. Setiap laporan menampilkan nama pembuat laporan beserta username Instagram/Line kepada pengguna yang sudah masuk.
2. Pencari atau pemilik barang membuka laporan yang cocok, lalu menghubungi kontak tersebut langsung untuk memastikan ciri barang dan mengatur pengambilan.
3. Pemilik atau admin bisa mengubah status `aktif` menjadi `selesai` atau `ditutup`. Kedua status akhir menghapus kecocokan dua arah dan tidak dapat ditimpa.

## 4. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ ITEMS : "melaporkan"
    USERS ||--o{ REPORTS : "melaporkan penyalahgunaan"
    ITEMS ||--o{ ITEM_IMAGES : "memiliki"
    ITEMS ||--o{ REPORTS : "dimoderasi"
    ITEMS ||--o{ ITEM_MATCHES : "sumber"
    ITEMS ||--o{ ITEM_MATCHES : "kandidat"

    USERS {
        bigint id PK
        string name
        string email UK
        string instagram_username
        string line_id
        string password
        string role "user|admin"
        boolean is_active
        timestamp email_verified_at
        timestamps
    }

    ITEMS {
        bigint id PK
        bigint user_id FK
        string type "hilang|temuan"
        string status "aktif|selesai|ditutup"
        string category "dompet_tas|kartu_identitas|elektronik|kunci|pakaian|buku_alat_tulis|lainnya"
        string title
        text description
        string primary_color
        string location
        string location_detail
        datetime occurred_at
        text storage_location
        boolean is_hidden
        datetime closed_at
        timestamps
    }

    ITEM_IMAGES {
        bigint id PK
        bigint item_id FK
        string public_path
        string thumbnail_path
        string perceptual_hash
        json color_histogram
        json redactions
        bigint original_bytes
        bigint processed_bytes
        int width
        int height
        timestamps
    }

    ITEM_MATCHES {
        bigint id PK
        bigint source_item_id FK
        bigint candidate_item_id FK
        float score
        json algorithm_data
        timestamps
    }

    REPORTS {
        bigint id PK
        bigint reporter_id FK
        bigint item_id FK
        string reason
        text details
        string status "terbuka|ditangani|selesai"
        bigint handled_by FK
        text resolution_note
        timestamps
    }

    NOTIFICATIONS {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id FK
        json data
        datetime read_at
        timestamps
    }
```

Catatan: kolom enum disimpan sebagai string melalui PHP backed enum. Tabel `notifications`, `jobs`, `cache`, dan `sessions` mengikuti skema bawaan Laravel.

## 5. Modul Utama

| Modul | Tanggung jawab |
| --- | --- |
| `AuthController` + `CampusEmail` | Registrasi/login, penolakan domain non-kampus, penanganan akun nonaktif, regenerasi session. |
| `ItemController` + `ItemPolicy` | Daftar/filter, detail, pembuatan, edit, aksi selesai/tutup, penyajian kontak sosial kepada pengguna terautentikasi. |
| `ProfileController` | Memperbarui username Instagram/Line pengguna. |
| `NotificationController` | Daftar notifikasi, tandai satu/semua dibaca, validasi kepemilikan notifikasi. |
| `Admin\DashboardController` | Statistik laporan per kategori/lokasi, tingkat penyelesaian, efisiensi kompresi. |
| `Admin\ItemModerationController` | Sembunyikan/publikasikan kembali, hapus laporan beserta seluruh media. |
| `Admin\UserController` | Aktivasi/nonaktivasi akun, larangan menonaktifkan diri sendiri. |
| `Admin\ReportController` | Status laporan penyalahgunaan dan catatan resolusi. |
| `ProcessItemImages` | Menghitung hash dan histogram di queue. |
| `FindSimilarItems` | Prapenyaringan kandidat, skoring, penyimpanan `item_matches` dua arah, notifikasi ke kedua pemilik. |

## 6. Matriks Otorisasi

| Aksi | Tamu | Pengguna | Pemilik laporan | Admin |
| --- | --- | --- | --- | --- |
| Lihat laporan publik | Ya | Ya | Ya | Ya |
| Lihat laporan tersembunyi | Tidak | Tidak | Ya | Ya |
| Buat laporan | Tidak | Ya | Ya | Ya |
| Edit/tutup laporan | Tidak | Tidak | Ya | Ya |
| Hubungi kontak sosial | Ya | Ya | Ya | Ya |
| Panel admin | Tidak | Tidak | Tidak | Ya |

## 7. Penyimpanan Media

```
storage/app/public/items/public/{uuid}.webp     -> foto publik tersensor + watermark
storage/app/public/items/thumbnails/{uuid}.webp -> thumbnail publik 320 px
public/storage -> storage/app/public             -> symlink hasil storage:link
```

Sistem tidak membuat salinan tanpa sensor. Foto asli dari perangkat hanya ada di memori selama request pemrosesan, lalu versi tersensor yang disimpan. Semua akses gambar melewati disk publik atau thumbnail.

## 8. Keamanan

- CSRF pada seluruh form; token tersedia di meta tag untuk request AJAX.
- Form Request + aturan enum/`Rule::in` + `finfo` untuk tipe berkas sebenarnya.
- Query Eloquent berparameter dan scope filter; tidak ada raw query yang merangkai input.
- Rate limiter: `login`, `registration`, `upload` (lihat `AppServiceProvider`).
- Security headers global (CSP, frame deny, nosniff, referrer policy, permissions policy).
- `$fillable` dibatasi pada kolom yang boleh diisi massal.
- Password di-hash dengan cast `hashed`; session HttpOnly dan SameSite=Lax bawaan Laravel.
- Hanya foto publik tersensor dan thumbnail yang disimpan; salinan tanpa sensor tidak dibuat.
- Kontak Instagram/Line sengaja tampil publik di halaman laporan; email tidak ditampilkan.
- Error produksi: set `APP_DEBUG=false` dan `APP_ENV=production`.

## 9. Queue dan Background Job

- Driver default `database`; tabel `jobs` sudah disediakan migration bawaan.
- `ProcessItemImages` memiliki 3 percobaan dan timeout 60 detik.
- `FindSimilarItems` memiliki 3 percobaan dan timeout 90 detik.
- Produksi memerlukan `php artisan queue:work` (disarankan di bawah supervisor/systemd).
- Jika queue tidak berjalan, laporan tetap tersimpan; hanya hash, histogram, kandidat, dan notifikasi yang tertunda.

## 10. Konfigurasi

`config/telufound.php` memuat:

- Domain email kampus.
- Kredensial admin awal.
- Daftar lokasi kampus yang dipakai form dan pencocokan.
- Batas media (`max_files`, `max_bytes`, `max_dimension`, `thumbnail_dimension`, `quality`, font watermark).
- Bobot dan ambang pencocokan (`matching.weights`, `threshold`, `cross_location_min_visual`, `max_candidates`, `date_window_days`).

## 11. Alur Deployment Singkat

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan config:cache
php artisan view:cache
php artisan queue:work
```

Gunakan HTTPS, `APP_DEBUG=false`, kredensial admin yang kuat, dan backup rutin untuk database serta direktori `storage/app`. Route caching belum dipakai karena beberapa route masih berupa closure.

## 12. Tema, Bahasa, dan Tipografi

- **Dark mode** memakai class `dark` pada elemen `<html>`. `public/theme-init.js` dijalankan di `<head>` sebelum CSS untuk membaca `localStorage`, prefers-color-scheme, dan menulis cookie `theme`. Cookie ini dikecualikan dari enkripsi (`encryptCookies(except: ['theme'])`) agar class dapat dirender server-side tanpa flash.
- Variabel warna Tailwind (`paper`, `surface`, `raised`, `ink`, `muted`, `faint`, `line`, `accent`, brand, moss, amber, stone) didefinisikan ulang di dalam `.dark`. Utility `dark:` menggunakan custom variant `@custom-variant dark`.
- **Bahasa** dikelola middleware `SetLocale` dari session/cookie `locale`; route `GET /bahasa/{id|en}` menyimpan pilihan. Terjemahan antarmuka ada di `lang/en.json`; bahasa Indonesia memakai teks sumber sebagai fallback.
- **Font** Instrument Sans (antarmuka) dan Newsreader (judul) di-host sendiri di `public/fonts` dan dimuat melalui `@font-face`, sehingga tidak bergantung pada Google Fonts dan tetap sesuai CSP `font-src 'self'`.
- **Permukaan** memakai latar paper hangat, kartu solid dengan border hairline, dan satu aksen merah yang diambil dari logo. Tidak ada gradien warna, glow, `backdrop-filter`, atau bayangan berwarna; kedalaman di dark mode berasal dari langkah permukaan dan garis tipis. Aksen teks (`accent`) dipisahkan dari aksen solid tombol agar tombol tetap merah di kedua tema.
- Konten buatan pengguna (judul, deskripsi, alasan laporan) tidak diterjemahkan otomatis; hanya teks antarmuka yang mengikuti locale.
