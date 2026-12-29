<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->withoutVite()->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Rizal Pratama',
            'username' => 'Rizal_P',
            'email' => 'Rizal@Example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('feed'));
        $this->assertAuthenticated();

        $user = User::firstWhere('email', 'rizal@example.com');

        $this->assertNotNull($user);
        $this->assertSame('rizal_p', $user->username);
        $this->assertSame(0, $user->followers_count);
        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->isSuspended());
    }

    public function test_reserved_username_is_rejected(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Admin Palsu',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_username_format_is_rejected(): void
    {
        foreach (['ab', 'nama dengan spasi', 'simbol@aneh', str_repeat('a', 21)] as $username) {
            $response = $this->from('/register')->post('/register', [
                'name' => 'Test User',
                'username' => $username,
                'email' => 'test@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

            $response->assertSessionHasErrors('username');
        }

        $this->assertGuest();
    }

    public function test_duplicate_username_is_rejected(): void
    {
        User::factory()->create(['username' => 'dipilih']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Orang Lain',
            'username' => 'Dipilih',
            'email' => 'lain@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'sama@example.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Orang Lain',
            'username' => 'oranglain',
            'email' => 'sama@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_must_meet_strength_requirements(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
