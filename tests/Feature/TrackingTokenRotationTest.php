<?php

namespace Tests\Feature;

use App\Filament\Shop\Pages\TrackingLinks as TrackingLinksPage;
use App\Models\AuditEvent;
use App\Models\RepairTrackingToken;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use App\Tracking\TrackingTokenManager;
use App\Tracking\TrackingTokenResolver;
use App\Tracking\TrackingTokens;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class TrackingTokenRotationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_rotation_invalidates_the_old_link_and_leaves_one_current_token(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Rotate Customer');
        $oldToken = $this->tokenFor($fixtures, $repair);
        $manager = app(TrackingTokenManager::class);
        $resolver = app(TrackingTokenResolver::class);
        $shop = $fixtures->shop('alpha');

        $this->assertNotNull($resolver->resolve($shop, $oldToken));

        $issued = $manager->rotate($repair->repair, $owner);

        $this->assertNotSame($oldToken, $issued->token);
        $this->assertNull($resolver->resolve($shop, $oldToken));
        $this->assertNotNull($resolver->resolve($shop, $issued->token));

        app(TenantContext::class)->run($shop->id, function () use ($repair, $oldToken, $issued): void {
            $tokens = RepairTrackingToken::query()
                ->where('repair_id', $repair->repair->id)
                ->orderBy('created_at')
                ->get();

            $this->assertCount(2, $tokens);
            $this->assertSame(1, $tokens->filter(fn (RepairTrackingToken $token): bool => $token->isCurrent())->count());
            $this->assertNotNull($tokens->first()->rotated_at);
            $this->assertSame($issued->model->id, $tokens->last()->id);
            $this->assertSame(TrackingTokens::digest($oldToken), $tokens->first()->token_digest);
        });

        $rotationAudit = AuditEvent::query()->where('action', 'tracking.token.rotated')->sole();
        $this->assertStringNotContainsString($issued->token, json_encode($rotationAudit->changed_fields));
        $this->assertStringNotContainsString($issued->token, (string) $rotationAudit->summary);
    }

    public function test_revocation_is_immediate_and_idempotent(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Revoke Customer');
        $token = $this->tokenFor($fixtures, $repair);
        $manager = app(TrackingTokenManager::class);
        $resolver = app(TrackingTokenResolver::class);
        $shop = $fixtures->shop('alpha');

        $this->assertTrue($manager->revoke($repair->repair, $owner));
        $this->assertNull($resolver->resolve($shop, $token));
        $this->get('/s/alpha-repairs/t/'.$token)->assertNotFound();
        $this->assertFalse($manager->revoke($repair->repair, $owner));
        $this->assertSame(1, AuditEvent::query()->where('action', 'tracking.token.revoked')->count());
    }

    public function test_non_owner_cannot_rotate_or_revoke(): void
    {
        $fixtures = TenantFixtures::create();
        $desk = $fixtures->user('alpha_main_desk');
        $repair = $this->createRepair($fixtures, 'Denied Customer');
        $token = $this->tokenFor($fixtures, $repair);
        $manager = app(TrackingTokenManager::class);
        $resolver = app(TrackingTokenResolver::class);

        try {
            $manager->rotate($repair->repair, $desk);
            $this->fail('Expected front-desk rotation to be denied.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $manager->revoke($repair->repair, $desk);
            $this->fail('Expected front-desk revocation to be denied.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertNotNull($resolver->resolve($fixtures->shop('alpha'), $token));
        $this->assertSame(0, AuditEvent::query()->whereIn('action', ['tracking.token.rotated', 'tracking.token.revoked'])->count());
    }

    public function test_repeated_rotations_keep_exactly_one_current_token(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Serial Customer');
        $first = $this->tokenFor($fixtures, $repair);
        $manager = app(TrackingTokenManager::class);
        $resolver = app(TrackingTokenResolver::class);
        $shop = $fixtures->shop('alpha');

        $second = $manager->rotate($repair->repair, $owner);
        $third = $manager->rotate($repair->repair, $owner);

        $this->assertNull($resolver->resolve($shop, $first));
        $this->assertNull($resolver->resolve($shop, $second->token));
        $this->assertNotNull($resolver->resolve($shop, $third->token));

        app(TenantContext::class)->run($shop->id, function () use ($repair): void {
            $this->assertSame(3, RepairTrackingToken::query()->where('repair_id', $repair->repair->id)->count());
            $this->assertSame(
                1,
                RepairTrackingToken::query()
                    ->where('repair_id', $repair->repair->id)
                    ->whereNull('rotated_at')
                    ->whereNull('revoked_at')
                    ->count(),
            );
        });
    }

    public function test_database_rejects_a_second_current_token_for_a_repair(): void
    {
        $fixtures = TenantFixtures::create();
        $repair = $this->createRepair($fixtures, 'Unique Customer');
        $shop = $fixtures->shop('alpha');

        app(TenantContext::class)->run($shop->id, function () use ($repair): void {
            try {
                DB::transaction(fn () => RepairTrackingToken::create([
                    'shop_id' => $repair->repair->shop_id,
                    'branch_id' => $repair->repair->branch_id,
                    'repair_id' => $repair->repair->id,
                    'token_digest' => hash('sha256', 'synthetic-second-token'),
                    'token_ciphertext' => Crypt::encryptString('synthetic-second-token'),
                ]));
                $this->fail('Expected the partial unique current-token index to reject the row.');
            } catch (QueryException $exception) {
                $this->assertSame('23505', (string) $exception->getCode());
            }
        });
    }

    public function test_owner_panel_page_rotates_and_revokes_the_link(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Panel Customer');
        $oldToken = $this->tokenFor($fixtures, $repair);
        $shop = $fixtures->shop('alpha');

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($shop);

        $component = Livewire::test(TrackingLinksPage::class)
            ->assertSee('Recent repairs')
            ->call('rotate', $repair->repair->id);

        $newUrl = $component->get('newTrackingUrl');

        $this->assertIsString($newUrl);
        $this->assertStringStartsWith(rtrim((string) config('app.url'), '/'), $newUrl);

        $newPath = parse_url($newUrl, PHP_URL_PATH);
        $newToken = basename($newPath);

        $this->get('/s/alpha-repairs/t/'.$oldToken)->assertNotFound();
        $this->get($newPath)->assertOk();

        $component->call('revoke', $repair->repair->id);

        $this->assertNull($component->get('newTrackingUrl'));
        $this->get($newPath)->assertNotFound();
        $this->assertSame(1, AuditEvent::query()->where('action', 'tracking.token.rotated')->count());
        $this->assertSame(1, AuditEvent::query()->where('action', 'tracking.token.revoked')->count());
        $this->assertNotSame('', $newToken);

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->get('/shop/alpha-repairs/tracking-links')
            ->assertForbidden();
    }

    private function createRepair(TenantFixtureSet $fixtures, string $customerName): RepairIntakeResult
    {
        $actor = $fixtures->user('alpha_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $fixtures->shop('alpha'),
            branch: $fixtures->branch('alpha_main'),
            input: [
                'customer' => ['name' => $customerName, 'phone' => '0240000001'],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'Demo 1',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Will not charge',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function tokenFor(TenantFixtureSet $fixtures, RepairIntakeResult $repair): string
    {
        return app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): string {
            $token = RepairTrackingToken::query()
                ->where('repair_id', $repair->repair->id)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->sole();

            return app(TrackingTokenIssuer::class)->reveal($token);
        });
    }
}
