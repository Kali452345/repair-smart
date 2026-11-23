<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairChange;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class CounterBootstrapDeltaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_bootstrap_returns_the_authorized_snapshot_and_recent_working_set(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $first = $this->createRepair($fixtures, $owner, 'First Snapshot Customer');
        $second = $this->createRepair($fixtures, $owner, 'Second Snapshot Customer');

        $response = $this->actingAs($owner)
            ->getJson($this->bootstrapUrl($fixtures))
            ->assertOk()
            ->assertJsonPath('user_id', $owner->id)
            ->assertJsonPath('shop.id', $fixtures->shop('alpha')->id)
            ->assertJsonPath('shop.slug', 'alpha-repairs')
            ->assertJsonPath('branch.id', $fixtures->branch('alpha_main')->id)
            ->assertJsonPath('branch.name', 'Alpha Main')
            ->assertJsonPath('settings_revision', 1)
            ->assertJsonPath('brand.brand_color', '#0F766E')
            ->assertJsonPath('cursor', '2')
            ->assertJsonCount(2, 'recent')
            ->assertJsonCount(8, 'statuses')
            ->assertJsonStructure([
                'user_id',
                'shop' => ['id', 'slug', 'name'],
                'branch' => ['id', 'name'],
                'settings_revision',
                'brand' => ['name', 'brand_color', 'logo_url'],
                'statuses' => [['key', 'staff_label', 'public_label', 'sort_order']],
                'transitions',
                'cursor',
                'recent' => [['repair_id', 'reference', 'device_summary', 'status', 'version', 'updated_at']],
                'server_time',
                'lease_expires_at',
            ]);

        $this->assertContains('diagnosing', $response->json('transitions.received'));

        $references = array_column($response->json('recent'), 'reference');
        sort($references);

        $this->assertSame(
            collect([$first->repair->reference, $second->repair->reference])->sort()->values()->all(),
            $references,
        );

        $this->assertSame('received', $response->json('recent.0.status'));
        $this->assertSame(1, $response->json('recent.0.version'));
        $this->assertSame('Example Demo 1', $response->json('recent.0.device_summary'));
    }

    public function test_bootstrap_and_deltas_cover_a_write_without_duplicates(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $first = $this->createRepair($fixtures, $owner, 'Before Bootstrap');

        $bootstrap = $this->actingAs($owner)
            ->getJson($this->bootstrapUrl($fixtures))
            ->assertOk()
            ->assertJsonPath('cursor', '1')
            ->assertJsonCount(1, 'recent');

        $second = $this->createRepair($fixtures, $owner, 'After Bootstrap');

        $changes = $this->actingAs($owner)
            ->getJson($this->changesUrl($fixtures, 1))
            ->assertOk()
            ->assertJsonPath('next_cursor', '2')
            ->assertJsonPath('has_more', false)
            ->assertJsonCount(1, 'changes')
            ->assertJsonPath('changes.0.seq', '2')
            ->assertJsonPath('changes.0.kind', 'upsert')
            ->assertJsonPath('changes.0.repair_id', $second->repair->id)
            ->assertJsonPath('changes.0.repair.reference', $second->repair->reference)
            ->assertJsonPath('settings_revision', 1);

        $this->assertNotNull($changes->json('lease_expires_at'));

        $combined = array_merge(
            array_column($bootstrap->json('recent'), 'repair_id'),
            array_column($changes->json('changes'), 'repair_id'),
        );

        $this->assertSame(
            collect([$first->repair->id, $second->repair->id])->sort()->values()->all(),
            collect($combined)->sort()->values()->all(),
        );
    }

    public function test_delta_pages_are_capped_at_fifty_items(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        for ($index = 1; $index <= 51; $index++) {
            $this->createRepair($fixtures, $owner, 'Paged Customer '.$index);
        }

        $firstPage = $this->actingAs($owner)
            ->getJson($this->changesUrl($fixtures, 0))
            ->assertOk()
            ->assertJsonCount(50, 'changes')
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('next_cursor', '50');

        $this->assertSame(
            range(1, 50),
            array_map('intval', array_column($firstPage->json('changes'), 'seq')),
        );

        $secondPage = $this->actingAs($owner)
            ->getJson($this->changesUrl($fixtures, 50))
            ->assertOk()
            ->assertJsonCount(1, 'changes')
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('next_cursor', '51')
            ->assertJsonPath('changes.0.seq', '51');
    }

    public function test_old_future_and_malformed_cursors_are_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $this->createRepair($fixtures, $owner, 'Cursor Customer');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures): void {
            Branch::query()
                ->whereKey($fixtures->branch('alpha_main')->id)
                ->update(['change_floor' => 5]);
        });

        $this->actingAs($owner)
            ->getJson($this->changesUrl($fixtures, 0))
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'RESET_REQUIRED');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures): void {
            Branch::query()
                ->whereKey($fixtures->branch('alpha_main')->id)
                ->update(['change_floor' => 0]);
        });

        $this->actingAs($owner)
            ->getJson($this->changesUrl($fixtures, 999))
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'RESET_REQUIRED');

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/shops/alpha-repairs/branches/'
                .$fixtures->branch('alpha_main')->id
                .'/changes?after=not-a-number')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }

    public function test_branch_cursor_remains_contiguous_across_writes(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $first = $this->createRepair($fixtures, $owner, 'Contiguous One');
        $second = $this->createRepair($fixtures, $owner, 'Contiguous Two');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures, $first, $second): void {
            $branch = Branch::query()->whereKey($fixtures->branch('alpha_main')->id)->sole();

            $this->assertSame(2, $branch->change_cursor);
            $this->assertSame(0, $branch->change_floor);

            $seqs = RepairChange::query()
                ->where('branch_id', $branch->id)
                ->orderBy('seq')
                ->pluck('seq')
                ->map(fn ($seq): int => (int) $seq)
                ->all();

            $this->assertSame([1, 2], $seqs);
            $this->assertSame(2, count($seqs));
            $this->assertSame($seqs[1] - $seqs[0] + 1, count($seqs));
            $this->assertSame([$first->repair->id, $second->repair->id], RepairChange::query()
                ->where('branch_id', $branch->id)
                ->orderBy('seq')
                ->pluck('repair_id')
                ->all());
        });
    }

    public function test_collected_repairs_stay_in_the_feed_as_read_only_history(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $result = $this->createRepair($fixtures, $owner, 'Collected Customer');

        foreach ([
            ['diagnosing', 1],
            ['in_progress', 2],
            ['testing', 3],
            ['ready', 4],
            ['collected', 5],
        ] as [$status, $expectedVersion]) {
            app(ChangeRepairStatus::class)->handle(
                $result->repair,
                $status,
                $expectedVersion,
                $owner,
            );
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures, $result): void {
            $latest = RepairChange::query()
                ->where('branch_id', $fixtures->branch('alpha_main')->id)
                ->orderByDesc('seq')
                ->first();

            $this->assertNotNull($latest);
            $this->assertSame('upsert', $latest->kind);
            $this->assertSame('collected', $latest->projection['status']);
            $this->assertSame(6, $latest->repair_version);
            $this->assertSame($result->repair->id, $latest->repair_id);
            $this->assertSame('collected', Repair::query()->whereKey($result->repair->id)->value('status_key'));
        });

        $this->actingAs($owner)
            ->getJson($this->bootstrapUrl($fixtures))
            ->assertOk()
            ->assertJsonCount(1, 'recent')
            ->assertJsonPath('recent.0.repair_id', $result->repair->id)
            ->assertJsonPath('recent.0.status', 'collected');

        $this->actingAs($owner)
            ->getJson($this->changesUrl($fixtures, 5))
            ->assertOk()
            ->assertJsonCount(1, 'changes')
            ->assertJsonPath('changes.0.kind', 'upsert')
            ->assertJsonPath('changes.0.repair_version', 6)
            ->assertJsonPath('changes.0.repair.status', 'collected');
    }

    public function test_bootstrap_and_changes_enforce_branch_and_shop_scope(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('beta_owner');
        $desk = $fixtures->user('alpha_main_desk');

        $this->actingAs($desk)
            ->getJson($this->bootstrapUrl($fixtures, 'alpha_annex'))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($desk)
            ->getJson($this->changesUrl($fixtures, 0, 'alpha_annex'))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($owner)
            ->getJson($this->bootstrapUrl($fixtures))
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        app(ShopLifecycle::class)->suspend($fixtures->shop('alpha'), $fixtures->user('platform_admin'));

        $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson($this->bootstrapUrl($fixtures))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    private function createRepair(
        TenantFixtureSet $fixtures,
        $actor,
        string $customerName,
    ): RepairIntakeResult {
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
                'complaint' => 'Feed test',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function bootstrapUrl(TenantFixtureSet $fixtures, string $branchKey = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch($branchKey)->id
            .'/bootstrap';
    }

    private function changesUrl(TenantFixtureSet $fixtures, int $after, string $branchKey = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch($branchKey)->id
            .'/changes?after='.$after;
    }
}
