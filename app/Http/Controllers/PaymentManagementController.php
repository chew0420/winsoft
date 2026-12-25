<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\tbl_user;
use App\Models\tbl_payment;
use App\Services\BillplzService;

class PaymentManagementController extends Controller
{
    private function authorizeEmployee(string $role)
    {
        $roles = [
            'superadmin' => [
                'session' => 'LoggedSuperadmin',
                'database_role' => 'admin'
            ],
            'staff' => [
                'session' => 'LoggedStaff',
                'database_role' => 'staff'
            ],
        ];

        abort_unless(isset($roles[$role]), 403);

        $config = $roles[$role];

        abort_unless(
            session()->has($config['session']),
            403
        );

        $employeeId = session('LoggedUserId');

        abort_unless(
            is_int($employeeId) && $employeeId > 0,
            403
        );

        $employee = tbl_user::where('user_id', $employeeId)
            ->where('email', session($config['session']))
            ->where('role', $config['database_role'])
            ->where('status', 'active')
            ->first();

        abort_unless($employee, 403);

        return $employee;
    }

    public function verify(
        Request $request,
        BillplzService $billplz,
        PaymentController $controller,
        string $role,
        $id
    ) {
        abort_unless(
            filter_var(
                $id,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        $employee = $this->authorizeEmployee($role);

        $payment = tbl_payment::where(
            'gateway',
            'billplz'
        )
            ->where(
                'gateway_environment',
                $billplz->environment()
            )
            ->whereNotNull('gateway_bill_id')
            ->findOrFail($id);

        $returnUrl = $role === 'superadmin'
            ? '/superadmin/orderList'
            : '/staffHomePage';

        try {

            $payment = $controller->synchronizePayment(
                $payment,
                $billplz
            );

            if (
                $payment->gateway_status ===
                    'reconciliation_required'
            ) {
                return redirect($returnUrl)->with(
                    'error',
                    'Payment requires further reconciliation.'
                );
            }

            if ($payment->status === 'completed') {

                return redirect($returnUrl)->with(
                    'success',
                    'Payment verified. Order #' .
                    $payment->order_id .
                    ' has been paid.'
                );
            }

            if ($payment->status === 'expired') {

                return redirect($returnUrl)->with(
                    'success',
                    'Payment verified. This payment has expired.'
                );
            }

            if ($payment->status === 'refunded') {

                return redirect($returnUrl)->with(
                    'success',
                    'This payment is recorded as refunded.'
                );
            }

            return redirect($returnUrl)->with(
                'success',
                'Payment checked. Current status: ' .
                ucfirst($payment->status)
            );

        } catch (\Throwable $e) {

            report($e);

            return redirect($returnUrl)->with(
                'error',
                'Unable to verify payment. Please try again later.'
            );
        }
    }


    public function transactions(Request $request, BillplzService $billplz, string $role, $id) {
        abort_unless(
            filter_var(
                $id,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            ) !== false,
            404
        );

        $this->authorizeEmployee($role);

        $validated = $request->validate([
            'page' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                'max:1000',
                'regex:/\A[1-9][0-9]{0,3}\z/'
            ]
        ]);

        $page = (int) ($validated['page'] ?? 1);

        $payment = tbl_payment::where(
            'gateway',
            'billplz'
        )
            ->where(
                'gateway_environment',
                $billplz->environment()
            )
            ->whereNotNull('gateway_bill_id')
            ->findOrFail($id);

        try {
            $response = $billplz->getTransactions(
                $payment->gateway_bill_id,
                $page
            );

            if (
                ($response['bill_id'] ?? null) !==
                    $payment->gateway_bill_id ||
                !isset($response['transactions']) ||
                !is_array($response['transactions']) ||
                (int) ($response['page'] ?? 0) !== $page
            ) {
                throw new \RuntimeException(
                    'Invalid transaction response.'
                );
            }

            $transactions = collect(
                $response['transactions']
            )->map(function ($transaction) {

                return [
                    'id' => $transaction['id'] ?? '-',

                    'status' =>
                        $transaction['status'] ?? 'unknown',

                    'completed_at' =>
                        $transaction['completed_at'] ?? null,

                    'payment_channel' =>
                        $transaction['payment_channel'] ?? '-',
                ];

            })->values();

            return response()->json([
                'success' => true,
                'payment_id' => $payment->payment_id,
                'bill_id' => $payment->gateway_bill_id,
                'transactions' => $transactions,
                'page' => $page,
                'has_more' => $transactions->count() === 15
            ])->header(
                'Cache-Control',
                'no-store'
            );

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' =>
                    'Unable to retrieve transaction history. Please try again.'
            ], 503);
        }
    }

}
