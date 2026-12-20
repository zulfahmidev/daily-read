<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        return [
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
            ...$overrides,
        ];
    }

    public function test_register_page_renders_for_guests(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_new_user_can_register_and_is_logged_in(): void
    {
        $this->post('/register', $this->form())->assertRedirect('/');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Rina', $user->name);
        $this->assertTrue(Hash::check('a-good-password', $user->password));
    }

    public function test_duplicate_email_is_rejected_case_insensitively(): void
    {
        User::factory()->create(['email' => 'rina@example.com']);

        $this->post('/register', $this->form(['email' => 'RINA@example.com']))->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    public function test_password_must_be_confirmed_and_long_enough(): void
    {
        $this->post('/register', $this->form(['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/register', $this->form(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_registration_is_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/register', $this->form(['email' => "u{$i}@example.com"]));
            auth()->logout();
        }

        $this->post('/register', $this->form(['email' => 'u6@example.com']))->assertStatus(429);
    }

    public function test_login_email_is_case_insensitive(): void
    {
        $this->post('/register', $this->form());
        auth()->logout();

        $this->post('/login', ['email' => ' Rina@Example.com', 'password' => 'a-good-password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }
}
