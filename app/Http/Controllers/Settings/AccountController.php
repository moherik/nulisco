<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DeactivateAccountRequest;
use App\Http\Requests\Settings\UpdateEmailRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Display the account settings form.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Settings/Account', [
            'account' => [
                'email' => $user->email,
                'email_verified' => $user->hasVerifiedEmail(),
            ],
            'socialAccounts' => $user->socialAccounts()
                ->get(['id', 'provider', 'provider_email'])
                ->map(fn (SocialAccount $account): array => [
                    'id' => $account->id,
                    'provider' => $account->provider,
                    'provider_email' => $account->provider_email,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Update the authenticated user's email address.
     */
    public function updateEmail(UpdateEmailRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $email = (string) $request->string('email');

        if ($user->email === $email) {
            return redirect()
                ->route('settings.account.edit')
                ->with('success', 'Alamat email tidak berubah.');
        }

        $user->forceFill([
            'email' => $email,
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('settings.account.edit')
            ->with('success', 'Email berhasil diperbarui. Silakan verifikasi alamat email baru Anda.');
    }

    /**
     * Update the authenticated user's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => (string) $request->string('password'),
        ])->save();

        return redirect()
            ->route('settings.account.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Deactivate (soft delete) the authenticated user's account.
     */
    public function destroy(DeactivateAccountRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill(['suspended_at' => now()])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Akun Anda telah dinonaktifkan.');
    }
}
