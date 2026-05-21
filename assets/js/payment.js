(function () {
    const summaryBody = document.getElementById('paymentSummaryBody');
    const historyBody = document.getElementById('paymentHistoryBody');

    if (!summaryBody && !historyBody) {
        return;
    }

    let paymentsById = {};
    let paymentRows = [];
    let paymentFilter = 'all';
    let historyLogs = [];
    let historyPage = 1;
    const historyRowsPerPage = 5;

    const currency = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    });

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const formatDate = (value) => value ? new Date(value).toLocaleString() : '-';
    const formatDateOnly = (value) => value ? new Date(value + 'T00:00:00').toLocaleDateString() : '-';

    const responseSummary = (value) => {
        if (!value) {
            return '-';
        }

        try {
            const parsed = JSON.parse(value);
            if (Object.prototype.hasOwnProperty.call(parsed, 'notes')) {
                return parsed.notes ? `Notes: ${parsed.notes}` : 'Notes cleared';
            }

            return parsed.message || parsed.status || parsed.id || parsed.paypal_order_id || value.slice(0, 120);
        } catch (error) {
            return value.slice(0, 120);
        }
    };

    const getJson = (url, options) => window.ApiClient.json(url, options);

    const setTableLoading = (tbody, colspan, message) => {
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="${colspan}" class="payment-loading-cell"><span class="payment-loading-dot"></span>${escapeHtml(message)}</td></tr>`;
        }
    };

    const setTableError = (tbody, colspan, message, retryClass) => {
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="${colspan}" class="payment-error-cell">
                        <span>${escapeHtml(message)}</span>
                        <button type="button" class="btn btn-secondary ${retryClass}">Retry</button>
                    </td>
                </tr>
            `;
        }
    };

    const hasValidPayments = (data) => Boolean(data && data.success === true && Array.isArray(data.payments));
    const hasValidHistory = (data) => Boolean(data && data.success === true && Array.isArray(data.logs));
    const hasValidInitiateResponse = (data) => Boolean(data && data.success === true && typeof data.approval_url === 'string' && data.approval_url !== '');
    const hasValidNotesResponse = (data) => Boolean(data && data.success === true && Object.prototype.hasOwnProperty.call(data, 'notes'));

    const ensureReceiptModal = () => {
        let modal = document.getElementById('receiptModal');

        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'receiptModal';
            modal.className = 'receipt-modal';
            modal.innerHTML = `
                <div class="receipt-modal-panel" role="dialog" aria-modal="true" aria-labelledby="receiptModalTitle">
                    <div class="receipt-modal-header">
                        <div>
                            <p class="receipt-modal-eyebrow">Official Payment Receipt</p>
                            <h2 id="receiptModalTitle">Payment Receipt</h2>
                        </div>
                        <button type="button" class="receipt-modal-close" aria-label="Close receipt">&times;</button>
                    </div>
                    <div id="receiptModalBody" class="receipt-modal-body"></div>
                    <div class="receipt-modal-footer">
                        <button type="button" class="btn btn-primary receipt-save-notes" hidden>Save Notes</button>
                        <button type="button" class="btn btn-secondary receipt-cancel-notes" hidden>Cancel</button>
                        <button type="button" class="btn btn-secondary receipt-modal-close">Close</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        return modal;
    };

    const ensurePayConfirmModal = () => {
        let modal = document.getElementById('payConfirmModal');

        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'payConfirmModal';
            modal.className = 'receipt-modal pay-confirm-modal';
            modal.innerHTML = `
                <div class="receipt-modal-panel" role="dialog" aria-modal="true" aria-labelledby="payConfirmTitle">
                    <div class="receipt-modal-header">
                        <div>
                            <p class="receipt-modal-eyebrow">Payment Confirmation</p>
                            <h2 id="payConfirmTitle">Confirm Payment Due</h2>
                        </div>
                        <button type="button" class="receipt-modal-close pay-modal-close" aria-label="Close payment confirmation">&times;</button>
                    </div>
                    <div id="payConfirmBody" class="receipt-modal-body"></div>
                    <div class="receipt-modal-footer">
                        <button type="button" class="btn btn-primary pay-confirm-submit">Continue to PayPal</button>
                        <button type="button" class="btn btn-secondary pay-modal-close">Cancel</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        return modal;
    };

    const ensurePaymentControls = () => {
        if (!summaryBody) {
            return null;
        }

        const tableWrap = summaryBody.closest('.payment-table-wrap');
        if (!tableWrap) {
            return null;
        }

        let controls = document.getElementById('paymentSummaryControls');
        if (!controls) {
            controls = document.createElement('div');
            controls.id = 'paymentSummaryControls';
            controls.className = 'payment-summary-controls';
            controls.innerHTML = `
                <div class="payment-due-totals" id="paymentDueTotals"></div>
                <div class="payment-filter-group" aria-label="Filter payment dues">
                    <button type="button" class="payment-filter active" data-filter="all">All</button>
                    <button type="button" class="payment-filter" data-filter="paid">Paid</button>
                    <button type="button" class="payment-filter" data-filter="unpaid">Unpaid</button>
                </div>
            `;
            tableWrap.insertAdjacentElement('beforebegin', controls);
        }

        return controls;
    };

    const renderPaymentTotals = () => {
        const controls = ensurePaymentControls();
        const totals = controls ? controls.querySelector('#paymentDueTotals') : null;

        if (!totals) {
            return;
        }

        const totalDue = paymentRows.reduce((sum, payment) => sum + Number(payment.amount || 0), 0);
        const paidTotal = paymentRows
            .filter((payment) => payment.payment_status === 'Paid')
            .reduce((sum, payment) => sum + Number(payment.amount || 0), 0);
        const unpaidTotal = paymentRows
            .filter((payment) => payment.payment_status !== 'Paid')
            .reduce((sum, payment) => sum + Number(payment.amount || 0), 0);

        totals.innerHTML = `
            <div><span>Total</span><strong>${escapeHtml(currency.format(totalDue))}</strong></div>
            <div><span>Paid</span><strong>${escapeHtml(currency.format(paidTotal))}</strong></div>
            <div><span>Unpaid</span><strong>${escapeHtml(currency.format(unpaidTotal))}</strong></div>
        `;
    };

    const getFilteredPayments = () => {
        if (paymentFilter === 'paid') {
            return paymentRows.filter((payment) => payment.payment_status === 'Paid');
        }

        if (paymentFilter === 'unpaid') {
            return paymentRows.filter((payment) => payment.payment_status !== 'Paid');
        }

        return paymentRows;
    };

    const renderPaymentRows = () => {
        if (!summaryBody) {
            return;
        }

        const filteredPayments = getFilteredPayments();

        if (filteredPayments.length === 0) {
            summaryBody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: #737373;">No payment dues match this filter.</td></tr>';
            return;
        }

        summaryBody.innerHTML = filteredPayments.map((payment) => {
            const canPay = payment.payment_status === 'Pending' || payment.payment_status === 'Failed';
            let action = '-';

            if (canPay) {
                action = `<button type="button" class="btn btn-primary payment-action" data-payment-id="${payment.id}">Pay Now</button>`;
            } else if (payment.payment_status === 'Paid') {
                action = `<button type="button" class="btn btn-secondary receipt-action" data-payment-id="${payment.id}">Receipt</button>`;
            }

            return `
                <tr>
                    <td>${escapeHtml(payment.due_type)}</td>
                    <td>${escapeHtml(formatDateOnly(payment.due_date))}</td>
                    <td>${escapeHtml(currency.format(Number(payment.amount)))}</td>
                    <td><span class="payment-status payment-status-${escapeHtml(payment.payment_status).toLowerCase()}">${escapeHtml(payment.payment_status)}</span></td>
                    <td>${escapeHtml(formatDate(payment.paid_date))}</td>
                    <td>${escapeHtml(payment.transaction_id || '-')}</td>
                    <td>${action}</td>
                </tr>
            `;
        }).join('');
    };

    const showMessage = (message, type = 'error') => {
        let messageBox = document.getElementById('paymentMessage');

        if (!messageBox) {
            messageBox = document.createElement('div');
            messageBox.id = 'paymentMessage';
            messageBox.className = 'payment-message';
            document.body.appendChild(messageBox);
        }

        messageBox.className = `payment-message payment-message-${type} show`;
        messageBox.textContent = message;

        window.clearTimeout(showMessage.timer);
        showMessage.timer = window.setTimeout(() => {
            messageBox.classList.remove('show');
        }, 4500);
    };

    const closeReceiptModal = () => {
        const modal = document.getElementById('receiptModal');
        if (modal) {
            modal.classList.remove('show');
        }
    };

    const closePayConfirmModal = () => {
        const modal = document.getElementById('payConfirmModal');
        if (modal) {
            modal.classList.remove('show');
        }
    };

    const receiptRow = (label, value) => `
        <div class="receipt-detail-row">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(value || '-')}</strong>
        </div>
    `;

    const openReceiptModal = (paymentId) => {
        const payment = paymentsById[paymentId];

        if (!payment) {
            showMessage('Receipt details are not available yet.');
            return;
        }

        const modal = ensureReceiptModal();
        const body = modal.querySelector('#receiptModalBody');
        const saveButton = modal.querySelector('.receipt-save-notes');
        const cancelButton = modal.querySelector('.receipt-cancel-notes');

        modal.dataset.paymentId = paymentId;
        if (saveButton) {
            saveButton.hidden = true;
        }
        if (cancelButton) {
            cancelButton.hidden = true;
        }

        body.innerHTML = `
            <div class="receipt-paper">
                <div class="receipt-summary">
                    <div>
                        <span>Due Type</span>
                        <strong>${escapeHtml(payment.due_type)}</strong>
                    </div>
                    <div>
                        <span>Amount Paid</span>
                        <strong>${escapeHtml(currency.format(Number(payment.amount)))}</strong>
                    </div>
                    <div>
                        <span>Status</span>
                        <strong class="receipt-status">${escapeHtml(payment.payment_status)}</strong>
                    </div>
                </div>

                <div class="receipt-detail-grid">
                    ${receiptRow('Payment ID', payment.id)}
                    ${receiptRow('User ID', payment.user_id)}
                    ${receiptRow('Due Date', formatDateOnly(payment.due_date))}
                    ${receiptRow('Payment Date', formatDate(payment.payment_date))}
                    ${receiptRow('Paid Date', formatDate(payment.paid_date))}
                    ${receiptRow('Transaction ID', payment.transaction_id)}
                    ${receiptRow('PayPal Payer ID', payment.paypal_payer_id)}
                    ${receiptRow('PayPal Payment ID', payment.paypal_payment_id)}
                    ${receiptRow('Record Created', formatDate(payment.created_at))}
                    ${receiptRow('Last Updated', formatDate(payment.updated_at))}
                </div>

                <div class="receipt-notes-editor">
                    <div class="receipt-notes-header">
                        <label>Notes</label>
                        <button type="button" class="receipt-edit-notes" aria-label="Edit receipt notes">
                            <span aria-hidden="true">+</span>
                            <span>${payment.notes ? 'Edit' : 'Add'}</span>
                        </button>
                    </div>
                    <div id="receiptNotesView" class="receipt-notes-view">${escapeHtml(payment.notes || 'No notes added yet.')}</div>
                    <textarea id="receiptNotes" maxlength="1000" placeholder="Add receipt notes..." hidden>${escapeHtml(payment.notes || '')}</textarea>
                    <small>Saved notes are stored in the payment record.</small>
                </div>
            </div>
        `;

        modal.classList.add('show');
    };

    const openPayConfirmModal = (paymentId) => {
        const payment = paymentsById[paymentId];

        if (!payment) {
            showMessage('Payment details are not available yet.');
            return;
        }

        const modal = ensurePayConfirmModal();
        const body = modal.querySelector('#payConfirmBody');
        const submitButton = modal.querySelector('.pay-confirm-submit');

        modal.dataset.paymentId = paymentId;
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Continue to PayPal';
        }

        body.innerHTML = `
            <div class="receipt-paper">
                <div class="receipt-summary">
                    <div>
                        <span>Due Type</span>
                        <strong>${escapeHtml(payment.due_type)}</strong>
                    </div>
                    <div>
                        <span>Amount Due</span>
                        <strong>${escapeHtml(currency.format(Number(payment.amount)))}</strong>
                    </div>
                    <div>
                        <span>Due Date</span>
                        <strong>${escapeHtml(formatDateOnly(payment.due_date))}</strong>
                    </div>
                </div>

                <div class="receipt-detail-grid">
                    ${receiptRow('Payment ID', payment.id)}
                    ${receiptRow('User ID', payment.user_id)}
                    ${receiptRow('Record Created', formatDate(payment.created_at))}
                    ${receiptRow('Last Updated', formatDate(payment.updated_at))}
                </div>

                <div class="receipt-notes-editor">
                    <div class="receipt-notes-header">
                        <label for="payConfirmNotes">Notes</label>
                    </div>
                    <textarea id="payConfirmNotes" maxlength="1000" placeholder="Add notes for this payment before checkout...">${escapeHtml(payment.notes || '')}</textarea>
                    <small>These notes will be saved to the payment record before opening PayPal Sandbox.</small>
                </div>
            </div>
        `;

        modal.classList.add('show');
    };

    const savePaymentNotes = async (paymentId, notes) => {
        const { response, data } = await getJson('api/controllers/PaymentController.php?action=notes', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                payment_id: paymentId,
                notes,
            }),
        });

        if (!response.ok || !hasValidNotesResponse(data)) {
            throw new Error(data.error || 'Unable to save payment notes.');
        }

        paymentsById[paymentId].notes = data.notes || '';
        const row = paymentRows.find((payment) => String(payment.id) === String(paymentId));
        if (row) {
            row.notes = data.notes || '';
        }

        return data.notes;
    };

    const initiatePayment = async (paymentId) => {
        const { response, data } = await getJson('api/controllers/PaymentController.php?action=initiate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_id: paymentId }),
        });

        if (response.ok && hasValidInitiateResponse(data)) {
            window.location.href = data.approval_url;
            return;
        }

        throw new Error(data.error || 'Unable to start PayPal Checkout.');
    };

    const confirmPayment = async () => {
        const modal = document.getElementById('payConfirmModal');
        const notesInput = document.getElementById('payConfirmNotes');
        const submitButton = modal ? modal.querySelector('.pay-confirm-submit') : null;
        const paymentId = modal ? modal.dataset.paymentId : null;

        if (!modal || !notesInput || !submitButton || !paymentId) {
            showMessage('Unable to confirm this payment.');
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Saving...';

        try {
            await savePaymentNotes(paymentId, notesInput.value);
            await loadHistory();
            submitButton.textContent = 'Redirecting...';
            await initiatePayment(paymentId);
        } catch (error) {
            submitButton.disabled = false;
            submitButton.textContent = 'Continue to PayPal';
            showMessage(error.message || 'Unable to start PayPal Checkout.');
        }
    };

    const setNotesEditMode = (isEditing) => {
        const modal = document.getElementById('receiptModal');
        const notesView = document.getElementById('receiptNotesView');
        const notesInput = document.getElementById('receiptNotes');
        const editButton = modal ? modal.querySelector('.receipt-edit-notes') : null;
        const saveButton = modal ? modal.querySelector('.receipt-save-notes') : null;
        const cancelButton = modal ? modal.querySelector('.receipt-cancel-notes') : null;

        if (!modal || !notesView || !notesInput || !editButton || !saveButton || !cancelButton) {
            return;
        }

        notesView.hidden = isEditing;
        notesInput.hidden = !isEditing;
        editButton.hidden = isEditing;
        saveButton.hidden = !isEditing;
        cancelButton.hidden = !isEditing;

        if (isEditing) {
            notesInput.focus();
        }
    };

    const cancelReceiptNotes = () => {
        const modal = document.getElementById('receiptModal');
        const notesInput = document.getElementById('receiptNotes');
        const paymentId = modal ? modal.dataset.paymentId : null;

        if (notesInput && paymentId && paymentsById[paymentId]) {
            notesInput.value = paymentsById[paymentId].notes || '';
        }

        setNotesEditMode(false);
    };

    const saveReceiptNotes = async () => {
        const modal = document.getElementById('receiptModal');
        const notesInput = document.getElementById('receiptNotes');
        const saveButton = modal ? modal.querySelector('.receipt-save-notes') : null;
        const paymentId = modal ? modal.dataset.paymentId : null;

        if (!modal || !notesInput || !saveButton || !paymentId) {
            showMessage('Unable to save receipt notes.');
            return;
        }

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {
            const notes = await savePaymentNotes(paymentId, notesInput.value);
            const notesView = document.getElementById('receiptNotesView');
            if (notesView) {
                notesView.textContent = notes || 'No notes added yet.';
            }
            setNotesEditMode(false);
            await loadHistory();
            await loadPayments();
            showMessage('Receipt notes saved.', 'success');
        } catch (error) {
            showMessage(error.message || 'Unable to save receipt notes.');
        }

        saveButton.disabled = false;
        saveButton.textContent = 'Save Notes';
    };

    const loadPayments = async () => {
        if (!summaryBody) {
            return;
        }

        try {
            setTableLoading(summaryBody, 7, 'Loading payments...');
            const { response, data } = await getJson('api/controllers/PaymentController.php?action=summary');

            if (!response.ok || !hasValidPayments(data)) {
                setTableError(summaryBody, 7, data.error || 'Unable to load payments.', 'retry-payments');
                return;
            }

            paymentsById = data.payments.reduce((payments, payment) => {
                payments[payment.id] = payment;
                return payments;
            }, {});
            paymentRows = data.payments;

            ensurePaymentControls();
            renderPaymentTotals();
            renderPaymentRows();
        } catch (error) {
            setTableError(summaryBody, 7, 'Unable to connect to the payment API.', 'retry-payments');
        }
    };

    const loadHistory = async () => {
        if (!historyBody) {
            return;
        }

        try {
            setTableLoading(historyBody, 4, 'Loading history...');
            const { response, data } = await getJson('api/controllers/PaymentController.php?action=history');

            if (!response.ok || !hasValidHistory(data)) {
                setTableError(historyBody, 4, data.error || 'Unable to load payment history.', 'retry-history');
                historyLogs = [];
                renderHistoryPagination();
                return;
            }

            if (data.logs.length === 0) {
                historyLogs = [];
                historyBody.innerHTML = '<tr><td colspan="4" style="text-align: center; color: #737373;">No payment history yet.</td></tr>';
                renderHistoryPagination();
                return;
            }

            historyLogs = data.logs;
            historyPage = 1;
            renderHistoryPage();
        } catch (error) {
            historyLogs = [];
            setTableError(historyBody, 4, 'Unable to connect to the payment API.', 'retry-history');
            renderHistoryPagination();
        }
    };

    const renderHistoryPage = () => {
        if (!historyBody) {
            return;
        }

        const totalPages = Math.max(1, Math.ceil(historyLogs.length / historyRowsPerPage));
        historyPage = Math.min(Math.max(historyPage, 1), totalPages);

        const start = (historyPage - 1) * historyRowsPerPage;
        const pageLogs = historyLogs.slice(start, start + historyRowsPerPage);

        historyBody.innerHTML = pageLogs.map((log) => `
                <tr>
                    <td>${escapeHtml(formatDate(log.created_at))}</td>
                    <td>${escapeHtml(log.due_type)}</td>
                    <td>${escapeHtml(log.action)}</td>
                    <td>${escapeHtml(responseSummary(log.paypal_response))}</td>
                </tr>
            `).join('');

        renderHistoryPagination();
    };

    const renderHistoryPagination = () => {
        if (!historyBody) {
            return;
        }

        let pager = document.getElementById('paymentHistoryPagination');
        const tableWrap = historyBody.closest('.payment-table-wrap');

        if (!pager && tableWrap) {
            pager = document.createElement('div');
            pager.id = 'paymentHistoryPagination';
            pager.className = 'payment-history-pagination';
            tableWrap.insertAdjacentElement('afterend', pager);
        }

        if (!pager) {
            return;
        }

        if (historyLogs.length <= historyRowsPerPage) {
            pager.innerHTML = '';
            pager.hidden = true;
            return;
        }

        const totalPages = Math.ceil(historyLogs.length / historyRowsPerPage);
        const start = (historyPage - 1) * historyRowsPerPage + 1;
        const end = Math.min(historyPage * historyRowsPerPage, historyLogs.length);

        pager.hidden = false;
        pager.innerHTML = `
            <span>Showing ${start}-${end} of ${historyLogs.length}</span>
            <div class="payment-history-pagination-actions">
                <button type="button" class="btn btn-secondary history-page-prev" ${historyPage === 1 ? 'disabled' : ''}>Previous</button>
                <strong>Page ${historyPage} of ${totalPages}</strong>
                <button type="button" class="btn btn-secondary history-page-next" ${historyPage === totalPages ? 'disabled' : ''}>Next</button>
            </div>
        `;
    };

    document.addEventListener('click', async (event) => {
        const payButton = event.target.closest('.payment-action');
        const receiptButton = event.target.closest('.receipt-action');

        if (payButton) {
            openPayConfirmModal(payButton.dataset.paymentId);
        }

        if (event.target.closest('.retry-payments')) {
            loadPayments();
        }

        if (event.target.closest('.retry-history')) {
            loadHistory();
        }

        if (receiptButton) {
            openReceiptModal(receiptButton.dataset.paymentId);
        }

        if (event.target.closest('.pay-confirm-submit')) {
            confirmPayment();
        }

        if (event.target.closest('.pay-modal-close')) {
            closePayConfirmModal();
        }

        const filterButton = event.target.closest('.payment-filter');
        if (filterButton) {
            paymentFilter = filterButton.dataset.filter || 'all';
            document.querySelectorAll('.payment-filter').forEach((button) => {
                button.classList.toggle('active', button === filterButton);
            });
            renderPaymentRows();
        }

        if (event.target.closest('.receipt-edit-notes')) {
            setNotesEditMode(true);
        }

        if (event.target.closest('.receipt-save-notes')) {
            saveReceiptNotes();
        }

        if (event.target.closest('.receipt-cancel-notes')) {
            cancelReceiptNotes();
        }

        if (event.target.closest('.history-page-prev')) {
            historyPage -= 1;
            renderHistoryPage();
        }

        if (event.target.closest('.history-page-next')) {
            historyPage += 1;
            renderHistoryPage();
        }

        if (event.target.closest('.receipt-modal-close')) {
            closeReceiptModal();
        }

        if (event.target.id === 'receiptModal') {
            closeReceiptModal();
        }

        if (event.target.id === 'payConfirmModal') {
            closePayConfirmModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeReceiptModal();
            closePayConfirmModal();
        }
    });

    loadPayments();
    loadHistory();
})();
