<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use App\Models\tbl_user;
use App\Models\tbl_order;
use App\Models\tbl_payment;
use App\Models\tbl_refund;
use App\Models\tbl_product;
use RuntimeException;

class RefundController extends Controller
{
    public function requestRefund(
        Request $request,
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

        $customerId = session('LoggedUserId');

        abort_unless(
            is_int($customerId) && $customerId > 0,
            403
        );

        $customer = tbl_user::where(
            'user_id',
            $customerId
        )
            ->where('email', session('LoggedCustomer'))
            ->where('role', 'customer')
            ->where('status', 'active')
            ->first();

        abort_unless($customer, 403);

        $validated = $request->validate([
            'reason' => [
                'bail',
                'required',
                'string',
                'min:10',
                'max:1000',
                'regex:/[^\s\p{Z}\p{C}]/u',
                'not_regex:/\x00/'
            ]
        ]);

        DB::transaction(function () use (
            $customer,
            $orderId,
            $validated
        ) {

            $order = tbl_order::where(
                'order_id',
                $orderId
            )
                ->where(
                    'user_id',
                    $customer->user_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $order->payment_status !== 'paid' ||
                !in_array(
                    $order->status,
                    ['pending', 'processing', 'cancelled'],
                    true
                ) ||
                $order->tracking_number
            ) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'This order is not eligible for a refund request.'
                ]);
            }

            $payments = tbl_payment::where(
                'order_id',
                $order->order_id
            )
                ->where('gateway', 'billplz')
                ->where(
                    'gateway_environment',
                    'sandbox'
                )
                ->where('status', 'completed')
                ->whereNotNull('gateway_bill_id')
                ->whereNotNull('paid_at')
                ->whereNotNull('verified_at')
                ->whereIn('gateway_status', [
                    'paid',
                    'reconciliation_required'
                ])
                ->lockForUpdate()
                ->get();

            if ($payments->count() !== 1) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'This payment requires manual review.'
                ]);
            }

            $payment = $payments->first();

            if (
                (int) round($payment->amount * 100) <= 0 ||
                (int) round($payment->amount * 100) !==
                (int) round($order->total_price * 100)
            ) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'Payment amount requires manual review.'
                ]);
            }

            $existingRefund = tbl_refund::where(
                'payment_id',
                $payment->payment_id
            )
                ->whereIn('status', [
                    'requested',
                    'approved',
                    'processing',
                    'completed',
                    'failed'
                ])
                ->exists();

            if ($existingRefund) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'A refund record already exists for this payment.'
                ]);
            }

            tbl_refund::create([
                'payment_id' =>
                    $payment->payment_id,

                'requested_by' =>
                    $customer->user_id,

                'refund_number' =>
                    'RF-' . Str::uuid(),

                'amount' =>
                    $payment->amount,

                'reason' =>
                    trim($validated['reason']),

                'status' =>
                    'requested'
            ]);

        }, 3);

        return redirect('/customer/order')
            ->with(
                'success',
                'Your refund request has been submitted successfully.'
            );
    }

    private function authorizeSuperadmin()
    {
        abort_unless(
            session()->has('LoggedSuperadmin'),
            403
        );

        $adminId = session('LoggedUserId');

        abort_unless(
            is_int($adminId) && $adminId > 0,
            403
        );

        $admin = tbl_user::where(
            'user_id',
            $adminId
        )
            ->where('email', session('LoggedSuperadmin'))
            ->where('role', 'admin')
            ->where('status', 'active')
            ->first();

        abort_unless($admin, 403);

        return $admin;
    }


    public function reviewRefund(Request $request,$refundId) {
        abort_unless(
            filter_var(
                $refundId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        $admin = $this->authorizeSuperadmin();

        $validated = $request->validate([
            'decision' => [
                'bail',
                'required',
                'string',
                'in:approved,rejected'
            ],

            'admin_note' => [
                'bail',
                'nullable',
                'required_if:decision,rejected',
                'string',
                'max:1000',
                'regex:/[^\s\p{Z}\p{C}]/u',
                'not_regex:/\x00/'
            ]
        ]);

        DB::transaction(function () use (
            $admin,
            $refundId,
            $validated
        ) {
            $refundSnapshot = tbl_refund::findOrFail(
                $refundId
            );

            $paymentSnapshot = tbl_payment::findOrFail(
                $refundSnapshot->payment_id
            );

            // Lock order first
            $order = tbl_order::where(
                'order_id',
                $paymentSnapshot->order_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            // Lock payment second
            $payment = tbl_payment::where(
                'payment_id',
                $paymentSnapshot->payment_id
            )
                ->where('order_id', $order->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock refund third
            $refund = tbl_refund::where(
                'refund_id',
                $refundId
            )
                ->where('payment_id', $payment->payment_id)
                ->where('requested_by', $order->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($refund->status !== 'requested') {
                throw ValidationException::withMessages([
                    'refund' =>
                        'This refund request has already been reviewed.'
                ]);
            }

            if (
                $order->payment_status !== 'paid' ||
                $payment->status !== 'completed' ||
                $payment->gateway !== 'billplz' ||
                $payment->gateway_environment !== 'sandbox' ||
                !$payment->gateway_bill_id ||
                !$payment->paid_at ||
                !$payment->verified_at ||
                !in_array(
                    $payment->gateway_status,
                    ['paid', 'reconciliation_required'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'refund' =>
                        'The original payment requires verification.'
                ]);
            }

            if (
                (int) round($refund->amount * 100) <= 0 ||
                (int) round($payment->amount * 100) <= 0 ||
                (int) round($refund->amount * 100) !==
                (int) round($payment->amount * 100) ||
                (int) round($payment->amount * 100) !==
                (int) round($order->total_price * 100)
            ) {
                throw ValidationException::withMessages([
                    'refund' =>
                        'Refund amount does not match the payment.'
                ]);
            }

            if ($validated['decision'] === 'approved') {

                if (
                    !in_array(
                        $order->status,
                        ['pending', 'processing', 'cancelled'],
                        true
                    ) ||
                    $order->tracking_number
                ) {
                    throw ValidationException::withMessages([
                        'refund' =>
                            'This order is no longer eligible for this refund workflow.'
                    ]);
                }
            }

            if (
                $validated['decision'] === 'rejected' &&
                $order->status === 'cancelled'
            ) {
                throw ValidationException::withMessages([
                    'refund' =>
                        'A paid cancelled order requires financial reconciliation.'
                ]);
            }

            $refund->status = $validated['decision'];

            $adminNote = trim(
                $validated['admin_note'] ?? ''
            );

            $refund->admin_note = $adminNote !== ''
                ? $adminNote
                : null;

            $refund->reviewed_by = $admin->user_id;

            $refund->reviewed_at = now();

            $refund->save();

        }, 3);

        $message = $validated['decision'] === 'approved'
            ? 'Refund request approved successfully.'
            : 'Refund request rejected successfully.';

        return back()->with('success', $message);
    }

    private function ensureSandboxRefund(): void
    {
        abort_unless(
            config('billplz.sandbox') === true,
            503,
            'Live refund processing is not enabled.'
        );
    }


    public function startRefundProcessing(Request $request,$refundId) {
        abort_unless(
            filter_var(
                $refundId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        $admin = $this->authorizeSuperadmin();

        $this->ensureSandboxRefund();

        DB::transaction(function () use (
            $admin,
            $refundId
        ) {
            $refundSnapshot = tbl_refund::findOrFail(
                $refundId
            );

            $paymentSnapshot = tbl_payment::findOrFail(
                $refundSnapshot->payment_id
            );

            $order = tbl_order::where(
                'order_id',
                $paymentSnapshot->order_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $payment = tbl_payment::where(
                'payment_id',
                $paymentSnapshot->payment_id
            )
                ->where('order_id', $order->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $refund = tbl_refund::where(
                'refund_id',
                $refundId
            )
                ->where('payment_id', $payment->payment_id)
                ->where('requested_by', $order->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($refund->status !== 'approved') {

                throw ValidationException::withMessages([
                    'refund' =>
                        'Only approved refunds can be processed.'
                ]);
            }

            $this->validateRefundPayment(
                $order,
                $payment,
                $refund
            );

            $refund->status = 'processing';

            $refund->refund_method = 'sandbox_manual';

            $refund->save();

            Log::info('Sandbox refund processing started', [
                'refund_id' => $refund->refund_id,
                'order_id' => $order->order_id,
                'admin_id' => $admin->user_id
            ]);

        }, 3);

        return back()->with(
            'success',
            'Refund processing has started.'
        );
    }


    private function validateRefundPayment(tbl_order $order, tbl_payment $payment, tbl_refund $refund): void {
        if (
            $order->payment_status !== 'paid' ||
            !in_array(
                $order->status,
                ['pending', 'processing', 'cancelled'],
                true
            ) ||
            $order->tracking_number ||
            $payment->status !== 'completed' ||
            $payment->gateway !== 'billplz' ||
            $payment->gateway_environment !== 'sandbox' ||
            !$payment->gateway_bill_id ||
            !$payment->paid_at ||
            !$payment->verified_at ||
            !$refund->reviewed_by ||
            !$refund->reviewed_at ||
            !in_array(
                $payment->gateway_status,
                ['paid', 'reconciliation_required'],
                true
            )
        ) {

            throw ValidationException::withMessages([
                'refund' =>
                    'The order or payment is not eligible for refund completion.'
            ]);
        }

        $refundAmount = (int) round(
            $refund->amount * 100
        );

        $paymentAmount = (int) round(
            $payment->amount * 100
        );

        $orderAmount = (int) round(
            $order->total_price * 100
        );

        if (
            $refundAmount <= 0 ||
            $refundAmount !== $paymentAmount ||
            $paymentAmount !== $orderAmount
        ) {

            throw ValidationException::withMessages([
                'refund' =>
                    'Refund amount does not match the original payment.'
            ]);
        }

        // Multiple payment records require manual review.
        $paymentCount = tbl_payment::where(
            'order_id',
            $order->order_id
        )->count();

        if ($paymentCount !== 1) {

            throw ValidationException::withMessages([
                'refund' =>
                    'Multiple payment records require manual reconciliation.'
            ]);
        }

        $otherRefund = tbl_refund::where(
            'payment_id',
            $payment->payment_id
        )
            ->where('refund_id', '!=', $refund->refund_id)
            ->whereIn('status', [
                'requested',
                'approved',
                'processing',
                'completed',
                'failed'
            ])
            ->exists();

        if ($otherRefund) {

            throw ValidationException::withMessages([
                'refund' =>
                    'Another refund record requires review.'
            ]);
        }
    }


    public function completeRefund(Request $request, $refundId) {
        abort_unless(
            filter_var(
                $refundId,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        $admin = $this->authorizeSuperadmin();

        $this->ensureSandboxRefund();

        $validated = $request->validate([
            'refund_reference' => [
                'bail',
                'required',
                'string',
                'min:5',
                'max:120',
                'regex:/\A[A-Za-z0-9_-]+\z/'
            ],

            'confirm_refund' => [
                'required',
                'accepted'
            ]
        ]);

        $reference = 'TEST-' . strtoupper(
            trim($validated['refund_reference'])
        );

        try {

            DB::transaction(function () use (
                $admin,
                $refundId,
                $reference
            ) {

                $refundSnapshot = tbl_refund::findOrFail(
                    $refundId
                );

                $paymentSnapshot = tbl_payment::findOrFail(
                    $refundSnapshot->payment_id
                );

                // Lock order first
                $order = tbl_order::where(
                    'order_id',
                    $paymentSnapshot->order_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                // Lock payment second
                $payment = tbl_payment::where(
                    'payment_id',
                    $paymentSnapshot->payment_id
                )
                    ->where('order_id', $order->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Lock refund third
                $refund = tbl_refund::where(
                    'refund_id',
                    $refundId
                )
                    ->where('payment_id', $payment->payment_id)
                    ->where('requested_by', $order->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($refund->status === 'completed') {

                    throw ValidationException::withMessages([
                        'refund' =>
                            'This refund has already been completed.'
                    ]);
                }

                if ($refund->status !== 'processing') {

                    throw ValidationException::withMessages([
                        'refund' =>
                            'Refund must be in processing status.'
                    ]);
                }

                $this->validateRefundPayment(
                    $order,
                    $payment,
                    $refund
                );

                $duplicateReference = tbl_refund::where(
                    'refund_reference',
                    $reference
                )
                    ->where('refund_id', '!=', $refundId)
                    ->exists();

                if ($duplicateReference) {

                    throw ValidationException::withMessages([
                        'refund_reference' =>
                            'This refund reference has already been used.'
                    ]);
                }

                // Restore inventory only if it has not
                // previously been released.
                $this->restoreRefundStock($order);

                // Update order
                $order->status = 'cancelled';

                $order->payment_status = 'refunded';

                $order->save();

                // Update local payment record
                $payment->status = 'refunded';

                $payment->gateway_status = 'refunded';

                $payment->failure_reason = null;

                $payment->save();

                // Update refund record
                $refund->status = 'completed';

                $refund->refund_method = 'sandbox_manual';

                $refund->refund_reference = $reference;

                $refund->completed_by = $admin->user_id;

                $refund->completed_at = now();

                $refund->save();

            }, 3);

        } catch (QueryException $e) {

            if (
                (int) ($e->errorInfo[1] ?? 0) === 1062 &&
                str_contains(
                    $e->getMessage(),
                    'tbl_refund_refund_reference_unique'
                )
            ) {

                throw ValidationException::withMessages([
                    'refund_reference' =>
                        'This refund reference has already been used.'
                ]);
            }

            throw $e;
        }

        Log::info('Sandbox refund completed', [
            'refund_id' => $refundId,
            'admin_id' => $admin->user_id,
            'reference' => $reference
        ]);

        return back()->with(
            'success',
            'Sandbox refund completed successfully.'
        );
    }


    private function restoreRefundStock(tbl_order $order): void {
        // Stock has already been restored.
        if ($order->stock_released_at !== null) {
            return;
        }

        if ($order->stock_reserved_at === null) {

            throw new RuntimeException(
                'Stock reservation record is missing.'
            );
        }

        $items = json_decode(
            $order->order_items,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($items) || empty($items)) {

            throw new RuntimeException(
                'Invalid order item information.'
            );
        }

        $quantities = [];

        foreach ($items as $item) {

            if (!is_array($item)) {

                throw new RuntimeException(
                    'Invalid order item.'
                );
            }

            $productId = filter_var(
                $item['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $quantity = filter_var(
                $item['quantity'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $productId === false ||
                $productId <= 0 ||
                $quantity === false ||
                $quantity <= 0
            ) {

                throw new RuntimeException(
                    'Invalid product ID or quantity.'
                );
            }

            $quantities[$productId] =
                ($quantities[$productId] ?? 0) +
                $quantity;
        }

        ksort($quantities);

        $products = tbl_product::whereIn(
            'product_id',
            array_keys($quantities)
        )
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('product_id');

        if (
            $products->count() !==
            count($quantities)
        ) {

            throw new RuntimeException(
                'One or more products could not be found.'
            );
        }

        foreach ($quantities as $productId => $quantity) {

            $products[$productId]->increment(
                'stock_quantity',
                $quantity
            );
        }

        $order->stock_released_at = now();
    }

}