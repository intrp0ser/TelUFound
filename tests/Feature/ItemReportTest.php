<?php

namespace Tests\Feature;

use App\Enums\Category;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    public function test_a_found_report_no_longer_requires_a_verification_question(): void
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

        $this->get(route('items.show', $item))->assertNotFound();

        $this->actingAs($item->user)->get(route('items.show', $item))->assertOk();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('items.show', $item))->assertOk();
    }

    public function test_the_list_page_filters_by_type_and_keyword(): void
    {
        $lost = Item::factory()->lost()->create(['title' => 'Dompet hitam tertinggal di lobi']);
        $found = Item::factory()->found()->create(['title' => 'Payung biru ditemukan di kantin']);

        $this->get(route('items.index', ['type' => 'hilang']))
            ->assertOk()
            ->assertSee($lost->title)
            ->assertDontSee($found->title);

        $this->get(route('items.index', ['q' => 'payung']))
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

        $this->get(route('items.index', ['page' => 1000000]))->assertOk();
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
