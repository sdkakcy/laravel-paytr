<?php

namespace Gizemsever\LaravelPaytr\Tests;

use Gizemsever\LaravelPaytr\Direkt\DPaymentVerification;
use PHPUnit\Framework\Attributes\DataProvider;

class DPaymentVerificationTest extends CallbackTestCase
{
    private function verification(array $payload): DPaymentVerification
    {
        return (new DPaymentVerification($this->request($payload)))->setCredentials(self::CREDENTIALS);
    }

    public function test_valid_callback_is_verified(): void
    {
        $verification = $this->verification($this->signedPayload(['utoken' => 'tok_1']));

        $this->assertTrue($verification->verifyRequest());
        $this->assertTrue($verification->isSuccess());
        $this->assertSame(3456.0, $verification->getTotalAmount());
        $this->assertSame(3456, $verification->getPaymentAmount());
        $this->assertSame('tok_1', $verification->getUToken());
    }

    public function test_hash_uses_the_raw_total_amount_string(): void
    {
        $verification = $this->verification($this->signedPayload(['total_amount' => '100.00']));

        $this->assertTrue($verification->verifyRequest());
    }

    public function test_tampered_amount_is_rejected(): void
    {
        $payload = $this->signedPayload();
        $payload['total_amount'] = '1';

        $this->assertFalse($this->verification($payload)->verifyRequest());
    }

    #[DataProvider('missingRequiredFields')]
    public function test_missing_required_field_returns_false_instead_of_throwing(string $field): void
    {
        $payload = $this->signedPayload();
        unset($payload[$field]);

        $this->assertFalse($this->verification($payload)->verifyRequest());
    }

    public function test_failed_reason_msg_is_read(): void
    {
        $verification = $this->verification($this->signedPayload([
            'status' => 'failed',
            'failed_reason_code' => '2',
            'failed_reason_msg' => 'Yetersiz bakiye',
        ]));

        $this->assertSame(2, $verification->getFailedReasonCode());
        $this->assertSame('Yetersiz bakiye', $verification->getFailedReasonMessage());
    }

    public function test_legacy_failed_reason_message_key_is_still_read(): void
    {
        $verification = $this->verification($this->signedPayload([
            'status' => 'failed',
            'failed_reason_message' => 'Eski anahtar',
        ]));

        $this->assertSame('Eski anahtar', $verification->getFailedReasonMessage());
    }

    public function test_missing_payment_amount_returns_null(): void
    {
        $payload = $this->signedPayload();
        unset($payload['payment_amount']);

        $this->assertNull($this->verification($payload)->getPaymentAmount());
    }

    public function test_non_integer_payment_amount_is_not_silently_truncated(): void
    {
        $verification = $this->verification($this->signedPayload(['payment_amount' => '100.99']));

        $this->assertNull($verification->getPaymentAmount());
    }
}
