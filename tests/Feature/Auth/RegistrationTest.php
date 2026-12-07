<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_registration_does_not_send_verification_email_inline(): void
    {
        Event::fake();

        $response = $this->post('/register', [
            'name' => 'Mail Deferred User',
            'email' => 'mail-deferred@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'mail-deferred@example.com']);
        $response->assertRedirect(RouteServiceProvider::HOME);
        Event::assertNotDispatched(Registered::class);
    }

    public function test_registration_cannot_assign_administrator_privileges(): void
    {
        $this->post('/register', [
            'name' => 'Forged Admin',
            'email' => 'forged@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_admin' => true,
            'admin_level' => 'super',
        ])->assertRedirect(RouteServiceProvider::HOME);

        $user = \App\Models\User::query()->where('email', 'forged@example.com')->firstOrFail();
        $this->assertFalse((bool) $user->is_admin);
        $this->assertNull($user->admin_level);
    }
}
