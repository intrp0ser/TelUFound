<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_social_handles_are_public_and_claim_form_is_gone(): void
    {
        $owner = User::factory()->create([
            'instagram_username' => 'penemu.barang',
            'line_id' => 'penemubarang',
        ]);
        $item = Item::factory()->found()->for($owner)->create();

        $response = $this->get(route('items.show', $item));

        $response->assertOk()
            ->assertSee('penemu.barang')
            ->assertSee('penemubarang')
            ->assertDontSee('Ajukan klaim')
            ->assertDontSee('Kirim klaim');
    }

    public function test_report_without_social_handles_shows_a_fallback(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create();

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('belum mengisi kontak sosial');
    }

    public function test_the_claim_submission_route_has_been_removed(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();
        $seeker = User::factory()->create();

        $this->actingAs($seeker)
            ->post('/barang/'.$item->id.'/klaim', ['evidence' => 'Bukti kepemilikan yang sudah tidak dipakai lagi.'])
            ->assertNotFound();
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
