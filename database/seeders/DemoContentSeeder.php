<?php

/** TelUFound - Local demo with six campus reports. */

namespace Database\Seeders;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Jobs\FindSimilarItems;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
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
use Throwable;

class DemoContentSeeder extends Seeder
{
    private ImageProcessor $processor;

    private ImageHasher $hasher;

    private ColorHistogram $histogram;

    private string $adminPassword;

    private string $demoPassword;

    /** @var list<string> */
    private array $createdFiles = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || ! config('telufound.seed_demo_data')) {
            $this->command?->warn('Data demo hanya dibuat di lingkungan local/testing dengan SEED_DEMO_DATA=true.');

            return;
        }

        if (Item::query()->exists() || User::query()->exists()) {
            $this->command?->warn('Database sudah berisi pengguna atau laporan. Gunakan database kosong untuk demo.');

            return;
        }

        $this->adminPassword = $this->resolveAdminPassword();
        $this->demoPassword = Str::password(16);
        $this->command?->warn('Password akun demo: '.$this->demoPassword);

        $this->processor = app(ImageProcessor::class);
        $this->hasher = app(ImageHasher::class);
        $this->histogram = app(ColorHistogram::class);

        $this->createdFiles = [];
        try {
            [$users, $items] = DB::transaction(function (): array {
                $users = $this->createUsers();
                $items = $this->createItems($users);
                foreach ($items as $item) {
                    if ($item->status === ItemStatus::Active && $item->type === ItemType::Lost) {
                        FindSimilarItems::dispatchSync($item->id);
                    }
                }
                $this->createModerationReports($items, $users);

                return [$users, $items];
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($this->createdFiles);
            throw $exception;
        }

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
            'instagram_username' => 'telufound',
            'line_id' => 'telufound',
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => Hash::make($this->adminPassword),
        ]);

        $people = [
            'raka' => ['Dzaki Muhandi', 'dzaki.muhandi@student.telkomuniversity.ac.id', 'dzaki.muhandi', 'dzakimuhandi'],
            'nadia' => ['Lakia Raffa', 'lakia.raffa@student.telkomuniversity.ac.id', 'lakia.raffa', 'lakiaraffa'],
            'bima' => ['Bima Saputra', 'bima.saputra@student.telkomuniversity.ac.id', 'bima.saputra', 'bimasaputra'],
            'salsabila' => ['Salsabila Rahma', 'salsabila.rahma@student.telkomuniversity.ac.id', 'salsabila.rahma', 'salsabilarahma'],
            'dimas' => ['Dimas Wijaya', 'dimas.wijaya@student.telkomuniversity.ac.id', 'dimas.wijaya', 'dimaswijaya'],
            'ayu' => ['Ayu Lestari', 'ayu.lestari@student.telkomuniversity.ac.id', 'ayu.lestari', 'ayulestari'],
            'fajar' => ['Fajar Nugroho', 'fajar.nugroho@telkomuniversity.ac.id', 'fajar.nugroho', 'fajarnugroho'],
            'intan' => ['Intan Permata', 'intan.permata@student.telkomuniversity.ac.id', 'intan.permata', 'intanpermata'],
            'yusuf' => ['Yusuf Hidayat', 'yusuf.hidayat@student.telkomuniversity.ac.id', 'yusuf.hidayat', 'yusufhidayat'],
            'siti' => ['Siti Aminah', 'siti.aminah@telkomuniversity.ac.id', 'siti.aminah', 'sitiaminah'],
        ];

        $users = ['admin' => $admin];

        foreach ($people as $key => [$name, $email, $instagram, $line]) {
            $users[$key] = User::query()->create([
                'name' => $name,
                'email' => $email,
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
     * @return array<string, Item>
     */
    private function createItems(array $users): array
    {
        $fixtures = [
            [
                'photo' => 'backpack', 'owner' => 'raka', 'type' => ItemType::Lost,
                'category' => Category::WalletBag, 'title' => 'Ransel biru tua',
                'description' => 'Ransel kanvas dengan dua saku depan beritsleting. Terakhir saya taruh di kursi baris belakang setelah kelas sore.',
                'color' => 'Biru tua', 'location' => 'Gedung Panambulai', 'detail' => 'Ruang kelas lantai 3',
                'days' => 1, 'time' => '16:10',
            ],
            [
                'photo' => 'earbuds-found', 'owner' => 'nadia', 'type' => ItemType::Found,
                'category' => Category::Electronics, 'title' => 'Earbuds putih di meja baca',
                'description' => 'Saya menemukan sepasang earbuds di dalam kotak pengisi daya putih. Kotaknya tertinggal di meja dekat jendela.',
                'color' => 'Putih', 'location' => 'Telkom University Landmark Tower (TULT)', 'detail' => 'Meja baca lantai 2',
                'days' => 1, 'time' => '13:25', 'storage' => 'Resepsionis TULT, lantai 1.',
            ],
            [
                'photo' => 'wallet', 'owner' => 'bima', 'type' => ItemType::Lost,
                'category' => Category::WalletBag, 'title' => 'Dompet kulit hitam',
                'description' => 'Dompet lipat hitam dengan jahitan di pinggir. Terakhir saya lihat di meja kayu dekat lobi sebelum berangkat kuliah.',
                'color' => 'Hitam', 'location' => 'Gedung Bangkit', 'detail' => 'Meja di area lobi',
                'days' => 1, 'time' => '09:15',
            ],
            [
                'photo' => 'bottle', 'owner' => 'ayu', 'type' => ItemType::Found,
                'category' => Category::Other, 'title' => 'Tumbler hijau sage',
                'description' => 'Botol minum logam berwarna hijau muda dengan tutup ulir dan pegangan kecil. Saya menemukannya di bangku taman.',
                'color' => 'Hijau sage', 'location' => 'Gedung Sebatik', 'detail' => 'Bangku taman depan gedung',
                'days' => 2, 'time' => '15:40', 'storage' => 'Pos keamanan Gedung Sebatik.',
            ],
            [
                'photo' => 'earbuds-lost', 'owner' => 'raka', 'type' => ItemType::Lost,
                'category' => Category::Electronics, 'title' => 'Earbuds dan kotak putih',
                'description' => 'Sepasang earbuds putih bertangkai pendek dengan lampu kecil di depan kotak. Terakhir dipakai saat belajar bersama di TULT.',
                'color' => 'Putih', 'location' => 'Telkom University Landmark Tower (TULT)', 'detail' => 'Area belajar lantai 2',
                'days' => 2, 'time' => '11:30',
            ],
            [
                'photo' => 'keys', 'owner' => 'fajar', 'type' => ItemType::Found,
                'category' => Category::Keys, 'title' => 'Kunci motor dengan tali biru',
                'description' => 'Dua kunci pada satu cincin dengan gantungan kain biru. Pemilik sudah mengambilnya di pos setelah menunjukkan bukti kepemilikan.',
                'color' => 'Biru', 'location' => 'Gedung Batek (Bandung Techno Park / TP1)', 'detail' => 'Pembatas taman di area parkir',
                'days' => 4, 'time' => '08:20', 'storage' => 'Pos parkir Gedung Batek.', 'status' => ItemStatus::Completed,
            ],
        ];

        $items = [];

        foreach ($fixtures as $index => $fixture) {
            $occurredAt = Carbon::now()->subDays($fixture['days'])->setTimeFromTimeString($fixture['time'].':00');
            $createdAt = $occurredAt->copy()->addMinutes(35 + ($index % 4) * 20);

            $status = $fixture['status'] ?? ItemStatus::Active;
            $item = Item::query()->create([
                'user_id' => $users[$fixture['owner']]->id,
                'type' => $fixture['type'],
                'status' => $status,
                'category' => $fixture['category'],
                'title' => $fixture['title'],
                'description' => $fixture['description'],
                'primary_color' => $fixture['color'],
                'location' => $fixture['location'],
                'location_detail' => $fixture['detail'],
                'occurred_at' => $occurredAt,
                'storage_location' => $fixture['storage'] ?? null,
                'closed_at' => $status !== ItemStatus::Active ? $createdAt->copy()->addDay() : null,
            ]);

            $item->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            $photo = $fixture['photo'];
            $path = database_path("seeders/photos/{$photo}.jpg");
            $data = $this->processor->process(new UploadedFile($path, "{$photo}.jpg", 'image/jpeg', null, true));
            $this->createdFiles[] = $data['public_path'];
            $this->createdFiles[] = $data['thumbnail_path'];
            $binary = Storage::disk('public')->get($data['public_path']);
            $image = $item->images()->create([
                ...$data,
                'perceptual_hash' => $this->hasher->hash($binary),
                'color_histogram' => $this->histogram->extract($binary),
            ]);
            $image->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
            $items[$photo] = $item;
        }

        return $items;
    }

    /**
     * @param  array<string, Item>  $items
     * @param  array<string, User>  $users
     */
    private function createModerationReports(array $items, array $users): void
    {
        Report::query()->create([
            'reporter_id' => $users['bima']->id,
            'item_id' => $items['backpack']->id,
            'reason' => 'Informasi tidak sesuai',
            'details' => 'Mohon periksa kembali lantai ruang kelas tempat ransel tertinggal.',
            'status' => 'terbuka',
        ]);
        Report::query()->create([
            'reporter_id' => $users['nadia']->id,
            'item_id' => $items['keys']->id,
            'reason' => 'Lainnya',
            'details' => 'Kunci sudah diambil oleh pemiliknya.',
            'status' => 'selesai',
            'handled_by' => $users['admin']->id,
            'resolution_note' => 'Penemu sudah mengonfirmasi pengembalian kunci.',
        ]);
    }
}
