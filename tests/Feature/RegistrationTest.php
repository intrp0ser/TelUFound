<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Validator::fakeDnsLookups();
    }

    public function test_registration_checks_existing_addresses_after_normalization(): void
    {
        User::factory()->create(['email' => 'existing@student.telkomuniversity.ac.id']);
        $this->post(route('register.store'), [
            'name' => 'Mahasiswa Telkom',
            'email' => 'EXISTING@STUDENT.TELKOMUNIVERSITY.AC.ID',
            'instagram_username' => 'existing',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_campus_email_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Mahasiswa Telkom',
            'email' => 'mahasiswa@student.telkomuniversity.ac.id',
            'instagram_username' => '@mahasiswa.telkom',
            'line_id' => '@mahasiswatelkom',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'mahasiswa@student.telkomuniversity.ac.id',
            'role' => 'user',
            'instagram_username' => 'mahasiswa.telkom',
            'line_id' => 'mahasiswatelkom',
            'email_verified_at' => null,
        ]);
    }

    public function test_registration_requires_at_least_one_social_handle(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Mahasiswa Telkom',
            'email' => 'tanpa.sosmed@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'instagram_username' => __('Isi minimal salah satu media sosial: Instagram atau Line.'),
            'line_id' => __('Isi minimal salah satu media sosial: Instagram atau Line.'),
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_non_campus_email_is_rejected(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Pengguna Umum',
            'email' => 'pengguna@gmail.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_inactive_account_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'email' => 'nonaktif@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'nonaktif@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_active_account_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'aktif@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'Aktif@STUDENT.telkomuniversity.ac.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_unverified_account_is_sent_to_verification(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'belum.verifikasi@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.store'), [
            'email' => 'belum.verifikasi@student.telkomuniversity.ac.id',
            'password' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_unverified_account_can_verify_with_a_signed_link(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_an_unverified_account_can_open_the_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee($user->email);
    }

    public function test_an_array_email_is_rejected_without_a_server_error(): void
    {
        $this->post(route('login.store'), [
            'email' => ['bukan', 'string'],
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }

    public function test_a_deactivated_account_is_logged_out_on_the_next_request(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_the_login_page_does_not_print_demo_credentials(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Akun demo lokal');
    }

    public function test_demo_seeding_is_disabled_by_default(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
    }
}
