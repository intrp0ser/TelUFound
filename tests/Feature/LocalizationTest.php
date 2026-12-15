<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_switch_to_english(): void
    {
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

    public function test_visitors_can_switch_back_to_indonesian(): void
    {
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
        $this->withUnencryptedCookies(['theme' => 'dark'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="id" class="dark">', false);

        $this->withUnencryptedCookies(['theme' => 'light'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="id" class="">', false);
    }
}
