@php

    $refundRecords = $order->refunds
        ->sortByDesc('refund_id');

    $displayRefund = $refundRecords
        ->firstWhere('status', 'requested')
        ?? $refundRecords->first();

    $refundBadge = $displayRefund
        ? match ($displayRefund->status) {

            'requested' => [
                'Refund Requested',
                'orange'
            ],

            'approved' => [
                'Refund Approved',
                'blue'
            ],

            'processing' => [
                'Refund Processing',
                'blue'
            ],

            'completed' => [
                'Refund Completed',
                'green'
            ],

            'rejected' => [
                'Refund Rejected',
                'red'
            ],

            'failed' => [
                'Refund Failed',
                'red'
            ],

            default => [
                'Refund — Review Required',
                'dark'
            ]

        }
        : null;

@endphp

@if($refundBadge)

    <div class="mt-2">

        <span class="pm-status pm-{{ $refundBadge[1] }}">

            <span></span>

            {{ $refundBadge[0] }}

        </span>

    </div>

@endif