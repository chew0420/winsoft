<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\tbl_payment;
use App\Services\BillplzService;
use App\Http\Controllers\PaymentController;

class ExpirePendingPayments extends Command
{
    protected $signature = 'payments:expire';

    protected $description =
        'Verify and expire unpaid Billplz payments';

    public function handle(
        BillplzService $billplz,
        PaymentController $controller
    ): int {
        if ($billplz->environment() !== 'sandbox') {

            $this->warn(
                'Automatic live payment expiration is disabled.'
            );

            return self::SUCCESS;
        }

        $payments = tbl_payment::where(
            'status',
            'pending'
        )
            ->where('gateway', 'billplz')
            ->where('gateway_environment', 'sandbox')
            ->whereNotNull('gateway_bill_id')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->whereIn('gateway_status', [
                'due',
                'cancellation_requested',
                'deleted'
            ])
            ->whereHas('order', function ($query) {

                $query->where('status', 'pending')
                    ->whereIn('payment_status', [
                        'unpaid',
                        'failed'
                    ]);
            })
            ->orderBy('payment_id')
            ->limit(50)
            ->get();

        if ($payments->isEmpty()) {

            $this->info(
                'No expired pending payments found.'
            );

            return self::SUCCESS;
        }

        $this->info(
            'Checking ' . $payments->count() .
            ' expired payments...'
        );

        $counts = [
            'expired' => 0,
            'paid' => 0,
            'review' => 0,
            'skipped' => 0,
        ];

        foreach ($payments as $payment) {

            try {
                $result = $controller->expirePayment(
                    $payment->payment_id,
                    $billplz
                );

                $counts[$result]++;

                $this->line(
                    'Order #' . $payment->order_id .
                    ': ' . strtoupper($result)
                );

            } catch (\Throwable $e) {

                report($e);

                $counts['review']++;

                $this->error(
                    'Order #' . $payment->order_id .
                    ': Verification failed.'
                );
            }
        }

        $this->newLine();

        $this->table(
            ['Result', 'Count'],
            [
                ['Expired', $counts['expired']],
                ['Paid', $counts['paid']],
                ['Requires Review', $counts['review']],
                ['Skipped', $counts['skipped']],
            ]
        );

        return self::SUCCESS;
    }
}
