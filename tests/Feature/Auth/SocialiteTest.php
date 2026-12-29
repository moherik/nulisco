<?php

namespace Tests\Feature\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SocialiteTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    private function fakeProvider(string $provider = 'google', array $data = []): void
    {
        $socialiteUser = new SocialiteUser;
        $socialiteUser->id = $data['id'] ?? '1234567890';
        $socialiteUser->name = $data['name'] ?? 'Budi Penulis';
        $socialiteUser->nickname = $data['nickname'] ?? 'budip';
        $socialiteUser->email = $data['email'] ?? 'budi@example.com';
        $socialiteUser->avatar = $data['avatar'] ?? null;
        $socialiteUser->token = $data['token'] ?? 'access-token';
        $socialiteUser->refreshToken = $data['refresh_token'] ?? null;
        $socialiteUser->expiresIn = $data['expires_in'] ?? 3600;

        $driver = Mockery::mock(AbstractProvider::class);
        $driver->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_unsupported_provider_returns_404(): void
    {
        $response = $this->get('/auth/facebook/callback');

        $response->assertNotFound();
    }

    public function test_redirect_returns_error_when_provider_not_configured(): void
    {
        config()->set('services.google.client_id', null);

        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
    }

    public function test_callback_creates_user_and_social_account(): void
    {
        $this->fakeProvider('google', ['id' => 'google-1', 'email' => 'baru@example.com', 'name' => 'Penulis Baru']);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('feed'));
        $this->assertAuthenticated();

        $user = User::firstWhere('email', 'baru@example.com');

        $this->assertNotNull($user);
        $this->assertSame('penulis_baru', $user->username);
        $this->assertTrue($user->hasVerifiedEmail());

        $account = SocialAccount::firstWhere('provider_user_id', 'google-1');
        $this->assertNotNull($account);
        $this->assertSame('google', $account->provider);
        $this->assertSame($user->id, $account->user_id);
        $this->assertSame('access-token', $account->access_token);
        $this->assertSame($user->id, auth()->id());
    }

    public function test_callback_links_existing_user_by_email(): void
    {
        $existing = User::factory()->create(['email' => 'lama@example.com', 'username' => 'lama']);

        $this->fakeProvider('github', ['id' => 'gh-99', 'email' => 'lama@example.com', 'name' => 'Lama']);

        $response = $this->get('/auth/github/callback');

        $response->assertRedirect(route('feed'));
        $this->assertAuthenticatedAs($existing);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $existing->id,
            'provider' => 'github',
            'provider_user_id' => 'gh-99',
        ]);
    }

    public function test_callback_logs_in_user_with_existing_social_account(): void
    {
        $user = User::factory()->create();
        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-existing',
            'access_token' => 'old-token',
        ]);

        $this->fakeProvider('google', ['id' => 'google-existing', 'email' => 'different@example.com', 'token' => 'new-token']);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('feed'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('new-token', SocialAccount::first()->access_token);
    }

    public function test_suspended_user_can_not_login_via_socialite(): void
    {
        $user = User::factory()->suspended()->create(['email' => 'suspend@example.com']);
        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-suspended',
        ]);

        $this->fakeProvider('google', ['id' => 'google-suspended', 'email' => 'suspend@example.com']);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_callback_fails_gracefully_when_provider_has_no_email(): void
    {
        $socialiteUser = new SocialiteUser;
        $socialiteUser->id = 'no-email';
        $socialiteUser->name = 'Tanpa Email';
        $socialiteUser->email = null;
        $socialiteUser->token = 'token';

        $driver = Mockery::mock(AbstractProvider::class);
        $driver->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('github')->andReturn($driver);

        $response = $this->get('/auth/github/callback');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
