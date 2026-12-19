<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRequiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_all_content_pages(): void
    {
        $item = Item::factory()->create();

        foreach (['/', '/tentang', route('items.index'), route('items.show', $item)] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->get(route('login'))->assertOk();
    }

    public function test_verified_users_can_view_all_content_pages(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/tentang')->assertOk();
        $this->actingAs($user)->get(route('items.index'))->assertOk();
        $this->actingAs($user)->get(route('items.show', $item))->assertOk();
    }

    public function test_unverified_users_are_sent_to_the_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();
        $item = Item::factory()->create();

        foreach (['/', route('items.index'), route('items.show', $item)] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('verification.notice'));
        }
    }

    public function test_logged_out_users_are_returned_to_login_with_a_status_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
    }
}
