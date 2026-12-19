# Panduan Pengguna TelUFound

Panduan ini menjelaskan penggunaan forum lost & found TelUFound dari sisi pengguna dan administrator. Aplikasi tersedia dalam bahasa Indonesia dan Inggris serta dirancang mobile-first. Semua halaman konten hanya dapat diakses setelah masuk dengan akun kampus yang emailnya sudah diverifikasi. Pencari barang menghubungi kontak Instagram/Line yang tertera di laporan.

## 1. Masuk dan Registrasi

### Registrasi

1. Buka **Daftar**.
2. Isi nama, email kampus, minimal salah satu dari username Instagram/Line, dan kata sandi minimal 8 karakter.
3. Email wajib memakai domain:
   - `student.telkomuniversity.ac.id`
   - `telkomuniversity.ac.id`
4. Setelah berhasil, sistem mengirim tautan verifikasi ke email kampus. Buka tautan tersebut untuk mengaktifkan akses penuh.

Minimal salah satu dari Instagram atau Line wajib diisi. Username Instagram/Line **tampil publik** di setiap laporan Anda agar pencari dapat menghubungi langsung. Isi tanpa tanda `@`; nilainya dapat diubah dari dashboard. Email tidak ditampilkan di halaman publik.

Jika email ditolak, pastikan domain benar dan belum pernah terdaftar.

### Masuk

1. Buka **Masuk**.
2. Masukkan email dan kata sandi.
3. Akun nonaktif akan ditolak dan mendapat pesan bahwa akun sedang dinonaktifkan. Akun yang belum memverifikasi email akan diarahkan ke halaman verifikasi.

### Keluar

Di desktop, buka menu nama pengguna di kanan atas. Di seluler, buka tombol **Menu**. Lalu pilih **Keluar**.

### Tema dan Bahasa

- Tombol ikon matahari/bulan di header (desktop) atau di menu **Menu** (seluler) mengubah mode **terang/gelap**. Preferensi disimpan di browser, jadi tetap berlaku saat halaman dibuka kembali.
- Tombol **ID / EN** di header (desktop) atau di menu **Menu** (seluler) mengubah bahasa antarmuka. Setelah bahasa dipilih, halaman utama dimuat ulang dengan bahasa tersebut.
- Bahasa Inggris hanya mengubah teks antarmuka. Judul dan deskripsi laporan pengguna tetap dalam bahasa aslinya.
- Tema gelap menyesuaikan warna permukaan, teks, formulir, badge, dan panel admin tanpa mengubah data apa pun.

## 2. Membuat Laporan

1. Tekan **Buat laporan** atau **Lapor**.
2. Pilih tipe:
   - **Hilang**: barang Anda hilang.
   - **Temuan**: Anda menemukan barang.
3. Isi data:
   - Judul yang deskriptif.
   - Kategori: Dompet/Tas, Kartu Identitas, Elektronik, Kunci, Pakaian, Buku/Alat Tulis, atau Lainnya.
   - Deskripsi ciri barang.
   - Warna utama.
   - Lokasi kampus dan keterangan lokasi.
   - Tanggal dan waktu kejadian.
4. Untuk laporan **Temuan**, isi lokasi penyimpanan barang saat ini.
5. Unggah 1–3 foto JPEG/PNG/WebP, maksimal 5 MB per foto.

Pastikan username Instagram/Line sudah diisi di dashboard. Kontak tersebut tampil di laporan agar pemilik atau pencari dapat menghubungi Anda.

### Menyensor Area Sensitif

Di bawah kolom foto, editor kanvas akan menampilkan pratinjau setiap foto:

- Tarik kotak pada nama, NIM, nomor kartu, atau wajah.
- Gunakan **Sensor seluruh foto** jika perlu menutup semua area.
- Gunakan **Hapus area** untuk menghapus semua kotak sensor.
- Daftar area dan tombol hapus tersedia di bawah kanvas.

Untuk kategori **Kartu Identitas**, minimal satu area sensor wajib ada. Sistem akan menolak pengiriman jika belum ada sensor.

Setelah dikirim, server akan:

- Menghapus metadata EXIF/GPS.
- Memperkecil sisi terpanjang ke 1280 px.
- Mengompres ke WebP.
- Menerapkan pixelation pada area yang ditandai.
- Menambahkan watermark pada foto publik.
- Menyimpan hanya versi publik tersensor dan thumbnail; salinan tanpa sensor tidak dibuat.

Foto yang sudah tersimpan tidak dapat disensor ulang. Jika Anda mengubah kategori laporan menjadi Kartu Identitas, semua foto lama harus sudah memiliki area sensor; jika belum, server akan menolak perubahan dan Anda perlu membuat laporan baru.

Status laporan: **Aktif**, **Selesai** (barang sudah kembali), atau **Ditutup**. Pemilik dapat menandai selesai atau menutup laporan dari dashboard/detail laporan.

## 3. Mencari Barang

1. Buka **Cari barang**.
2. Gunakan pencarian kata kunci (judul, deskripsi, atau warna).
3. Filter berdasarkan:
   - Kategori
   - Lokasi
   - Tipe (hilang/temuan)
   - Status
   - Rentang tanggal
4. Urutkan berdasarkan terbaru, terlama, atau judul.
5. Klik kartu untuk membuka detail.

Halaman detail menampilkan foto publik, deskripsi, lokasi, waktu, status, kandidat barang mirip (**Mungkin cocok dengan**), serta kontak Instagram/Line pelapor.

## 4. Menghubungi Pelapor atau Penemu

TelUFound adalah forum kontak langsung. Kontak pelapor atau penemu tertera di halaman laporan.

1. Buka detail laporan yang cocok.
2. Lihat kartu **Hubungi pelapor** (laporan hilang) atau **Hubungi penemu** (laporan temuan).
3. Hubungi username Instagram atau Line yang tertera.
4. Jelaskan ciri barang yang tidak terlihat di foto, lalu atur pertemuan.

Aturan dan etika:

- Kontak sudah terlihat oleh semua pengguna yang masuk.
- Jika kontak sosial pelapor kosong, gunakan prosedur keamanan kampus atau tunggu pelapor melengkapi profilnya.
- Verifikasi identitas dan ciri barang sebelum bertemu.
- Bertemu di area kampus yang ramai pada jam layanan.
- Jangan mengirim uang, kode OTP, atau data rekening kepada siapa pun.
- Untuk barang berharga, gunakan prosedur keamanan kampus.

## 5. Dashboard Pengguna

Dashboard berisi:

- Ringkasan jumlah laporan, laporan aktif, dan laporan selesai.
- **Laporan saya**: lihat, edit, tandai selesai, atau tutup laporan.
- **Kontak sosial**: isi atau ubah username Instagram dan Line (minimal salah satu wajib diisi).
- Notifikasi terbaru.

Laporan yang sudah selesai/ditutup tidak tampil sebagai laporan aktif. Laporan yang diedit tetap mempertahankan foto lama; foto baru dapat ditambahkan hingga total tiga.

## 6. Notifikasi

Ikon lonceng di header menampilkan jumlah notifikasi belum dibaca.

Jenis notifikasi:

- **Ada kandidat barang yang mirip**: beserta persentase kemiripan.

Klik notifikasi untuk membuka laporan kandidat. Gunakan **Tandai semua dibaca** di halaman notifikasi untuk membersihkan badge.

## 7. Melaporkan Penyalahgunaan

1. Buka detail laporan milik orang lain.
2. Buka bagian **Laporkan konten ini**.
3. Pilih alasan dan tulis detail.
4. Kirim. Admin akan memeriksanya di panel moderasi.

Anda tidak dapat melaporkan barang milik Anda sendiri.

## 8. Panel Admin

Masuk dengan akun `admin@telkomuniversity.ac.id` (atau akun berperan admin), lalu buka **Panel admin** dari menu pengguna.

### Statistik

- Total laporan dan pengguna.
- Laporan per kategori dan lokasi.
- Tingkat penyelesaian.
- Jumlah laporan tersembunyi dan laporan penyalahgunaan terbuka.
- Efisiensi kompresi media: ukuran asli vs hasil kompresi beserta persentase penghematan.

### Moderasi Laporan

Menu **Laporan**: cari laporan, filter visibilitas/tipe, lalu:

- **Sembunyikan** dari publik.
- **Publikasikan kembali**.
- **Hapus** laporan beserta seluruh foto publik dan thumbnail.

### Pengguna

Menu **Pengguna**: cari nama/email, lalu aktifkan atau nonaktifkan akun. Admin tidak dapat menonaktifkan akunnya sendiri. Akun nonaktif tidak dapat masuk, membuat laporan, atau mengubah profil.

### Moderasi Komunitas

Menu **Moderasi**: tinjau laporan penyalahgunaan, ubah status menjadi `terbuka`, `ditangani`, atau `selesai`, dan simpan catatan resolusi. Admin yang menangani tercatat otomatis.

## 9. Pertanyaan Umum

**Foto saya tidak muncul setelah diunggah.**
Pastikan `php artisan storage:link` dan `npm run build` sudah dijalankan. Cek juga `APP_URL`.

**Unggah foto 3–5 MB gagal, padahal batas aplikasi 5 MB.**
Jalankan server dengan `composer run serve`, bukan `php artisan serve` biasa. Skrip tersebut menaikkan batas PHP `upload_max_filesize` ke 6 MB dan `post_max_size` ke 20 MB. Untuk Apache/PHP-FPM, gunakan nilai yang sama dari `public/.user.ini`.

**Kandidat barang mirip tidak muncul.**
Pastikan `php artisan queue:work` berjalan. Laporan harus berasal dari pengguna berbeda, berjenis berlawanan, berkategori sama, aktif, dan berselisih maksimal 45 hari. Bila lokasi berbeda, foto harus memiliki skor kemiripan visual minimal 0,85 sesuai konfigurasi bawaan.

**Bagaimana mengubah kontak Instagram/Line?**
Buka **Dashboard** → **Kontak sosial**, isi username tanpa tanda `@`, lalu simpan. Perubahan langsung tampil di laporan Anda.

**Kontak Instagram/Line tidak muncul di laporan.**
Pengguna tersebut belum mengisi kontak sosial. Gunakan prosedur keamanan kampus atau minta yang bersangkutan melengkapi profilnya.

**Email kampus saya ditolak.**
Pastikan domain persis `student.telkomuniversity.ac.id` atau `telkomuniversity.ac.id`. Server juga memeriksa DNS email.

**Saya lupa kata sandi.**
Fitur reset kata sandi belum disediakan pada versi ini. Hubungi administrator kampus untuk bantuan akun.

**Kenapa tidak ada peta?**
Peta sebaran barang bersifat opsional pada rencana dan belum diimplementasikan; lokasi laporan berupa pilihan area kampus.
