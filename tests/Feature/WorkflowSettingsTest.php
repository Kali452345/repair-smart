<?php

namespace Tests\Feature;

use App\Filament\Shop\Pages\Workflow as WorkflowPage;
use App\Models\AuditEvent;
use App\Models\RepairStatus;
use App\Models\ShopSettings;
use App\Shops\WorkflowManager;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class WorkflowSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_update_labels_and_sms_toggle_without_affecting_another_shop(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');
        $owner = $fixtures->user('alpha_owner');

        $statuses = $this->statusesFor($alpha->id);

        foreach ($statuses as &$status) {
            if ($status['key'] === 'received') {
                $status['staff_label'] = 'Checked In';
                $status['public_label'] = 'We have your device';
            }
        }
        unset($status);

        $settings = app(WorkflowManager::class)->update(
            shop: $alpha,
            collectionSmsEnabled: false,
            statuses: $statuses,
            actor: $owner,
        );

        $this->assertFalse($settings->collection_sms_enabled);
        $this->assertSame(2, $settings->revision);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $received = RepairStatus::query()
                ->where('shop_id', $alpha->id)
                ->where('key', 'received')
                ->sole();

            $this->assertSame('Checked In', $received->staff_label);
            $this->assertSame('We have your device', $received->public_label);
        });

        app(TenantContext::class)->run($fixtures->shop('beta')->id, function () use ($beta): void {
            $received = RepairStatus::query()
                ->where('shop_id', $beta->id)
                ->where('key', 'received')
                ->sole();

            $this->assertSame('Received', $received->staff_label);
            $this->assertSame('Received', $received->public_label);
        });

        $audit = AuditEvent::query()->where('action', 'shop.workflow.updated')->sole();
        $this->assertSame(
            ['collection_sms_enabled', 'status_labels', 'revision'],
            $audit->changed_fields,
        );
    }

    public function test_stored_script_text_is_escaped_when_rendered(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $statuses = $this->statusesFor($alpha->id);

        foreach ($statuses as &$status) {
            if ($status['key'] === 'received') {
                $status['public_label'] = '<script>alert(1)</script>';
            }
        }
        unset($status);

        app(WorkflowManager::class)->update(
            shop: $alpha,
            collectionSmsEnabled: true,
            statuses: $statuses,
            actor: $owner,
        );

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $this->assertSame(
                '<script>alert(1)</script>',
                RepairStatus::query()
                    ->where('shop_id', $alpha->id)
                    ->where('key', 'received')
                    ->value('public_label'),
            );
        });

        $response = $this->actingAs($owner)->get('/shop/alpha-repairs/workflow')->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_incomplete_or_changed_status_keys_are_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $statuses = $this->statusesFor($alpha->id);

        array_shift($statuses);

        try {
            app(WorkflowManager::class)->update($alpha, true, $statuses, $owner);
            $this->fail('Expected a partial status dictionary to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('statuses', $exception->errors());
        }

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $this->assertSame(1, ShopSettings::query()->where('shop_id', $alpha->id)->value('revision'));
            $this->assertSame(8, RepairStatus::query()->where('shop_id', $alpha->id)->count());
        });
    }

    public function test_owner_workflow_page_and_save_action_work(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/workflow')
            ->assertOk()
            ->assertSee('Save workflow labels');

        $statuses = $this->statusesFor($alpha->id);

        foreach ($statuses as &$status) {
            if ($status['key'] === 'ready') {
                $status['staff_label'] = 'Ready to Pick Up';
                $status['public_label'] = 'Ready to Pick Up';
            }
        }
        unset($status);

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($alpha);

        Livewire::test(WorkflowPage::class)
            ->fillForm([
                'collection_sms_enabled' => true,
                'statuses' => $statuses,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $this->assertSame(
                'Ready to Pick Up',
                RepairStatus::query()
                    ->where('shop_id', $alpha->id)
                    ->where('key', 'ready')
                    ->value('staff_label'),
            );
        });
    }

    /**
     * @return array<int, array{key: string, staff_label: string, public_label: string}>
     */
    private function statusesFor(string $shopId): array
    {
        return app(TenantContext::class)->run($shopId, fn () => RepairStatus::query()
            ->where('shop_id', $shopId)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (RepairStatus $status): array => [
                'key' => $status->key,
                'staff_label' => $status->staff_label,
                'public_label' => $status->public_label,
            ])
            ->all());
    }
}
