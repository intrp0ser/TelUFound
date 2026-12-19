# Algoritma Multimedia TelUFound

Dokumen ini menjelaskan pipeline gambar dan mesin pencocokan foto yang dipakai TelUFound, termasuk rumus, parameter, dan batasannya. Seluruh implementasi berada di `app/Services/Media` dan `app/Jobs`.

## 1. Ringkasan Pipeline

```mermaid
flowchart LR
    A["Unggahan 1–3 foto"] --> B["Validasi isi berkas (finfo)"]
    B --> C["Decode gambar (Intervention + GD)"]
    C --> D["Resize sisi terpanjang ≤ 1280 px"]
    D --> E["Encode WebP q80 (EXIF hilang)"]
    E --> G["Terapkan pixelation area sensor"]
    G --> H["Tambahkan watermark TelUFound"]
    H --> I["Simpan foto publik"]
    H --> J["Thumbnail 320 px"]
    I --> L["Queue: dHash + histogram HSV"]
    L --> M["Queue: pencocokan kandidat"]
```

Parameter aktual di `config/telufound.php`:

| Parameter | Nilai |
| --- | --- |
| Format diterima | JPEG, PNG, WebP (berdasarkan isi berkas) |
| Ukuran maksimum | 5 MB per foto |
| Resolusi sumber maksimum | 16 megapiksel |
| Jumlah maksimum | 3 foto per laporan |
| Sisi terpanjang | 1280 px |
| Thumbnail | 320 px |
| Area sensor maksimum | 20 per foto |
| Format keluaran | WebP |
| Kualitas | 80 |
| Nama berkas | UUID v4 |
| Blok pixelation | 14 px |
| Ambang kemiripan | 0,54 |
| Kandidat maksimum | 5 |
| Jendela waktu | ±45 hari |

## 2. Validasi Unggahan

1. **Ukuran** diperiksa dari `UploadedFile::getSize()`; lebih dari 5 MB ditolak.
2. **Resolusi sumber** dibatasi 16 megapiksel sebelum gambar didekode, sehingga berkas kecil tidak bisa memaksa GD mengalokasikan memori untuk gambar raksasa.
3. **Jumlah** dibatasi aturan `images` (`array`, `min:1`, `max:3`).
4. **Tipe sebenarnya** dibaca dengan `finfo(FILEINFO_MIME_TYPE)` dari isi berkas, bukan ekstensi atau header klien. Hanya `image/jpeg`, `image/png`, dan `image/webp` yang diterima.
5. **Kategori kartu identitas** wajib memiliki minimal satu kotak sensor pada setiap foto yang diunggah; maksimal 20 kotak per foto. Aturan ini ditegakkan di Form Request, bukan hanya JavaScript.
6. **Kotak sensor** divalidasi numerik dan tidak negatif (`x`, `y`, `width`, `height`).

Validasi ganda (klien + server) penting karena atribut `accept` pada input file hanya membantu pengguna, bukan pengaman.

## 3. Sanitasi, Resize, dan Kompresi

`ImageProcessor::process()` melakukan:

1. Memeriksa dimensi dari header; gambar di atas 16 megapiksel ditolak sebelum decode.
2. Membaca gambar dengan Intervention Image v3 (driver GD).
3. `scaleDown(width: 1280, height: 1280)` dengan rasio tetap; gambar yang lebih kecil tidak diperbesar.
4. Mengenkode ulang seluruh gambar ke WebP kualitas 80.

Karena gambar **didekode lalu dienkode ulang**, metadata EXIF (termasuk GPS, model kamera, dan timestamp) tidak ikut tersimpan. Ini lebih aman daripada sekadar menghapus tag tertentu karena data yang tidak dikenali pun ikut hilang.

Tidak ada salinan tanpa sensor yang disimpan. Hasil encode langsung masuk ke tahap pixelation, lalu versi tersensor itulah yang ditulis ke disk bersama thumbnail.

## 4. Sensor Area Sensitif

### 4.1 Editor Canvas

- JavaScript membuat preview dari `URL.createObjectURL`.
- Pengguna menarik kotak pada canvas (`pointerdown` → `pointermove` → `pointerup`).
- Koordinat kotak disimpan dalam skala gambar asli, lalu dikirim sebagai field `redactions[index][box][x|y|width|height]`.
- Tersedia tombol "Sensor seluruh foto" dan "Hapus area".
- Kotak minimum 8×8 px diabaikan agar klik tidak disengaja tidak menghasilkan sensor kosong.

### 4.2 Pixelation di Server

`ImageRedactor::redact()`:

1. Menyesuaikan koordinat dari dimensi unggahan asli ke dimensi gambar yang sudah diproses (1280 px).
2. Untuk setiap kotak, area diperkecil menjadi blok-blok berukuran 14 px, lalu diperbesar kembali dengan interpolasi nearest-neighbor. Hasilnya adalah mosaik yang menghilangkan detail teks/wajah.
3. Foto publik adalah satu-satunya salinan yang disimpan; sensor bersifat permanen karena versi tanpa sensor tidak dibuat. Foto yang sudah tersimpan tidak dapat disensor ulang. Jika kategori laporan diubah menjadi Kartu Identitas, server menolak perubahan bila ada foto lama yang belum memiliki area sensor.

Contoh: kotak 280×140 px menjadi grid 20×10 blok. Semakin kecil blok, semakin halus mosaik; 14 px dipilih agar teks kartu identitas tidak dapat dibaca kembali namun bentuk barang masih dikenali.

## 5. Watermark

`Watermarker::apply()` menambahkan teks `TelUFound` semi-transparan di sudut kanan bawah foto publik:

- Warna merah brand dengan alpha 62 (dari 127).
- Ukuran font menyesuaikan lebar gambar (12–22 px).
- Memakai `LiberationSans-Bold` jika tersedia; jika tidak, fallback ke font bitmap GD.
- Watermark diterapkan pada satu-satunya salinan foto. Thumbnail dibuat dari foto publik, sehingga watermark ikut pada thumbnail.

## 6. Perceptual Hash (dHash)

`ImageHasher` memakai difference hash 64-bit:

1. Gambar diperkecil menjadi 9×8 piksel grayscale.
2. Luminance dihitung dengan `0.299R + 0.587G + 0.114B`.
3. Setiap piksel dibandingkan dengan tetangga kanannya: `1` jika kiri > kanan, `0` jika sebaliknya.
4. 64 bit dikemas menjadi 16 karakter heksadesimal.

Kemiripan hash:

```
hashScore = 1 - (HammingDistance(hashA, hashB) / 64)
```

Hamming distance adalah jumlah bit berbeda. Skor 1 berarti pola gradien identik; skor 0 berarti seluruh bit berbeda.

dHash dipilih karena:

- Cepat dan tidak membutuhkan library machine learning.
- Tahan terhadap perubahan format, kompresi, dan resize moderat.
- Mudah dijelaskan dan diuji.

Kelemahannya: dHash sensitif terhadap rotasi besar, crop ekstrem, dan perubahan pencahayaan global.

## 7. Histogram Warna HSV

`ColorHistogram` mengambil sampel maksimum 64×64 piksel, mengubah RGB ke HSV, lalu membangun histogram:

- 8 bin hue
- 3 bin saturation
- 3 bin value
- Total 72 bin, dinormalisasi sehingga jumlah seluruh bin = 1

Kemiripan dua histogram memakai jarak L1:

```
histogramScore = 1 - (Σ |A[i] - B[i]| / 2)
```

Nilai berada di rentang 0–1. Histogram membantu ketika dua foto memiliki warna dominan sama tetapi susunan pikselnya berbeda (misalnya dompet hitam difoto dari sudut berbeda).

## 8. Skor Pencocokan

### 8.1 Skor Pasangan Gambar

Untuk setiap pasangan foto sumber–kandidat dihitung:

```
imagePair = 0.6 × hashScore + 0.4 × histogramScore
```

Pasangan dengan skor tertinggi dipakai sebagai sinyal visual laporan.

### 8.2 Skor Akhir

```
score = 0.42 × hash
      + 0.28 × histogram
      + 0.12 × category
      + 0.08 × color
      + 0.10 × location
```

| Sinyal | Bobot | Cara menghitung |
| --- | --- | --- |
| Hash | 0,42 | `1 - Hamming/64` dari pasangan gambar terbaik |
| Histogram | 0,28 | `1 - L1/2` dari pasangan gambar terbaik |
| Kategori | 0,12 | 1 jika sama, 0 jika berbeda |
| Warna | 0,08 | 1 jika teks warna sama/mengandung satu sama lain, 0 jika tidak |
| Lokasi | 0,10 | 1 jika lokasi kampus sama, 0 jika berbeda |

Total bobot = 1,0. Bobot visual (0,70) sengaja lebih besar daripada konteks (0,30) karena pencocokan foto adalah fitur utama, tetapi konteks tetap membantu memecah kandidat dengan visual mirip.

### 8.3 Prapenyaringan Kandidat

Sebelum skor dihitung, `FindSimilarItems` hanya mengambil laporan:

- Tipe berlawanan (hilang ↔ temuan).
- Status `aktif`.
- Tidak disembunyikan.
- Kategori sama.
- Akun berbeda dan aktif. Pencarian memprioritaskan gedung yang sama dalam batas 200 laporan per pemindaian.
- `occurred_at` dalam ±45 hari dari laporan sumber.
- Memiliki gambar (laporan sumber wajib memiliki gambar).

Skor gabungan minimal 0,54. Bila lokasi berbeda, skor visual `image_pair` juga wajib mencapai 0,85. Ini ambang heuristik yang bisa diatur di `config/telufound.php`. Setiap laporan menampung maksimal lima pasangan. Jika daftar salah satu laporan penuh, pasangan baru harus mengungguli pasangan terlemah. Untuk skor yang sama, ID laporan yang lebih kecil diprioritaskan. Sistem menghapus kedua arah pasangan yang tergeser.

Pasangan baru memicu notifikasi pada kedua pemilik. Pengguna yang sama menerima maksimal satu notifikasi per kandidat dalam waktu 24 jam. Perintah `php artisan telufound:rematch` menjadwalkan penghitungan ulang tanpa notifikasi.

### 8.4 Contoh Perhitungan

Dua laporan dompet hitam di Gedung Bangkit:

- Hash berbeda 12 bit → `hashScore = 1 - 12/64 = 0,8125`
- Histogram L1 = 0,30 → `histogramScore = 0,85`
- Kategori sama → 1
- Warna sama ("Hitam") → 1
- Lokasi sama → 1

```
score = 0,42(0,8125) + 0,28(0,85) + 0,12(1) + 0,08(1) + 0,10(1)
      = 0,34125 + 0,238 + 0,30
      = 0,87925
```

Skor 0,879 ≥ 0,54, sehingga kandidat ditampilkan dengan persentase sekitar 88%.

Jika dua laporan tidak memiliki gambar, skor maksimum dari konteks adalah `0,12 + 0,08 + 0,10 = 0,30`, di bawah ambang. Artinya pencocokan tidak akan menampilkan kandidat tanpa bukti visual.

## 9. Queue dan Efisiensi

- `ProcessItemImages` dijalankan setelah transaksi laporan commit.
- Hash dan histogram dihitung dari foto publik yang sudah diperkecil, sehingga biaya CPU dan I/O rendah.
- `FindSimilarItems` hanya membandingkan kandidat yang lolos prapenyaringan, bukan seluruh database.
- Di production, jalankan `php artisan queue:work`. Tanpa worker, laporan tetap tersimpan tetapi kandidat dan notifikasi belum muncul.

## 10. Batasan dan Kejujuran Metode

- Ini **bukan** deteksi objek atau face recognition. Tidak ada model AI yang dilatih.
- Foto dengan sudut, pencahayaan, atau crop yang sangat berbeda dapat gagal mendapatkan skor tinggi.
- Kesalahan memilih kategori, perbedaan lokasi dengan skor visual rendah, dan batas pemindaian dapat membuat kandidat terlewat.
- Sensor area dilakukan manual oleh pengguna; sistem tidak mendeteksi wajah atau teks secara otomatis.
- Watermark bersifat deterrent, bukan perlindungan kriptografis.
- Semua kandidat harus diperiksa manusia sebelum menghubungi pihak lain.

## 11. Pemetaan Pengujian

| Komponen | Test |
| --- | --- |
| dHash + Hamming | `tests/Unit/Media/ImageHasherTest.php` |
| Histogram HSV + L1 | `tests/Unit/Media/ColorHistogramTest.php` (termasuk regresi piksel hitam) |
| Pixelation | `tests/Unit/Media/ImageRedactorTest.php` |
| Watermark | `tests/Unit/Media/WatermarkerTest.php` |
| Pipeline upload | `tests/Unit/Media/ImageProcessorTest.php` |
| Skoring + queue + notifikasi | `tests/Feature/SimilarItemMatchingTest.php` (termasuk pasangan balik dua arah) |
