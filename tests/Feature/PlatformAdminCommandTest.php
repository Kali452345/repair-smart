<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformAdminCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_command_creates_the_first_platform_admin_with_a_prompted_password(): void
    {
        $this->artisan('platform:create-admin', [
            'email' => 'ADMIN@EXAMPLE.TEST',
            '--name' => 'Platform Admin',
        ])
            ->expectsQuestion('Password', 'platform-password-123')
            ->expectsQuestion('Confirm password', 'platform-password-123')
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->first();

        $this->assertNotNull($user);
        $this->assertSame('Platform Admin', $user->name);
        $this->assertTrue($user->is_platform_admin);
        $this->assertTrue($user->enabled);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('platform-password-123', $user->password));

        $audit = AuditEvent::query()->where('action', 'platform.admin.created')->first();

        $this->assertNotNull($audit);
        $this->assertSame('user', $audit->target_type);
        $this->assertSame((string) $user->id, $audit->target_id);
        $this->assertSame(['name', 'email', 'is_platform_admin', 'enabled'], $audit->changed_fields);
        $this->assertSame('Created the first platform administrator.', $audit->summary);
    }

    public function test_command_can_generate_a_password_once(): void
    {
        $this->artisan('platform:create-admin', [
            'email' => 'generated@example.test',
            '--generate-password' => true,
        ])
            ->expectsOutputToContain('Platform administrator created: generated@example.test')
            ->expectsOutputToContain('Generated password (shown once):')
            ->assertSuccessful();

        $user = User::query()->where('email', 'generated@example.test')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->is_platform_admin);
        $this->assertNotSame('', $user->password);
    }

    public function test_command_refuses_when_a_platform_admin_already_exists(): void
    {
        User::factory()->create(['is_platform_admin' => true]);

        $this->artisan('platform:create-admin', [
            'email' => 'second-admin@example.test',
            '--generate-password' => true,
        ])
            ->expectsOutput('A platform administrator already exists.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'second-admin@example.test']);
    }

    public function test_command_refuses_an_existing_user_email(): void
    {
        User::factory()->create(['email' => 'existing@example.test']);

        $this->artisan('platform:create-admin', [
            'email' => 'existing@example.test',
            '--generate-password' => true,
        ])
            ->expectsOutput('A user with that email address already exists.')
            ->assertFailed();
    }
}
