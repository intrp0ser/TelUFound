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
        ])->assertRedirect();

        $user->refresh();

        $this->assertSame('raka.pratama', $user->instagram_username);
        $this->assertSame('rakapratama', $user->line_id);
    }

    public function test_the_second_social_handle_is_optional(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.contact.update'), [
            'instagram_username' => 'hanya.instagram',
            'line_id' => '',
        ])->assertRedirect();

        $user->refresh();

        $this->assertSame('hanya.instagram', $user->instagram_username);
        $this->assertNull($user->line_id);
    }

    public function test_at_least_one_social_handle_is_required(): void
    {
        $user = User::factory()->create([
            'instagram_username' => 'instagram.lama',
            'line_id' => 'line_lama',
        ]);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->put(route('profile.contact.update'), [
                'instagram_username' => '',
                'line_id' => '',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors([
                'instagram_username' => __('Isi minimal salah satu media sosial: Instagram atau Line.'),
                'line_id' => __('Isi minimal salah satu media sosial: Instagram atau Line.'),
            ]);

        $user->refresh();

        $this->assertSame('instagram.lama', $user->instagram_username);
        $this->assertSame('line_lama', $user->line_id);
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
