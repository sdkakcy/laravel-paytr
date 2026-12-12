<?php

namespace Gizemsever\LaravelPaytr\Tests;

use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

abstract class CallbackTestCase extends TestCase
{
    protected const CREDENTIALS = [
        'merchant_id' => '123456',
        'merchant_salt' => 'test-salt',
        'merchant_key' => 'test-key',
    ];

    protected function sign(string $merchantOid, string $status, string $totalAmount): string
    {
        $hashStr = $merchantOid.self::CREDENTIALS['merchant_salt'].$status.$totalAmount;

        return base64_encode(hash_hmac('sha256', $hashStr, self::CREDENTIALS['merchant_key'], true));
    }

    protected function signedPayload(array $overrides = []): array
    {
        $payload = array_merge([
            'merchant_oid' => 'ORDER123',
            'status' => 'success',
            'total_amount' => '3456',
            'payment_type' => 'card',
            'currency' => 'TL',
            'payment_amount' => '3456',
            'test_mode' => '1',
        ], $overrides);

        $payload['hash'] = $this->sign($payload['merchant_oid'], $payload['status'], $payload['total_amount']);

        return $payload;
    }

    protected function request(array $payload): Request
    {
        return Request::create('/paytr/callback', 'POST', $payload);
    }

    public static function missingRequiredFields(): array
    {
        return [
            'merchant_oid' => ['merchant_oid'],
            'status' => ['status'],
            'total_amount' => ['total_amount'],
            'hash' => ['hash'],
        ];
    }
}
