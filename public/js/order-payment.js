document.querySelectorAll(
    '.om-transaction-history'
).forEach(container => {

    const loadButton = container.querySelector(
        '.om-load-transactions'
    );

    const content = container.querySelector(
        '.om-transaction-content'
    );

    const message = container.querySelector(
        '.om-transaction-message'
    );

    const tbody = container.querySelector(
        '.om-transaction-body'
    );

    const previousButton = container.querySelector(
        '.om-transaction-prev'
    );

    const nextButton = container.querySelector(
        '.om-transaction-next'
    );

    const pageLabel = container.querySelector(
        '.om-transaction-page'
    );

    let currentPage = 1;

    let loading = false;

    function createCell(row, value) {

        const cell = document.createElement('td');

        cell.textContent = value ?? '-';

        row.appendChild(cell);

        return cell;
    }

    async function loadTransactions(page = 1) {

        if (loading) {
            return;
        }

        loading = true;

        content.hidden = false;

        loadButton.disabled = true;

        previousButton.disabled = true;

        nextButton.disabled = true;

        message.textContent =
            'Loading transaction history...';

        message.className =
            'om-transaction-message text-muted mb-2';

        tbody.replaceChildren();

        try {

            const url = new URL(
                container.dataset.url,
                window.location.origin
            );

            url.searchParams.set('page', page);

            const response = await fetch(url, {

                method: 'GET',

                headers: {
                    'Accept': 'application/json'
                },

                credentials: 'same-origin',

                cache: 'no-store'

            });

            if (!response.ok) {

                throw new Error(
                    'Unable to retrieve transactions.'
                );
            }

            const data = await response.json();

            if (
                !data.success ||
                !Array.isArray(data.transactions)
            ) {

                throw new Error(
                    'Invalid transaction response.'
                );
            }

            currentPage = Number(data.page);

            pageLabel.textContent =
                'Page ' + currentPage;

            if (data.transactions.length === 0) {

                const row = document.createElement('tr');

                const cell = createCell(
                    row,
                    'No transaction records found.'
                );

                cell.colSpan = 4;

                cell.className = 'text-center text-muted';

                tbody.appendChild(row);

            } else {

                data.transactions.forEach(transaction => {

                    const row =
                        document.createElement('tr');

                    createCell(
                        row,
                        transaction.id
                    );

                    const statusCell = createCell(
                        row,
                        transaction.status
                    );

                    if (
                        transaction.status === 'completed'
                    ) {

                        statusCell.className =
                            'text-success fw-semibold';

                    } else if (
                        transaction.status === 'failed'
                    ) {

                        statusCell.className =
                            'text-danger fw-semibold';

                    } else {

                        statusCell.className =
                            'text-warning fw-semibold';
                    }

                    createCell(
                        row,
                        transaction.payment_channel
                    );

                    let completedAt = '-';

                    if (transaction.completed_at) {

                        const date = new Date(
                            transaction.completed_at
                        );

                        if (!Number.isNaN(date.getTime())) {

                            completedAt =
                                date.toLocaleString(
                                    'en-MY',
                                    {
                                        timeZone:
                                            'Asia/Kuala_Lumpur'
                                    }
                                );
                        }
                    }

                    createCell(row, completedAt);

                    tbody.appendChild(row);
                });
            }

            message.textContent =
                'Latest transaction records from Billplz.';

            previousButton.disabled =
                currentPage <= 1;

            nextButton.disabled =
                !data.has_more;

        } catch (error) {

            message.textContent =
                'Unable to load transaction history. Please try again.';

            message.className =
                'om-transaction-message text-danger mb-2';

        } finally {

            loading = false;

            loadButton.disabled = false;
        }
    }

    loadButton.addEventListener('click', () => {

        loadTransactions(1);

    });

    previousButton.addEventListener('click', () => {

        if (currentPage > 1) {

            loadTransactions(currentPage - 1);
        }

    });

    nextButton.addEventListener('click', () => {

        loadTransactions(currentPage + 1);

    });

});
