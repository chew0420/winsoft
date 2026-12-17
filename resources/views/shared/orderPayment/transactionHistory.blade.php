<div class="om-transaction-history mt-3 mb-3"
     data-url="{{ route(
         'orderPayment.transactions',
         [
             'role' => $paymentRole,
             'id' => $payment->payment_id
         ]
     ) }}">

    <button type="button"
            class="pm-outline-btn om-load-transactions">

        <i class="bi bi-clock-history"></i>

        Transaction History

    </button>

    <div class="om-transaction-content mt-3" hidden>

        <div class="om-transaction-message mb-2"></div>

        <div class="table-responsive">

            <table class="table pm-table align-middle">

                <thead>

                    <tr>
                        <th>Transaction ID</th>
                        <th>Status</th>
                        <th>Channel</th>
                        <th>Completed At</th>
                    </tr>

                </thead>

                <tbody class="om-transaction-body">
                </tbody>

            </table>

        </div>

        <div class="d-flex justify-content-between align-items-center gap-2">

            <button type="button"
                    class="pm-outline-btn om-transaction-prev"
                    disabled>
                Previous
            </button>

            <small class="om-transaction-page">
                Page 1
            </small>

            <button type="button"
                    class="pm-outline-btn om-transaction-next"
                    disabled>
                Next
            </button>

        </div>

    </div>

</div>
