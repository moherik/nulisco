<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\Username;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class SocialiteController extends Controller
{
    /**
     * Supported OAuth providers.
     */
    private const PROVIDERS = ['google', 'github'];

    /**
     * Redirect the user to the provider's OAuth page.
     */
    public function redirect(string $provider): SymfonyRedirectResponse|RedirectResponse
    {
        $this->ensureSupported($provider);

        if (empty(config("services.{$provider}.client_id"))) {
            return redirect()->route('login')->with('error', ucfirst($provider).' login belum dikonfigurasi.');
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle the callback from the OAuth provider.
     */
    public function callback(string $provider): RedirectResponse
    {
        $this->ensureSupported($provider);

        try {
            /** @var SocialiteUser $socialUser */
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->with('error', 'Gagal masuk dengan '.ucfirst($provider).'. Silakan coba lagi.');
        }

        $account = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $socialUser->getId())
            ->first();

        if ($account) {
            $user = $account->user;

            if ($user->isSuspended()) {
                return redirect()->route('login')->with('error', 'Akun Anda telah ditangguhkan. Hubungi administrator.');
            }

            $account->update($this->accountAttributes($socialUser));

            return $this->login($user);
        }

        $email = $socialUser->getEmail();

        if (! $email) {
            return redirect()->route('login')->with(
                'error',
                'Email dari akun '.ucfirst($provider).' tidak tersedia. Pastikan email pada akun tersebut bersifat publik/terverifikasi.'
            );
        }

        $user = User::where('email', Str::lower($email))->first();

        if ($user && $user->isSuspended()) {
            return redirect()->route('login')->with('error', 'Akun Anda telah ditangguhkan. Hubungi administrator.');
        }

        if (! $user) {
            $user = User::create([
                'name' => $socialUser->getName() ?: ($socialUser->getNickname() ?: Str::before($email, '@')),
                'username' => Username::generate($socialUser->getName(), $email),
                'email' => Str::lower($email),
                'password' => Str::random(40),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            event(new Registered($user));
        }

        $user->socialAccounts()->updateOrCreate(
            [
                'provider' => $provider,
                'provider_user_id' => $socialUser->getId(),
            ],
            $this->accountAttributes($socialUser)
        );

        return $this->login($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function accountAttributes(SocialiteUser $socialUser): array
    {
        $expiresIn = $socialUser->expiresIn ?? null;

        return [
            'provider_email' => $socialUser->getEmail(),
            'access_token' => $socialUser->token,
            'refresh_token' => $socialUser->refreshToken,
            'expires_at' => $expiresIn ? now()->addSeconds((int) $expiresIn) : null,
        ];
    }

    private function login(User $user): RedirectResponse
    {
        Auth::login($user, true);

        session()->regenerate();

        return redirect()->intended(route('feed', absolute: false));
    }

    private function ensureSupported(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
    }
}
