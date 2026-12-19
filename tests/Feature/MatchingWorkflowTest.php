<?php

namespace Tests\Feature;

use App\Enums\Category;
use App\Jobs\FindSimilarItems;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use App\Notifications\SimilarItemFound;
use App\Services\Media\ImageMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MatchingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_strong_visual_evidence_can_cross_buildings_but_weak_evidence_cannot(): void
    {
        Notification::fake();
        $lost = $this->report(true);
        $strong = $this->report(false, ['location' => 'Gedung Alor']);
        $this->report(false, ['location' => 'Gedung Alor'], '00000000ffffffff');
        $this->report(false, ['occurred_at' => now()->subDays(60)]);
        $this->report(false, ['is_hidden' => true]);
        $this->report(false, ['category' => Category::Electronics]);
        $this->report(false, ['user_id' => $lost->user_id]);

        (new FindSimilarItems($lost->id))->handle(app(ImageMatcher::class));

        $this->assertDatabaseCount('item_matches', 2);
        $this->assertDatabaseHas('item_matches', ['source_item_id' => $lost->id, 'candidate_item_id' => $strong->id]);
        Notification::assertSentTo($strong->user, SimilarItemFound::class);
        Notification::assertSentToTimes($lost->user, SimilarItemFound::class, 1);
    }

    public function test_repeated_scans_keep_the_best_candidates_in_both_directions_without_alert_churn(): void
    {
        Notification::fake();
        config(['telufound.matching.max_candidates' => 1]);
        $lost = $this->report(true);
        $first = $this->report(false, [], '00000000ffffffff');
        $matcher = app(ImageMatcher::class);
        (new FindSimilarItems($first->id))->handle($matcher);
        $best = $this->report(false);
        foreach ([$best, $lost, $first, $best] as $item) {
            (new FindSimilarItems($item->id))->handle($matcher);
        }

        $this->assertDatabaseCount('item_matches', 2);
        $this->assertDatabaseHas('item_matches', ['source_item_id' => $lost->id, 'candidate_item_id' => $best->id]);
        $this->assertDatabaseHas('item_matches', ['source_item_id' => $best->id, 'candidate_item_id' => $lost->id]);
        Notification::assertSentToTimes($lost->user, SimilarItemFound::class, 2);
        Notification::assertSentToTimes($first->user, SimilarItemFound::class, 1);
    }

    public function test_a_scan_skips_incomplete_descriptors_without_losing_valid_matches(): void
    {
        Notification::fake();
        $lost = $this->report(true);
        $valid = $this->report(false);
        $this->report(false, [], 'invalid');
        $this->report(false)->images()->update(['color_histogram' => [1, 0]]);
        $this->report(false, ['user_id' => User::factory()->inactive()->create()->id]);

        (new FindSimilarItems($lost->id))->handle(app(ImageMatcher::class));

        $this->assertDatabaseCount('item_matches', 2);
        $this->assertDatabaseHas('item_matches', ['source_item_id' => $lost->id, 'candidate_item_id' => $valid->id]);
        Notification::assertCount(2);
    }

    /** @param array<string, mixed> $attributes */
    private function report(bool $lost, array $attributes = [], string $hash = '0000000000000000'): Item
    {
        $factory = $lost ? Item::factory()->lost() : Item::factory()->found();
        $item = $factory->create([
            'category' => Category::WalletBag, 'location' => 'Gedung Bangkit',
            'primary_color' => 'Hitam', 'occurred_at' => now()->subDay(), ...$attributes,
        ]);
        ItemImage::factory()->for($item)->create(['perceptual_hash' => $hash]);

        return $item;
    }
}
