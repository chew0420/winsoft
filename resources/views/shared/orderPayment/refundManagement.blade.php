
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

                        <div class="alert alert-warning">

                            Approval does not return money
                            to the customer automatically.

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
                
                @elseif($refund->status === 'approved')
                    <div class="alert alert-info mt-3">
                        Refund approved.
                        Awaiting refund processing.
                    </div>
                    @if(
                        $paymentRole === 'superadmin' &&
                        config('billplz.sandbox')
                    )
                        <form method="POST"
                            action="{{ route(
                                'superadmin.refund.process',
                                $refund->refund_id
                            ) }}"
                            class="mt-3"
                            onsubmit="return confirm(
                                'Start processing this sandbox refund?'
                            );">

                            @csrf
                            <button type="submit"
                                    class="pm-primary-btn">

                                <i class="bi bi-arrow-repeat"></i>

                                Start Refund Processing
                            </button>
                        </form>
                    @endif
                
                @elseif($refund->status === 'processing')
                    <div class="alert alert-info mt-3">
                        <strong>Refund Processing</strong>
                        <p class="mb-0 mt-2">
                            Order fulfilment remains suspended
                            until the refund is completed.
                        </p>
                    </div>

                    @if(
                        $paymentRole === 'superadmin' &&
                        config('billplz.sandbox')
                    )

                        <form method="POST"
                            action="{{ route(
                                'superadmin.refund.complete',
                                $refund->refund_id
                            ) }}"
                            class="mt-3"
                            onsubmit="return confirm(
                                'Complete this sandbox refund and restore eligible stock?'
                            );">
                            @csrf

                            <div class="alert alert-warning">
                                <strong>SANDBOX REFUND</strong>
                                <p class="mb-0 mt-2">
                                    This action simulates a completed
                                    refund. No real money will be
                                    transferred to the customer.
                                </p>
                            </div>

                            <div class="om-detail-row mb-3">
                                <span>Refund Amount</span>
                                <strong class="text-danger">
                                    RM {{ number_format(
                                        $refund->amount,
                                        2
                                    ) }}
                                </strong>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Test Refund Reference
                                </label>
                                <input type="text"
                                    name="refund_reference"
                                    class="form-control"
                                    minlength="5"
                                    maxlength="120"
                                    pattern="[A-Za-z0-9_-]+"
                                    placeholder="Example: REFUND001"
                                    required>
                                <small class="text-muted">
                                    The system will add a TEST prefix.
                                </small>
                            </div>
                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    name="confirm_refund"
                                    value="1"
                                    class="form-check-input"
                                    id="confirmRefund{{ $refund->refund_id }}"
                                    required
                                >
                                <label class="form-check-label"
                                    for="confirmRefund{{ $refund->refund_id }}">
                                    I confirm that this is a simulated
                                    sandbox refund.
                                </label>
                            </div>
                            <button type="submit"
                                    class="pm-primary-btn">
                                <i class="bi bi-check2-circle"></i>
                                Complete Sandbox Refund
                            </button>
                        </form>
                    @else
                        <p class="text-muted">
                            Awaiting Superadmin refund confirmation.
                        </p>
                    @endif
                
                @elseif($refund->status === 'completed')

                    <div class="alert alert-success mt-3">
                        <strong>
                            <i class="bi bi-check-circle"></i>
                            {{ $refund->refund_method === 'sandbox_manual'
                                ? 'Sandbox Refund Completed'
                                : 'Refund Completed' }}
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

                @elseif($refund->status === 'rejected')
                    <div class="alert alert-danger mt-3">

                        This refund request was rejected.

                    </div>
                @endif

            </div>

        @endforeach

    </section>

@endif
