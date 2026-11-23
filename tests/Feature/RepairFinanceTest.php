<?php

namespace Tests\Feature;

use App\Finance\QuoteMessages;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\Repair;
use App\Models\RepairTrackingToken;
use App\Models\SmsOutboxMessage;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

final class RepairFinanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_quote_payment_and_customer_link_stay_consistent_across_revisions(): void
    {
        config(['services.sms_delivery_enabled' => false]);
        $this->withHeader('Origin', config('app.url'));
        $fixtures = TenantFixtures::create();
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');
        $intake = app(IntakeValidator::class)->validate(
            shop: $shop,
            branch: $branch,
            input: [
                'customer' => ['name' => 'Private Finance Customer', 'phone' => '0240000001'],
                'device' => ['device_type' => 'phone', 'make' => 'Samsung', 'model' => 'Galaxy A15', 'lock_state' => 'unknown'],
                'complaint' => 'Private technician note',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $owner,
        );
        $repair = app(CreateRepair::class)->handle($intake, $owner)->repair;
        $branchPath = "/api/counter/v1/shops/{$shop->slug}/branches/{$branch->id}";
        $path = "{$branchPath}/repairs/{$repair->id}/finance";

        $this->actingAs($fixtures->user('beta_owner'))->getJson($path)->assertForbidden();
        $this->actingAs($owner)->getJson($path)->assertOk()->assertJsonPath('outstanding', null);
        $statusLink = parse_url($this->getJson(str_replace('/finance', '/tracking-link', $path))->json('url'), PHP_URL_PATH);

        $first = (string) Str::uuid();
        $second = (string) Str::uuid();
        $this->postJson($path, ['action' => 'quote', 'operation_id' => $first, 'revision' => 0, 'amount' => 50000, 'scope' => 'Replace the charging port'])
            ->assertOk()->assertJsonPath('quote.state', 'pending')->assertJsonPath('outstanding', null);
        $portal = parse_url($this->getJson($path)->json('link'), PHP_URL_PATH);
        $this->get($statusLink)->assertOk()->assertSee('Samsung Galaxy A15')->assertDontSee('500.00');
        $this->get($portal)->assertOk()->assertSee('Samsung Galaxy A15')->assertSee('500.00')
            ->assertSee('Accept quote')->assertDontSee('Private Finance Customer')->assertDontSee('Private technician note')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->postJson($path, ['action' => 'sms', 'quote_id' => $first])
            ->assertOk()->assertJsonPath('sms.state', 'suppressed')->assertJsonPath('sms.reason', 'delivery_disabled');
        Bus::fake([ProcessSmsOutboxMessage::class]);
        config(['services.sms_delivery_enabled' => true]);
        app(TenantContext::class)->run($shop->id, fn () => Repair::whereKey($repair->id)->update([
            'sms_opt_in' => true, 'sms_recipient_phone' => '+233240000001',
        ]));
        $this->postJson($path, ['action' => 'sms', 'quote_id' => $first])->assertUnprocessable();
        $this->postJson($path, ['action' => 'sms', 'quote_id' => $first, 'send_confirmed' => true])
            ->assertOk()->assertJsonPath('sms.state', 'pending');
        app(TenantContext::class)->run($shop->id, function () use ($repair, $first): void {
            $sms = SmsOutboxMessage::where('repair_id', $repair->id)->where('event_key', QuoteMessages::TYPE.':'.$first)->sole();
            $this->assertTrue(app(QuoteMessages::class)->isCurrent($repair, $sms));
        });

        $this->post($portal, ['quote_id' => $first, 'decision' => 'accepted'])->assertStatus(303);
        $payment = [
            'action' => 'payment', 'operation_id' => (string) Str::uuid(), 'amount' => 20000,
            'method' => 'momo', 'reference' => 'MM-TEST-0001', 'verified' => true,
        ];
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->postJson($path, $payment)->assertOk()->assertJsonPath('received', 20000)->assertJsonPath('outstanding', 30000);
        }
        $this->postJson($path, array_replace($payment, ['operation_id' => (string) Str::uuid()]))->assertUnprocessable();
        $this->getJson("{$branchPath}/finance")->assertOk()->assertJson(['received' => 20000, 'outstanding' => 30000]);

        $this->postJson($path, ['action' => 'quote', 'operation_id' => $second, 'revision' => 1, 'amount' => 65000, 'scope' => 'Add the replacement cable'])
            ->assertOk()->assertJsonPath('outstanding', 30000);
        $this->post($portal, ['quote_id' => $first, 'decision' => 'accepted'])->assertSessionHasErrors('finance');
        $this->post($portal, ['quote_id' => $second, 'decision' => 'accepted'])->assertStatus(303);
        $this->getJson("{$branchPath}/finance")->assertOk()->assertJson(['received' => 20000, 'outstanding' => 45000]);
        $third = (string) Str::uuid();
        $this->postJson($path, ['action' => 'quote', 'operation_id' => $third, 'revision' => 2, 'amount' => 75000, 'scope' => 'Include spare charger'])
            ->assertOk();
        $this->post($portal, ['quote_id' => $third, 'decision' => 'declined', 'note' => 'Please keep the approved repair.'])->assertStatus(303);
        $this->getJson($path)->assertJsonPath('quote.state', 'declined')
            ->assertJsonPath('quote.response_note', 'Please keep the approved repair.')
            ->assertJsonPath('quote.source', 'customer')->assertJsonPath('outstanding', 45000);
        $this->getJson("{$branchPath}/finance")->assertJsonPath('responses.0.state', 'declined')
            ->assertJsonPath('responses.0.repair_id', $repair->id);
        $this->postJson($path, ['action' => 'reverse', 'receipt_id' => $payment['operation_id']])
            ->assertOk()->assertJsonPath('received', 0)->assertJsonPath('outstanding', 65000);
        $this->get($portal)->assertOk()->assertSee('650.00')->assertDontSee('MM-TEST-0001');

        app(TenantContext::class)->run($shop->id, fn () => RepairTrackingToken::where('repair_id', $repair->id)->update(['revoked_at' => now()]));
        $this->get($portal)->assertNotFound();
    }
}
