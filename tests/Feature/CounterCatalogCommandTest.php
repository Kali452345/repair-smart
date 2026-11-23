<?php

namespace Tests\Feature;

use App\Counter\CommandDigest;
use App\Counter\CounterCommandValidator;
use App\Models\Device;
use App\Models\DeviceCatalogEntry;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class CounterCatalogCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_frozen_v1_intake_normalization_and_digest_are_unchanged(): void
    {
        $payload = [
            'op_id' => '0199f0a0-0000-7000-8000-000000000001',
            'type' => 'intake',
            'repair_id' => '0199f0a0-0000-7000-8000-000000000002',
            'expected_version' => null,
            'data' => [
                'customer' => ['name' => 'Frozen Customer', 'phone' => null],
                'device' => [
                    'type' => 'phone',
                    'brand' => 'Example',
                    'model' => 'V1 Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Frozen v1 payload',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
        ];

        $command = app(CounterCommandValidator::class)->validate($payload);

        $this->assertSame(
            ['device_type', 'make', 'model', 'lock_state'],
            array_keys($command->data['device']),
        );
        $this->assertSame(
            'a6d4ab47fa32360608f533b5527c2053c2c3622cd53acd4cc844b4ddce2e076c',
            CommandDigest::make(
                '0199f0a0-0000-7000-8000-000000000010',
                '0199f0a0-0000-7000-8000-000000000011',
                7,
                'intake',
                $command->digestPayload(),
            ),
        );
    }

    public function test_published_catalog_selection_is_stored_on_the_new_device(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $entry = $this->catalogEntry('published-selection', DeviceCatalogEntry::STATUS_PUBLISHED);

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $this->payload($entry->id),
            ['Origin' => $this->origin()],
        )->assertOk()->assertJsonPath('version', 1);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($entry): void {
            $device = Device::query()->sole();

            $this->assertSame($entry->id, $device->catalog_device_id);
            $this->assertSame('Example', $device->make);
            $this->assertSame('Catalog Demo', $device->model);
        });
    }

    public function test_draft_or_retired_catalog_selection_is_rejected_without_creating_a_repair(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $draft = $this->catalogEntry('draft-selection', DeviceCatalogEntry::STATUS_DRAFT);
        $retired = $this->catalogEntry('retired-selection', DeviceCatalogEntry::STATUS_RETIRED);

        foreach ([$draft, $retired] as $entry) {
            $this->actingAs($owner)->postJson(
                $this->commandUrl($fixtures),
                $this->payload($entry->id),
                ['Origin' => $this->origin()],
            )
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'VALIDATION_FAILED')
                ->assertJsonStructure(['error' => ['fields' => ['device.catalog_device_id']]]);
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(0, Device::query()->count());
        });
    }

    private function catalogEntry(string $slug, string $status): DeviceCatalogEntry
    {
        return DeviceCatalogEntry::create([
            'slug' => $slug,
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Catalog Demo',
            'status' => $status,
            'source' => 'Test fixture',
            'verified_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $catalogDeviceId): array
    {
        return [
            'op_id' => Str::uuid7()->toString(),
            'type' => 'intake',
            'repair_id' => Str::uuid7()->toString(),
            'expected_version' => null,
            'data' => [
                'customer' => [
                    'name' => 'Catalog Command Customer',
                    'phone' => '0240000001',
                ],
                'device' => [
                    'type' => 'phone',
                    'brand' => 'Example',
                    'model' => 'Catalog Demo',
                    'lock_state' => 'unknown',
                    'catalog_device_id' => $catalogDeviceId,
                ],
                'complaint' => 'Will not charge',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
        ];
    }

    private function commandUrl(TenantFixtureSet $fixtures): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch('alpha_main')->id
            .'/commands';
    }

    private function origin(): string
    {
        $parts = parse_url((string) config('app.url'));

        $origin = strtolower($parts['scheme']).'://'.strtolower($parts['host']);

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
