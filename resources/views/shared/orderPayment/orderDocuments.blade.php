<style>
    .purchase-document-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 9px 16px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .purchase-document-btn:hover {
        background: #334155;
        color: #ffffff;
        border-color: #334155;
        text-decoration: none;
    }
</style>
@php
    $documentPayments = $order->payments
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

    $documentPayment =
        $documentPayments->count() === 1
            ? $documentPayments->first()
            : null;

    $canDownloadReceipt =
        $documentPayment &&
        in_array(
            $order->payment_status,
            ['paid', 'refunded'],
            true
        );

    $completedDocumentRefunds = $order->refunds
        ->where(
            'payment_id',
            $documentPayment?->payment_id
        )
        ->where('requested_by', $order->user_id)
        ->where('status', 'completed');

    $documentRefund =
        $completedDocumentRefunds->count() === 1
            ? $completedDocumentRefunds->first()
            : null;

    $canDownloadRefundReceipt =
        $order->payment_status === 'refunded' &&
        $documentPayment?->status === 'refunded' &&
        $documentRefund &&
        $documentRefund->refund_reference &&
        $documentRefund->completed_at &&
        (int) round($documentRefund->amount * 100) ===
            (int) round($documentPayment->amount * 100);
@endphp

<div style="
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
">

    <a href="{{ route(
        'customer.order.invoice',
        $order->order_id
    ) }}"
        class="purchase-received-btn">

        Download Invoice

    </a>

    @if($canDownloadReceipt)

        <a href="{{ route(
            'customer.order.receipt',
            $order->order_id
        ) }}"
            class="purchase-received-btn">

            Download Receipt

        </a>

    @endif

    @if($canDownloadRefundReceipt)

        <a href="{{ route(
            'customer.order.refundReceipt',
            $order->order_id
        ) }}"
           class="purchase-received-btn">

            Download Refund Receipt

        </a>

    @endif

</div>
