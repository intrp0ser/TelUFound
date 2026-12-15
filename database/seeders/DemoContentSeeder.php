<?php

/** TelUFound - Rich local demo dataset for presentations and screenshots. */

namespace Database\Seeders;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\Item;
use App\Models\ItemMatch;
use App\Models\Report;
use App\Models\User;
use App\Notifications\SimilarItemFound;
use App\Services\Media\ColorHistogram;
use App\Services\Media\ImageHasher;
use App\Services\Media\ImageProcessor;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoContentSeeder extends Seeder
{
    private DemoPhotoGenerator $photos;

    private ImageProcessor $processor;

    private ImageHasher $hasher;

    private ColorHistogram $histogram;

    private string $adminPassword;

    private string $demoPassword;

    private int $imageCounter = 0;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || ! config('telufound.seed_demo_data')) {
            $this->command?->warn('Data demo hanya dibuat di lingkungan local/testing dengan SEED_DEMO_DATA=true.');

            return;
        }

        if (Item::query()->exists()) {
            $this->command?->warn('Data demo sudah tersedia; seeder dilewati agar tidak membuat duplikat.');

            return;
        }

        $this->adminPassword = $this->resolveAdminPassword();
        $this->demoPassword = Str::password(16);
        $this->command?->warn('Password akun demo: '.$this->demoPassword);

        $this->photos = new DemoPhotoGenerator;
        $this->processor = app(ImageProcessor::class);
        $this->hasher = app(ImageHasher::class);
        $this->histogram = app(ColorHistogram::class);

        Storage::disk('public')->deleteDirectory('items');
        DB::table('notifications')->delete();

        $users = $this->createUsers();
        $items = $this->createItems($users);
        $this->createMatches($items, $users);
        $this->createModerationReports($items, $users);

        $this->command?->info('Data demo TelUFound siap: '.count($items).' laporan, '.count($users).' pengguna.');
    }

    /**
     * @return array<string, User>
     */
    private function createUsers(): array
    {
        $admin = User::query()->create([
            'name' => config('telufound.admin.name'),
            'email' => config('telufound.admin.email'),
            'phone' => '081200000001',
            'instagram_username' => 'telufound',
            'line_id' => 'telufound',
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make($this->adminPassword),
        ]);

        $people = [
            'raka' => ['Raka Pratama', 'raka.pratama@student.telkomuniversity.ac.id', '081234567801', 'raka.pratama', 'rakapratama'],
            'nadia' => ['Nadia Putri', 'nadia.putri@student.telkomuniversity.ac.id', '081234567802', 'nadia.putri', 'nadiaputri'],
            'bima' => ['Bima Saputra', 'bima.saputra@student.telkomuniversity.ac.id', '081234567803', 'bima.saputra', 'bimasaputra'],
            'salsabila' => ['Salsabila Rahma', 'salsabila.rahma@student.telkomuniversity.ac.id', '081234567804', 'salsabila.rahma', 'salsabilarahma'],
            'dimas' => ['Dimas Wijaya', 'dimas.wijaya@student.telkomuniversity.ac.id', '081234567805', 'dimas.wijaya', 'dimaswijaya'],
            'ayu' => ['Ayu Lestari', 'ayu.lestari@student.telkomuniversity.ac.id', '081234567806', 'ayu.lestari', 'ayulestari'],
            'fajar' => ['Fajar Nugroho', 'fajar.nugroho@telkomuniversity.ac.id', '081234567807', 'fajar.nugroho', 'fajarnugroho'],
            'intan' => ['Intan Permata', 'intan.permata@student.telkomuniversity.ac.id', '081234567808', 'intan.permata', 'intanpermata'],
            'yusuf' => ['Yusuf Hidayat', 'yusuf.hidayat@student.telkomuniversity.ac.id', '081234567809', 'yusuf.hidayat', 'yusufhidayat'],
            'siti' => ['Siti Aminah', 'siti.aminah@telkomuniversity.ac.id', '081234567810', 'siti.aminah', 'sitiaminah'],
        ];

        $users = ['admin' => $admin];

        foreach ($people as $key => [$name, $email, $phone, $instagram, $line]) {
            $users[$key] = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'instagram_username' => $instagram,
                'line_id' => $line,
                'role' => 'user',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make($this->demoPassword),
            ]);
        }

        $users['nonaktif'] = User::query()->create([
            'name' => 'Pengguna Nonaktif',
            'email' => 'nonaktif@student.telkomuniversity.ac.id',
            'phone' => null,
            'role' => 'user',
            'is_active' => false,
            'email_verified_at' => now(),
            'password' => Hash::make($this->demoPassword),
        ]);

        return $users;
    }

    private function resolveAdminPassword(): string
    {
        $password = config('telufound.admin.password');

        if (is_string($password) && $password !== '' && $password !== 'password') {
            return $password;
        }

        $generated = Str::password(24);
        $this->command?->warn('ADMIN_PASSWORD belum diatur. Password admin demo: '.$generated);

        return $generated;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<int, Item>
     */
    private function createItems(array $users): array
    {
        $fixtures = [
            [
                'owner' => 'raka', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::WalletBag,
                'title' => 'Dompet kulit hitam berisi KTM dan kartu ATM',
                'description' => 'Dompet lipat kulit sintetis warna hitam. Ada dua kartu di slot depan: KTM dan kartu ATM bank. Ritsleting koin di sisi dalam sedikit macet. Terakhir terlihat di area lobi Gedung Bangkit saat mengambil jadwal kuliah.',
                'color' => 'Hitam', 'location' => 'Gedung Bangkit', 'detail' => 'Lobi utama, dekat papan jadwal',
                'days' => 2, 'time' => '08:45', 'images' => 2,
            ],
            [
                'owner' => 'nadia', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::WalletBag,
                'title' => 'Dompet cokelat ditemukan di kantin Gedung Lingian',
                'description' => 'Dompet cokelat berisi beberapa kartu ditemukan di atas meja kantin Gedung Lingian setelah jam makan siang. Saya simpan sementara dan menunggu pemilik yang bisa menyebutkan ciri isi dompet dengan tepat.',
                'color' => 'Cokelat', 'location' => 'Gedung Lingian', 'detail' => 'Meja dekat kasir, sisi kanan',
                'days' => 1, 'time' => '12:30', 'images' => 2,
                'storage' => 'Dititipkan di resepsionis Gedung Lingian, lantai 1.',
            ],
            [
                'owner' => 'bima', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::Electronics,
                'title' => 'Earbuds putih dengan case retak halus',
                'description' => 'Earbuds TWS warna putih. Case bagian depan ada retak rambut kecil di sudut kanan atas. Terakhir dipakai di meja baca lantai 2 perpustakaan dan mungkin tertinggal saat saya mengambil buku.',
                'color' => 'Putih', 'location' => 'Telkom University Landmark Tower (TULT)', 'detail' => 'Meja baca lantai 2',
                'days' => 3, 'time' => '15:10', 'images' => 1,
            ],
            [
                'owner' => 'salsabila', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::Electronics,
                'title' => 'Earbuds putih ditemukan di meja baca perpustakaan',
                'description' => 'Menemukan earbuds putih di meja baca dekat jendela lantai 2 perpustakaan. Case sudah saya bersihkan dan simpan di loker resepsionis agar tidak tertukar dengan barang lain.',
                'color' => 'Putih', 'location' => 'Telkom University Landmark Tower (TULT)', 'detail' => 'Meja baca dekat jendela, lantai 2',
                'days' => 3, 'time' => '16:05', 'images' => 1,
                'storage' => 'Loker resepsionis perpustakaan lantai 2.',
            ],
            [
                'owner' => 'raka', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::IdentityCard,
                'title' => 'KTM atas nama Raka Pratama',
                'description' => 'Kartu tanda mahasiswa Telkom University atas nama Raka Pratama, program studi Informatika. Kemungkinan terjatuh saat keluar dari lift Gedung Panambulai. Mohon menghubungi jika menemukan kartu ini.',
                'color' => 'Biru', 'location' => 'Gedung Panambulai', 'detail' => 'Area lift dan koridor lantai 3',
                'days' => 4, 'time' => '10:20', 'images' => 1,
            ],
            [
                'owner' => 'dimas', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::IdentityCard,
                'title' => 'Kartu mahasiswa ditemukan dekat lift Gedung Panambulai',
                'description' => 'Menemukan kartu mahasiswa di lantai dekat tombol lift Gedung Panambulai. Nama dan foto masih terbaca, tetapi saya sensor untuk versi publik. Kartu dititipkan ke pos keamanan gedung.',
                'color' => 'Biru', 'location' => 'Gedung Panambulai', 'detail' => 'Dekat tombol lift lantai 3',
                'days' => 4, 'time' => '11:00', 'images' => 1,
                'storage' => 'Pos keamanan Gedung Panambulai.',
            ],
            [
                'owner' => 'ayu', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::Keys,
                'title' => 'Gantungan kunci motor dengan boneka biru',
                'description' => 'Kunci motor dengan gantungan boneka biru kecil dan satu kunci rumah. Terakhir digunakan saat parkir di area parkiran Gedung Batek. Gantungan bertuliskan nama panggilan di bagian belakang.',
                'color' => 'Biru', 'location' => 'Gedung Batek (Bandung Techno Park / TP1)', 'detail' => 'Blok parkir motor, dekat tiang lampu',
                'days' => 5, 'time' => '07:40', 'images' => 1,
            ],
            [
                'owner' => 'fajar', 'type' => ItemType::Found, 'status' => ItemStatus::Completed,
                'category' => Category::Keys,
                'title' => 'Kunci motor dengan gantungan boneka ditemukan di parkiran',
                'description' => 'Kunci motor ditemukan tergantung di tiang parkir Gedung Batek. Ada gantungan boneka biru dan kunci rumah. Sudah saya amankan di pos parkir sebelum pemilik datang dengan bukti yang sesuai.',
                'color' => 'Biru', 'location' => 'Gedung Batek (Bandung Techno Park / TP1)', 'detail' => 'Dekat tiang lampu blok motor',
                'days' => 5, 'time' => '08:15', 'images' => 1,
                'storage' => 'Pos parkir Gedung Batek.',
            ],
            [
                'owner' => 'intan', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::Clothing,
                'title' => 'Jaket denim biru ukuran L',
                'description' => 'Jaket denim biru muda ukuran L, ada jahitan tambahan di bagian saku kiri dan label kecil di kerah dalam. Kemungkinan tertinggal di ruang kelas F302 setelah kelas sore.',
                'color' => 'Biru', 'location' => 'Gedung Sebatik', 'detail' => 'Ruang kelas F302',
                'days' => 6, 'time' => '16:40', 'images' => 2,
            ],
            [
                'owner' => 'yusuf', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::Clothing,
                'title' => 'Jaket denim tertinggal di ruang kelas F302',
                'description' => 'Ditemukan jaket denim biru di kursi belakang ruang F302. Saya lipat dan titipkan ke ruang dosen lantai 2 agar tidak hilang. Hubungi kontak yang tertera dengan menyebutkan ciri bagian dalam jaket.',
                'color' => 'Biru', 'location' => 'Gedung Sebatik', 'detail' => 'Ruang kelas F302, kursi belakang',
                'days' => 6, 'time' => '17:30', 'images' => 1,
                'storage' => 'Ruang dosen Gedung Sebatik lantai 2.',
            ],
            [
                'owner' => 'salsabila', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::BooksStationery,
                'title' => 'Buku catatan hitam berisi catatan Kalkulus',
                'description' => 'Buku catatan bersampul hitam, ada tulisan nama di halaman pertama dan catatan Kalkulus minggu 1 sampai 8. Ada pembatas merah di bab turunan. Terakhir dipakai di Gedung Kultubai Utara lantai 3.',
                'color' => 'Hitam', 'location' => 'Gedung Kultubai Utara', 'detail' => 'Ruang C301, meja depan',
                'days' => 7, 'time' => '13:15', 'images' => 1,
            ],
            [
                'owner' => 'siti', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::BooksStationery,
                'title' => 'Buku catatan hitam ditemukan di Gedung Kultubai Utara lantai 3',
                'description' => 'Buku catatan hitam dengan pembatas merah ditemukan di meja depan ruang C301. Saya titipkan ke perpustakaan lantai 1. Pemilik bisa menyebutkan materi terakhir yang dibahas.',
                'color' => 'Hitam', 'location' => 'Gedung Kultubai Utara', 'detail' => 'Ruang C301, meja depan',
                'days' => 7, 'time' => '14:00', 'images' => 1,
                'storage' => 'Meja sirkulasi perpustakaan lantai 1.',
            ],
            [
                'owner' => 'bima', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::Electronics,
                'title' => 'Charger laptop 65W dengan kabel putih',
                'description' => 'Charger laptop 65W, kepala charger putih dan kabel putih sekitar 1,8 meter. Terakhir dipakai di colokan dekat sofa Gedung Alor. Ada tanda kecil di badan charger.',
                'color' => 'Putih', 'location' => 'Gedung Alor', 'detail' => 'Colokan dinding dekat sofa, lantai 1',
                'days' => 8, 'time' => '11:25', 'images' => 1,
            ],
            [
                'owner' => 'nadia', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::Electronics,
                'title' => 'Charger laptop putih tertinggal di colokan Gedung Alor',
                'description' => 'Charger laptop putih ditemukan masih tertancap di colokan dinding dekat sofa Gedung Alor. Sudah saya cabut dan simpan di resepsionis. Sebutkan daya charger saat menghubungi kontak yang tertera.',
                'color' => 'Putih', 'location' => 'Gedung Alor', 'detail' => 'Colokan dinding dekat sofa, lantai 1',
                'days' => 8, 'time' => '12:00', 'images' => 1,
                'storage' => 'Resepsionis Gedung Alor.',
            ],
            [
                'owner' => 'dimas', 'type' => ItemType::Lost, 'status' => ItemStatus::Closed,
                'category' => Category::Other,
                'title' => 'Tumbler stainless abu-abu dengan stiker kampus',
                'description' => 'Tumbler stainless abu-abu 750 ml, ada stiker logo kampus di badan tumbler dan nama kecil di bagian bawah. Terakhir dibawa ke Gedung Karang. Laporan ditutup karena sudah menemukan pengganti.',
                'color' => 'Abu-abu', 'location' => 'Gedung Karang', 'detail' => 'Ruang tunggu lantai 1',
                'days' => 10, 'time' => '09:00', 'images' => 1,
            ],
            [
                'owner' => 'ayu', 'type' => ItemType::Found, 'status' => ItemStatus::Completed,
                'category' => Category::Other,
                'title' => 'Tumbler abu-abu berstiker ditemukan di Gedung Karang',
                'description' => 'Tumbler stainless abu-abu dengan stiker kampus ditemukan di meja ruang tunggu Gedung Karang. Sudah dikembalikan kepada pemilik yang dapat menyebutkan nama pada bagian bawah tumbler.',
                'color' => 'Abu-abu', 'location' => 'Gedung Karang', 'detail' => 'Ruang tunggu lantai 1',
                'days' => 9, 'time' => '10:30', 'images' => 1,
                'storage' => 'Dikembalikan ke pemilik.',
            ],
            [
                'owner' => 'fajar', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::WalletBag,
                'title' => 'Tas kanvas hitam ditemukan di Gedung Panehan',
                'description' => 'Tas kanvas hitam berisi buku dan botol minum. Ditemukan di area wudu masjid. Isi tas sudah diperiksa bersama petugas dan laporan ini disembunyikan sementara oleh admin.',
                'color' => 'Hitam', 'location' => 'Gedung Panehan', 'detail' => 'Area wudu, dekat rak sandal',
                'days' => 11, 'time' => '06:50', 'images' => 2, 'hidden' => true,
                'storage' => 'Pos keamanan masjid.',
            ],
            [
                'owner' => 'intan', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::Clothing,
                'title' => 'Syal motif batik hijau',
                'description' => 'Syal kain motif batik hijau dengan rumbai di kedua ujung. Terakhir dipakai di perpustakaan lantai 1 saat belajar kelompok. Ada noda kecil di salah satu ujung.',
                'color' => 'Hijau', 'location' => 'Telkom University Landmark Tower (TULT)', 'detail' => 'Meja belajar kelompok lantai 1',
                'days' => 12, 'time' => '15:35', 'images' => 1,
            ],
            [
                'owner' => 'dimas', 'type' => ItemType::Lost, 'status' => ItemStatus::Active,
                'category' => Category::WalletBag,
                'title' => 'Tas laptop hitam dengan patch merah',
                'description' => 'Tas laptop hitam dengan satu patch merah di bagian depan. Berisi laptop dan buku catatan. Terakhir diletakkan di kursi Gedung Alor saat mengerjakan tugas kelompok.',
                'color' => 'Hitam', 'location' => 'Gedung Alor', 'detail' => 'Kursi area coworking, lantai 2',
                'days' => 1, 'time' => '19:10', 'images' => 2,
            ],
            [
                'owner' => 'raka', 'type' => ItemType::Found, 'status' => ItemStatus::Active,
                'category' => Category::BooksStationery,
                'title' => 'Kalkulator scientific tertinggal di Gedung Bangkit',
                'description' => 'Kalkulator scientific warna hitam dengan nama tertulis di bagian belakang. Ditemukan di meja ruang A204 setelah kelas. Saya simpan untuk dikembalikan kepada pemiliknya.',
                'color' => 'Hitam', 'location' => 'Gedung Bangkit', 'detail' => 'Ruang A204, meja baris ketiga',
                'days' => 2, 'time' => '11:45', 'images' => 1,
                'storage' => 'Ruang TU Gedung Bangkit.',
            ],
        ];

        $items = [];

        foreach ($fixtures as $index => $fixture) {
            $occurredAt = Carbon::now()->subDays($fixture['days'])->setTimeFromTimeString($fixture['time'].':00');
            $createdAt = $occurredAt->copy()->addMinutes(35 + ($index % 4) * 20);

            $item = Item::query()->create([
                'user_id' => $users[$fixture['owner']]->id,
                'type' => $fixture['type'],
                'status' => $fixture['status'],
                'category' => $fixture['category'],
                'title' => $fixture['title'],
                'description' => $fixture['description'],
                'primary_color' => $fixture['color'],
                'location' => $fixture['location'],
                'location_detail' => $fixture['detail'],
                'occurred_at' => $occurredAt,
                'storage_location' => $fixture['storage'] ?? null,
                'is_hidden' => $fixture['hidden'] ?? false,
                'closed_at' => in_array($fixture['status'], [ItemStatus::Completed, ItemStatus::Closed], true) ? $createdAt->copy()->addDay() : null,
            ]);

            $item->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            for ($photo = 0; $photo < $fixture['images']; $photo++) {
                $this->attachPhoto($item, $fixture['category'], $fixture['color'], $createdAt);
            }

            $items[] = $item;
        }

        return $items;
    }

    private function attachPhoto(Item $item, Category $category, ?string $color, Carbon $createdAt): void
    {
        $variant = $this->imageCounter++;
        $path = $this->photos->make($category->value, $color, $variant);

        try {
            $upload = new UploadedFile($path, "demo-{$variant}.jpg", 'image/jpeg', null, true);
            $data = $this->processor->process($upload, $this->redactionsFor($category, $variant));
        } finally {
            @unlink($path);
        }

        $publicBinary = Storage::disk('public')->get($data['public_path']);
        $image = $item->images()->create([
            ...$data,
            'perceptual_hash' => $this->hasher->hash($publicBinary),
            'color_histogram' => $this->histogram->extract($publicBinary),
        ]);
        $image->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
    }

    /**
     * @return array<int, array{x: int, y: int, width: int, height: int}>
     */
    private function redactionsFor(Category $category, int $variant): array
    {
        if ($category !== Category::IdentityCard) {
            return [];
        }

        return [
            ['x' => 415, 'y' => 440, 'width' => 130, 'height' => 140],
            ['x' => 555, 'y' => 448, 'width' => 255, 'height' => 46],
            ['x' => 555, 'y' => 488, 'width' => 200, 'height' => 34],
        ];
    }

    /**
     * @param  array<int, Item>  $items
     * @param  array<string, User>  $users
     */
    private function createMatches(array $items, array $users): void
    {
        $pairs = [
            [0, 1, 0.7421, 0.8040],
            [1, 0, 0.7088, 0.7790],
            [2, 3, 0.8635, 0.9010],
            [4, 5, 0.6912, 0.7420],
            [6, 7, 0.8842, 0.9200],
            [8, 9, 0.8276, 0.8650],
            [10, 11, 0.7934, 0.8310],
            [12, 13, 0.8411, 0.8790],
        ];

        foreach ($pairs as [$sourceIndex, $candidateIndex, $score, $imagePair]) {
            $source = $items[$sourceIndex];
            $candidate = $items[$candidateIndex];

            $match = ItemMatch::query()->create([
                'source_item_id' => $source->id,
                'candidate_item_id' => $candidate->id,
                'score' => $score,
                'algorithm_data' => [
                    'hash' => round($imagePair + 0.02, 4),
                    'histogram' => round($imagePair - 0.11, 4),
                    'image_pair' => $imagePair,
                    'category' => $source->category === $candidate->category ? 1.0 : 0.0,
                    'color' => $source->primary_color === $candidate->primary_color ? 1.0 : 0.0,
                    'location' => $source->location === $candidate->location ? 1.0 : 0.0,
                ],
            ]);
            $match->forceFill([
                'created_at' => $source->created_at->copy()->addMinutes(3),
                'updated_at' => $source->created_at->copy()->addMinutes(3),
            ])->saveQuietly();

            if ($sourceIndex < $candidateIndex) {
                $this->storeNotification(
                    $source->user,
                    new SimilarItemFound($source, $candidate, $score),
                    $source->created_at->copy()->addMinutes(3),
                    $sourceIndex < 4 ? $source->created_at->copy()->addDay() : null,
                );
            }
        }
    }

    /**
     * @param  array<int, Item>  $items
     * @param  array<string, User>  $users
     */
    private function createModerationReports(array $items, array $users): void
    {
        $reports = [
            ['item' => 16, 'reporter' => 'bima', 'reason' => 'Foto tidak pantas', 'status' => 'terbuka', 'days' => 1, 'details' => 'Foto tas memuat dokumen pribadi yang belum disensor dengan baik di versi publik.', 'note' => null],
            ['item' => 12, 'reporter' => 'nadia', 'reason' => 'Informasi tidak sesuai', 'status' => 'ditangani', 'days' => 2, 'details' => 'Lokasi yang ditulis tidak sesuai dengan keterangan foto dan deskripsi.', 'note' => 'Menunggu klarifikasi dari pelapor.'],
            ['item' => 17, 'reporter' => 'siti', 'reason' => 'Spam atau penipuan', 'status' => 'selesai', 'days' => 3, 'details' => 'Laporan ini tampaknya duplikat dengan laporan lain dari pengguna yang sama.', 'note' => 'Laporan duplikat telah ditutup dan pelapor diarahkan ke laporan utama.'],
            ['item' => 14, 'reporter' => 'yusuf', 'reason' => 'Lainnya', 'status' => 'terbuka', 'days' => 2, 'details' => 'Barang yang dilaporkan sudah diambil pemiliknya tetapi status laporan belum diperbarui.', 'note' => null],
        ];

        foreach ($reports as $index => $fixture) {
            $at = Carbon::now()->subDays($fixture['days'])->setTime(14, 10 + $index * 7);
            $report = Report::query()->create([
                'reporter_id' => $users[$fixture['reporter']]->id,
                'item_id' => $items[$fixture['item']]->id,
                'reason' => $fixture['reason'],
                'details' => $fixture['details'],
                'status' => $fixture['status'],
                'handled_by' => $fixture['status'] === 'terbuka' ? null : $users['admin']->id,
                'resolution_note' => $fixture['note'],
            ]);
            $report->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        }
    }

    private function storeNotification(User $user, object $notification, Carbon $at, ?Carbon $readAt = null): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => $notification::class,
            'notifiable_type' => $user::class,
            'notifiable_id' => $user->id,
            'data' => json_encode($notification->toArray($user), JSON_UNESCAPED_UNICODE),
            'read_at' => $readAt,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
