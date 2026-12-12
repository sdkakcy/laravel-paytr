<?php

/**
 * @author Gizem Sever <gizemsever68@gmail.com>
 */

namespace Gizemsever\LaravelPaytr\Concerns;

use Illuminate\Http\Request;

/**
 * PayTR bildirim (callback) isteğindeki alanları tip hatası fırlatmadan okur.
 * Eksik ya da beklenmeyen tipteki alanlar null döner.
 */
trait ReadsCallbackInput
{
    protected function stringInput(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        return is_scalar($value) ? (string) $value : null;
    }

    protected function intInput(Request $request, string $key): ?int
    {
        $value = $request->input($key);

        if (is_int($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }

    protected function amountToFloat(?string $amount): ?float
    {
        return $amount !== null && is_numeric($amount) ? (float) $amount : null;
    }

    /**
     * Hash'i PayTR'nin gönderdiği ham değerlerle hesaplar ve sabit zamanlı karşılaştırır.
     */
    protected function hashMatches(?string $merchantOid, ?string $status, ?string $totalAmount, ?string $hash): bool
    {
        if ($merchantOid === null || $status === null || $totalAmount === null || $hash === null) {
            return false;
        }

        $hashStr = $merchantOid.$this->credentials['merchant_salt'].$status.$totalAmount;
        $expected = base64_encode(hash_hmac('sha256', $hashStr, $this->credentials['merchant_key'], true));

        return hash_equals($expected, $hash);
    }
}
