<?php

/**
 * @author Gizem Sever <gizemsever68@gmail.com>
 */

namespace Gizemsever\LaravelPaytr\Direkt;

use Gizemsever\LaravelPaytr\Concerns\ReadsCallbackInput;
use Gizemsever\LaravelPaytr\PaytrClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DPaymentVerification extends PaytrClient
{
    use ReadsCallbackInput;

    private Request $request;

    private ?string $merchantOid;

    private ?string $status;

    /**
     * PayTR'nin gönderdiği ham değer (kuruş cinsinden, örn. "3456"). Hash bu değerle hesaplanır.
     */
    private ?string $totalAmount;

    private ?string $hash;

    private ?int $failedReasonCode;

    private ?string $failedReasonMessage;

    private ?int $testMode;

    private ?string $paymentType;

    private ?string $currency;

    private ?int $paymentAmount;

    private ?string $uToken;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->setup();
    }

    private function setup(): void
    {
        $this->merchantOid = $this->stringInput($this->request, 'merchant_oid');
        $this->status = $this->stringInput($this->request, 'status');
        $this->totalAmount = $this->stringInput($this->request, 'total_amount');
        $this->hash = $this->stringInput($this->request, 'hash');
        $this->failedReasonCode = $this->intInput($this->request, 'failed_reason_code');
        // PayTR alanı failed_reason_msg olarak gönderir; eski anahtar geriye dönük uyumluluk için okunur.
        $this->failedReasonMessage = $this->stringInput($this->request, 'failed_reason_msg')
            ?? $this->stringInput($this->request, 'failed_reason_message');
        $this->testMode = $this->intInput($this->request, 'test_mode');
        $this->paymentType = $this->stringInput($this->request, 'payment_type');
        $this->currency = $this->stringInput($this->request, 'currency');
        $this->paymentAmount = $this->intInput($this->request, 'payment_amount');
        $this->uToken = $this->stringInput($this->request, 'utoken');
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    public function getMerchantOid(): ?string
    {
        return $this->merchantOid;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getTotalAmount(): ?float
    {
        return $this->amountToFloat($this->totalAmount);
    }

    public function getHash(): ?string
    {
        return $this->hash;
    }

    public function getFailedReasonCode(): ?int
    {
        return $this->failedReasonCode;
    }

    public function getFailedReasonMessage(): ?string
    {
        return $this->failedReasonMessage;
    }

    public function getTestMode(): ?int
    {
        return $this->testMode;
    }

    public function getPaymentType(): ?string
    {
        return $this->paymentType;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function getPaymentAmount(): ?int
    {
        return $this->paymentAmount;
    }

    public function getUToken(): ?string
    {
        return $this->uToken;
    }

    public function verifyRequest(): bool
    {
        return $this->hashMatches($this->merchantOid, $this->status, $this->totalAmount, $this->hash);
    }

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    public function getProcessedResponse(): Response
    {
        return response('OK', Response::HTTP_OK);
    }
}
