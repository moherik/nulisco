<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.account.edit'))->assertRedirect(route('login'));
        $this->patch(route('settings.email.update'), [])->assertRedirect(route('login'));
        $this->delete(route('settings.account.destroy'), [])->assertRedirect(route('login'));
    }

    public function test_suspended_users_cannot_access_account_settings(): void
    {
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)
            ->get(route('settings.account.edit'))
            ->assertForbidden();
    }

    public function test_user_can_view_account_settings_page(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@contoh.test',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('settings.account.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Account')
                ->where('account.email', 'budi@contoh.test')
                ->where('account.email_verified', true)
                ->has('socialAccounts', 0)
            );
    }

    public function test_keeping_the_same_email_does_not_reset_verification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'budi@contoh.test',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->patch(route('settings.email.update'), [
                'email' => 'budi@contoh.test',
            ])
            ->assertRedirect(route('settings.account.edit'))
            ->assertSessionHas('success', 'Alamat email tidak berubah.');

        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_changing_email_resets_verification_and_resends_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'lama@contoh.test',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->patch(route('settings.email.update'), [
                'email' => 'BARU@Contoh.test',
            ])
            ->assertRedirect(route('settings.account.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('baru@contoh.test', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_email_must_be_valid_and_unique(): void
    {
        Notification::fake();

        User::factory()->create(['email' => 'dipakai@contoh.test']);
        $user = User::factory()->create(['email' => 'saya@contoh.test']);

        $this->actingAs($user)
            ->patch(route('settings.email.update'), ['email' => 'dipakai@contoh.test'])
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);

        $this->actingAs($user)
            ->patch(route('settings.email.update'), ['email' => 'bukan-email'])
            ->assertSessionHasErrors('email');

        $this->assertSame('saya@contoh.test', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'passwordlama1']);

        $this->actingAs($user)
            ->patch(route('settings.password.update'), [
                'current_password' => 'passwordlama1',
                'password' => 'rahasiabaru123',
                'password_confirmation' => 'rahasiabaru123',
            ])
            ->assertRedirect(route('settings.account.edit'))
            ->assertSessionHas('success', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('rahasiabaru123', $user->fresh()->password));
    }

    public function test_password_change_requires_correct_current_password_and_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'passwordlama1']);

        $this->actingAs($user)
            ->patch(route('settings.password.update'), [
                'current_password' => 'salah',
                'password' => 'rahasiabaru123',
                'password_confirmation' => 'rahasiabaru123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->patch(route('settings.password.update'), [
                'current_password' => 'passwordlama1',
                'password' => 'rahasiabaru123',
                'password_confirmation' => 'berbeda123',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->patch(route('settings.password.update'), [
                'current_password' => 'passwordlama1',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('passwordlama1', $user->fresh()->password));
    }

    public function test_user_can_deactivate_their_account(): void
    {
        $user = User::factory()->create(['password' => 'passwordlama1']);

        $this->actingAs($user)
            ->delete(route('settings.account.destroy'), [
                'current_password' => 'passwordlama1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Akun Anda telah dinonaktifkan.');

        $this->assertNotNull($user->fresh()->suspended_at);
        $this->assertGuest();
    }

    public function test_account_deactivation_requires_correct_password(): void
    {
        $user = User::factory()->create(['password' => 'passwordlama1']);

        $this->actingAs($user)
            ->delete(route('settings.account.destroy'), [
                'current_password' => 'salah',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertNull($user->fresh()->suspended_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => 'passwordlama1',
            'suspended_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'passwordlama1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(
            'Akun Anda tidak dapat digunakan. Hubungi administrator.',
            session('errors')->first('email'),
        );
    }
}
