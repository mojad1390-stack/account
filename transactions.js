import { apiCall, showToast, createIcons, formatCurrency, formatDate, toggleButtonState, showConfirm } from './utils.js';

// --- State ---
let allTransactions = [];
let transactionSearchTerm = '';
let currentTransactionPage = 1;
let hasMoreTransactions = true;
let isTransactionsLoading = false;

// --- Selectors ---
let transactionsTableBody, transactionsCardView;
let depositForm, withdrawalForm;
let mainScrollContainer;

// --- Functions ---

export const fetchTransactions = async (isLoadMore = false) => {
    const listPage = document.getElementById('page-transactions-list');
    if (!listPage || listPage.classList.contains('hidden')) return;

    if (isTransactionsLoading) return;
    if (isLoadMore && !hasMoreTransactions) return;

    isTransactionsLoading = true;

    if (!isLoadMore) {
        currentTransactionPage = 1;
        hasMoreTransactions = true;
        allTransactions = [];
        if (transactionsTableBody) transactionsTableBody.innerHTML = '<tr><td colspan="6" class="table-loading-cell">در حال بارگذاری تراکنش‌ها...</td></tr>';
        if (transactionsCardView) transactionsCardView.innerHTML = '<div class="table-loading-cell">در حال بارگذاری...</div>';
    }

    try {
        const result = await apiCall(`get_transactions&page=${currentTransactionPage}&term=${encodeURIComponent(transactionSearchTerm)}`);
        
        if (result.success) {
            const newItems = result.data;
            if (newItems.length < 20) hasMoreTransactions = false;

            if (!isLoadMore) {
                allTransactions = newItems;
                renderTransactions(newItems, false);
            } else {
                allTransactions = [...allTransactions, ...newItems];
                renderTransactions(newItems, true);
            }
            
            if (newItems.length > 0) currentTransactionPage++;
        }
    } catch (error) {
        console.error(error);
        showToast('خطا در دریافت لیست تراکنش‌ها', 'error');
    } finally {
        isTransactionsLoading = false;
    }
};

const renderTransactions = (items, append = false) => {
    if (!transactionsTableBody) return;
    if (!append) {
        transactionsTableBody.innerHTML = '';
        if (transactionsCardView) transactionsCardView.innerHTML = '';
    }

    if (!items || items.length === 0) {
        if (!append) {
            transactionsTableBody.innerHTML = '<tr><td colspan="6" class="table-empty-cell">هیچ تراکنشی یافت نشد.</td></tr>';
            if (transactionsCardView) transactionsCardView.innerHTML = '<div class="table-empty-cell">تراکنشی یافت نشد.</div>';
        }
        return;
    }

    const tableFrag = document.createDocumentFragment();
    const cardFrag = document.createDocumentFragment();

    items.forEach(tr => {
        const isDeposit = tr.type === 'deposit';
        const typeLabel = isDeposit ? 'واریز' : 'برداشت';
        const typeClass = isDeposit ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
        
        // Table Row
        const row = document.createElement('tr');
        row.className = 'border-b hover:bg-slate-50 cursor-pointer transition-colors';
        row.dataset.id = tr.id;
        row.dataset.type = tr.type;
        row.innerHTML = `
            <td class="p-4 align-middle font-medium">${formatDate(tr.date)}</td>
            <td class="p-4 align-middle"><span class="px-2 py-1 rounded-md text-xs font-bold ${typeClass}">${typeLabel}</span></td>
            <td class="p-4 align-middle">${tr.account_name || 'سایر'}</td>
            <td class="p-4 align-middle text-slate-500 text-sm">${tr.source_name || '-'}</td>
            <td class="p-4 align-middle font-bold ${isDeposit ? 'text-green-600' : 'text-red-600'} dir-ltr text-right">${formatCurrency(tr.amount)}</td>
            <td class="p-4 align-middle text-left">
                <button class="view-btn icon-btn"><i data-lucide="eye" class="h-5 w-5"></i></button>
            </td>
        `;
        tableFrag.appendChild(row);

        // Mobile Card
        if (transactionsCardView) {
            const card = document.createElement('div');
            card.className = 'mobile-card p-4 mb-3 border border-slate-200 rounded-xl bg-white shadow-sm cursor-pointer';
            card.dataset.id = tr.id;
            card.dataset.type = tr.type;
            card.innerHTML = `
                <div class="flex justify-between items-start mb-2">
                    <span class="px-2 py-1 rounded-md text-[10px] font-bold ${typeClass}">${typeLabel}</span>
                    <span class="text-xs text-slate-400">${formatDate(tr.date)}</span>
                </div>
                <div class="font-bold text-slate-800 mb-1">${tr.account_name || 'سایر'}</div>
                <div class="text-xs text-slate-500 mb-3">${tr.source_name || '-'}</div>
                <div class="flex justify-between items-center border-t pt-2">
                    <span class="text-xs text-slate-400">مبلغ:</span>
                    <span class="font-bold ${isDeposit ? 'text-green-600' : 'text-red-600'}">${formatCurrency(tr.amount)}</span>
                </div>
            `;
            cardFrag.appendChild(card);
        }
    });

    transactionsTableBody.appendChild(tableFrag);
    if (transactionsCardView) transactionsCardView.appendChild(cardFrag);
    createIcons();
};

export const initTransactionsLogic = () => {
    transactionsTableBody = document.getElementById('transactions-table-body');
    transactionsCardView = document.getElementById('transactions-card-view');
    depositForm = document.getElementById('deposit-form');
    withdrawalForm = document.getElementById('withdrawal-form');
    mainScrollContainer = document.getElementById('main-scroll-container');

    // لیسنرهای کلیک روی جدول و کارت‌ها برای نمایش جزئیات
    const handleAction = (e) => {
        const container = e.target.closest('[data-id]');
        if (!container) return;
        const id = container.dataset.id;
        const type = container.dataset.type;
        showTransactionDetails(id, type);
    };

    if (transactionsTableBody) transactionsTableBody.addEventListener('click', handleAction);
    if (transactionsCardView) transactionsCardView.addEventListener('click', handleAction);

    // مدیریت فرم واریز
    if (depositForm) {
        depositForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            toggleButtonState('save-deposit-btn', true);
            const formData = new FormData(depositForm);
            const data = Object.fromEntries(formData.entries());
            data.type = 'deposit';

            const result = await apiCall('save_transaction', 'POST', data);
            toggleButtonState('save-deposit-btn', false);
            if (result.success) {
                showToast(result.message, 'success');
                depositForm.reset();
                // بعداً اینجا مشخص می‌کنیم کجا برود
            } else {
                showToast(result.message, 'error');
            }
        });
    }

    // مدیریت فرم برداشت
    if (withdrawalForm) {
        withdrawalForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            toggleButtonState('save-withdrawal-btn', true);
            const formData = new FormData(withdrawalForm);
            const data = Object.fromEntries(formData.entries());
            data.type = 'withdrawal';

            const result = await apiCall('save_transaction', 'POST', data);
            toggleButtonState('save-withdrawal-btn', false);
            if (result.success) {
                showToast(result.message, 'success');
                withdrawalForm.reset();
            } else {
                showToast(result.message, 'error');
            }
        });
    }

    // جستجوی سراسری
    document.addEventListener('app:search', (e) => {
        if (e.detail.page === 'transactions-list') {
            transactionSearchTerm = e.detail.term;
            fetchTransactions(false);
        }
    });
};

const showTransactionDetails = async (id, type) => {
    const result = await apiCall(`get_transaction_details&id=${id}`);
    if (result.success) {
        const tr = result.data;
        const targetPage = type === 'deposit' ? 'page-deposit-details' : 'page-withdrawal-details';
        const prefix = type === 'deposit' ? 'dep' : 'wd';

        document.getElementById(`${prefix}-detail-date`).textContent = formatDate(tr.date);
        document.getElementById(`${prefix}-detail-account`).textContent = tr.account_name || 'ثبت نشده';
        document.getElementById(`${prefix}-detail-source`).textContent = tr.source_name || '-';
        document.getElementById(`${prefix}-detail-amount`).textContent = formatCurrency(tr.amount);
        document.getElementById(`${prefix}-detail-desc`).textContent = tr.description || 'توضیحاتی ثبت نشده است.';

        if (window.handleNavigation) window.handleNavigation(targetPage.replace('page-', ''));
    }
};