@php
    $latestRefund = $order->refunds
        ->where('requested_by', $order->user_id)
        ->sortByDesc('refund_id')
        ->first();
        
    $refundRequestCount = $order->refunds->count();

    $maxRefundRequests =
        \App\Models\tbl_order::MAX_REFUND_REQUESTS;

    $remainingRefundRequests = max(
        0,
        $maxRefundRequests - $refundRequestCount
    );

    $refundRequestLimitReached =
        $remainingRefundRequests === 0;

    $hasRefundablePayment = $order->payments
        ->contains(function ($payment) use ($order) {

            return
                $payment->gateway === 'billplz' &&
                $payment->gateway_environment === 'sandbox' &&
                $payment->status === 'completed' &&
                $payment->gateway_bill_id &&
                $payment->paid_at !== null &&
                $payment->verified_at !== null &&
                in_array($payment->gateway_status, [
                    'paid',
                    'reconciliation_required'
                ], true) &&
                (int) round($payment->amount * 100) ===
                    (int) round($order->total_price * 100);

        });

    $hasBlockingRefund = $order->refunds
        ->contains(function ($refund) {
            return $refund->status !== 'rejected';
        });

    $canRequestRefund =
        $order->payment_status === 'paid' &&
        $hasRefundablePayment &&
        !$order->tracking_number &&
        in_array($order->status, [
            'pending',
            'processing',
            'cancelled'
        ], true) &&
        !$hasBlockingRefund &&
        !$refundRequestLimitReached;
@endphp

@if($latestRefund)

    <div style="
        padding: 12px;
        margin-top: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    ">

        <strong>
            Refund Status:
            {{ ucfirst($latestRefund->status) }}
        </strong>
        @if($latestRefund->status === 'requested')
            <p style="color: #b45309; margin-top: 8px;">
                Your refund request is awaiting review.
            </p>
        @elseif($latestRefund->status === 'approved')
            <p style="color: #166534; margin-top: 8px;">
                Your refund request has been approved and is awaiting completion.
            </p>
        @elseif($latestRefund->status === 'processing')
            <p style="color: #2563eb; margin-top: 8px;">
                Your refund is currently being processed.
            </p>
        @elseif($latestRefund->status === 'completed')
            <p style="color: #166534; margin-top: 8px;">
                @if(
                    in_array(
                        $latestRefund->refund_method,
                        ['sandbox_manual', 'sandbox_automatic'],
                        true
                    )
                )
                    Your test refund has been recorded successfully.
                    No actual funds have been transferred.
                @else
                    Your refund has been completed.
                @endif
            </p>

            <p style="font-size: 13px;">
                Refund Reference:
                {{ $latestRefund->refund_reference ?? '-' }}
            </p>

            <p style="font-size: 13px;">
                Completed At:
                {{ $latestRefund->completed_at?->format(
                    'd M Y, h:i A'
                ) ?? '-' }}
            </p>
        @elseif($latestRefund->status === 'failed')
            <p style="color: #dc2626; margin-top: 8px;">
                Your refund requires further verification.
            </p>
        @endif

        <p style="margin: 6px 0;">
            Refund Amount:
            RM {{ number_format(
                $latestRefund->amount,
                2
            ) }}
        </p>

        @if($latestRefund->status === 'rejected')

            <p style="color: #dc2626; margin-top: 8px;">
                Your refund request was rejected.
            </p>

            @if($latestRefund->admin_note)

                <p style="font-size: 13px;">
                    <strong>Rejection Reason:</strong>
                    {{ $latestRefund->admin_note }}
                </p>

            @endif

            @if($refundRequestLimitReached)

                <p style="
                    color: #dc2626;
                    font-size: 13px;
                    margin-top: 8px;
                ">
                    You have reached the maximum number of
                    refund requests for this order.
                    Please contact customer support for
                    further assistance.
                </p>

            @elseif($canRequestRefund)

                <p style="
                    color: #b45309;
                    font-size: 13px;
                    margin-top: 8px;
                ">
                    You may submit one additional refund request.
                </p>

            @else

                <p style="
                    color: #64748b;
                    font-size: 13px;
                    margin-top: 8px;
                ">
                    This order is no longer eligible for
                    another refund request.
                </p>

            @endif

            <p style="
                font-size: 13px;
                color: #64748b;
            ">
                Remaining refund requests:
                {{ $remainingRefundRequests }}
            </p>

        @endif

    </div>

@endif

@if($canRequestRefund)

    <details style="margin-top: 12px;">

        <summary class="purchase-received-btn"
                 style="
                     background: transparent;
                     border: 1px solid #dc2626;
                     color: #dc2626;
                     cursor: pointer;
                 ">

            {{ $refundRequestCount > 0
                ? 'Request Refund Again'
                : 'Request Refund' }}

        </summary>

        <form method="POST"
              action="{{ route(
                  'customer.refund.request',
                  $order->order_id
              ) }}"
              style="margin-top: 12px;"
              onsubmit="return confirm(
                  'Submit a full refund request for this order?'
              );">
       
            @csrf

            <p style="
                font-size: 13px;
                color: #64748b;
                margin-bottom: 10px;
            ">
                Refund request attempts:
                {{ $refundRequestCount }} / {{ $maxRefundRequests }}
                <br>
                Remaining requests:
                {{ $remainingRefundRequests }}
            </p>

            <label>
                Reason for Refund
            </label>

            <textarea
                name="reason"
                required
                minlength="10"
                maxlength="1000"
                rows="4"
                placeholder="Please explain why you are requesting a refund..."
                style="
                    width: 100%;
                    padding: 10px;
                    margin-top: 8px;
                    border: 1px solid #cbd5e1;
                    border-radius: 6px;
                    resize: vertical;
                "
            ></textarea>

            <p style="
                font-size: 13px;
                color: #64748b;
            ">

                Your refund request will be reviewed
                before any payment is returned.

            </p>

            <button
                type="submit"
                class="purchase-received-btn"
            >

                Submit Refund Request

            </button>

        </form>

    </details>

@endif
