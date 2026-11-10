<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authentication_views_and_account_route_are_available(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Staff sign-in');

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Reset your password');

        $this->get('/reset-password/synthetic-token')
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->get('/account')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/user/confirm-password')
            ->assertOk()
            ->assertSee('Confirm your password');
    }

    public function test_valid_sign_in_regenerates_the_session_and_reaches_the_account(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'correct-password-123',
        ]);

        $this->get('/login')->assertOk();
        $sessionId = session()->getId();

        $this->post('/login', [
            'email' => 'STAFF@EXAMPLE.TEST',
            'password' => 'correct-password-123',
        ])->assertRedirect('/account');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());

        $this->get('/account')
            ->assertOk()
            ->assertSee($user->email);
    }

    public function test_invalid_credentials_and_disabled_users_are_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'correct-password-123',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $disabled = User::factory()->create([
            'email' => 'disabled@example.test',
            'password' => 'correct-password-123',
            'enabled' => false,
        ]);

        $this->post('/login', [
            'email' => $disabled->email,
            'password' => 'correct-password-123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_invalid_sign_ins_are_throttled(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'correct-password-123',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_logout_invalidates_the_protected_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee($user->email);

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_disabled_user_with_an_existing_session_is_logged_out(): void
    {
        $user = User::factory()->create(['enabled' => false]);

        $this->actingAs($user)
            ->get('/account')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_external_intended_url_is_replaced_with_the_default(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'correct-password-123',
        ]);

        $this->withSession(['url.intended' => 'https://evil.example/phish'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'correct-password-123',
            ])
            ->assertRedirect('/account');
    }

    public function test_same_origin_intended_url_is_preserved(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'correct-password-123',
        ]);

        $this->withSession(['url.intended' => '/account?tab=security'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'correct-password-123',
            ])
            ->assertRedirect('/account?tab=security');
    }

    public function test_password_reset_link_is_sent_through_the_mail_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'staff@example.test']);

        $this->post('/forgot-password', ['email' => 'STAFF@EXAMPLE.TEST'])
            ->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'old-password-123',
        ]);
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertFalse(Hash::check('old-password-123', $user->fresh()->password));
    }
}
