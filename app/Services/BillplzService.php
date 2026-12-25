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

    public static function isAllowedNewAmount(int $amountInSen): bool
    {
        return $amountInSen >= config('billplz.min_amount_sen', 100)
            && $amountInSen <= config('billplz.max_amount_sen', 3000000);
    }

    public static function isValidBillId($billId): bool
    {
        return is_string($billId)
            && preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $billId) === 1;
    }

    private function validateBillId(string $billId): void
    {
        if (!self::isValidBillId($billId)) {
            throw new InvalidArgumentException(
                'Invalid Billplz bill ID.'
            );
        }
    }

    private function validateBillResponse(
        array $bill,
        ?string $expectedBillId = null
    ): void {

        $billId = $bill['id'] ?? null;
        $amount = $bill['amount'] ?? null;
        $paidAmount = $bill['paid_amount'] ?? null;
        $paid = $bill['paid'] ?? null;
        $state = $bill['state'] ?? null;

        if (
            !self::isValidBillId($billId) ||
            ($expectedBillId !== null && $billId !== $expectedBillId) ||
            ($bill['collection_id'] ?? null) !== $this->collectionId ||
            !is_int($amount) ||
            $amount <= 0 ||
            !is_int($paidAmount) ||
            $paidAmount < 0 ||
            !is_bool($paid) ||
            !in_array($state, ['due', 'paid', 'deleted'], true)
        ) {
            throw new RuntimeException(
                'Invalid Billplz response data.'
            );
        }

        if (
            ($paid && $state !== 'paid') ||
            (!$paid && $state === 'paid') ||
            ($paid && $paidAmount !== $amount) ||
            (!$paid && $paidAmount !== 0)
        ) {
            throw new RuntimeException(
                'Inconsistent Billplz payment information.'
            );
        }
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
        if (!self::isAllowedNewAmount($amountInSen)) {
            throw new InvalidArgumentException(
                'Payment amount is outside the permitted transaction limit.'
            );
        }

        $bill = $this->client()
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
            $this->validateBillResponse($bill);

            if (
                $bill['amount'] !== $amountInSen ||
                $bill['paid'] !== false ||
                $bill['state'] !== 'due' ||
                !is_string($bill['url'] ?? null) ||
                empty($bill['url'])
            ) {
                throw new RuntimeException(
                    'Unexpected Billplz bill creation response.'
                );
            }

            return $bill;
    }

    public function getBill(string $billId): array
    {
        $this->validateBillId($billId);

        $bill = $this->client()
            ->get(
                $this->baseUrl .
                '/v3/bills/' .
                rawurlencode($billId)
            )
            ->throw()
            ->json();

        $this->validateBillResponse(
            $bill,
            $billId
        );

        return $bill;
    }

    public function deleteBill(string $billId): bool
    {
        $this->validateBillId($billId);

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

        if (!is_string($signature) || !preg_match('/^[a-f0-9]{64}$/i', $signature)) {
            return false;
        }

        unset($data['x_signature']);

        $parts = [];

        foreach ($data as $key => $value) {
            if (!is_scalar($value) && $value !== null) {
                return false;
            }

            $parts[] = $key . (string) $value;
        }

        sort($parts, SORT_STRING | SORT_FLAG_CASE);

        $source = implode('|', $parts);

        $expected = hash_hmac('sha256', $source, $this->xSignatureKey);

        return hash_equals($expected, strtolower($signature));
    }

    public function getTransactions(
        string $billId,
        int $page = 1
    ): array {

        $this->validateBillId($billId);

        if ($page < 1 || $page > 1000) {
            throw new InvalidArgumentException(
                'Invalid transaction page number.'
            );
        }

        $response = $this->client()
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

        if (
            ($response['bill_id'] ?? null) !== $billId ||
            ($response['page'] ?? null) !== $page ||
            !is_array($response['transactions'] ?? null) ||
            !array_is_list($response['transactions']) ||
            count($response['transactions']) > 15
        ) {
            throw new RuntimeException(
                'Invalid transaction response.'
            );
        }

        foreach ($response['transactions'] as $transaction) {

            if (
                !is_array($transaction) ||
                !is_string($transaction['id'] ?? null) ||
                trim($transaction['id']) === '' ||
                strlen($transaction['id']) > 150 ||
                !in_array(
                    $transaction['status'] ?? null,
                    ['pending', 'completed', 'failed'],
                    true
                ) ||
                (
                    isset($transaction['completed_at']) &&
                    !is_string($transaction['completed_at'])
                ) ||
                (
                    isset($transaction['payment_channel']) &&
                    !is_string($transaction['payment_channel'])
                )
            ) {
                throw new RuntimeException(
                    'Invalid transaction information.'
                );
            }
        }

        return $response;
    }
}