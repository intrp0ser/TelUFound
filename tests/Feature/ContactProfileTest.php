<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_update_the_public_social_handles(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.contact.update'), [
            'instagram_username' => '@raka.pratama',
            'line_id' => '@rakapratama',
            'phone' => '081234567890',
        ])->assertRedirect();

        $user->refresh();

        $this->assertSame('raka.pratama', $user->instagram_username);
        $this->assertSame('rakapratama', $user->line_id);
        $this->assertSame('081234567890', $user->phone);
    }

    public function test_invalid_social_handles_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->put(route('profile.contact.update'), [
                'instagram_username' => 'nama dengan spasi',
                'line_id' => 'line id dengan spasi',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['instagram_username', 'line_id']);

        $this->assertNull($user->fresh()->instagram_username);
        $this->assertNull($user->fresh()->line_id);
    }
}
