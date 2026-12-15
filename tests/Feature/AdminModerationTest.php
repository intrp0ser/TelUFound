<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_regular_user_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_an_admin_can_hide_a_report_and_deactivate_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.items.update', $item), ['is_hidden' => 1])
            ->assertRedirect();

        $this->assertTrue($item->fresh()->is_hidden);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), ['is_active' => 0])
            ->assertRedirect();

        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_an_admin_can_resolve_a_moderation_report(): void
    {
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->create(['status' => 'terbuka']);

        $this->actingAs($admin)
            ->put(route('admin.reports.update', $report), [
                'status' => 'selesai',
                'note' => 'Laporan telah ditinjau dan ditindaklanjuti.',
            ])
            ->assertRedirect();

        $report->refresh();

        $this->assertSame('selesai', $report->status);
        $this->assertSame($admin->id, $report->handled_by);
    }

    public function test_an_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), ['is_active' => 0])
            ->assertStatus(422);

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_a_deactivated_admin_cannot_view_a_hidden_item(): void
    {
        $admin = User::factory()->admin()->inactive()->create();
        $item = Item::factory()->create(['is_hidden' => true]);

        $this->actingAs($admin)
            ->get(route('items.show', $item))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
