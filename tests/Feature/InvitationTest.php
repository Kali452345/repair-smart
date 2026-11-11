<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Filament\Platform\Pages\InviteOwner;
use App\Invitations\InvitationIssuer;
use App\Invitations\InvitationTokens;
use App\Models\AuditEvent;
use App\Models\Shop;
use App\Models\ShopInvitation;
use App\Models\ShopMembership;
use App\Models\User;
use App\Shops\ShopLifecycle;
use App\Shops\ShopProvisioner;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_owner_can_preview_and_redeem_a_one_time_invitation(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $shop = $this->provisionShop($actor, 'invite-repairs', 'Invite Repairs');
        $issued = app(InvitationIssuer::class)->issue(
            $shop,
            MembershipRole::Owner,
            'New.Owner@Example.Test',
            $actor,
        );

        $this->assertSame('new.owner@example.test', $issued->invitation->email);
        $this->assertSame(InvitationTokens::digest($issued->token), $issued->invitation->token_digest);
        $this->assertNotSame($issued->token, $issued->invitation->token_digest);
        $this->assertTrue($issued->invitation->expires_at->between(
            now()->addHours(47),
            now()->addHours(49),
        ));

        $issuedAudit = AuditEvent::query()->where('action', 'invitation.issued')->sole();
        $this->assertSame($actor->id, $issuedAudit->actor_user_id);
        $this->assertSame($shop->id, $issuedAudit->shop_id);
        $this->assertStringNotContainsString($issued->token, (string) $issuedAudit->summary);
        $this->assertStringNotContainsString($issued->token, json_encode($issuedAudit->changed_fields));

        $this->get($issued->url())
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Invite Repairs')
            ->assertSee('new.owner@example.test')
            ->assertSee('Create account and accept');

        $this->assertNull($issued->invitation->fresh()->used_at);

        $this->post(route('invite.redeem', ['token' => $issued->token]), [
            'name' => 'New Owner',
            'password' => 'invitation-password-123',
            'password_confirmation' => 'invitation-password-123',
        ])->assertRedirect('/login');

        $user = User::query()->where('email', 'new.owner@example.test')->sole();
        $membership = ShopMembership::query()
            ->where('shop_id', $shop->id)
            ->where('user_id', $user->id)
            ->sole();

        $this->assertTrue($user->enabled);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(MembershipRole::Owner, $membership->role);
        $this->assertTrue($membership->enabled);

        $issued->invitation->refresh();
        $this->assertNotNull($issued->invitation->used_at);
        $this->assertSame($user->id, $issued->invitation->accepted_by_user_id);

        $this->assertSame(1, AuditEvent::query()->where('action', 'invitation.redeemed')->count());

        $this->actingAs($user)
            ->get('/shop/invite-repairs')
            ->assertOk();

        $this->post(route('invite.redeem', ['token' => $issued->token]), [
            'name' => 'Second Attempt',
            'password' => 'invitation-password-123',
            'password_confirmation' => 'invitation-password-123',
        ])->assertNotFound();
    }

    public function test_existing_user_must_authenticate_with_the_invited_email(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $shop = $this->provisionShop($actor, 'existing-repairs', 'Existing Repairs');
        $existing = User::factory()->create([
            'email' => 'existing.owner@example.test',
            'password' => 'existing-password-123',
        ]);
        $issued = app(InvitationIssuer::class)->issue(
            $shop,
            MembershipRole::Owner,
            $existing->email,
            $actor,
        );

        $this->get($issued->url())
            ->assertOk()
            ->assertSee('Sign in to accept');

        $this->post(route('invite.authenticate', ['token' => $issued->token]))
            ->assertRedirect('/login');

        $this->assertSame($issued->url(), session('url.intended'));

        $this->post(route('invite.redeem', ['token' => $issued->token]))
            ->assertForbidden();

        $this->assertNull($issued->invitation->fresh()->used_at);

        $this->post('/login', [
            'email' => $existing->email,
            'password' => 'existing-password-123',
        ])->assertRedirect($issued->url());

        $this->assertAuthenticatedAs($existing);

        $this->post(route('invite.redeem', ['token' => $issued->token]))
            ->assertRedirect(route('filament.shop.pages.dashboard', ['tenant' => 'existing-repairs']));

        $this->assertSame(
            1,
            ShopMembership::query()
                ->where('shop_id', $shop->id)
                ->where('user_id', $existing->id)
                ->where('role', MembershipRole::Owner->value)
                ->count(),
        );
    }

    public function test_wrong_authenticated_identity_cannot_redeem(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $shop = $this->provisionShop($actor, 'wrong-identity-repairs', 'Wrong Identity Repairs');
        $target = User::factory()->create(['email' => 'target.owner@example.test']);
        $wrong = User::factory()->create(['email' => 'wrong.owner@example.test']);
        $issued = app(InvitationIssuer::class)->issue(
            $shop,
            MembershipRole::Owner,
            $target->email,
            $actor,
        );

        $this->actingAs($wrong)
            ->get($issued->url())
            ->assertOk()
            ->assertSee('Sign out and sign in as target.owner@example.test');

        $this->actingAs($wrong)
            ->post(route('invite.redeem', ['token' => $issued->token]))
            ->assertForbidden();

        $this->assertNull($issued->invitation->fresh()->used_at);
        $this->assertDatabaseMissing('shop_memberships', [
            'shop_id' => $shop->id,
            'user_id' => $wrong->id,
        ]);
    }

    public function test_authenticated_wrong_user_cannot_create_an_invited_account(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $shop = $this->provisionShop($actor, 'wrong-new-user-repairs', 'Wrong New User Repairs');
        $invitedEmail = 'new.invitee@example.test';
        $issued = app(InvitationIssuer::class)->issue(
            $shop,
            MembershipRole::Owner,
            $invitedEmail,
            $actor,
        );
        $wrong = $fixtures->user('beta_owner');

        $this->actingAs($wrong)
            ->get($issued->url())
            ->assertOk()
            ->assertSee('Sign out and sign in as '.$invitedEmail);

        $this->actingAs($wrong)
            ->post(route('invite.redeem', ['token' => $issued->token]), [
                'name' => 'Wrong New User',
                'password' => 'invitation-password-123',
                'password_confirmation' => 'invitation-password-123',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => $invitedEmail]);
        $this->assertNull($issued->invitation->fresh()->used_at);
        $this->assertDatabaseMissing('shop_memberships', ['shop_id' => $shop->id]);
    }

    public function test_expired_revoked_and_suspended_invitations_fail_safely(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $issuer = app(InvitationIssuer::class);

        $expiredShop = $this->provisionShop($actor, 'expired-repairs', 'Expired Repairs');
        $expired = $issuer->issue($expiredShop, MembershipRole::Owner, 'expired@example.test', $actor);
        $expired->invitation->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->get($expired->url())->assertNotFound();
        $this->post(route('invite.redeem', ['token' => $expired->token]), [
            'name' => 'Expired',
            'password' => 'invitation-password-123',
            'password_confirmation' => 'invitation-password-123',
        ])->assertNotFound();

        $revokedShop = $this->provisionShop($actor, 'revoked-repairs', 'Revoked Repairs');
        $revoked = $issuer->issue($revokedShop, MembershipRole::Owner, 'revoked@example.test', $actor);
        $issuer->revoke($revoked->invitation, $actor);

        $this->get($revoked->url())->assertNotFound();
        $this->post(route('invite.redeem', ['token' => $revoked->token]))->assertNotFound();
        $this->assertSame(1, AuditEvent::query()->where('action', 'invitation.revoked')->count());

        $suspendedShop = $this->provisionShop($actor, 'suspended-repairs', 'Suspended Repairs');
        $suspended = $issuer->issue($suspendedShop, MembershipRole::Owner, 'suspended@example.test', $actor);
        app(ShopLifecycle::class)->suspend($suspendedShop, $actor);

        $this->get($suspended->url())->assertNotFound();
        $this->post(route('invite.redeem', ['token' => $suspended->token]))->assertNotFound();
        $this->assertDatabaseMissing('shop_memberships', ['shop_id' => $suspendedShop->id]);
    }

    public function test_platform_invite_owner_page_shows_the_token_once(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $shop = $this->provisionShop($actor, 'ui-invite-repairs', 'UI Invite Repairs');

        $this->actingAs($actor);
        Filament::setCurrentPanel(Filament::getPanel('platform'));

        $component = Livewire::test(InviteOwner::class)
            ->fillForm([
                'shop_id' => $shop->id,
                'email' => 'ui.owner@example.test',
            ])
            ->call('issue')
            ->assertHasNoFormErrors();

        $invitationUrl = $component->get('invitationUrl');

        $this->assertIsString($invitationUrl);
        $this->assertStringContainsString('/invite/', $invitationUrl);

        $token = basename(parse_url($invitationUrl, PHP_URL_PATH));
        $invitation = ShopInvitation::query()->where('email', 'ui.owner@example.test')->sole();

        $this->assertSame(hash('sha256', $token), $invitation->token_digest);
        $this->assertNotSame($token, $invitation->token_digest);
    }

    private function provisionShop(User $actor, string $slug, string $name): Shop
    {
        return app(ShopProvisioner::class)->provision(
            name: $name,
            slug: $slug,
            branchName: $name.' Main',
            actor: $actor,
        );
    }
}
