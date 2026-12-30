<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('settings.profile.update'), [])->assertRedirect(route('login'));
    }

    public function test_suspended_users_cannot_access_profile_settings(): void
    {
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)
            ->get(route('settings.profile.edit'))
            ->assertForbidden();
    }

    public function test_user_can_view_profile_settings_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'username' => 'budi',
            'bio' => 'Suka menulis.',
            'website' => 'https://budi.test',
        ]);

        $this->actingAs($user)
            ->get(route('settings.profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Profile')
                ->where('profile.name', 'Budi Santoso')
                ->where('profile.username', 'budi')
                ->where('profile.bio', 'Suka menulis.')
                ->where('profile.website', 'https://budi.test')
                ->has('profile.avatar_url')
                ->where('limits.bio_max_chars', (int) config('nulisco.profile.bio_max_chars', 300))
                ->where('limits.website_max_chars', (int) config('nulisco.profile.website_max_chars', 255))
                ->where('limits.avatar_max_kb', (int) config('nulisco.profile.avatar_max_kb', 2048))
            );
    }

    public function test_user_can_update_their_profile(): void
    {
        $user = User::factory()->create(['username' => 'lama']);

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => '  Nama Baru  ',
                'username' => 'Nama_Baru',
                'bio' => '  Bio yang diperbarui.  ',
                'website' => 'https://contoh.test/profil',
            ])
            ->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('nama_baru', $user->username);
        $this->assertSame('Bio yang diperbarui.', $user->bio);
        $this->assertSame('https://contoh.test/profil', $user->website);
    }

    public function test_user_can_keep_their_own_username(): void
    {
        $user = User::factory()->create(['username' => 'budi']);

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => 'Budi',
                'username' => 'budi',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('budi', $user->fresh()->username);
    }

    public function test_profile_update_validates_required_and_formatted_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => '',
                'username' => 'Username Tidak Valid!',
                'website' => 'bukan-url',
            ])
            ->assertSessionHasErrors(['name', 'username', 'website']);
    }

    public function test_username_must_be_unique_and_not_reserved(): void
    {
        User::factory()->create(['username' => 'terpakai']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => 'Pengguna',
                'username' => 'terpakai',
            ])
            ->assertSessionHasErrors(['username' => 'Username sudah digunakan.']);

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => 'Pengguna',
                'username' => 'admin',
            ])
            ->assertSessionHasErrors('username');
    }

    public function test_bio_must_not_exceed_configured_limit(): void
    {
        $user = User::factory()->create();
        $max = (int) config('nulisco.profile.bio_max_chars', 300);

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => 'Pengguna',
                'username' => $user->username,
                'bio' => str_repeat('a', $max + 1),
            ])
            ->assertSessionHasErrors('bio');
    }

    public function test_user_can_upload_and_replace_avatar(): void
    {
        $disk = (string) config('nulisco.posts.media_disk', 'public');
        Storage::fake($disk);

        $user = User::factory()->create();

        Storage::disk($disk)->put('avatars/lama.webp', 'lama');
        $user->forceFill(['avatar_path' => 'avatars/lama.webp'])->save();

        $file = UploadedFile::fake()->image('avatar.png', 300, 300);

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $file,
            ])
            ->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path;

        $this->assertNotNull($path);
        $this->assertStringStartsWith('avatars/', $path);
        $this->assertNotSame('avatars/lama.webp', $path);
        Storage::disk($disk)->assertExists($path);
        Storage::disk($disk)->assertMissing('avatars/lama.webp');
    }

    public function test_user_can_remove_avatar(): void
    {
        $disk = (string) config('nulisco.posts.media_disk', 'public');
        Storage::fake($disk);

        $user = User::factory()->create();
        Storage::disk($disk)->put('avatars/saya.webp', 'saya');
        $user->forceFill(['avatar_path' => 'avatars/saya.webp'])->save();

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'remove_avatar' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk($disk)->assertMissing('avatars/saya.webp');
    }

    public function test_avatar_must_be_an_image(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('avatar');
    }
}
