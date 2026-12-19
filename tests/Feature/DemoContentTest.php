<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_six_demo_photos_and_one_reciprocal_pair_are_seeded_once(): void
    {
        config(['telufound.seed_demo_data' => true]);
        $disk = Storage::fake('public');
        $disk->put('items/keep.txt', 'keep');
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('items', 6);
        $this->assertDatabaseCount('item_images', 6);
        $this->assertDatabaseCount('reports', 2);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseCount('item_matches', 2);
        $this->assertCount(6, ItemImage::query()->distinct()->pluck('perceptual_hash'));
        $disk->assertExists('items/keep.txt');
        foreach (Item::query()->with('images')->get() as $item) {
            $photo = $item->images->sole();
            $disk->assertExists([$photo->public_path, $photo->thumbnail_path]);
        }

        $lost = Item::query()->where('title', 'Earbuds dan kotak putih')->sole();
        $found = Item::query()->where('title', 'Earbuds putih di meja baca')->sole();
        $this->assertSame($found->id, $lost->outgoingMatches()->sole()->candidate_item_id);
        $this->assertSame($lost->id, $found->outgoingMatches()->sole()->candidate_item_id);
        $this->actingAs($lost->user)->get(route('home'))->assertOk()->assertSee('Ransel biru tua')->assertSee('Tumbler hijau sage');
    }

    public function test_seeding_preserves_existing_accounts(): void
    {
        config(['telufound.seed_demo_data' => true]);
        $user = User::factory()->create();
        $this->seed();
        $this->assertModelExists($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('items', 0);
    }

    public function test_credits_on_the_about_page_use_the_supplied_names_in_both_languages(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['id', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->get(route('about'))->assertOk()
                ->assertSeeText('Developed By Dzaki Humam Muhandi, Lakia Raffa Ali, Wikky Fawwaz Al Maki');
        }
    }
}
