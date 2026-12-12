<?php

namespace Gizemsever\LaravelPaytr\Tests;

use Gizemsever\LaravelPaytr\Payment\PaymentVerification;
use PHPUnit\Framework\Attributes\DataProvider;

class PaymentVerificationTest extends CallbackTestCase
{
    private function verification(array $payload): PaymentVerification
    {
        return (new PaymentVerification($this->request($payload)))->setCredentials(self::CREDENTIALS);
    }

    public function test_valid_callback_is_verified(): void
    {
        $verification = $this->verification($this->signedPayload());

        $this->assertTrue($verification->verifyRequest());
        $this->assertTrue($verification->isSuccess());
        $this->assertSame('ORDER123', $verification->getMerchantOid());
        $this->assertSame(3456.0, $verification->getTotalAmount());
        $this->assertSame(1, $verification->getTestMode());
    }

    public function test_hash_uses_the_raw_total_amount_string(): void
    {
        // float'a çevrilseydi "100.00" -> "100" olur ve geçerli hash reddedilirdi.
        $verification = $this->verification($this->signedPayload(['total_amount' => '100.00']));

        $this->assertTrue($verification->verifyRequest());
        $this->assertSame(100.0, $verification->getTotalAmount());
    }

    public function test_tampered_amount_is_rejected(): void
    {
        $payload = $this->signedPayload();
        $payload['total_amount'] = '1';

        $this->assertFalse($this->verification($payload)->verifyRequest());
    }

    public function test_wrong_hash_is_rejected(): void
    {
        $payload = $this->signedPayload();
        $payload['hash'] = 'not-a-valid-hash';

        $this->assertFalse($this->verification($payload)->verifyRequest());
    }

    #[DataProvider('missingRequiredFields')]
    public function test_missing_required_field_returns_false_instead_of_throwing(string $field): void
    {
        $payload = $this->signedPayload();
        unset($payload[$field]);

        $this->assertFalse($this->verification($payload)->verifyRequest());
    }

    public function test_non_scalar_fields_do_not_throw(): void
    {
        $payload = $this->signedPayload();
        $payload['merchant_oid'] = ['ORDER123'];
        $payload['failed_reason_code'] = 'abc';
        $payload['test_mode'] = ['1'];

        $verification = $this->verification($payload);

        $this->assertFalse($verification->verifyRequest());
        $this->assertNull($verification->getMerchantOid());
        $this->assertNull($verification->getFailedReasonCode());
        $this->assertNull($verification->getTestMode());
    }

    public function test_failed_payment_fields_are_read(): void
    {
        $verification = $this->verification($this->signedPayload([
            'status' => 'failed',
            'total_amount' => '0',
            'failed_reason_code' => '2',
            'failed_reason_msg' => 'Yetersiz bakiye',
        ]));

        $this->assertTrue($verification->verifyRequest());
        $this->assertFalse($verification->isSuccess());
        $this->assertSame(2, $verification->getFailedReasonCode());
        $this->assertSame('Yetersiz bakiye', $verification->getFailedReasonMessage());
    }
}
