
@if($order->refunds->isNotEmpty())

    <section class="om-detail-card">

        <h3>
            <i class="bi bi-arrow-return-left"></i>
            Refund Management
        </h3>

        @foreach(
            $order->refunds->sortByDesc('refund_id')
            as $refund
        )

            @php
                $refundColors = [
                    'requested' => 'warning',
                    'approved' => 'primary',
                    'processing' => 'info',
                    'completed' => 'success',
                    'rejected' => 'danger',
                    'failed' => 'danger'
                ];

                $refundColor =
                    $refundColors[$refund->status]
                    ?? 'secondary';
            @endphp

            <div class="border rounded-3 p-3 mb-3">

                <div class="d-flex justify-content-between
                            align-items-center mb-3">

                    <strong>
                        Refund #{{ $refund->refund_id }}
                    </strong>

                    <span class="badge text-bg-{{ $refundColor }}">

                        {{ ucfirst($refund->status) }}

                    </span>

                </div>

                <div class="om-detail-row">

                    <span>Refund Number</span>

                    <strong style="overflow-wrap: anywhere;">

                        {{ $refund->refund_number }}

                    </strong>

                </div>

                <div class="om-detail-row">

                    <span>Refund Amount</span>

                    <strong class="text-danger">

                        RM {{ number_format(
                            $refund->amount,
                            2
                        ) }}

                    </strong>

                </div>

                <div class="om-detail-row">

                    <span>Requested At</span>

                    <strong>

                        {{ $refund->created_at?->format(
                            'd M Y, h:i A'
                        ) }}

                    </strong>

                </div>

                <div class="mt-3">

                    <small class="text-muted">
                        Customer Refund Reason
                    </small>

                    <div class="bg-light rounded p-3 mt-2">

                        {{ $refund->reason }}

                    </div>

                </div>

                @if($refund->reviewed_at)

                    <hr>

                    <div class="om-detail-row">

                        <span>Reviewed By</span>

                        <strong>

                            {{ $refund->reviewer?->name
                                ?? 'Unknown' }}

                        </strong>

                    </div>

                    <div class="om-detail-row">

                        <span>Reviewed At</span>

                        <strong>

                            {{ $refund->reviewed_at->format(
                                'd M Y, h:i A'
                            ) }}

                        </strong>

                    </div>

                @endif

                @if($refund->admin_note)

                    <div class="mt-3">

                        <small class="text-muted">
                            Admin Note
                        </small>

                        <div class="bg-light rounded p-3 mt-2">

                            {{ $refund->admin_note }}

                        </div>

                    </div>

                @endif

                @if(
                    $refund->status === 'requested' &&
                    $paymentRole === 'superadmin'
                )

                    <hr>

                    <form method="POST"
                          action="{{ route(
                              'superadmin.refund.review',
                              $refund->refund_id
                          ) }}"
                          class="om-refund-review-form">

                        @csrf

                        <div class="mb-3">

                            <label class="form-label">
                                Review Decision
                            </label>

                            <select name="decision"
                                    class="form-select"
                                    required>

                                <option value="">
                                    Select Decision
                                </option>

                                <option value="approved">
                                    Approve Refund
                                </option>

                                @if(
                                    $order->status !== 'cancelled'
                                )

                                    <option value="rejected">
                                        Reject Refund
                                    </option>

                                @endif

                            </select>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Admin Note
                            </label>

                            <textarea
                                name="admin_note"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                placeholder="Enter review notes..."
                            ></textarea>

                            <small class="text-muted">

                                Required when rejecting a refund.

                            </small>

                        </div>

                        <div class="alert alert-info">

                            <i class="bi bi-info-circle"></i>

                            Approved test refunds are automatically
                            processed by the system.

                            <small class="d-block mt-1">
                                Test mode — no actual funds are transferred.
                            </small>

                        </div>

                        <button type="submit"
                                class="pm-primary-btn">

                            <i class="bi bi-check2-circle"></i>

                            Confirm Decision

                        </button>

                    </form>

                @elseif($refund->status === 'requested')
                    <div class="alert alert-warning mt-3">
                        Awaiting Superadmin approval.
                    </div>
                
                @elseif(
                    in_array(
                        $refund->status,
                        ['approved', 'processing'],
                        true
                    )
                )

                    <div class="alert alert-info mt-3">

                        <strong>
                            Refund Processing
                        </strong>

                        <p class="mb-0 mt-2">
                            Order fulfilment remains suspended
                            until the refund simulation is completed.
                        </p>

                    </div>

                    @if(
                        $paymentRole === 'superadmin' &&
                        config('billplz.sandbox') === true
                    )

                        <form
                            method="POST"
                            action="{{ route(
                                'superadmin.refund.resume',
                                $refund->refund_id
                            ) }}"
                            class="mt-3"
                            onsubmit="return confirm(
                                'Resume this existing test refund simulation?'
                            );"
                        >

                            @csrf

                            <button
                                type="submit"
                                class="pm-primary-btn"
                            >

                                <i class="bi bi-arrow-repeat"></i>

                                Resume Test Refund

                            </button>

                        </form>

                    @endif
                @elseif($refund->status === 'completed')

                    <div class="alert alert-success mt-3">
                        <strong>
                            <i class="bi bi-check-circle"></i>
                            Refund Completed

                            @if(
                                in_array(
                                    $refund->refund_method,
                                    ['sandbox_manual', 'sandbox_automatic'],
                                    true
                                )
                            )
                                <small class="d-block fw-normal mt-1">
                                    Test simulation — no funds transferred.
                                </small>
                            @endif
                        </strong>
                    </div>

                    <div class="om-detail-row">
                        <span>Refund Method</span>
                        <strong>
                            {{ ucwords(str_replace(
                                '_',
                                ' ',
                                $refund->refund_method ?? 'unknown'
                            )) }}
                        </strong>
                    </div>

                    <div class="om-detail-row">
                        <span>Refund Reference</span>
                        <strong style="overflow-wrap: anywhere;">
                            {{ $refund->refund_reference ?? '-' }}
                        </strong>
                    </div>

                    <div class="om-detail-row">
                        <span>Completed By</span>
                        <strong>
                            {{ $refund->completedBy?->name
                                ?? 'Unknown' }}
                        </strong>
                    </div>

                    <div class="om-detail-row">
                        <span>Completed At</span>
                        <strong>
                            {{ $refund->completed_at?->format(
                                'd M Y, h:i A'
                            ) ?? '-' }}
                        </strong>
                    </div>

                    @if(
                        $paymentRole === 'superadmin' &&
                        $order->payment_status === 'refunded' &&
                        in_array(
                            $refund->refund_method,
                            ['sandbox_manual', 'sandbox_automatic'],
                            true
                        ) &&
                        $refund->refund_reference &&
                        $refund->completed_at
                    )

                        <div class="mt-3">

                            <a
                                href="{{ route(
                                    'superadmin.order.refundReceipt',
                                    $order->order_id
                                ) }}"
                                class="pm-outline-btn"
                            >

                                <i class="bi bi-file-earmark-pdf"></i>

                                Download Refund Receipt

                            </a>

                        </div>

                    @endif

                @elseif($refund->status === 'rejected')
                    <div class="alert alert-danger mt-3">

                        This refund request was rejected.

                    </div>
                @endif

            </div>

        @endforeach

    </section>

@endif
