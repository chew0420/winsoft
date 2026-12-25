<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\tbl_user;
use App\Models\tbl_order;
use App\Models\tbl_payment;
use App\Services\BillplzService;
use Carbon\Carbon;
use RuntimeException;
use App\Models\tbl_product;

class PaymentController extends Controller
{
    public function callback(
        Request $request,
        BillplzService $billplz
    ) {
        // Read original callback parameters
        parse_str($request->getContent(), $data);

        // Verify Billplz signature
        if (!$billplz->verifyCallbackSignature($data)) {
            return response('Invalid signature', 403);
        }

        $billId = $data['id'] ?? null;

        if (!BillplzService::isValidBillId($billId)) {
            return response('Invalid bill ID', 400);
        }

        $payment = tbl_payment::where(
            'gateway_bill_id',
            $billId
        )
            ->where('gateway', 'billplz')
            ->where(
                'gateway_environment',
                $billplz->environment()
            )
            ->first();

        if (!$payment) {
            return response('Payment not found', 404);
        }

        try {
            $this->synchronizePayment(
                $payment,
                $billplz
            );

            return response('OK', 200);

        } catch (\Throwable $e) {

            report($e);

            return response(
                'Payment verification unavailable',
                503
            );
        }
    }

    public function redirect(
        Request $request,
        BillplzService $billplz
    ) {
        if (!session()->has('LoggedCustomer')) {
            return redirect('/login')->with(
                'fail',
                'Please login to check your payment status.'
            );
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $billId = $request->input('billplz.id');

        if (!BillplzService::isValidBillId($billId)) {
            return redirect('/customer/order')->with(
                'error',
                'Invalid payment reference.'
            );
        }

        $payment = tbl_payment::where(
            'gateway_bill_id',
            $billId
        )
            ->where('gateway', 'billplz')
            ->where(
                'gateway_environment',
                $billplz->environment()
            )
            ->whereHas('order', function ($query) use ($customer) {
                $query->where(
                    'user_id',
                    $customer->user_id
                );
            })
            ->firstOrFail();

        try {
            // Never trust paid=true from the browser.
            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if (
                $payment->status === 'completed' &&
                $payment->gateway_status === 'reconciliation_required'
            ) {
                return redirect('/customer/order')->with(
                    'error',
                    'Payment has been received, but this order requires further verification. Please do not make another payment.'
                );
            }

            if ($payment->status === 'completed') {
                return redirect('/customer/order')->with(
                    'success',
                    'Payment successful! Order #' .
                    $payment->order_id .
                    ' has been confirmed.'
                );
            }

            return redirect('/customer/order?status=to_pay')
                ->with(
                    'error',
                    'Payment has not been completed.'
                );

        } catch (\Throwable $e) {

            report($e);

            return redirect('/customer/order')->with(
                'error',
                'Payment is being verified. Please check again later.'
            );
        }
    }

    public function checkStatus(
        BillplzService $billplz,
        $orderId
    ) {
        abort_unless(
            filter_var(
                $orderId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $order = tbl_order::where(
            'order_id',
            $orderId
        )
            ->where('user_id', $customer->user_id)
            ->firstOrFail();

        $payment = tbl_payment::where(
            'order_id',
            $order->order_id
        )
            ->where('gateway', 'billplz')
            ->where(
                'gateway_environment',
                $billplz->environment()
            )
            ->whereNotNull('gateway_bill_id')
            ->orderByDesc('payment_id')
            ->first();

        if (!$payment) {
            return redirect('/customer/order')->with(
                'error',
                'No payment link is available for this order.'
            );
        }

        try {
            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if (
                $payment->status === 'completed' &&
                $payment->gateway_status === 'reconciliation_required'
            ) {
                return redirect('/customer/order')->with(
                    'error',
                    'Payment has been received, but this order requires further verification. Please do not make another payment.'
                );
            }

            if ($payment->status === 'completed') {
                return redirect('/customer/order')->with(
                    'success',
                    'Payment verified successfully!'
                );
            }

            return redirect('/customer/order')->with(
                'error',
                'Payment is still pending.'
            );

        } catch (\Throwable $e) {

            report($e);

            return redirect('/customer/order')->with(
                'error',
                'Unable to verify payment at the moment.'
            );
        }
    }

    public function synchronizePayment(tbl_payment $payment, BillplzService $billplz): tbl_payment {
        try {
            return $this->synchronizePaymentFromGateway($payment, $billplz);

        } catch (\Throwable $e) {

            try {
                if (
                    $payment->gateway === 'billplz' &&
                    $payment->gateway_environment === $billplz->environment() &&
                    !empty($payment->gateway_bill_id)
                ) {
                    tbl_payment::where('payment_id', $payment->payment_id)
                        ->where('gateway', 'billplz')
                        ->where('gateway_environment', $payment->gateway_environment)
                        ->where('gateway_bill_id', $payment->gateway_bill_id)
                        ->whereIn('status', ['pending', 'failed'])
                        ->whereIn('gateway_status', ['due', 'unknown', 'verification_failed'])
                        ->update([
                            'gateway_status' => 'verification_failed',
                            'failure_reason' => 'Payment verification failed. Further verification is required.'
                        ]);
                }
            } catch (\Throwable $markError) {
                report($markError);
            }

            throw $e;
        }
    }

    private function synchronizePaymentFromGateway(tbl_payment $payment, BillplzService $billplz): tbl_payment {
        if (
            $payment->gateway !== 'billplz' ||
            $payment->gateway_environment !== $billplz->environment()
        ) {
            throw new RuntimeException(
                'Payment environment mismatch.'
            );
        }

        // Retrieve actual payment information from Billplz
        $bill = $billplz->getBill(
            $payment->gateway_bill_id
        );

        if (
            ($bill['id'] ?? null) !== $payment->gateway_bill_id ||
            ($bill['collection_id'] ?? null) !== config('billplz.collection_id')
        ) {
            throw new RuntimeException(
                'Bill information mismatch.'
            );
        }

        $expectedAmount = (int) round(
            $payment->amount * 100
        );

        if (
            (int) ($bill['amount'] ?? -1) !== $expectedAmount
        ) {
            throw new RuntimeException(
                'Bill amount mismatch.'
            );
        }

        $billPaid = $bill['paid'] ?? null;
        $billState = $bill['state'] ?? null;

        if (
            !is_bool($billPaid) ||
            !in_array($billState, ['due', 'paid', 'deleted'], true) ||
            ($billPaid && $billState !== 'paid') ||
            (!$billPaid && $billState === 'paid') ||
            (!$billPaid && (int) ($bill['paid_amount'] ?? -1) !== 0)
        ) {
            throw new RuntimeException(
                'Unexpected Billplz payment status.'
            );
        }

        return DB::transaction(function () use (
            $payment,
            $bill,
            $expectedAmount
        ) {
            // Always lock order before payment
            $order = tbl_order::where(
                'order_id',
                $payment->order_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayment = tbl_payment::where(
                'payment_id',
                $payment->payment_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            // Do not apply an old response to another bill
            if (
                $lockedPayment->gateway_bill_id !== ($bill['id'] ?? null)
            ) {
                throw new RuntimeException(
                    'Payment reference changed.'
                );
            }

            // Idempotency: repeated callbacks cannot process again
            if (
                in_array(
                    $lockedPayment->status,
                    ['completed', 'refunded'],
                    true
                )
            ) {
                return $lockedPayment;
            }

            $orderAmount = (int) round(
                $order->total_price * 100
            );

            if (
                $orderAmount !== $expectedAmount ||
                (int) round($lockedPayment->amount * 100) !== $expectedAmount
            ) {
                throw new RuntimeException(
                    'Order amount mismatch.'
                );
            }

            if ($lockedPayment->gateway_status === 'verification_failed') {
                $lockedPayment->failure_reason = null;
            }

            $cancellationStates = [
                'cancellation_requested',
                'cancellation_verifying',
                'deleted',
                'reconciliation_required',
            ];

            if (
                ($bill['paid'] ?? null) === true ||
                !in_array(
                    $lockedPayment->gateway_status,
                    $cancellationStates,
                    true
                )
            ) {
                $lockedPayment->gateway_status =
                    $bill['state'] ?? 'unknown';
            }

            $lockedPayment->verified_at = now();

            // Successful payment
            if (($bill['paid'] ?? null) === true) {

                if (
                    ($bill['state'] ?? null) !== 'paid' ||
                    (int) ($bill['paid_amount'] ?? -1) !== $expectedAmount ||
                    empty($bill['paid_at'])
                ) {
                    throw new RuntimeException(
                        'Paid amount or payment details mismatch.'
                    );
                }

                // Unexpected payment must be reconciled manually
                if (
                    $order->status === 'cancelled' ||
                    $order->stock_released_at !== null
                ) {
                    $paidAt = Carbon::parse(
                        $bill['paid_at']
                    )->timezone(config('app.timezone'));

                    $lockedPayment->status = 'completed';

                    $lockedPayment->gateway_status =
                        'reconciliation_required';

                    $lockedPayment->payment_date = $paidAt;
                    $lockedPayment->paid_at = $paidAt;
                    $lockedPayment->verified_at = now();

                    $lockedPayment->failure_reason =
                        'Payment received after order cancellation. Refund review required.';

                    $lockedPayment->save();

                    if ($order->payment_status !== 'refunded') {
                        $order->payment_status = 'paid';
                        $order->save();
                    }

                    return $lockedPayment;
                }

                if (
                    $order->payment_status === 'paid' ||
                    $order->payment_status === 'refunded'
                ) {
                    throw new RuntimeException(
                        'Payment requires manual reconciliation.'
                    );
                }

                $paidAt = Carbon::parse(
                    $bill['paid_at']
                )->timezone(config('app.timezone'));

                $lockedPayment->status = 'completed';
                $lockedPayment->paid_at = $paidAt;
                $lockedPayment->payment_date = $paidAt;
                $lockedPayment->failure_reason = null;

                $order->payment_status = 'paid';

                if ($order->status === 'pending') {
                    $order->status = 'processing';
                }

                $order->save();

            } else {
                if (
                    $order->status !== 'cancelled' &&
                    $lockedPayment->status !== 'expired'
                ) {
                    $lockedPayment->status = 'pending';
                }
            }

            $lockedPayment->save();

            return $lockedPayment;

        }, 3);
    }

    public function cancelOrder(Request $request, BillplzService $billplz, $orderId) {
        abort_unless(
            filter_var(
                $orderId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        // Sandbox only
        if ($billplz->environment() !== 'sandbox') {
            abort(503, 'Live cancellation is not enabled.');
        }

        $order = tbl_order::where('order_id', $orderId)
            ->where('user_id', $customer->user_id)
            ->firstOrFail();

        if (
            $order->status !== 'pending' ||
            !in_array($order->payment_status, ['unpaid', 'failed'], true)
        ) {
            return back()->with(
                'error',
                'This order cannot be cancelled.'
            );
        }

        $payment = $order->latestPayment;

        if (
            !$payment ||
            $payment->gateway !== 'billplz' ||
            $payment->gateway_environment !== $billplz->environment() ||
            !$payment->gateway_bill_id
        ) {
            return back()->with(
                'error',
                'This payment requires manual verification.'
            );
        }

        try {
            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if ($payment->status === 'completed') {
                return redirect('/customer/order')->with(
                    'success',
                    'Payment has already been completed.'
                );
            }

            $requested = DB::transaction(function () use (
                $order,
                $payment
            ) {
                $lockedOrder = tbl_order::where(
                    'order_id',
                    $order->order_id
                )
                    ->where('user_id', $order->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPayment = tbl_payment::where(
                    'payment_id',
                    $payment->payment_id
                )
                    ->where('order_id', $lockedOrder->order_id)
                    ->where('gateway', 'billplz')
                    ->where('gateway_environment', $payment->gateway_environment)
                    ->where('gateway_bill_id', $payment->gateway_bill_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $lockedOrder->status !== 'pending' ||
                    $lockedOrder->payment_status === 'paid' ||
                    $lockedPayment->status !== 'pending' ||
                    $lockedPayment->gateway_status !== 'due'
                ) {
                    return false;
                }

                $lockedPayment->gateway_status =
                    'cancellation_requested';

                $lockedPayment->save();

                return true;
            }, 3);

            if (!$requested) {
                return back()->with(
                    'error',
                    'This order is already being processed. Please check its latest status.'
                );
            }

            return $this->processCancellation(
                $request,
                $billplz,
                $orderId
            );

        } catch (\Throwable $e) {

            report($e);

            return back()->with(
                'error',
                'Unable to verify payment. Please try again later.'
            );
        }
    }

    public function processCancellation(Request $request, BillplzService $billplz, $orderId) {
        abort_unless(
            filter_var(
                $orderId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        Log::info('Processing Billplz cancellation', [
            'order_id' => $orderId
        ]);

        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        $order = tbl_order::where('order_id', $orderId)
            ->where('user_id', $customer->user_id)
            ->firstOrFail();

        $payment = $order->latestPayment;

        if (
            !$payment ||
            $payment->gateway !== 'billplz' ||
            $payment->gateway_environment !== $billplz->environment() ||
            !$payment->gateway_bill_id
        ) {
            return back()->with(
                'error',
                'Payment requires manual verification.'
            );
        }

        if ($billplz->environment() !== 'sandbox') {
            abort(503, 'Live cancellation is not enabled.');
        }

        try {
            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if ($payment->status === 'completed') {
                return back()->with(
                    'success',
                    'Payment has already been completed.'
                );
            }

            $claimed = DB::transaction(function () use (
                $order,
                $payment
            ) {
                $lockedOrder = tbl_order::where(
                    'order_id',
                    $order->order_id
                )
                    ->where('user_id', $order->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPayment = tbl_payment::where(
                    'payment_id',
                    $payment->payment_id
                )
                    ->where('order_id', $lockedOrder->order_id)
                    ->where('gateway', 'billplz')
                    ->where('gateway_environment', $payment->gateway_environment)
                    ->where('gateway_bill_id', $payment->gateway_bill_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $lockedOrder->status !== 'pending' ||
                    !in_array(
                        $lockedOrder->payment_status,
                        ['unpaid', 'failed'],
                        true
                    ) ||
                    $lockedPayment->status !== 'pending' ||
                    $lockedPayment->gateway_status !==
                        'cancellation_requested'
                ) {
                    return false;
                }

                $lockedPayment->gateway_status =
                    'cancellation_verifying';

                $lockedPayment->save();

                return true;

            }, 3);

            if (!$claimed) {
                return back()->with(
                    'error',
                    'Cancellation is already being processed.'
                );
            }

            // Verify the current bill status
            $bill = $billplz->getBill(
                $payment->gateway_bill_id
            );

            if (($bill['paid'] ?? null) === true) {

                $this->synchronizePayment(
                    $payment,
                    $billplz
                );

                return back()->with(
                    'success',
                    'Payment has already been completed.'
                );
            }

            if (($bill['state'] ?? null) === 'due') {

                $billplz->deleteBill(
                    $payment->gateway_bill_id
                );
            }

            // Check the bill again after deletion
            $bill = $billplz->getBill(
                $payment->gateway_bill_id
            );

            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if ($payment->status === 'completed') {
                return back()->with(
                    'success',
                    'Payment has already been completed.'
                );
            }

            if (
                ($bill['state'] ?? null) !== 'deleted' ||
                ($bill['paid'] ?? null) !== false ||
                (int) ($bill['paid_amount'] ?? -1) !== 0
            ) {
                throw new RuntimeException(
                    'Bill cancellation could not be confirmed.'
                );
            }

            DB::transaction(function () use (
                $order,
                $payment
            ) {
                $lockedOrder = tbl_order::where(
                    'order_id',
                    $order->order_id
                )
                    ->where('user_id', $order->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPayment = tbl_payment::where(
                    'payment_id',
                    $payment->payment_id
                )
                    ->where('order_id', $lockedOrder->order_id)
                    ->where('gateway', 'billplz')
                    ->where('gateway_environment', $payment->gateway_environment)
                    ->where('gateway_bill_id', $payment->gateway_bill_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $lockedOrder->status === 'pending' &&
                    $lockedOrder->payment_status !== 'paid' &&
                    $lockedPayment->status === 'pending' &&
                    $lockedPayment->gateway_status ===
                        'cancellation_verifying'
                ) {
                    $lockedPayment->gateway_status = 'deleted';

                    $lockedPayment->verified_at = now();

                    $lockedPayment->save();
                }
            }, 3);

            return $this->confirmCancellation(
                $request,
                $billplz,
                $orderId
            );

        } catch (\Throwable $e) {

            report($e);

            tbl_payment::where(
                'payment_id',
                $payment->payment_id
            )
                ->where('status', 'pending')
                ->where(
                    'gateway_status',
                    'cancellation_verifying'
                )
                ->update([
                    'gateway_status' => 'reconciliation_required',
                    'failure_reason' =>
                        'Cancellation requires further verification.'
                ]);

            return back()->with(
                'error',
                'Cancellation requires further verification. Please do not make another payment.'
            );
        }
    }


    private function finalizeCancellation(int $orderId,int $paymentId): bool {
        return DB::transaction(function () use (
            $orderId,
            $paymentId
        ) {
            $order = tbl_order::where(
                'order_id',
                $orderId
            )
                ->lockForUpdate()
                ->firstOrFail();

            $payment = tbl_payment::where(
                'payment_id',
                $paymentId
            )
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->firstOrFail();

            // Prevent duplicate stock restoration
            if (
                $order->status === 'cancelled' &&
                $order->stock_released_at !== null
            ) {
                return true;
            }

            if (
                $order->status !== 'pending' ||
                !in_array(
                    $order->payment_status,
                    ['unpaid', 'failed'],
                    true
                ) ||
                $payment->status !== 'pending' ||
                $payment->gateway_status !== 'deleted' ||
                $order->stock_reserved_at === null ||
                $order->stock_released_at !== null
            ) {
                return false;
            }

            // Ensure no other payment attempt can still be paid
            $otherPayments = tbl_payment::where(
                'order_id',
                $orderId
            )
                ->where('payment_id', '!=', $paymentId)
                ->exists();

            if ($otherPayments) {
                return false;
            }

            $items = json_decode(
                $order->order_items,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (!is_array($items) || empty($items)) {
                throw new RuntimeException(
                    'Invalid order items.'
                );
            }

            $quantities = [];

            foreach ($items as $item) {
                $productId = filter_var(
                    $item['product_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $quantity = filter_var(
                    $item['quantity'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($productId < 1 || $quantity < 1) {
                    throw new RuntimeException(
                        'Invalid stock restoration quantity.'
                    );
                }

                $quantities[$productId] =
                    ($quantities[$productId] ?? 0) + $quantity;
            }

            $products = tbl_product::whereIn(
                'product_id',
                array_keys($quantities)
            )
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            if ($products->count() !== count($quantities)) {
                throw new RuntimeException(
                    'One or more products could not be found.'
                );
            }

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                $product->stock_quantity += $quantity;

                $product->save();
            }

            $order->status = 'cancelled';
            $order->payment_status = 'unpaid';
            $order->stock_released_at = now();

            $order->save();

            $payment->status = 'expired';
            $payment->gateway_status = 'deleted';
            $payment->failure_reason =
                'Order cancelled before payment.';

            $payment->save();

            return true;

        }, 3);
    }


    public function confirmCancellation(Request $request, BillplzService $billplz, $orderId) {
        abort_unless(
            filter_var(
                $orderId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );
        
        if (!session()->has('LoggedCustomer')) {
            return redirect('/login');
        }

        $customer = tbl_user::where('user_id', session('LoggedUserId'))
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        if (!$customer) {
            return redirect('/login');
        }

        // Sandbox only
        if ($billplz->environment() !== 'sandbox') {
            abort(503, 'Live cancellation is not enabled.');
        }

        $order = tbl_order::where('order_id', $orderId)
            ->where('user_id', $customer->user_id)
            ->firstOrFail();

        if ($order->status === 'cancelled') {
            return back()->with(
                'success',
                'This order has already been cancelled.'
            );
        }

        if (
            $order->status !== 'pending' ||
            !in_array(
                $order->payment_status,
                ['unpaid', 'failed'],
                true
            )
        ) {
            return back()->with(
                'error',
                'This order cannot be cancelled.'
            );
        }

        $payment = $order->latestPayment;

        if (
            !$payment ||
            $payment->gateway !== 'billplz' ||
            $payment->gateway_environment !==
                $billplz->environment() ||
            !$payment->gateway_bill_id ||
            $payment->gateway_status !== 'deleted'
        ) {
            return back()->with(
                'error',
                'Cancellation verification is not ready.'
            );
        }

        try {
            // Verify latest payment status
            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if ($payment->status === 'completed') {
                return back()->with(
                    'error',
                    'Payment has been received. Cancellation cannot proceed.'
                );
            }

            $bill = $billplz->getBill(
                $payment->gateway_bill_id
            );

            if (
                ($bill['id'] ?? null) !==
                    $payment->gateway_bill_id ||
                ($bill['state'] ?? null) !== 'deleted' ||
                ($bill['paid'] ?? null) !== false ||
                (int) ($bill['paid_amount'] ?? -1) !== 0 ||
                (int) ($bill['amount'] ?? -1) !==
                    (int) round($payment->amount * 100)
            ) {
                return back()->with(
                    'error',
                    'Bill cancellation has not been confirmed.'
                );
            }

            // Check bank transactions
            $transactions = $billplz->getTransactions(
                $payment->gateway_bill_id
            );

            if (
                ($transactions['bill_id'] ?? null) !==
                    $payment->gateway_bill_id ||
                !isset($transactions['transactions']) ||
                !is_array($transactions['transactions']) ||
                (string) ($transactions['page'] ?? '') !== '1'
            ) {
                throw new RuntimeException(
                    'Invalid transaction response.'
                );
            }

            // Only allow automatic cancellation
            // when no bank transaction exists.
            if (!empty($transactions['transactions'])) {

                tbl_payment::where(
                    'payment_id',
                    $payment->payment_id
                )
                    ->where('status', 'pending')
                    ->where('gateway_status', 'deleted')
                    ->update([
                        'gateway_status' =>
                            'reconciliation_required',

                        'failure_reason' =>
                            'Bank transaction history requires manual review.'
                    ]);

                return back()->with(
                    'error',
                    'Bank transaction verification is required.'
                );
            }

            // Restore reserved stock and cancel order
            $cancelled = $this->finalizeCancellation(
                $order->order_id,
                $payment->payment_id
            );

            if (!$cancelled) {
                return back()->with(
                    'error',
                    'Unable to finalize cancellation.'
                );
            }

            return redirect('/customer/order?status=cancelled')
                ->with(
                    'success',
                    'Order cancelled successfully.'
                );

        } catch (\Throwable $e) {

            report($e);

            return back()->with(
                'error',
                'Unable to confirm cancellation. Please try again later.'
            );
        }
    }


    public function expirePayment(int $paymentId, BillplzService $billplz): string {
        if ($billplz->environment() !== 'sandbox') {
            return 'skipped';
        }

        $payment = tbl_payment::findOrFail($paymentId);

        if (
            $payment->status !== 'pending' ||
            $payment->gateway !== 'billplz' ||
            $payment->gateway_environment !==
                $billplz->environment() ||
            !$payment->gateway_bill_id ||
            !$payment->expires_at ||
            $payment->expires_at->isFuture()
        ) {
            return 'skipped';
        }

        try {
            // Verify actual payment status before expiration
            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if ($payment->status === 'completed') {
                return 'paid';
            }

            $claimed = DB::transaction(function () use (
                $payment
            ) {
                $order = tbl_order::where(
                    'order_id',
                    $payment->order_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPayment = tbl_payment::where(
                    'payment_id',
                    $payment->payment_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $order->status !== 'pending' ||
                    !in_array(
                        $order->payment_status,
                        ['unpaid', 'failed'],
                        true
                    ) ||
                    $lockedPayment->status !== 'pending' ||
                    !$lockedPayment->expires_at ||
                    $lockedPayment->expires_at->isFuture() ||
                    !in_array(
                        $lockedPayment->gateway_status,
                        ['due', 'cancellation_requested', 'deleted'],
                        true
                    )
                ) {
                    return false;
                }

                $lockedPayment->gateway_status =
                    'cancellation_verifying';

                $lockedPayment->save();

                return true;

            }, 3);

            if (!$claimed) {
                return 'skipped';
            }

            $bill = $billplz->getBill(
                $payment->gateway_bill_id
            );

            if (($bill['paid'] ?? null) === true) {
                $this->synchronizePayment(
                    $payment,
                    $billplz
                );

                return 'paid';
            }

            // Close the unpaid bill
            if (($bill['state'] ?? null) === 'due') {
                $billplz->deleteBill(
                    $payment->gateway_bill_id
                );
            }

            $payment = $this->synchronizePayment(
                $payment,
                $billplz
            );

            if ($payment->status === 'completed') {
                return 'paid';
            }

            $bill = $billplz->getBill(
                $payment->gateway_bill_id
            );

            if (
                ($bill['id'] ?? null) !==
                    $payment->gateway_bill_id ||
                ($bill['collection_id'] ?? null) !==
                    config('billplz.collection_id') ||
                ($bill['state'] ?? null) !== 'deleted' ||
                ($bill['paid'] ?? null) !== false ||
                (int) ($bill['paid_amount'] ?? -1) !== 0 ||
                (int) ($bill['amount'] ?? -1) !==
                    (int) round($payment->amount * 100)
            ) {
                throw new RuntimeException(
                    'Payment expiration could not be verified.'
                );
            }

            $transactions = $billplz->getTransactions(
                $payment->gateway_bill_id
            );

            if (
                ($transactions['bill_id'] ?? null) !==
                    $payment->gateway_bill_id ||
                !isset($transactions['transactions']) ||
                !is_array($transactions['transactions']) ||
                (string) ($transactions['page'] ?? '') !== '1' ||
                !empty($transactions['transactions'])
            ) {
                throw new RuntimeException(
                    'Bank transaction requires manual review.'
                );
            }

            $ready = DB::transaction(function () use (
                $payment
            ) {
                $order = tbl_order::where(
                    'order_id',
                    $payment->order_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPayment = tbl_payment::where(
                    'payment_id',
                    $payment->payment_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $order->status !== 'pending' ||
                    !in_array(
                        $order->payment_status,
                        ['unpaid', 'failed'],
                        true
                    ) ||
                    $lockedPayment->status !== 'pending' ||
                    $lockedPayment->gateway_status !==
                        'cancellation_verifying'
                ) {
                    return false;
                }

                $lockedPayment->gateway_status = 'deleted';
                $lockedPayment->verified_at = now();
                $lockedPayment->save();

                return true;

            }, 3);

            if (!$ready) {
                return 'skipped';
            }

            $cancelled = $this->finalizeCancellation(
                $payment->order_id,
                $payment->payment_id
            );

            if (!$cancelled) {
                return 'review';
            }

            tbl_payment::where(
                'payment_id',
                $paymentId
            )
                ->where('status', 'expired')
                ->where('gateway_status', 'deleted')
                ->update([
                    'failure_reason' =>
                        'Payment expired before completion.'
                ]);

            return 'expired';

        } catch (\Throwable $e) {

            report($e);

            tbl_payment::where(
                'payment_id',
                $paymentId
            )
                ->where('status', 'pending')
                ->where(
                    'gateway_status',
                    'cancellation_verifying'
                )
                ->update([
                    'gateway_status' =>
                        'reconciliation_required',
                    'failure_reason' =>
                        'Payment expiration requires verification.'
                ]);

            return 'review';
        }
    }

}