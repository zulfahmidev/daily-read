<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OwnerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_and_password_reset_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/settings/profile')->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_owner_sync_creates_exactly_one_owner_and_is_idempotent(): void
    {
        config(['app.owner.email' => 'me@example.com', 'app.owner.password' => 'secret-pass-1']);

        $this->artisan('owner:sync')->assertSuccessful();
        $this->artisan('owner:sync')->assertSuccessful();

        $this->assertSame(1, User::count());
        $user = User::first();
        $this->assertSame('me@example.com', $user->email);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
    }

    public function test_owner_sync_updates_password_when_env_changes(): void
    {
        config(['app.owner.email' => 'me@example.com', 'app.owner.password' => 'old-pass']);
        $this->artisan('owner:sync');
        config(['app.owner.password' => 'new-pass']);
        $this->artisan('owner:sync');

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('new-pass', User::first()->password));
    }

    public function test_owner_sync_replaces_previous_owner_when_email_changes(): void
    {
        config(['app.owner.email' => 'old@example.com', 'app.owner.password' => 'pw']);
        $this->artisan('owner:sync');
        config(['app.owner.email' => 'new@example.com']);
        $this->artisan('owner:sync');

        $this->assertSame(['new@example.com'], User::pluck('email')->all());
    }

    public function test_owner_sync_does_nothing_without_credentials(): void
    {
        config(['app.owner.email' => null, 'app.owner.password' => null]);

        $this->artisan('owner:sync')->assertSuccessful();

        $this->assertSame(0, User::count());
    }

    public function test_owner_can_log_in(): void
    {
        $user = User::factory()->create(['password' => Hash::make('pw-123456')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'pw-123456', 'remember' => true])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }
}
