<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Winsoft Solutions - Order Document</title>

    <style>

        @page {
            margin: 35px;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #17243d;
            margin: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }

        .company-subtitle {
            font-size: 10px;
            color: #64748b;
            letter-spacing: 4px;
            margin-top: 4px;
        }

        .document-title {
            font-size: 19px;
            font-weight: bold;
        }

        .document-number {
            color: #64748b;
            margin-top: 6px;
        }

        .header-line {
            height: 3px;
            background: #17243d;
            margin: 20px 0;
        }

        .sandbox-notice {
            background: #fff4e5;
            border: 1px solid #f0c36d;
            color: #92400e;
            padding: 12px;
            text-align: center;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .info-table td {
            width: 50%;
            vertical-align: top;
            padding: 8px 15px 8px 0;
        }

        .section-label {
            font-size: 10px;
            color: #64748b;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .info-row {
            margin: 5px 0;
            line-height: 1.6;
            overflow-wrap: break-word;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .items-table th {
            background: #17243d;
            color: #ffffff;
            padding: 12px 10px;
            text-align: left;
            font-size: 10px;
        }

        .items-table td {
            padding: 13px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .items-table tr {
            page-break-inside: avoid;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: #64748b;
        }

        .text-green {
            color: #166534;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .summary-table td {
            padding: 8px;
        }

        .total-row td {
            background: #17243d;
            color: #ffffff;
            font-size: 15px;
            font-weight: bold;
            padding: 16px 10px;
        }

        .detail-box {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 15px;
            margin: 20px 0;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .detail-table td {
            padding: 8px 0;
            vertical-align: top;
        }

        .detail-table td:first-child {
            width: 35%;
            color: #64748b;
        }

        .notice {
            margin-top: 20px;
            padding: 12px;
            background: #fff4e5;
            color: #92400e;
            line-height: 1.6;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            color: #64748b;
            font-size: 10px;
            line-height: 1.7;
        }

    </style>

</head>

<body>

    @php
        $documentTitle = match($type) {
            'receipt' => 'PAYMENT RECEIPT',
            'refund' => 'REFUND RECEIPT',
            default => 'ORDER INVOICE'
        };

        $documentNumber = match($type) {
            'receipt' => 'REC-' . str_pad(
                $payment->payment_id,
                6,
                '0',
                STR_PAD_LEFT
            ),

            'refund' => $refund->refund_number,

            default => 'INV-' . str_pad(
                $order->order_id,
                6,
                '0',
                STR_PAD_LEFT
            )
        };
    @endphp

    <table class="header-table">

        <tr>

            <td>

                <div class="company-name">
                    WINSOFT
                </div>

                <div class="company-subtitle">
                    SOLUTIONS
                </div>

            </td>

            <td class="text-right">

                <div class="document-title">
                    {{ $documentTitle }}
                </div>

                <div class="document-number">
                    {{ $documentNumber }}
                </div>

            </td>

        </tr>

    </table>

    <div class="header-line"></div>

    @if($isSandbox)

        <div class="sandbox-notice">

            SANDBOX — TEST DOCUMENT

            <br>

            Not valid as proof of real payment
            or refund.

        </div>

    @endif

    <table class="info-table">

        <tr>

            <td>

                <div class="section-label">
                    BILL TO
                </div>

                <div class="info-row">

                    <strong>
                        {{ $order->user?->name ?? 'Customer' }}
                    </strong>

                </div>

                <div class="info-row">

                    {{ $order->user?->email ?? '-' }}

                </div>

                <div class="info-row">

                    {{ $order->shipping_address ?? '-' }}

                </div>

            </td>

            <td>

                <div class="section-label">
                    ORDER INFORMATION
                </div>

                <div class="info-row">

                    Order ID:
                    #{{ $order->order_id }}

                </div>

                <div class="info-row">

                    Order Date:

                    {{ $order->order_date?->format(
                        'd M Y, h:i A'
                    ) ?? '-' }}

                </div>

                <div class="info-row">

                    Payment Method:

                    {{ strtoupper(
                        $order->payment_method ?? '-'
                    ) }}

                </div>

                <div class="info-row">

                    Order Status:

                    {{ ucfirst($order->status) }}

                </div>

                <div class="info-row">

                    Recorded Payment Status:

                    {{ ucfirst($order->payment_status) }}

                </div>

            </td>

        </tr>

    </table>

    @if($type !== 'refund')

        <table class="items-table">

            <thead>

                <tr>

                    <th>Product</th>

                    <th>Unit Price</th>

                    <th>Quantity</th>

                    <th>Subtotal</th>

                </tr>

            </thead>

            <tbody>

                @foreach($items as $item)

                    <tr>

                        <td>

                            {{ $item['product_name']
                                ?? 'Unknown Product' }}

                        </td>

                        <td>

                            RM {{ number_format(
                                $item['unit_price'] ?? 0,
                                2
                            ) }}

                        </td>

                        <td>

                            {{ $item['quantity'] ?? 0 }}

                        </td>

                        <td>

                            RM {{ number_format(
                                $item['subtotal'] ??
                                (
                                    ($item['unit_price'] ?? 0) *
                                    ($item['quantity'] ?? 0)
                                ),
                                2
                            ) }}

                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

        <table class="summary-table">

            <tr>

                <td width="60%"></td>

                <td>Subtotal</td>

                <td class="text-right">

                    RM {{ number_format(
                        $subtotal,
                        2
                    ) }}

                </td>

            </tr>

            <tr>

                <td></td>

                <td>Shipping / Adjustments</td>

                <td class="text-right">

                    RM {{ number_format(
                        $otherCharges,
                        2
                    ) }}

                </td>

            </tr>

            <tr class="total-row">

                <td colspan="2">

                    {{ $type === 'receipt'
                        ? 'TOTAL PAID'
                        : 'ORDER TOTAL' }}

                </td>

                <td class="text-right">

                    RM {{ number_format(
                        $type === 'receipt'
                            ? $payment->amount
                            : $order->total_price,
                        2
                    ) }}

                </td>

            </tr>

        </table>

    @endif

    @if($type === 'receipt')

        <div class="detail-box">

            <div class="section-label">
                PAYMENT INFORMATION
            </div>

            <table class="detail-table">

                @foreach([

                    'Payment Gateway' =>
                        ucfirst($payment->gateway),

                    'Payment ID' =>
                        '#'.$payment->payment_id,

                    'Transaction ID' =>
                        $payment->transaction_id,

                    'Billplz Bill ID' =>
                        $payment->gateway_bill_id,

                    'Paid At' =>
                        $payment->paid_at?->format(
                            'd M Y, h:i A'
                        ),

                    'Verified At' =>
                        $payment->verified_at?->format(
                            'd M Y, h:i A'
                        ),

                    'Payment Status' =>
                        ucfirst($payment->status)

                ] as $label => $value)

                    <tr>

                        <td>{{ $label }}</td>

                        <td>{{ $value ?? '-' }}</td>

                    </tr>

                @endforeach

            </table>

        </div>

        @if($order->payment_status === 'refunded')

            <div class="notice">

                This document records the original payment.
                A subsequent refund has been recorded.
                Please refer to the Refund Receipt.

            </div>

        @elseif($order->status === 'cancelled')

            <div class="notice">

                Payment was recorded for a cancelled order.
                This order requires financial reconciliation.

            </div>

        @endif

    @elseif($type === 'refund')

        <div class="detail-box">

            <div class="section-label">
                REFUND INFORMATION
            </div>

            <table class="detail-table">

                @foreach([

                    'Original Payment ID' =>
                        '#'.$payment->payment_id,

                    'Original Payment' =>
                        'RM '.number_format(
                            $payment->amount,
                            2
                        ),

                    'Original Transaction ID' =>
                        $payment->transaction_id,

                    'Refund Number' =>
                        $refund->refund_number,

                    'Refund Reference' =>
                        $refund->refund_reference,

                    'Refund Method' =>
                        ucwords(str_replace(
                            '_',
                            ' ',
                            $refund->refund_method ?? '-'
                        )),

                    'Refund Completed At' =>
                        $refund->completed_at?->format(
                            'd M Y, h:i A'
                        ),

                    'Refund Status' =>
                        ucfirst($refund->status)

                ] as $label => $value)

                    <tr>

                        <td>{{ $label }}</td>

                        <td>{{ $value ?? '-' }}</td>

                    </tr>

                @endforeach

            </table>

        </div>

        <table class="summary-table">

            <tr class="total-row">

                <td>
                    {{ $isSandbox
                        ? 'TOTAL SIMULATED REFUND'
                        : 'TOTAL REFUNDED' }}
                </td>

                <td class="text-right">

                    RM {{ number_format(
                        $refund->amount,
                        2
                    ) }}

                </td>

            </tr>

        </table>

    @else

        <div class="notice">

            This invoice is an order summary
            and does not constitute proof of payment.

        </div>

    @endif

    <div class="footer">

        <strong>

            Thank you for choosing Winsoft Solutions.

        </strong>

        <br>

        Computer-generated document.
        No signature required.

        <br>

        Generated on:

        {{ now()->format('d M Y, h:i A') }}

        <br>

        Not a validated MyInvois e-Invoice.

    </div>

</body>

</html>
