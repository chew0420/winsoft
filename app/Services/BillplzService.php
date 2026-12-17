<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use RuntimeException;
use InvalidArgumentException;

class BillplzService
{
    protected string $baseUrl;

    protected string $apiKey;

    protected string $collectionId;

    protected string $xSignatureKey;

    protected bool $sandbox;

    public function __construct()
    {
        $this->sandbox = (bool) config('billplz.sandbox');

        $this->baseUrl = rtrim(
            $this->sandbox
                ? config('billplz.sandbox_url')
                : config('billplz.production_url'),
            '/'
        );

        $this->apiKey = (string) config('billplz.api_key');

        $this->collectionId = (string) config('billplz.collection_id');

        $this->xSignatureKey = (string) config('billplz.x_signature_key');

        if (
            empty($this->apiKey) ||
            empty($this->collectionId) ||
            empty($this->xSignatureKey)
        ) {
            throw new RuntimeException(
                'Billplz configuration is incomplete.'
            );
        }
    }

    protected function client(): PendingRequest
    {
        return Http::withBasicAuth($this->apiKey, '')
            ->acceptJson()
            ->asForm()
            ->connectTimeout(10)
            ->timeout(30);
    }

    public function environment(): string
    {
        return $this->sandbox
            ? 'sandbox'
            : 'production';
    }

    public function getCollection(): array
    {
        return $this->client()
            ->get(
                $this->baseUrl .
                '/v3/collections/' .
                rawurlencode($this->collectionId)
            )
            ->throw()
            ->json();
    }

    public function createBill(
        string $name,
        string $email,
        int $amountInSen,
        string $description,
        string $callbackUrl,
        string $redirectUrl,
        string $reference
    ): array {
        if ($amountInSen <= 0) {
            throw new InvalidArgumentException(
                'Payment amount must be greater than zero.'
            );
        }

        return $this->client()
            ->post($this->baseUrl . '/v3/bills', [
                'collection_id' => $this->collectionId,
                'name' => $name,
                'email' => $email,
                'amount' => $amountInSen,
                'description' => $description,
                'callback_url' => $callbackUrl,
                'redirect_url' => $redirectUrl,
                'reference_1_label' => 'Order Reference',
                'reference_1' => $reference,
                'deliver' => false,
            ])
            ->throw()
            ->json();
    }

    public function getBill(string $billId): array
    {
        return $this->client()
            ->get(
                $this->baseUrl .
                '/v3/bills/' .
                rawurlencode($billId)
            )
            ->throw()
            ->json();
    }

    public function deleteBill(string $billId): bool
    {
        return $this->client()
            ->delete(
                $this->baseUrl .
                '/v3/bills/' .
                rawurlencode($billId)
            )
            ->throw()
            ->successful();
    }

    public function verifyCallbackSignature(array $data): bool
    {
        $signature = $data['x_signature'] ?? null;

        if (
            !is_string($signature) ||
            !preg_match('/^[a-f0-9]{64}$/i', $signature)
        ) {
            return false;
        }

        unset($data['x_signature']);

        ksort($data, SORT_STRING | SORT_FLAG_CASE);

        $parts = [];

        foreach ($data as $key => $value) {
            if (!is_scalar($value) && $value !== null) {
                return false;
            }

            $parts[] = $key . (string) $value;
        }

        $source = implode('|', $parts);

        $expected = hash_hmac(
            'sha256',
            $source,
            $this->xSignatureKey
        );

        return hash_equals(
            $expected,
            strtolower($signature)
        );
    }

    public function getTransactions(string $billId, int $page = 1): array {
        return $this->client()
            ->get(
                $this->baseUrl .
                '/v3/bills/' .
                rawurlencode($billId) .
                '/transactions',
                [
                    'page' => $page
                ]
            )
            ->throw()
            ->json();
    }
}