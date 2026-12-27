<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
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
           
            $refundHistory = $order->refunds()->get();

            $hasBlockingRefund = $refundHistory->contains(
                function ($refund) {
                    return $refund->status !== 'rejected';
                }
            );

            if ($hasBlockingRefund) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'An existing refund record prevents a new refund request.'
                ]);
            }

            if (
                $refundHistory->count() >=
                tbl_order::MAX_REFUND_REQUESTS
            ) {
                throw ValidationException::withMessages([
                    'reason' =>
                        'You have reached the maximum number of refund requests for this order. Please contact customer support for further assistance.'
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

            // Automatically complete approved sandbox simulations
            if ($validated['decision'] === 'approved') {

                $this->completeRefundSimulation(
                    $order,
                    $payment,
                    $refund,
                    $admin
                );

            }

        }, 3);

        if ($validated['decision'] === 'approved') {

            Log::info('Automatic refund simulation completed', [
                'refund_id' => $refundId,
                'admin_id' => $admin->user_id,
                'mode' => 'sandbox_automatic',
                'states' => [
                    'requested',
                    'approved',
                    'processing',
                    'completed'
                ]
            ]);

            $message =
                'Refund approved and test simulation completed successfully.';

        } else {

            $message =
                'Refund request rejected successfully.';

        }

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


    public function resumeRefundSimulation(
        Request $request,
        $refundId
    ) {
        abort_unless(
            (int) $refundId > 0,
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
                ->where(
                    'payment_id',
                    $payment->payment_id
                )
                ->where(
                    'requested_by',
                    $order->user_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            $this->completeRefundSimulation(
                $order,
                $payment,
                $refund,
                $admin
            );

        }, 3);

        Log::info('Existing sandbox refund simulation resumed', [
            'refund_id' => $refundId,
            'admin_id' => $admin->user_id
        ]);

        return back()->with(
            'success',
            'Existing refund simulation completed successfully.'
        );
    }

    private function completeRefundSimulation(
        tbl_order $order,
        tbl_payment $payment,
        tbl_refund $refund,
        tbl_user $admin
    ): void {

        // Keep existing sandbox-only protection
        $this->ensureSandboxRefund();

        // Only approved or processing test records
        if (
            !in_array(
                $refund->status,
                ['approved', 'processing'],
                true
            ) ||
            !in_array(
                $refund->refund_method,
                [null, 'sandbox_manual', 'sandbox_automatic'],
                true
            )
        ) {

            throw ValidationException::withMessages([
                'refund' =>
                    'This refund is not eligible for simulation.'
            ]);
        }

        // Reuse existing payment and refund validation
        $this->validateRefundPayment(
            $order,
            $payment,
            $refund
        );

        // Automatically enter processing status
        $refund->status = 'processing';

        $refund->refund_method = 'sandbox_automatic';

        $refund->save();

        // Generate a unique test reference
        $reference =
            'TEST-AUTO-' .
            $refund->refund_id . '-' .
            Str::uuid();

        // Restore eligible reserved stock
        try {

            $this->restoreRefundStock($order);

        } catch (RuntimeException $e) {

            report($e);

            throw ValidationException::withMessages([
                'refund' =>
                    'Refund simulation could not be completed. Inventory records require review.'
            ]);

        }

        // Update local test order record
        $order->status = 'cancelled';

        $order->payment_status = 'refunded';

        $order->save();

        // Update local sandbox payment record only
        $payment->status = 'refunded';

        $payment->gateway_status = 'refunded';

        $payment->failure_reason = null;

        $payment->save();

        // Complete the local refund simulation
        $refund->status = 'completed';

        $refund->refund_method = 'sandbox_automatic';

        $refund->refund_reference = $reference;

        $refund->completed_by = $admin->user_id;

        $refund->completed_at = now();

        $refund->save();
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