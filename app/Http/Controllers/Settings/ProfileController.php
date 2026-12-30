<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Models\User;
use App\Services\Profile\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the profile settings form.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Settings/Profile', [
            'profile' => [
                'name' => $user->name,
                'username' => $user->username,
                'bio' => $user->bio,
                'website' => $user->website,
                'avatar_url' => $user->avatar_url,
            ],
            'limits' => [
                'bio_max_chars' => (int) config('nulisco.profile.bio_max_chars', 300),
                'website_max_chars' => (int) config('nulisco.profile.website_max_chars', 255),
                'avatar_max_kb' => (int) config('nulisco.profile.avatar_max_kb', 2048),
            ],
        ]);
    }

    /**
     * Update the authenticated user's profile.
     */
    public function update(UpdateProfileRequest $request, AvatarService $avatars): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->fill([
            'name' => (string) $request->string('name'),
            'username' => (string) $request->string('username'),
            'bio' => $request->filled('bio') ? (string) $request->string('bio') : null,
            'website' => $request->filled('website') ? (string) $request->string('website') : null,
        ])->save();

        $avatars->replace($user, $request->file('avatar'), $request->boolean('remove_avatar'));

        return redirect()
            ->route('settings.profile.edit')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}
