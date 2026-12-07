<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BootstrapSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_does_not_create_a_missing_account(): void
    {
        $this->artisan('admin:bootstrap-super')->assertExitCode(1);
        $this->assertDatabaseMissing('users', ['email' => 'netopedromiranda22@gmail.com']);
    }

    public function test_command_requires_verified_identity_and_explicit_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'netopedromiranda22@gmail.com']);
        $passwordHash = $user->password;

        $this->artisan('admin:bootstrap-super')->assertExitCode(1);
        $this->assertFalse((bool) $user->fresh()->is_admin);

        $user->email_verified_at = now();
        $user->save();

        $this->artisan('admin:bootstrap-super')
            ->expectsConfirmation('Confirma que esta conta verificada pertence ao administrador geral autorizado?', 'no')
            ->assertExitCode(1);

        $this->assertFalse((bool) $user->fresh()->is_admin);
        $this->assertSame($passwordHash, $user->fresh()->password);
    }

    public function test_confirmed_command_promotes_only_the_verified_target_and_preserves_account_data(): void
    {
        $target = User::factory()->create([
            'name' => 'Conta Autorizada',
            'email' => 'netopedromiranda22@gmail.com',
            'email_verified_at' => now(),
        ]);
        $targetPassword = $target->password;
        $other = User::factory()->create(['email' => 'other@example.test']);
        $otherSnapshot = [$other->is_admin, $other->admin_level, $other->password];

        $this->artisan('admin:bootstrap-super')
            ->expectsConfirmation('Confirma que esta conta verificada pertence ao administrador geral autorizado?', 'yes')
            ->assertExitCode(0);

        $this->assertTrue((bool) $target->fresh()->is_admin);
        $this->assertSame('super', $target->fresh()->admin_level);
        $this->assertSame('Conta Autorizada', $target->fresh()->name);
        $this->assertSame($targetPassword, $target->fresh()->password);
        $this->assertSame($otherSnapshot, [$other->fresh()->is_admin, $other->fresh()->admin_level, $other->fresh()->password]);
    }

    public function test_repeated_command_is_idempotent_and_does_not_change_password(): void
    {
        $target = User::factory()->create([
            'email' => 'netopedromiranda22@gmail.com',
            'email_verified_at' => now(),
        ]);
        $target->is_admin = true;
        $target->admin_level = 'super';
        $target->save();
        $passwordHash = $target->password;

        $this->artisan('admin:bootstrap-super')->assertExitCode(0);

        $this->assertSame($passwordHash, $target->fresh()->password);
        $this->assertSame('super', $target->fresh()->admin_level);
    }
}
