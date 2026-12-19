<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_terms_can_match_different_fields_in_any_order(): void
    {
        $matching = Item::factory()->create([
            'title' => 'Dompet kulit', 'primary_color' => 'Biru', 'location' => 'Gedung Bangkit', 'location_detail' => 'Lobi',
        ]);
        Item::factory()->create(['title' => 'Dompet merah', 'primary_color' => 'Merah', 'location' => 'Gedung Bangkit']);
        Item::factory()->create(['title' => 'Dompet biru di lobi Bangkit', 'is_hidden' => true]);

        $this->actingAs(User::factory()->create())
            ->get(route('items.index', ['q' => 'BIRU  dompet lobi bangkit']))
            ->assertOk()->assertViewHas('items', fn ($items) => $items->modelKeys() === [$matching->id]);
    }

    public function test_percent_underscore_and_zero_are_literal_search_terms(): void
    {
        $matching = Item::factory()->create(['title' => 'Label 0%_khusus']);
        Item::factory()->create(['title' => 'Label biasa', 'description' => 'Milik mahasiswa', 'location_detail' => null]);
        $this->actingAs(User::factory()->create());

        foreach (['%', '_', '0'] as $term) {
            $this->get(route('items.index', ['q' => $term]))
                ->assertOk()->assertViewHas('items', fn ($items) => $items->modelKeys() === [$matching->id]);
        }
    }

    public function test_date_bounds_include_the_whole_day_and_ties_have_a_stable_order(): void
    {
        Item::factory()->create(['occurred_at' => '2026-03-01 23:59:59']);
        $first = Item::factory()->create(['occurred_at' => '2026-03-02 00:00:00']);
        $last = Item::factory()->count(2)->create(['occurred_at' => '2026-03-02 23:59:59']);
        Item::factory()->create(['occurred_at' => '2026-03-03 00:00:00']);

        $this->actingAs(User::factory()->create())
            ->get(route('items.index', ['from' => '2026-03-02', 'until' => '2026-03-02']))
            ->assertOk()->assertViewHas('items', fn ($items) => $items->modelKeys() === [$last[1]->id, $last[0]->id, $first->id]);
    }

    public function test_invalid_filters_return_to_the_board_with_feedback(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('items.index', [
                'type' => 'other', 'category' => 'other', 'location' => 'other', 'status' => 'other',
                'from' => '2026-03-02', 'until' => '2026-03-01',
            ]))
            ->assertRedirect(route('items.index'))
            ->assertSessionHasErrors(['type', 'category', 'location', 'status', 'until' => 'Tanggal akhir tidak boleh mendahului tanggal awal.']);
    }
}
