<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Jobs\FindSimilarItems;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\ItemMatch;
use App\Models\User;
use App\Notifications\SimilarItemFound;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_completion_is_final_and_removes_both_match_directions(): void
    {
        $this->freezeTime();
        $item = $this->matchedReport();
        $this->actingAs($item->user)
            ->post(route('items.action', $item), ['action' => 'selesai'])
            ->assertRedirect(route('items.show', $item));

        $this->assertDatabaseCount('item_matches', 0);
        $closed = $item->refresh()->closed_at;
        $this->assertNotNull($closed);
        $this->travel(2)->hours();
        $this->post(route('items.action', $item), ['action' => 'tutup'])
            ->assertRedirect(route('items.show', $item))->assertSessionHas('error');
        $this->assertSame(ItemStatus::Completed, $item->refresh()->status);
        $this->assertTrue($closed->equalTo($item->closed_at));
    }

    public function test_a_hidden_report_loses_its_matches_and_is_rescanned_on_restore(): void
    {
        Queue::fake([FindSimilarItems::class]);
        $item = $this->matchedReport();
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.items.update', $item), ['is_hidden' => 1])->assertRedirect();
        $this->assertDatabaseCount('item_matches', 0);
        Queue::assertNotPushed(FindSimilarItems::class);
        $this->put(route('admin.items.update', $item), ['is_hidden' => 0])->assertRedirect();
        Queue::assertPushed(FindSimilarItems::class, fn ($job) => $job->itemId === $item->id);
    }

    public function test_missing_moderation_choice_does_not_restore_a_hidden_report(): void
    {
        $item = Item::factory()->create(['is_hidden' => true]);
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.items.update', $item), [])->assertSessionHasErrors('is_hidden');
        $this->assertTrue($item->refresh()->is_hidden);
    }

    public function test_opening_a_notification_marks_it_read_and_loads_the_candidate(): void
    {
        $source = Item::factory()->lost()->create();
        $candidate = Item::factory()->found()->create();
        $source->user->notify(new SimilarItemFound($source, $candidate, 0.86));
        $notification = $source->user->unreadNotifications()->sole();

        $this->actingAs($source->user)
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('items.show', $candidate));
        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_missing_or_hidden_candidate_returns_to_inbox_with_feedback(): void
    {
        $source = Item::factory()->lost()->create();
        $candidate = Item::factory()->found()->create();
        $source->user->notify(new SimilarItemFound($source, $candidate, 0.92));
        $notification = $source->user->unreadNotifications()->sole();
        $candidate->update(['is_hidden' => true]);

        $this->actingAs($source->user)
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('notifications.index'))->assertSessionHas('error');
        $readAt = $notification->refresh()->read_at;
        $this->assertNotNull($readAt);

        $candidate->delete();
        $this->travel(5)->minutes();
        $this->post(route('notifications.read', $notification))
            ->assertRedirect(route('notifications.index'))->assertSessionHas('error');
        $this->assertTrue($readAt->equalTo($notification->refresh()->read_at));
    }

    public function test_admin_deletion_removes_only_the_deleted_reports_media(): void
    {
        Storage::fake('public');
        $item = Item::factory()->create();
        $photo = ItemImage::factory()->for($item)->create();
        $disk = Storage::disk('public');
        foreach ([$photo->public_path, $photo->thumbnail_path, 'items/other.webp'] as $path) {
            $disk->put($path, 'photo');
        }

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.items.destroy', $item))
            ->assertRedirect(route('admin.items.index'));

        $this->assertModelMissing($item);
        $this->assertModelMissing($photo);
        $this->assertSame(['items/other.webp'], $disk->allFiles());
    }

    private function matchedReport(): Item
    {
        $a = Item::factory()->lost()->create();
        $b = Item::factory()->found()->create();
        foreach ([[$a, $b], [$b, $a]] as [$source, $candidate]) {
            ItemMatch::query()->create([
                'source_item_id' => $source->id, 'candidate_item_id' => $candidate->id, 'score' => 0.9,
            ]);
        }

        return $a;
    }
}
