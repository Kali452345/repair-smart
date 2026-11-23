<?php

namespace Tests\Unit;

use App\Sms\SmsIntentRecorder;
use App\Sms\SmsMessage;
use App\Sms\SmsProviderStatus;
use App\Sms\SmsSendOutcome;
use App\Sms\SmsSendResult;
use App\Sms\SmsStatusResult;
use App\Sms\SmsTemplates;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeSmsProvider;

class SmsTemplateProviderTest extends TestCase
{
    private string $trackingUrl = 'https://counter.example/s/alpha-repairs/t/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    public function test_templates_render_the_shop_and_link_without_private_content(): void
    {
        $templates = new SmsTemplates;

        $intake = $templates->render(SmsTemplates::KEY_INTAKE, 'Alpha Repairs', $this->trackingUrl);
        $update = $templates->render(SmsTemplates::KEY_STATUS_UPDATE, 'Alpha Repairs', $this->trackingUrl, 'In Progress');
        $ready = $templates->render(SmsTemplates::KEY_READY_FOR_COLLECTION, 'Alpha Repairs', $this->trackingUrl);

        $this->assertSame(
            'Alpha Repairs: We received your repair. Track progress: '.$this->trackingUrl,
            $intake,
        );
        $this->assertSame(
            'Alpha Repairs: Your repair status is now In Progress. Track progress: '.$this->trackingUrl,
            $update,
        );
        $this->assertSame(
            'Alpha Repairs: Your repair is ready for collection. Track progress: '.$this->trackingUrl,
            $ready,
        );

        foreach ([$intake, $update, $ready] as $body) {
            $this->assertStringNotContainsString('Test Customer', $body);
            $this->assertStringNotContainsString('Demo 1', $body);
            $this->assertStringNotContainsString('Will not charge', $body);
            $this->assertStringNotContainsString("\n", $body);
            $this->assertLessThanOrEqual(320, strlen($body));
        }
    }

    public function test_template_keys_match_the_outbox_intent_keys(): void
    {
        $this->assertSame(
            [SmsIntentRecorder::INTAKE, SmsIntentRecorder::STATUS_UPDATE, SmsIntentRecorder::READY_FOR_COLLECTION],
            SmsTemplates::keys(),
        );
    }

    public function test_templates_normalize_whitespace_and_reject_invalid_input(): void
    {
        $templates = new SmsTemplates;

        $this->assertStringStartsWith(
            'Alpha Repairs:',
            $templates->render(SmsTemplates::KEY_INTAKE, "  Alpha\n Repairs  ", $this->trackingUrl),
        );

        foreach ([
            fn () => $templates->render('unknown', 'Alpha Repairs', $this->trackingUrl),
            fn () => $templates->render(SmsTemplates::KEY_INTAKE, '   ', $this->trackingUrl),
            fn () => $templates->render(SmsTemplates::KEY_INTAKE, 'Alpha Repairs', 'not-a-url'),
        ] as $callable) {
            try {
                $callable();
                $this->fail('Expected invalid template input to be rejected.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_accepted_result_requires_a_bounded_provider_message_id(): void
    {
        $accepted = SmsSendResult::accepted('hubtel-123');

        $this->assertSame(SmsSendOutcome::Accepted, $accepted->outcome);
        $this->assertSame('hubtel-123', $accepted->providerMessageId);
        $this->assertNull($accepted->errorCode);
        $this->assertNull($accepted->errorMessage);
        $this->assertTrue($accepted->isAccepted());

        foreach (['', str_repeat('x', 121)] as $invalidId) {
            try {
                SmsSendResult::accepted($invalidId);
                $this->fail('Expected an invalid provider message ID to be rejected.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_failed_and_ambiguous_results_keep_bounded_classification(): void
    {
        $failed = SmsSendResult::failed('rate_limited', str_repeat('Too many requests. ', 40), 30, true);
        $ambiguous = SmsSendResult::ambiguous('timeout', 'The provider did not respond.');

        $this->assertSame(SmsSendOutcome::Failed, $failed->outcome);
        $this->assertSame('rate_limited', $failed->errorCode);
        $this->assertSame(30, $failed->retryAfterSeconds);
        $this->assertTrue($failed->retryable);
        $this->assertSame(500, strlen((string) $failed->errorMessage));
        $this->assertSame(SmsSendOutcome::Ambiguous, $ambiguous->outcome);
        $this->assertNull($ambiguous->providerMessageId);
        $this->assertSame('timeout', $ambiguous->errorCode);

        try {
            SmsSendResult::failed('rate_limited', 'Wait.', -1);
            $this->fail('Expected a negative retry delay to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        try {
            SmsSendResult::failed('', 'Missing code.');
            $this->fail('Expected an empty error code to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }
    }

    public function test_messages_require_normalized_e164_and_a_non_empty_body(): void
    {
        $message = new SmsMessage('+233200000001', 'Hello from Alpha Repairs.');

        $this->assertSame('+233200000001', $message->recipient);
        $this->assertSame('Hello from Alpha Repairs.', $message->body);

        foreach ([
            fn () => new SmsMessage('0240000001', 'Hello.'),
            fn () => new SmsMessage('+0123456789', 'Hello.'),
            fn () => new SmsMessage('+233200000001', '   '),
        ] as $callable) {
            try {
                $callable();
                $this->fail('Expected an invalid SMS message to be rejected.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_fake_provider_returns_queued_outcomes_and_keeps_the_recipient(): void
    {
        $fake = new FakeSmsProvider;
        $fake->queue(
            SmsSendResult::failed('invalid_recipient', 'The recipient was rejected.'),
            SmsSendResult::ambiguous('timeout', 'No response.'),
        );

        $first = $fake->send(new SmsMessage('+233200000001', 'First message.'));
        $second = $fake->send(new SmsMessage('+233200000002', 'Second message.'));
        $third = $fake->send(new SmsMessage('+233200000003', 'Third message.'));

        $this->assertSame(SmsSendOutcome::Failed, $first->outcome);
        $this->assertSame(SmsSendOutcome::Ambiguous, $second->outcome);
        $this->assertSame(SmsSendOutcome::Accepted, $third->outcome);
        $this->assertSame('fake-000003', $third->providerMessageId);
        $this->assertSame(
            ['+233200000001', '+233200000002', '+233200000003'],
            array_map(fn (SmsMessage $message): string => $message->recipient, $fake->sent),
        );

        $fake->withStatus('fake-000003', new SmsStatusResult(SmsProviderStatus::Delivered));

        $this->assertSame(SmsProviderStatus::Delivered, $fake->lookupStatus('fake-000003')?->status);
        $this->assertNull($fake->lookupStatus('unknown'));
    }

    public function test_outbox_template_payload_renders_a_safe_provider_message(): void
    {
        $payload = [
            'template_key' => SmsTemplates::KEY_READY_FOR_COLLECTION,
            'shop_name' => 'Alpha Repairs',
            'tracking_url' => $this->trackingUrl,
        ];

        $body = (new SmsTemplates)->render(
            $payload['template_key'],
            $payload['shop_name'],
            $payload['tracking_url'],
        );
        $message = new SmsMessage('+233200000001', $body);
        $fake = new FakeSmsProvider;

        $result = $fake->send($message);

        $this->assertTrue($result->isAccepted());
        $this->assertSame($body, $fake->sent[0]->body);
        $this->assertStringContainsString('Alpha Repairs', $body);
        $this->assertStringContainsString($this->trackingUrl, $body);
        $this->assertStringNotContainsString('Test Customer', $body);
        $this->assertStringNotContainsString('Demo 1', $body);
        $this->assertStringNotContainsString('Will not charge', $body);
    }
}
