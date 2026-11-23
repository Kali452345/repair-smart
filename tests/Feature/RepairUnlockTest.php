<?php

namespace Tests\Feature;

use App\Logging\SensitiveDataRedactor;
use App\Models\AuditEvent;
use App\Models\Repair;
use App\Models\RepairUnlock;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class RepairUnlockTest extends TestCase
{
    use DatabaseTransactions;

    private function repair(TenantFixtureSet $fixtures, string $branch = 'alpha_main'): Repair
    {
        $intake = app(IntakeValidator::class)->validate($fixtures->shop('alpha'), $fixtures->branch($branch), [
            'customer' => ['name' => 'Unlock Test Customer', 'phone' => null],
            'device' => ['device_type' => 'phone', 'make' => 'Example', 'model' => 'Test Device', 'lock_state' => 'locked'],
            'complaint' => 'Test repair', 'sms_opt_in' => false,
        ], $fixtures->user('alpha_owner'));

        return app(CreateRepair::class)->handle($intake, $fixtures->user('alpha_owner'))->repair;
    }

    private function url(TenantFixtureSet $fixtures, Repair $repair, string $branch = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/'.$fixtures->shop('alpha')->slug.'/branches/'.$fixtures->branch($branch)->id.'/repairs/'.$repair->id.'/unlock';
    }

    public function test_unlock_is_encrypted_hidden_explicitly_revealed_and_never_in_public_tracking(): void
    {
        $f = TenantFixtures::create();
        $r = $this->repair($f);
        $url = $this->url($f, $r);
        $this->withHeader('Origin', config('app.url'))->actingAs($f->user('alpha_main_desk'));
        $secret = 'Only-A-Synthetic-Test!';
        $this->putJson($url, ['kind' => 'password', 'unlock_value' => $secret, 'customer_agreed' => true])->assertOk()->assertJsonPath('saved', true)->assertJsonMissingPath('unlock_value');
        app(TenantContext::class)->run($f->shop('alpha')->id, function () use ($r, $secret): void {
            $entry = RepairUnlock::findOrFail($r->id);
            $this->assertSame($secret, $entry->unlock_value);
            $this->assertArrayNotHasKey('unlock_value', $entry->toArray());
            $this->assertNotSame($secret, DB::table('repair_unlocks')->where('repair_id', $r->id)->value('unlock_value'));
            $this->assertStringNotContainsString($secret, json_encode(AuditEvent::get()->toArray()));
        });
        $this->postJson($url)->assertOk()->assertJsonPath('unlock_value', $secret);
        $detail = str_replace('/unlock', '', $url);
        $this->getJson($detail)->assertOk()->assertJsonPath('repair.unlock.kind', 'password')->assertJsonMissingPath('repair.unlock.unlock_value')->assertJsonCount(1, 'repair.history')->assertDontSee($secret);
        $tracking = $this->getJson($detail.'/tracking-link')->assertOk()->json('url');
        $this->get($tracking)->assertOk()->assertDontSee($secret)->assertDontSee('Unlock Test Customer');
        $this->assertSame(0, RepairUnlock::count()); // forced RLS outside shop context
        app(TenantContext::class)->run($f->shop('beta')->id, fn () => $this->assertSame(0, RepairUnlock::count()));
        $this->deleteJson($url)->assertOk();
        $this->postJson($url)->assertNotFound();
    }

    public function test_pin_pattern_consent_scope_and_password_whitespace_are_validated(): void
    {
        $f = TenantFixtures::create();
        $r = $this->repair($f);
        $url = $this->url($f, $r);
        $this->withHeader('Origin', config('app.url'))->actingAs($f->user('alpha_owner'));
        foreach ([['kind' => 'pin', 'unlock_value' => '123'], ['kind' => 'pattern', 'unlock_value' => '11234']] as $invalid) {
            $this->putJson($url, $invalid + ['customer_agreed' => true])->assertUnprocessable();
        }
        $this->putJson($url, ['kind' => 'pin', 'unlock_value' => '0123', 'customer_agreed' => false])->assertUnprocessable();
        $this->putJson($url, ['kind' => 'pin', 'unlock_value' => '0123', 'customer_agreed' => true])->assertOk();
        $this->postJson($url)->assertJsonPath('unlock_value', '0123');
        $this->putJson($url, ['kind' => 'pattern', 'unlock_value' => '12369', 'customer_agreed' => true])->assertOk();
        $this->postJson($url)->assertJsonPath('kind', 'pattern')->assertJsonPath('unlock_value', '12369');
        $this->putJson($url, ['kind' => 'password', 'unlock_value' => ' keep spaces ', 'customer_agreed' => true])->assertOk();
        $this->postJson($url)->assertJsonPath('unlock_value', ' keep spaces ');
        $this->actingAs($f->user('beta_owner'))->postJson($url)->assertForbidden();
        $annex = $this->repair($f, 'alpha_annex');
        $this->actingAs($f->user('alpha_main_desk'))->postJson($this->url($f, $annex, 'alpha_annex'))->assertForbidden();
        $this->postJson($this->url($f, $annex))->assertNotFound();
        $this->withHeader('Origin', 'https://foreign.example')->putJson($url, ['kind' => 'pin', 'unlock_value' => '0123', 'customer_agreed' => true])->assertForbidden();
    }

    public function test_expiry_purge_and_collection_remove_unlocks(): void
    {
        $f = TenantFixtures::create();
        $r = $this->repair($f);
        $url = $this->url($f, $r);
        $this->withHeader('Origin', config('app.url'))->actingAs($f->user('alpha_owner'));
        $data = ['kind' => 'pin', 'unlock_value' => '0123', 'customer_agreed' => true];
        $this->putJson($url, $data)->assertOk();
        app(TenantContext::class)->run($f->shop('alpha')->id, fn () => RepairUnlock::whereKey($r->id)->update(['expires_at' => now()->subSecond()]));
        $this->postJson($url)->assertNotFound();
        $this->assertSame(0, Artisan::call('repairs:purge-unlocks'));
        app(TenantContext::class)->run($f->shop('alpha')->id, fn () => $this->assertSame(0, RepairUnlock::count()));
        $this->putJson($url, $data)->assertOk();
        app(TenantContext::class)->run($f->shop('alpha')->id, fn () => $r->update(['status_key' => 'ready']));
        app(ChangeRepairStatus::class)->handle($r, 'collected', 1, $f->user('alpha_owner'));
        $this->postJson($url)->assertNotFound();
        $this->putJson($url, $data)->assertUnprocessable();
        app(TenantContext::class)->run($f->shop('alpha')->id, fn () => $this->assertSame(0, RepairUnlock::count()));
    }

    public function test_unlock_fields_are_redacted_from_diagnostics(): void
    {
        $safe = app(SensitiveDataRedactor::class)->redactArray(['unlock_value' => 'secret', 'pattern' => '12369', 'pin' => '0123']);
        $this->assertSame(array_fill_keys(['unlock_value', 'pattern', 'pin'], SensitiveDataRedactor::REDACTED), $safe);
    }
}
