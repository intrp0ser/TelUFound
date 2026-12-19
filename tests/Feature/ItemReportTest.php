<?php

namespace Tests\Feature;

use App\Enums\Category;
use App\Jobs\ProcessItemImages;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_can_publish_a_lost_report_with_a_photo(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('items.store'), $this->reportPayload());

        $item = Item::query()->firstOrFail();

        $response->assertRedirect(route('items.show', $item));
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'user_id' => $user->id,
            'type' => 'hilang',
            'status' => 'aktif',
        ]);

        $this->assertCount(1, $item->images);
        Storage::disk('public')->assertExists($item->images->first()->public_path);
        Storage::disk('public')->assertExists($item->images->first()->thumbnail_path);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->actingAs($user)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee($item->title);
    }

    public function test_a_found_report_can_be_created_with_a_storage_location(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        $payload = $this->reportPayload();
        $payload['type'] = 'temuan';
        $payload['title'] = 'Dompet hitam ditemukan di lobi perpustakaan';
        $payload['description'] = 'Dompet hitam ditemukan di sofa lobi perpustakaan dan dititipkan ke resepsionis.';
        $payload['storage_location'] = 'Resepsionis perpustakaan lantai 1.';

        $response = $this->actingAs($user)->post(route('items.store'), $payload);

        $item = Item::query()->firstOrFail();
        $response->assertRedirect(route('items.show', $item));
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'type' => 'temuan',
            'storage_location' => 'Resepsionis perpustakaan lantai 1.',
        ]);
    }

    public function test_a_guest_cannot_create_a_report(): void
    {
        $this->get(route('items.create'))->assertRedirect(route('login'));

        $this->post(route('items.store'), $this->reportPayload())->assertRedirect(route('login'));
    }

    public function test_only_the_owner_can_edit_a_report(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create();

        $this->actingAs($other)->get(route('items.edit', $item))->assertForbidden();

        $this->actingAs($owner)->get(route('items.edit', $item))->assertOk();
    }

    public function test_hidden_reports_are_only_visible_to_the_owner_and_admins(): void
    {
        $item = Item::factory()->create(['is_hidden' => true]);
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)->get(route('items.show', $item))->assertNotFound();

        $this->actingAs($item->user)->get(route('items.show', $item))->assertOk();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('items.show', $item))->assertOk();
    }

    public function test_the_list_page_filters_by_type_and_keyword(): void
    {
        $viewer = User::factory()->create();
        $lost = Item::factory()->lost()->create(['title' => 'Dompet hitam tertinggal di lobi']);
        $found = Item::factory()->found()->create(['title' => 'Payung biru ditemukan di kantin']);

        $this->actingAs($viewer)->get(route('items.index', ['type' => 'hilang']))
            ->assertOk()
            ->assertSee($lost->title)
            ->assertDontSee($found->title);

        $this->actingAs($viewer)->get(route('items.index', ['q' => 'payung']))
            ->assertOk()
            ->assertSee($found->title)
            ->assertDontSee($lost->title);
    }

    public function test_identity_card_photos_require_redaction_on_the_matching_image_index(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        $payload = $this->reportPayload();
        $payload['category'] = Category::IdentityCard->value;
        $payload['redactions'] = [
            1 => [['x' => 10, 'y' => 10, 'width' => 50, 'height' => 50]],
        ];

        $this->actingAs($user)
            ->from(route('items.create'))
            ->post(route('items.store'), $payload)
            ->assertRedirect(route('items.create'))
            ->assertSessionHasErrors('redactions');

        $this->assertDatabaseCount('items', 0);
    }

    public function test_identity_card_photos_accept_redaction_for_each_uploaded_image(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        $payload = $this->reportPayload();
        $payload['category'] = Category::IdentityCard->value;
        $payload['redactions'] = [
            0 => [['x' => 100, 'y' => 100, 'width' => 300, 'height' => 300]],
        ];

        $response = $this->actingAs($user)->post(route('items.store'), $payload);

        $item = Item::query()->firstOrFail();

        $response->assertRedirect(route('items.show', $item));
        $this->assertCount(1, $item->images->first()->redactions);
    }

    public function test_identity_card_redactions_are_capped_per_photo(): void
    {
        $user = User::factory()->create();
        $payload = $this->reportPayload();
        $payload['category'] = Category::IdentityCard->value;
        $payload['redactions'] = [
            0 => array_fill(0, 21, ['x' => 1, 'y' => 1, 'width' => 10, 'height' => 10]),
        ];

        $this->actingAs($user)
            ->from(route('items.create'))
            ->post(route('items.store'), $payload)
            ->assertRedirect(route('items.create'))
            ->assertSessionHasErrors('redactions.0');
    }

    public function test_changing_category_to_identity_card_requires_existing_photos_to_be_redacted(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create(['category' => Category::Electronics]);
        ItemImage::factory()->for($item)->create(['redactions' => []]);

        $this->actingAs($owner)
            ->from(route('items.edit', $item))
            ->put(route('items.update', $item), $this->updatePayload($item, [
                'category' => Category::IdentityCard->value,
            ]))
            ->assertRedirect(route('items.edit', $item))
            ->assertSessionHasErrors('category');

        $this->assertSame(Category::Electronics, $item->fresh()->category);
    }

    public function test_identity_card_reports_can_be_edited_without_new_photos(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create(['category' => Category::IdentityCard]);
        ItemImage::factory()->for($item)->create([
            'redactions' => [['x' => 1, 'y' => 1, 'width' => 10, 'height' => 10]],
        ]);

        $this->actingAs($owner)
            ->put(route('items.update', $item), $this->updatePayload($item, [
                'title' => 'Judul laporan yang diperbarui',
            ]))
            ->assertRedirect(route('items.show', $item));

        $this->assertSame('Judul laporan yang diperbarui', $item->fresh()->title);
    }

    public function test_identity_card_edits_require_redaction_for_new_photos(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create(['category' => Category::IdentityCard]);
        ItemImage::factory()->for($item)->create([
            'redactions' => [['x' => 1, 'y' => 1, 'width' => 10, 'height' => 10]],
        ]);

        $this->actingAs($owner)
            ->from(route('items.edit', $item))
            ->put(route('items.update', $item), $this->updatePayload($item, [
                'images' => [UploadedFile::fake()->image('ktm-baru.jpg', 800, 600)],
            ]))
            ->assertRedirect(route('items.edit', $item))
            ->assertSessionHasErrors('redactions');
    }

    public function test_identity_card_redactions_must_cover_the_image(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        $payload = $this->reportPayload();
        $payload['category'] = Category::IdentityCard->value;
        $payload['redactions'] = [
            0 => [['x' => 10, 'y' => 10, 'width' => 2, 'height' => 2]],
        ];

        $this->actingAs($user)
            ->from(route('items.create'))
            ->post(route('items.store'), $payload)
            ->assertRedirect(route('items.create'))
            ->assertSessionHasErrors('redactions.0');

        $this->assertDatabaseCount('items', 0);
    }

    public function test_a_user_can_report_another_users_item_once(): void
    {
        $reporter = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'Spam', 'details' => 'Laporan pertama.'])
            ->assertRedirect();

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'Spam lagi', 'details' => 'Laporan kedua.'])
            ->assertRedirect();

        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'item_id' => $item->id,
            'reason' => 'Spam lagi',
        ]);
    }

    public function test_a_hidden_item_cannot_be_reported_by_another_user(): void
    {
        $reporter = User::factory()->create();
        $item = Item::factory()->create(['is_hidden' => true]);

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'Spam'])
            ->assertNotFound();
    }

    public function test_an_out_of_range_page_does_not_exhaust_the_pagination_window(): void
    {
        Item::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('items.index', ['page' => 1000000]))
            ->assertOk();
    }

    public function test_a_found_report_keeps_a_required_storage_location_on_edit(): void
    {
        $item = Item::factory()->found()->create();
        $original = $item->storage_location;
        $this->actingAs($item->user)
            ->put(route('items.update', $item), $this->updatePayload($item, ['storage_location' => '']))
            ->assertSessionHasErrors('storage_location');

        $this->assertSame($original, $item->refresh()->storage_location);
    }

    public function test_bad_second_upload_leaves_no_partial_report_or_files(): void
    {
        Storage::fake('public');
        $payload = $this->reportPayload();
        $payload['images'][] = UploadedFile::fake()->createWithContent('broken.png', 'Berkas rusak');
        $this->actingAs(User::factory()->create())->post(route('items.store'), $payload)
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('items', 0);
        $this->assertDatabaseCount('item_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_edit_above_the_photo_limit_keeps_existing_files_and_data(): void
    {
        Storage::fake('public');
        $item = Item::factory()->lost()->create(['category' => Category::Electronics]);
        $previousTitle = $item->title;
        $images = ItemImage::factory()->count(2)->for($item)->create();
        $path = $images[0]->public_path;
        Storage::disk('public')->put($path, 'original');
        $this->actingAs($item->user)->put(route('items.update', $item), $this->updatePayload($item, [
            'title' => 'Judul berbeda',
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ]))->assertSessionHasErrors('images');

        $this->assertSame($previousTitle, $item->refresh()->title);
        $this->assertCount(2, $item->images);
        $this->assertSame([$path], Storage::disk('public')->allFiles());
    }

    public function test_multiple_photos_are_analyzed_in_one_batch(): void
    {
        Storage::fake('public');
        Queue::fake([ProcessItemImages::class]);
        $payload = $this->reportPayload();
        $payload['images'][] = UploadedFile::fake()->image('kedua.jpg', 120, 120);
        $payload['storage_location'] = 'Tidak berlaku pada laporan hilang';
        $this->actingAs(User::factory()->create())->post(route('items.store'), $payload)->assertRedirect();
        $this->assertDatabaseCount('item_images', 2);
        $this->assertNull(Item::query()->sole()->storage_location);
        Queue::assertPushed(ProcessItemImages::class, 1);
        Queue::assertPushed(ProcessItemImages::class, fn ($job) => $job->itemImageId === ItemImage::query()->orderBy('id')->pluck('id')->all());
    }

    public function test_overlapping_redactions_count_only_once_for_identity_cards(): void
    {
        Storage::fake('public');
        $payload = $this->reportPayload();
        $payload['category'] = Category::IdentityCard->value;
        $payload['redactions'] = [[
            ['x' => 10, 'y' => 20, 'width' => 80, 'height' => 80],
            ['x' => 20, 'y' => 30, 'width' => 80, 'height' => 80],
        ]];
        $this->actingAs(User::factory()->create())->post(route('items.store'), $payload)
            ->assertSessionHasErrors('redactions.0');
        $this->assertDatabaseCount('items', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_disjoint_redactions_meet_the_exact_minimum_together(): void
    {
        Storage::fake('public');
        $payload = $this->reportPayload();
        $payload['category'] = Category::IdentityCard->value;
        $payload['redactions'] = [[
            ['x' => 0, 'y' => 0, 'width' => 80, 'height' => 60],
            ['x' => 0, 'y' => 100, 'width' => 80, 'height' => 60],
        ]];
        $this->actingAs(User::factory()->create())->post(route('items.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('item_images', 1);
    }

    /** @return array<string, mixed> */
    private function updatePayload(Item $item, array $overrides = []): array
    {
        return array_merge([
            'category' => $item->category->value,
            'title' => $item->title,
            'description' => $item->description,
            'primary_color' => $item->primary_color,
            'location' => $item->location,
            'location_detail' => $item->location_detail,
            'occurred_at' => $item->occurred_at->format('Y-m-d H:i:s'),
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function reportPayload(): array
    {
        return [
            'type' => 'hilang',
            'category' => 'elektronik',
            'title' => 'Laptop hitam hilang di perpustakaan',
            'description' => 'Laptop dengan stiker biru dan casing hitam tertinggal di meja baca lantai dua.',
            'primary_color' => 'Hitam',
            'location' => 'Telkom University Landmark Tower (TULT)',
            'location_detail' => 'Meja baca lantai 2',
            'occurred_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'images' => [UploadedFile::fake()->image('laptop.jpg', 800, 600)],
        ];
    }
}
