<?php

namespace Tests\Feature;

use App\Jobs\FindSimilarItems;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QueuedReportTest extends TestCase
{
    use DatabaseMigrations;

    public function test_database_worker_analyzes_both_photos_once_and_notifies_both_owners(): void
    {
        config(['queue.default' => 'database']);
        Storage::fake('public');
        $owner = User::factory()->create();
        $finder = User::factory()->create();

        $this->actingAs($owner)->get(route('items.create'))->assertOk();
        $this->post(route('items.store'), $this->payload('hilang'))->assertSessionHasNoErrors();
        $this->actingAs($finder)->post(route('items.store'), $this->payload('temuan'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('jobs', 2);
        $this->runJobs(4);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertSame(4, ItemImage::query()->whereNotNull('perceptual_hash')->whereNotNull('color_histogram')->count());
        $this->assertDatabaseCount('item_matches', 2);
        $this->assertDatabaseCount('notifications', 2);

        $found = Item::query()->where('user_id', $finder->id)->sole();
        $this->assertSame($found->id, $owner->unreadNotifications()->sole()->data['item_id']);
        $this->post(route('notifications.read-all'))->assertRedirect();
        $this->assertCount(0, $finder->unreadNotifications()->get());
        $this->assertCount(1, $owner->unreadNotifications()->get());
    }

    public function test_rebuilding_existing_matches_is_silent_and_repeatable(): void
    {
        config(['queue.default' => 'database']);
        $attributes = ['category' => 'elektronik', 'location' => 'Gedung Bangkit', 'occurred_at' => now()->subHour()];
        $lost = Item::factory()->lost()->create($attributes);
        $found = Item::factory()->found()->create($attributes);
        foreach ([$lost, $found] as $item) {
            ItemImage::factory()->for($item)->create(['perceptual_hash' => 'aaaaaaaaaaaaaaaa']);
        }

        for ($i = 0; $i < 2; $i++) {
            $this->artisan('telufound:rematch')->assertSuccessful();
            $this->runJobs(2);
            $this->assertDatabaseCount('item_matches', 2);
            $this->assertDatabaseCount('notifications', 0);
            $this->assertDatabaseCount('item_notification_dedup', 0);
        }
    }

    public function test_an_older_queued_scan_does_not_recreate_completed_pairs(): void
    {
        config(['queue.default' => 'database']);
        $attributes = ['category' => 'elektronik', 'location' => 'Gedung Bangkit', 'occurred_at' => now()->subHour()];
        $lost = Item::factory()->lost()->create($attributes);
        $found = Item::factory()->found()->create($attributes);
        foreach ([$lost, $found] as $item) {
            ItemImage::factory()->for($item)->create(['perceptual_hash' => 'aaaaaaaaaaaaaaaa']);
            FindSimilarItems::dispatch($item->id);
        }

        $this->actingAs($found->user)->post(route('items.action', $found), ['action' => 'selesai'])->assertRedirect();
        $this->runJobs(2);

        $this->assertDatabaseCount('item_matches', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function runJobs(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $job = Queue::connection('database')->pop();
            $this->assertNotNull($job);
            $job->fire();
        }
    }

    /** @return array<string, mixed> */
    private function payload(string $type): array
    {
        return [
            'type' => $type, 'category' => 'elektronik',
            'title' => 'Laptop abu-abu', 'description' => 'Laptop dengan stiker biru.',
            'location' => 'Gedung Bangkit', 'occurred_at' => now()->subHour()->format('Y-m-d H:i:s'),
            'storage_location' => $type === 'temuan' ? 'Resepsionis' : null,
            'images' => [UploadedFile::fake()->image('foto.jpg', 120, 120), UploadedFile::fake()->image('detail.jpg', 180, 160)],
        ];
    }
}
