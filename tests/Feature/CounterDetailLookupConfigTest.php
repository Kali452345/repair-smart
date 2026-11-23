<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class CounterDetailLookupConfigTest extends TestCase
{
    use DatabaseTransactions;

    public function test_repair_detail_returns_the_bounded_authorized_projection(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $result = $this->createRepair($fixtures, $owner, 'Detail Customer', 'alpha_main');

        $response = $this->actingAs($owner)
            ->getJson($this->repairUrl($fixtures, $result->repair->id))
            ->assertOk()
            ->assertJsonPath('settings_revision', 1)
            ->assertJsonPath('repair.id', $result->repair->id)
            ->assertJsonPath('repair.reference', 'RS-000001')
            ->assertJsonPath('repair.branch_id', $fixtures->branch('alpha_main')->id)
            ->assertJsonPath('repair.version', 1)
            ->assertJsonPath('repair.status_key', 'received')
            ->assertJsonPath('repair.status_label', 'Received')
            ->assertJsonPath('repair.device_summary', 'Example Demo 1')
            ->assertJsonPath('repair.device.lock_state', 'unknown')
            ->assertJsonPath('repair.customer.name', 'Detail Customer')
            ->assertJsonPath('repair.customer.phone', '+233240000001')
            ->assertJsonPath('repair.complaint', 'Will not charge')
            ->assertJsonPath('repair.sms_opt_in', false)
            ->assertJsonPath('repair.allowed_transitions', ['diagnosing', 'in_progress', 'unrepairable'])
            ->assertJsonPath('repair.latest_event.label', 'Received')
            ->assertJsonPath('repair.latest_event.version', 1)
            ->assertJsonStructure(['repair' => ['latest_event' => ['label', 'version', 'at']]]);

        $this->assertSame(
            ['settings_revision', 'repair'],
            array_keys($response->json()),
        );
        $this->assertSame(
            ['id', 'reference', 'branch_id', 'version', 'status_key', 'status_label', 'device_summary', 'device', 'customer', 'complaint', 'condition_note', 'sms_opt_in', 'allowed_transitions', 'latest_event', 'history', 'unlock', 'updated_at'],
            array_keys($response->json('repair')),
        );
    }

    public function test_detail_latest_event_tracks_the_current_repair_version(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $result = $this->createRepair($fixtures, $owner, 'Latest Event Customer', 'alpha_main');

        app(ChangeRepairStatus::class)->handle($result->repair, 'diagnosing', 1, $owner);

        $this->actingAs($owner)
            ->getJson($this->repairUrl($fixtures, $result->repair->id))
            ->assertOk()
            ->assertJsonPath('repair.version', 2)
            ->assertJsonPath('repair.status_key', 'diagnosing')
            ->assertJsonPath('repair.latest_event.label', 'Under Diagnosis')
            ->assertJsonPath('repair.latest_event.version', 2)
            ->assertJsonPath('repair.allowed_transitions', ['awaiting_parts', 'in_progress', 'unrepairable']);
    }

    public function test_repair_detail_denies_cross_branch_shop_and_unknown_ids(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $betaOwner = $fixtures->user('beta_owner');
        $result = $this->createRepair($fixtures, $owner, 'Scoped Customer', 'alpha_annex');

        $this->actingAs($desk)
            ->getJson($this->repairUrl($fixtures, $result->repair->id, 'alpha_annex'))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($betaOwner)
            ->getJson($this->repairUrl($fixtures, $result->repair->id))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($owner)
            ->getJson($this->repairUrl($fixtures, $result->repair->id, 'alpha_main'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->actingAs($owner)
            ->getJson($this->repairUrl($fixtures, '0199f0a0-0000-7000-8000-000000000001'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_lookup_supports_explicit_customer_and_repair_modes(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $main = $this->createRepair($fixtures, $owner, 'Main Lookup', 'alpha_main');
        $annex = $this->createRepair($fixtures, $owner, 'Annex Lookup', 'alpha_annex');

        $customerResponse = $this->actingAs($desk)
            ->getJson($this->lookupUrl($fixtures, 'customer', 'Main Lookup'))
            ->assertOk()
            ->assertJsonPath('mode', 'customer')
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.name', 'Main Lookup');

        $this->assertSame(['id', 'name', 'phone'], array_keys($customerResponse->json('results.0')));

        $this->actingAs($desk)
            ->getJson($this->lookupUrl($fixtures, 'customer', 'Annex Lookup'))
            ->assertOk()
            ->assertJsonCount(0, 'results');

        $this->actingAs($owner)
            ->getJson($this->lookupUrl($fixtures, 'customer', 'Annex Lookup'))
            ->assertOk()
            ->assertJsonPath('results.0.name', 'Annex Lookup');

        $repairResponse = $this->actingAs($desk)
            ->getJson($this->lookupUrl($fixtures, 'repair', $main->repair->reference))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.id', $main->repair->id)
            ->assertJsonPath('results.0.reference', $main->repair->reference)
            ->assertJsonPath('results.0.status_key', 'received')
            ->assertJsonPath('results.0.customer.name', 'Main Lookup');

        $this->assertSame(
            ['branch_id', 'customer', 'customer_id', 'device_id', 'device_summary', 'display_number', 'id', 'reference', 'status_key', 'updated_at', 'version'],
            collect(array_keys($repairResponse->json('results.0')))->sort()->values()->all(),
        );

        $this->actingAs($desk)
            ->getJson($this->lookupUrl($fixtures, 'repair', 'Annex Lookup'))
            ->assertOk()
            ->assertJsonCount(0, 'results');
    }

    public function test_lookup_rejects_invalid_modes_and_terms_and_un_granted_branches(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $this->actingAs($owner)
            ->getJson($this->lookupUrl($fixtures, 'bogus', 'Main Lookup'))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');

        $this->actingAs($owner)
            ->getJson($this->lookupUrl($fixtures, 'customer', 'M'))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/shops/alpha-repairs/branches/'
                .$fixtures->branch('alpha_main')->id
                .'/lookup')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->getJson($this->lookupUrl($fixtures, 'customer', 'Main Lookup', 'alpha_annex'))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_config_returns_revision_brand_statuses_and_transitions(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $response = $this->actingAs($owner)
            ->getJson($this->configUrl($fixtures))
            ->assertOk()
            ->assertJsonPath('settings_revision', 1)
            ->assertJsonPath('brand.name', 'Alpha Repairs')
            ->assertJsonPath('brand.brand_color', '#0F766E')
            ->assertJsonPath('brand.logo_url', null)
            ->assertJsonCount(8, 'statuses')
            ->assertJsonPath('statuses.0.key', 'received')
            ->assertJsonPath('statuses.0.staff_label', 'Received')
            ->assertJsonPath('transitions.received', ['diagnosing', 'in_progress', 'unrepairable']);

        $this->assertSame(
            ['settings_revision', 'brand', 'statuses', 'transitions', 'server_time'],
            array_keys($response->json()),
        );
        $this->assertSame(
            ['key', 'staff_label', 'public_label', 'sort_order'],
            array_keys($response->json('statuses.0')),
        );

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->getJson($this->configUrl($fixtures, 'alpha_annex'))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    private function createRepair(
        TenantFixtureSet $fixtures,
        User $actor,
        string $customerName,
        string $branchKey,
    ): RepairIntakeResult {
        $intake = app(IntakeValidator::class)->validate(
            shop: $fixtures->shop('alpha'),
            branch: $fixtures->branch($branchKey),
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

    private function repairUrl(TenantFixtureSet $fixtures, string $repairId, string $branchKey = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch($branchKey)->id
            .'/repairs/'.$repairId;
    }

    private function lookupUrl(TenantFixtureSet $fixtures, string $mode, string $term, string $branchKey = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch($branchKey)->id
            .'/lookup?mode='.$mode.'&q='.urlencode($term);
    }

    private function configUrl(TenantFixtureSet $fixtures, string $branchKey = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch($branchKey)->id
            .'/config';
    }
}
