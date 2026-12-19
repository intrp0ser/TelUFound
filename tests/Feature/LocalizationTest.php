<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_users_can_switch_to_english(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('locale.update', 'en'))->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Lost items find')
            ->assertSee('Find items')
            ->assertSee('Latest reports');

        $this->get(route('items.index'))
            ->assertOk()
            ->assertSee('Filter reports')
            ->assertSee('All categories');
    }

    public function test_signed_in_users_can_switch_back_to_indonesian(): void
    {
        $this->actingAs(User::factory()->create());

        $this->withSession(['locale' => 'en'])->get('/')->assertSee('Lost items find');

        $this->post(route('locale.update', 'id'))->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Barang hilang punya')
            ->assertSee('Cari barang');
    }

    public function test_unsupported_locales_are_rejected(): void
    {
        $this->post('/bahasa/fr')->assertNotFound();
    }

    public function test_the_saved_theme_is_rendered_on_the_html_element(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withUnencryptedCookies(['theme' => 'dark'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="id" class="dark">', false);

        $this->actingAs($user)
            ->withUnencryptedCookies(['theme' => 'light'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="id" class="">', false);
    }

    public function test_the_email_verification_notice_is_translated_to_english(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Check your campus email')
            ->assertSee('Resend verification link');
    }
}
