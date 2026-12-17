<?php

namespace App\Services;

use App\Models\tbl_payment;
use App\Models\tbl_order;

class OrderPaymentService
{
    public static function environment(): string
    {
        return config('billplz.sandbox')
            ? 'sandbox'
            : 'production';
    }

    public static function reviewStatuses(): array {
        return [
            'creating',
            'creation_unknown',
            'cancellation_requested',
            'cancellation_verifying',
            'reconciliation_required',
            'verification_failed'
        ];
    }

    public static function paymentQuery()
    {
        return tbl_payment::where(
            'gateway',
            'billplz'
        )
            ->where(
                'gateway_environment',
                self::environment()
            );
    }

    public static function statistics(): array
    {
        $base = self::paymentQuery();

        return [
            'environment' => self::environment(),

            'received_amount' => (clone $base)
                ->where('status', 'completed')
                ->sum('amount'),

            'completed' => (clone $base)
                ->where('status', 'completed')
                ->count(),

            'pending' => (clone $base)
                ->where('status', 'pending')
                ->count(),

            'expired' => (clone $base)
                ->where('status', 'expired')
                ->count(),

            'refunded' => (clone $base)
                ->where('status', 'refunded')
                ->count(),

            'review' => self::reviewOrderIds()->count(),
        ];
    }

    
    public static function reviewOrderIds(){
        $gatewayReviewIds = self::paymentQuery()
            ->where(function ($query) {

                $query->whereIn(
                    'gateway_status',
                    self::reviewStatuses()
                )
                ->orWhere(function ($q) {

                    $q->where('status', 'pending')
                        ->where(
                            'gateway_status',
                            'deleted'
                        );

                });

            })
            ->select('order_id');

        return tbl_order::where(function ($query) use (
            $gatewayReviewIds
        ) {

            $query->whereIn(
                'order_id',
                $gatewayReviewIds
            )

            // Cancelled order with received payment
            ->orWhere(function ($q) {

                $q->where('status', 'cancelled')
                    ->where('payment_status', 'paid');

            })

            // Paid order without verified gateway payment
            ->orWhere(function ($q) {

                $q->where('payment_status', 'paid')
                    ->whereDoesntHave(
                        'payments',
                        function ($payment) {

                            $payment->where(
                                'gateway',
                                'billplz'
                            )
                            ->where(
                                'gateway_environment',
                                self::environment()
                            )
                            ->where(
                                'status',
                                'completed'
                            )
                            ->where(
                                'gateway_status',
                                'paid'
                            )
                            ->whereNotNull(
                                'verified_at'
                            )
                            ->whereColumn(
                                'tbl_payment.amount',
                                'tbl_order.total_price'
                            );
                        }
                    );
            });

        })->select('order_id');
    }

}
