<?php

namespace App\Http\Controllers;

use App\Models\tbl_user;
use App\Models\tbl_order;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderDocumentController extends Controller
{
    private function getCustomer()
    {
        abort_unless(
            session()->has('LoggedCustomer'),
            403
        );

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

        return $customer;
    }

    private function getOrder($orderId)
    {
        $customer = $this->getCustomer();

        return tbl_order::where(
            'order_id',
            $orderId
        )
            ->where('user_id', $customer->user_id)
            ->with([
                'user',
                'payments',
                'refunds'
            ])
            ->firstOrFail();
    }

    private function getVerifiedPayment($order)
    {
        $payments = $order->payments
            ->filter(function ($payment) use ($order) {

                return
                    $payment->gateway === 'billplz' &&
                    in_array(
                        $payment->gateway_environment,
                        ['sandbox', 'production'],
                        true
                    ) &&
                    in_array(
                        $payment->status,
                        ['completed', 'refunded'],
                        true
                    ) &&
                    in_array(
                        $payment->gateway_status,
                        [
                            'paid',
                            'refunded',
                            'reconciliation_required'
                        ],
                        true
                    ) &&
                    $payment->gateway_bill_id &&
                    $payment->paid_at &&
                    $payment->verified_at &&
                    (int) round($payment->amount * 100) ===
                        (int) round($order->total_price * 100);

            });

        abort_unless(
            $payments->count() === 1,
            403,
            'A unique verified payment record is required.'
        );

        return $payments->first();
    }

    private function getOrderItems($order): array
    {
        $items = json_decode(
            $order->order_items,
            true
        );

        abort_unless(
            is_array($items) && !empty($items),
            422,
            'Order item information is unavailable.'
        );

        return $items;
    }

    private function downloadDocument(
        $order,
        string $type,
        string $filename,
        $payment = null,
        $refund = null
    ) {
        $items = $this->getOrderItems($order);

        $subtotal = collect($items)->sum(
            function ($item) {

                return (float) (
                    $item['subtotal'] ??
                    (
                        ($item['unit_price'] ?? 0) *
                        ($item['quantity'] ?? 0)
                    )
                );

            }
        );

        $otherCharges = round(
            (float) $order->total_price - $subtotal,
            2
        );

        $isSandbox =
            $payment?->gateway_environment === 'sandbox' ||
            in_array(
                $refund?->refund_method,
                ['sandbox_manual', 'sandbox_automatic'],
                true
            ) ||
            $order->payments->contains(
                'gateway_environment',
                'sandbox'
            );

        $pdf = Pdf::loadView(
            'shared.documents.orderDocument',
            [
                'order' => $order,
                'type' => $type,
                'payment' => $payment,
                'refund' => $refund,
                'items' => $items,
                'subtotal' => $subtotal,
                'otherCharges' => $otherCharges,
                'isSandbox' => $isSandbox
            ]
        );

        $pdf->setPaper('a4', 'portrait');

        $pdf->setOptions([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans'
        ]);

        return $pdf->download($filename)
            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            );
    }

    public function invoice($orderId)
    {
        $order = $this->getOrder($orderId);

        return $this->downloadDocument(
            $order,
            'invoice',
            'Winsoft-Invoice-' . $order->order_id . '.pdf'
        );
    }

    public function receipt($orderId)
    {
        $order = $this->getOrder($orderId);

        abort_unless(
            in_array(
                $order->payment_status,
                ['paid', 'refunded'],
                true
            ),
            403,
            'Payment receipt is not available.'
        );

        $payment = $this->getVerifiedPayment($order);

        return $this->downloadDocument(
            $order,
            'receipt',
            'Winsoft-Receipt-' . $payment->payment_id . '.pdf',
            $payment
        );
    }

    public function refundReceipt($orderId)
    {
        $order = $this->getOrder($orderId);

        return $this->downloadRefundReceiptForOrder(
            $order
        );
    }

    public function superadminRefundReceipt($orderId)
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
            ->where(
                'email',
                session('LoggedSuperadmin')
            )
            ->where('role', 'admin')
            ->where('status', 'active')
            ->first();

        abort_unless($admin, 403);

        $order = tbl_order::where(
                'order_id',
                $orderId
            )
            ->with([
                'user',
                'payments',
                'refunds'
            ])
            ->firstOrFail();

        return $this->downloadRefundReceiptForOrder(
            $order,
            true
        );
    }

    private function downloadRefundReceiptForOrder(
        $order,
        bool $sandboxOnly = false
    ) {

        abort_unless(
            $order->payment_status === 'refunded',
            403,
            'Refund receipt is not available.'
        );

        $payment = $this->getVerifiedPayment($order);

        $refunds = $order->refunds
            ->where('payment_id', $payment->payment_id)
            ->where('requested_by', $order->user_id)
            ->where('status', 'completed');

        abort_unless(
            $refunds->count() === 1,
            403,
            'A completed refund record is required.'
        );

        $refund = $refunds->first();

        if ($sandboxOnly) {

            abort_unless(
                $payment->gateway_environment === 'sandbox' &&
                in_array(
                    $refund->refund_method,
                    [
                        'sandbox_manual',
                        'sandbox_automatic'
                    ],
                    true
                ),
                403,
                'Only test refund receipts are available here.'
            );

        }

        abort_unless(
            $payment->status === 'refunded' &&
            $refund->refund_reference &&
            $refund->completed_at &&
            (int) round($refund->amount * 100) ===
                (int) round($payment->amount * 100),
            403,
            'Refund information requires verification.'
        );

        return $this->downloadDocument(
            $order,
            'refund',
            'Winsoft-Refund-' . $refund->refund_id . '.pdf',
            $payment,
            $refund
        );
    }
}
