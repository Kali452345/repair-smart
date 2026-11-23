<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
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

    public function test_counter_sign_in_returns_directly_to_the_counter_with_shared_install_metadata(): void
    {
        $user = User::factory()->create(['password' => 'synthetic-password-123']);

        $this->get('/login?return_to=/counter')->assertOk()
            ->assertSessionHas('url.intended', '/counter')
            ->assertSee('/counter/manifest.webmanifest', false)
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('enterkeyhint="next"', false);

        $this->post('/login', ['email' => $user->email, 'password' => 'synthetic-password-123'])
            ->assertRedirect('/counter');
        $this->assertAuthenticatedAs($user);
        $this->get('/account')->assertOk()->assertSee('/counter/manifest.webmanifest', false);
    }

    public function test_counter_return_hint_accepts_only_the_exact_counter_path(): void
    {
        foreach (['https://outside.example.test/counter', '//outside.example.test', '/account', '/counter/other', ['counter']] as $hint) {
            $this->get('/login?'.http_build_query(['return_to' => $hint]))
                ->assertOk()->assertSessionMissing('url.intended');
        }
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

    public function test_staff_login_skips_the_platform_destination_the_previous_account_used(): void
    {
        $staff = User::factory()->create(['password' => 'correct-password-123']);
        $this->get('/platform')->assertRedirect('/login');
        $this->post('/login', ['email' => $staff->email, 'password' => 'correct-password-123'])
            ->assertRedirect('/account');
        $this->get('/account')->assertOk()->assertSee('You signed in successfully.');
        $this->get('/platform')->assertForbidden();
    }

    public function test_platform_login_preserves_an_authorized_platform_destination(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true, 'password' => 'correct-password-123']);
        $this->get('/platform')->assertRedirect('/login');
        $this->post('/login', ['email' => $admin->email, 'password' => 'correct-password-123'])
            ->assertRedirect('/platform');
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

    public function test_password_reset_link_cannot_be_poisoned_by_the_request_host(): void
    {
        Notification::fake();
        config()->set('app.url', 'https://repairs.example.test');
        $user = User::factory()->create(['email' => 'reset-check@example.test']);
        $this->withHeaders(['Host' => 'attacker.example.test'])
            ->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        $this->app['url']->setRequest(Request::create('http://attacker.example.test/forgot-password'));
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;
            $this->assertSame('repairs.example.test', parse_url($url, PHP_URL_HOST));
            $this->assertSame('https', parse_url($url, PHP_URL_SCHEME));

            return true;
        });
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
