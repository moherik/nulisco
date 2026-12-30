<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_regular_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_suspended_admin_cannot_access_admin_panel(): void
    {
        $admin = User::factory()->admin()->suspended()->create();

        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_access_admin_panel_and_resources(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['/admin', '/admin/users', '/admin/posts', '/admin/reports', '/admin/tags'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_can_access_panel_contract(): void
    {
        $panel = Filament::getPanel('admin');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $suspendedAdmin = User::factory()->admin()->suspended()->create();

        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertFalse($user->canAccessPanel($panel));
        $this->assertFalse($suspendedAdmin->canAccessPanel($panel));
    }
}
