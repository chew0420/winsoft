<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class tbl_order extends Model
{
    public const MAX_REFUND_REQUESTS = 2;

    protected $table = 'tbl_order';

    protected $primaryKey = 'order_id';

    protected $casts = [
        'total_price' => 'decimal:2',
        'order_date' => 'datetime',
        'stock_reserved_at' => 'datetime',
        'stock_released_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(
            tbl_user::class,
            'user_id',
            'user_id'
        );
    }

    public function payments()
    {
        return $this->hasMany(
            tbl_payment::class,
            'order_id',
            'order_id'
        );
    }

    public function latestPayment()
    {
        return $this->hasOne(
            tbl_payment::class,
            'order_id',
            'order_id'
        )->latestOfMany('payment_id');
    }

    public function orderStatusNotice($checkedAt = null): ?array
    {
        $checkedAt = $checkedAt ?? now();

        if ($this->payment_status === 'refunded') {

            return [
                'label' => 'Refunded',
                'message' =>
                    'A refund has been recorded for this order.'
            ];

        }

        // Reuse eagerly loaded payment records
        if ($this->relationLoaded('latestPayment')) {

            $payment = $this->latestPayment;

        } elseif ($this->relationLoaded('payments')) {

            $payment = $this->payments
                ->sortByDesc('payment_id')
                ->first();

        } else {

            $payment = $this->latestPayment;

        }

        // Confirmed cancelled orders
        if ($this->status === 'cancelled') {

            if ($this->payment_status === 'paid') {

                return [
                    'label' => 'Cancelled',
                    'message' =>
                        'Payment was recorded for a cancelled order. Further verification is required.'
                ];
            }

            if ($payment && $payment->status === 'expired') {

                if (
                    $payment->failure_reason ===
                        'Payment expired before completion.'
                ) {

                    return [
                        'label' => 'Expired',
                        'message' =>
                            'This order was cancelled because the payment window expired.'
                    ];
                }

                if (
                    $payment->failure_reason ===
                        'Order cancelled before payment.'
                ) {

                    return [
                        'label' => 'Cancelled',
                        'message' =>
                            'This order was cancelled before payment.'
                    ];
                }
            }

            return [
                'label' => 'Cancelled',
                'message' =>
                    'This order has been cancelled.'
            ];
        }

        // Pending orders requiring further verification
        if (
            $this->status === 'pending' &&
            in_array(
                $this->payment_status,
                ['unpaid', 'failed'],
                true
            ) &&
            $payment
        ) {

            if (
                in_array(
                    $payment->gateway_status,
                    [
                        'cancellation_requested',
                        'cancellation_verifying',
                        'deleted'
                    ],
                    true
                )
            ) {

                return [
                    'label' => 'Awaiting Verification',
                    'message' =>
                        'Order cancellation is awaiting confirmation.'
                ];
            }

            if (
                $payment->status === 'expired' ||
                (
                    $payment->expires_at &&
                    $payment->expires_at->lte($checkedAt)
                )
            ) {

                return [
                    'label' => 'Awaiting Verification',
                    'message' =>
                        'The payment window has expired. The order is awaiting confirmation.'
                ];
            }

            if (
                $payment->gateway_status ===
                    'reconciliation_required'
            ) {

                return [
                    'label' => 'Awaiting Verification',
                    'message' =>
                        'The recorded payment status requires further verification.'
                ];
            }
        }

        return null;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function scopeRefundedOrders($query)
    {
        return $query->where(
            'payment_status',
            'refunded'
        );
    }

    public function scopeWithoutRecordedRefund($query)
    {
        return $query->where(function ($status) {

            $status->where(
                'payment_status',
                '!=',
                'refunded'
            )
            ->orWhereNull('payment_status');

        });
    }

    public function scopePendingRefundReview($query)
    {
        return $query->whereHas(
            'refunds',
            function ($refund) {

                $refund->where(
                    'tbl_refund.status',
                    'requested'
                );

            }
        );
    }

    public function refunds()
    {
        return $this->hasManyThrough(
            tbl_refund::class,
            tbl_payment::class,
            'order_id',
            'payment_id',
            'order_id',
            'payment_id'
        );
    }
}