<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_social_handles_are_visible_to_signed_in_users(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create([
            'instagram_username' => 'penemu.barang',
            'line_id' => 'penemubarang',
        ]);
        $item = Item::factory()->found()->for($owner)->create();

        $response = $this->actingAs($viewer)->get(route('items.show', $item));

        $response->assertOk()
            ->assertSee('penemu.barang')
            ->assertSee('penemubarang');
    }

    public function test_report_without_social_handles_shows_a_fallback(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create();

        $this->actingAs($viewer)->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('belum mengisi kontak sosial');
    }

    public function test_dashboard_shows_reports_and_public_contact_settings(): void
    {
        $user = User::factory()->create([
            'instagram_username' => 'pengguna.forum',
            'line_id' => 'penggunaforum',
        ]);
        Item::factory()->lost()->for($user)->create(['title' => 'Dompet forum di lobi']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kontak sosial')
            ->assertSee('pengguna.forum')
            ->assertSee('penggunaforum')
            ->assertSee('Dompet forum di lobi');
    }
}
