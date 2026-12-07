<?php

namespace Tests\Feature;

use App\Models\User;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_administration(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_regular_user_is_denied_administration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    public function test_administration_fails_closed_when_no_admin_account_exists(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users'))->assertForbidden();
    }

    public function test_super_admin_can_access_administration(): void
    {
        $admin = $this->adminWithLevel('super');

        $this->actingAs($admin)->get(route('admin.users'))->assertOk();
    }

    public function test_every_admin_route_has_authentication_and_admin_middleware(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with(ltrim($route->uri(), '/'), 'admin')) {
                continue;
            }

            $this->assertContains(Authenticate::class, $route->gatherMiddleware(), $route->uri().' must require authentication.');
            $this->assertContains(EnsureUserIsAdmin::class, $route->gatherMiddleware(), $route->uri().' must require administrator authorization.');
        }
    }

    public function test_only_super_admin_can_assign_a_non_super_admin_role(): void
    {
        $admin = $this->adminWithLevel('super');
        $target = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'type' => 'user',
            'is_admin' => true,
            'admin_level' => 'full',
        ])->assertRedirect(route('admin.users.edit', $target));

        $this->assertTrue((bool) $target->fresh()->is_admin);
        $this->assertSame('full', $target->fresh()->admin_level);
    }

    public function test_full_admin_can_operate_but_cannot_grant_super_privileges(): void
    {
        $admin = $this->adminWithLevel('full');
        $target = User::factory()->create();

        $this->actingAs($admin)->from(route('admin.users.edit', $target))->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'type' => 'user',
            'is_admin' => true,
            'admin_level' => 'super',
        ])->assertSessionHasErrors('admin_level');

        $this->assertFalse((bool) $target->fresh()->is_admin);
        $this->assertNull($target->fresh()->admin_level);
    }

    public function test_limited_admin_is_read_only_and_invalid_levels_are_denied(): void
    {
        $limited = $this->adminWithLevel('limited');
        $this->actingAs($limited)->get(route('admin.users'))->assertOk();
        $this->actingAs($limited)->post(route('admin.settings.delivery'), [])->assertForbidden();

        $invalid = $this->adminWithLevel('unknown');
        $this->actingAs($invalid)->get(route('admin.users'))->assertForbidden();
    }

    public function test_profile_update_cannot_change_privilege_attributes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'type' => 'user',
            'is_admin' => true,
            'admin_level' => 'super',
        ])->assertRedirect(route('profile.index'));

        $this->assertFalse((bool) $user->fresh()->is_admin);
        $this->assertNull($user->fresh()->admin_level);
    }

    public function test_mass_assignment_discards_privilege_attributes(): void
    {
        $user = User::factory()->create([
            'email' => 'mass-assignment@example.test',
            'is_admin' => true,
            'admin_level' => 'super',
        ]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
        $this->assertNull($user->fresh()->admin_level);
    }

    private function adminWithLevel(string $level): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->admin_level = $level;
        $admin->save();

        return $admin;
    }
}
