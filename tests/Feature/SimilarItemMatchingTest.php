<?php

namespace Tests\Feature;

use App\Enums\Category;
use App\Jobs\FindSimilarItems;
use App\Jobs\ProcessItemImages;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\ItemMatch;
use App\Models\User;
use App\Notifications\SimilarItemFound;
use App\Services\Media\ColorHistogram;
use App\Services\Media\ImageHasher;
use App\Services\Media\ImageMatcher;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimilarItemMatchingTest extends TestCase
{
    use DatabaseMigrations;

    public function test_processing_hashes_images_and_matches_opposite_reports(): void
    {
        Notification::fake();
        Storage::fake('public');
        Storage::fake('local');

        $owner = User::factory()->create();
        $finder = User::factory()->create();

        $lost = Item::factory()->lost()->for($owner)->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHours(2),
        ]);

        $found = Item::factory()->found()->for($finder)->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHour(),
        ]);

        $binary = $this->sampleImage();

        foreach ([$lost, $found] as $item) {
            $path = 'items/public/'.$item->id.'.webp';
            Storage::disk('public')->put($path, $binary);

            $image = ItemImage::factory()->create([
                'item_id' => $item->id,
                'public_path' => $path,
                'perceptual_hash' => null,
                'color_histogram' => null,
            ]);

            (new ProcessItemImages($image->id))->handle(app(ImageHasher::class), app(ColorHistogram::class));

            $image->refresh();
            $this->assertNotNull($image->perceptual_hash);
            $this->assertCount(72, $image->color_histogram);
        }

        (new FindSimilarItems($lost->id))->handle(app(ImageMatcher::class));

        $match = ItemMatch::query()
            ->where('source_item_id', $lost->id)
            ->where('candidate_item_id', $found->id)
            ->first();

        $this->assertNotNull($match);
        $this->assertEqualsWithDelta(1.0, $match->score, 0.0001);
        $this->assertEqualsWithDelta(1.0, $match->algorithm_data['category'], 0.0001);
        Notification::assertSentTo($owner, SimilarItemFound::class);
    }

    public function test_matching_a_new_report_backfills_the_opposite_report(): void
    {
        Notification::fake();
        Queue::fake();
        Storage::fake('public');
        Storage::fake('local');

        $lostOwner = User::factory()->create();
        $finder = User::factory()->create();

        $lost = Item::factory()->lost()->for($lostOwner)->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHours(2),
        ]);

        $found = Item::factory()->found()->for($finder)->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHour(),
        ]);

        $binary = $this->sampleImage();

        foreach ([$lost, $found] as $item) {
            $path = 'items/public/'.$item->id.'.webp';
            Storage::disk('public')->put($path, $binary);

            $image = ItemImage::factory()->create([
                'item_id' => $item->id,
                'public_path' => $path,
                'perceptual_hash' => null,
                'color_histogram' => null,
            ]);

            (new ProcessItemImages($image->id))->handle(app(ImageHasher::class), app(ColorHistogram::class));
        }

        (new FindSimilarItems($found->id))->handle(app(ImageMatcher::class));

        $this->assertDatabaseHas('item_matches', [
            'source_item_id' => $found->id,
            'candidate_item_id' => $lost->id,
        ]);
        $this->assertDatabaseHas('item_matches', [
            'source_item_id' => $lost->id,
            'candidate_item_id' => $found->id,
        ]);

        Notification::assertSentTo($lostOwner, SimilarItemFound::class);
        Notification::assertSentTo($finder, SimilarItemFound::class);
    }

    public function test_matches_are_removed_when_the_pair_no_longer_qualifies(): void
    {
        Notification::fake();
        Queue::fake();

        $lost = Item::factory()->lost()->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHours(2),
        ]);

        $found = Item::factory()->found()->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHour(),
        ]);

        foreach ([$lost, $found] as $item) {
            ItemImage::factory()->for($item)->create([
                'perceptual_hash' => str_repeat('a', 16),
                'color_histogram' => array_fill(0, 72, 1 / 72),
            ]);
        }

        (new FindSimilarItems($found->id))->handle(app(ImageMatcher::class));

        $this->assertDatabaseHas('item_matches', [
            'source_item_id' => $found->id,
            'candidate_item_id' => $lost->id,
        ]);
        $this->assertDatabaseHas('item_matches', [
            'source_item_id' => $lost->id,
            'candidate_item_id' => $found->id,
        ]);

        $found->update(['category' => Category::Electronics]);

        (new FindSimilarItems($found->id))->handle(app(ImageMatcher::class));

        $this->assertDatabaseMissing('item_matches', [
            'source_item_id' => $found->id,
            'candidate_item_id' => $lost->id,
        ]);
        $this->assertDatabaseMissing('item_matches', [
            'source_item_id' => $lost->id,
            'candidate_item_id' => $found->id,
        ]);
    }

    public function test_similar_item_notifications_are_not_repeated_within_a_day(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $finder = User::factory()->create();

        $lost = Item::factory()->lost()->for($owner)->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHours(2),
        ]);

        $found = Item::factory()->found()->for($finder)->create([
            'category' => Category::WalletBag,
            'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam',
            'occurred_at' => now()->subHour(),
        ]);

        foreach ([$lost, $found] as $item) {
            ItemImage::factory()->for($item)->create([
                'perceptual_hash' => str_repeat('a', 16),
                'color_histogram' => array_fill(0, 72, 1 / 72),
            ]);
        }

        (new FindSimilarItems($lost->id))->handle(app(ImageMatcher::class));

        $found->update(['category' => Category::Electronics]);
        (new FindSimilarItems($lost->id))->handle(app(ImageMatcher::class));

        $found->update(['category' => Category::WalletBag]);
        (new FindSimilarItems($lost->id))->handle(app(ImageMatcher::class));

        Notification::assertSentToTimes($owner, SimilarItemFound::class, 1);
        Notification::assertSentToTimes($finder, SimilarItemFound::class, 1);
    }

    private function sampleImage(): string
    {
        $image = imagecreatetruecolor(160, 120);

        for ($y = 0; $y < 120; $y++) {
            for ($x = 0; $x < 160; $x++) {
                $color = imagecolorallocate(
                    $image,
                    ($x * 3) % 256,
                    ($y * 5) % 256,
                    (($x + $y) * 2) % 256,
                );
                imagesetpixel($image, $x, $y, $color);
            }
        }

        ob_start();
        imagewebp($image, null, 80);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
