import { apiCall, showToast, createIcons, formatCurrency, toggleButtonState, showConfirm } from './utils.js';
import { openEditInvoiceModal } from './invoice_edit.js';

// --- State ---
let allInvoices = [];
let currentPage = 1;
let isLoading = false;
let hasMoreInvoices = true;
// [اصلاح شد] تعریف متغیر جستجو
let invoiceSearchTerm = '';

// --- Selectors ---
let salesListView, salesCreateView, createInvoiceBtn, backToInvoicesBtn;
let invoiceForm, invoicesTableBody, invoiceItemsBody, addInvoiceItemBtn, invoiceTotalAmountEl;
let invoicesCardView;
let mainScrollContainer;

// --- Functions ---
export const fetchInvoices = async (isLoadMore = false) => {
    if (!invoicesTableBody) return;

    if (isLoading) return;
    if (isLoadMore && !hasMoreInvoices) return;

    isLoading = true;

    if (!isLoadMore) {
        currentPage = 1;
        hasMoreInvoices = true;
        allInvoices = [];
        invoicesTableBody.innerHTML = `<tr><td colspan="5" class="table-loading-cell">در حال بارگذاری...</td></tr>`;
        
        if (!invoicesCardView) invoicesCardView = document.getElementById('invoices-card-view');
        if (invoicesCardView) invoicesCardView.innerHTML = `<div class="table-loading-cell">در حال بارگذاری...</div>`;
    }

    try {
        // [اصلاح شد] ارسال پارامتر جستجو
        const result = await apiCall(`get_invoices&page=${currentPage}&limit=20&term=${encodeURIComponent(invoiceSearchTerm)}`);
        
        if (result.success) {
            const newInvoices = result.data;
            
            if (newInvoices.length < 20) {
                hasMoreInvoices = false;
            }

            if (!isLoadMore) {
                allInvoices = newInvoices;
                renderInvoices(newInvoices, false);
            } else {
                allInvoices = [...allInvoices, ...newInvoices];
                renderInvoices(newInvoices, true);
            }

            if (newInvoices.length > 0) {
                currentPage++;
            }
        } else {
            if (!isLoadMore) {
                invoicesTableBody.innerHTML = `<tr><td colspan="5" class="table-error-cell">${result.message}</td></tr>`;
                if (invoicesCardView) invoicesCardView.innerHTML = `<div class="table-error-cell">${result.message}</div>`;
            } else {
                showToast(result.message, 'error');
            }
        }
    } catch (error) {
        console.error("Fetch Sales Error:", error);
    } finally {
        isLoading = false;
    }
};

const renderInvoices = (invoices, append = false) => {
    if (!invoicesTableBody) return;
    if (!invoicesCardView) invoicesCardView = document.getElementById('invoices-card-view');

    if (!append) {
        invoicesTableBody.innerHTML = '';
        if (invoicesCardView) invoicesCardView.innerHTML = '';

        if (!invoices || invoices.length === 0) {
            invoicesTableBody.innerHTML = `<tr><td colspan="5" class="table-empty-cell">هیچ فاکتوری یافت نشد.</td></tr>`;
            if (invoicesCardView) invoicesCardView.innerHTML = `<div class="table-empty-cell">هیچ فاکتوری یافت نشد.</div>`;
            return;
        }
    } else {
        if (invoices.length === 0) return;
    }
    
    const tableFragment = document.createDocumentFragment();
    const cardFragment = document.createDocumentFragment();

    invoices.forEach(inv => {
        const invDate = new Date(inv.invoice_date).toLocaleDateString('fa-IR');
        const invTotal = formatCurrency(inv.total_amount);

        const tr = document.createElement('tr');
        tr.className = 'border-b hover:bg-slate-50';
        
        tr.innerHTML = `
            <td class="p-4 font-medium">${inv.id}</td>
            <td class="p-4">${invDate}</td>
            <td class="p-4">${inv.account_name}</td>
            <td class="p-4">${invTotal}</td>
            <td class="p-4">
                <div class="flex items-center gap-2">
                    <button class="edit-invoice-btn icon-btn" data-id="${inv.id}" data-type="sale">
                        <i data-lucide="edit" class="h-5 w-5 pointer-events-none"></i>
                    </button>
                    <button class="delete-invoice-btn icon-btn-danger" data-id="${inv.id}" data-type="sale">
                        <i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i>
                    </button>
                    <button class="icon-btn">
                        <i data-lucide="printer" class="h-5 w-5"></i>
                    </button>
                </div>
            </td>`;
        
        tableFragment.appendChild(tr);

        if (invoicesCardView) {
            const card = document.createElement('div');
            card.className = 'mobile-card';
            card.innerHTML = `
                <div class="mobile-card-header">
                    <span class="mobile-card-title">فاکتور #${inv.id}</span>
                    <span class="text-sm text-slate-500">${invDate}</span>
                </div>
                <div class="mobile-card-body">
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">مشتری:</span>
                        <span class="mobile-card-value">${inv.account_name}</span>
                    </div>
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">مبلغ کل:</span>
                        <span class="mobile-card-value text-green-600">${invTotal}</span>
                    </div>
                </div>
                <div class="mobile-card-actions">
                    <button class="edit-invoice-btn icon-btn flex-1 justify-center flex items-center gap-2 text-sm" data-id="${inv.id}" data-type="sale">
                        <i data-lucide="edit" class="h-5 w-5 pointer-events-none"></i>
                        <span>ویرایش</span>
                    </button>
                    <button class="delete-invoice-btn icon-btn-danger flex-1 justify-center flex items-center gap-2 text-sm" data-id="${inv.id}" data-type="sale">
                        <i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i>
                        <span>حذف</span>
                    </button>
                </div>
            `;
            cardFragment.appendChild(card);
        }
    });
    invoicesTableBody.appendChild(tableFragment);
    if (invoicesCardView) invoicesCardView.appendChild(cardFragment);
    createIcons();
};

const showInvoiceListView = () => {
    if (salesListView) salesListView.classList.remove('hidden');
    if (salesCreateView) salesCreateView.classList.add('hidden');
};

const showInvoiceCreateView = async () => {
    if (salesListView) salesListView.classList.add('hidden');
    if (salesCreateView) salesCreateView.classList.remove('hidden');
    if (invoiceForm) invoiceForm.reset();
    if (invoiceItemsBody) invoiceItemsBody.innerHTML = '';
    
    const invoiceDateEl = document.getElementById('invoice-date');
    if (invoiceDateEl) invoiceDateEl.valueAsDate = new Date();
    
    const result = await apiCall('get_accounts');
    const accountSelect = document.getElementById('invoice-account-id');
    if (accountSelect && result.success) {
        accountSelect.innerHTML = '<option value="">انتخاب کنید...</option>' + 
            result.data.filter(a => a.type === 'customer')
            .map(a => `<option value="${a.id}">${a.name}</option>`).join('');
    }
    addInvoiceItemRow();
    updateInvoiceTotal();
};

const addInvoiceItemRow = (item = {}) => {
    const newRow = document.createElement('tr');
    newRow.className = 'invoice-item-row border-b';
    newRow.innerHTML = `
        <td class="p-2 align-top">
            <div class="relative">
                <input type="hidden" class="product-id">
                <input type="text" placeholder="جستجوی کالا..." class="product-search form-input w-full">
                <div class="search-results hidden"></div>
            </div>
        </td>
        <td class="p-2 align-top"><input type="number" value="${item.quantity || 1}" min="0" class="quantity form-input w-24"></td>
        <td class="p-2 align-top"><input type="number" value="${item.price || 0}" min="0" class="price form-input w-32"></td>
        <td class="p-2 align-top"><span class="row-total font-semibold">${formatCurrency(item.total || 0)}</span></td>
        <td class="p-2 align-top text-center"><button type="button" class="delete-item-btn icon-btn-danger"><i data-lucide="x-circle" class="h-5 w-5 pointer-events-none"></i></button></td>
    `;
    if (invoiceItemsBody) invoiceItemsBody.appendChild(newRow);
    createIcons();
};

const updateInvoiceTotal = () => {
    let total = 0;
    document.querySelectorAll('#invoice-items-body .invoice-item-row').forEach(row => {
        const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        const price = parseFloat(row.querySelector('.price').value) || 0;
        const rowTotal = quantity * price;
        row.querySelector('.row-total').textContent = formatCurrency(rowTotal);
        total += rowTotal;
    });
    if (invoiceTotalAmountEl) invoiceTotalAmountEl.textContent = formatCurrency(total);
};

// --- Product Search Logic ---
let searchTimeout;
const initProductSearch = () => {
    if (!invoiceItemsBody) return;
    
    invoiceItemsBody.addEventListener('input', (e) => {
        if (!e.target.classList.contains('product-search')) return;
        const input = e.target;
        const resultsContainer = input.nextElementSibling;
        const searchTerm = input.value.trim();
        
        clearTimeout(searchTimeout);
        if (searchTerm.length < 2) { 
            resultsContainer.classList.add('hidden'); 
            resultsContainer.innerHTML = '';
            return; 
        }
        
        searchTimeout = setTimeout(async () => {
            const result = await apiCall(`get_products&term=${encodeURIComponent(searchTerm)}`);
            
            resultsContainer.innerHTML = '';
            if (result.success && result.data.length > 0) {
                const fragment = document.createDocumentFragment();
                result.data.forEach(p => {
                    const div = document.createElement('div');
                    div.dataset.id = p.id;
                    div.dataset.name = p.name;
                    div.dataset.price = p.prices[0] || 0;
                    div.dataset.stock = p.stock;
                    
                    const nameText = document.createTextNode(p.name + ' ');
                    div.appendChild(nameText);
                    
                    const stockSpan = document.createElement('span');
                    stockSpan.className = 'text-xs text-slate-500';
                    stockSpan.textContent = `(موجودی: ${p.stock})`;
                    div.appendChild(stockSpan);
                    
                    fragment.appendChild(div);
                });
                resultsContainer.appendChild(fragment);
                resultsContainer.classList.remove('hidden');
            } else { 
                resultsContainer.classList.add('hidden'); 
            }
        }, 300);
    });

    invoiceItemsBody.addEventListener('click', (e) => {
        if (e.target.closest('.search-results')) {
            const targetDiv = e.target.closest('div[data-id]');
            if (!targetDiv) return;
            const row = e.target.closest('tr');
            row.querySelector('.product-id').value = targetDiv.dataset.id;
            row.querySelector('.product-search').value = targetDiv.dataset.name;
            row.querySelector('.price').value = targetDiv.dataset.price;
            row.querySelector('.quantity').setAttribute('max', targetDiv.dataset.stock);
            targetDiv.parentElement.classList.add('hidden');
            updateInvoiceTotal();
        }
    });
};


// --- Initialization ---
export const initSalesLogic = () => {
    salesListView = document.getElementById('sales-list-view');
    salesCreateView = document.getElementById('sales-create-view');
    createInvoiceBtn = document.getElementById('create-invoice-btn');
    backToInvoicesBtn = document.getElementById('back-to-invoices-btn');
    invoiceForm = document.getElementById('invoice-form');
    invoicesTableBody = document.getElementById('invoices-table-body');
    invoicesCardView = document.getElementById('invoices-card-view');
    invoiceItemsBody = document.getElementById('invoice-items-body');
    addInvoiceItemBtn = document.getElementById('add-invoice-item-btn');
    invoiceTotalAmountEl = document.getElementById('invoice-total-amount');
    mainScrollContainer = document.getElementById('main-scroll-container');

    if (mainScrollContainer) {
        mainScrollContainer.addEventListener('scroll', () => {
            const salesPage = document.getElementById('page-sales');
            if (salesPage && !salesPage.classList.contains('hidden') && salesListView && !salesListView.classList.contains('hidden')) {
                const { scrollTop, clientHeight, scrollHeight } = mainScrollContainer;
                if (scrollTop + clientHeight >= scrollHeight - 150) {
                    if (hasMoreInvoices && !isLoading) {
                        fetchInvoices(true);
                    }
                }
            }
        });
    }

    if (createInvoiceBtn) createInvoiceBtn.addEventListener('click', showInvoiceCreateView);
    if (backToInvoicesBtn) backToInvoicesBtn.addEventListener('click', showInvoiceListView);
    if (addInvoiceItemBtn) addInvoiceItemBtn.addEventListener('click', () => addInvoiceItemRow());

    if (invoiceItemsBody) {
        invoiceItemsBody.addEventListener('click', (e) => {
            if (e.target.closest('.delete-item-btn')) {
                e.target.closest('tr').remove();
                updateInvoiceTotal();
            }
        });

        invoiceItemsBody.addEventListener('input', (e) => {
            if (e.target.classList.contains('quantity') || e.target.classList.contains('price')) {
                updateInvoiceTotal();
            }
        });
    }

    if (invoiceForm) invoiceForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const accountId = document.getElementById('invoice-account-id').value;
        if (!accountId || accountId === '') {
            showToast('لطفاً طرف حساب (مشتری) را انتخاب کنید.', 'error');
            return;
        }
        toggleButtonState('save-invoice-btn', true);
        
        let totalAmount = 0;
        const itemDetails = [];
        
        document.querySelectorAll('#invoice-items-body .invoice-item-row').forEach(row => {
            const productId = row.querySelector('.product-id').value;
            const quantity = parseFloat(row.querySelector('.quantity').value);
            const price = parseFloat(row.querySelector('.price').value) || 0;
            
            if(productId && quantity > 0) { 
                const itemTotal = quantity * price;
                totalAmount += itemTotal;
                itemDetails.push({ 
                    item: { productId: productId, quantity: quantity, price: price },
                    total: itemTotal
                }); 
            }
        });
        
        const invoiceData = {
            accountId: document.getElementById('invoice-account-id').value, 
            invoiceDate: document.getElementById('invoice-date').value,
            totalAmount: totalAmount,
            itemDetails: itemDetails
        };
            
        if (invoiceData.itemDetails.length === 0) {
            showToast('فاکتور حداقل باید شامل یک کالا باشد.', 'error');
            toggleButtonState('save-invoice-btn', false);
            return;
        }

        const result = await apiCall('save_sale_invoice', 'POST', invoiceData);
        toggleButtonState('save-invoice-btn', false);
        
        if (result.success) { 
            showToast(result.message, 'success'); 
            showInvoiceListView(); 
            fetchInvoices(); 
        } else { 
            showToast(result.message || 'خطا در ثبت فاکتور', 'error'); 
        }
    });

    if (invoicesCardView) invoicesCardView.addEventListener('click', async (e) => {
        handleTableOrCardClick(e);
    });

    if (invoicesTableBody) invoicesTableBody.addEventListener('click', async (e) => {
        handleTableOrCardClick(e);
    });

    const handleTableOrCardClick = async (e) => {
        const editBtn = e.target.closest('.edit-invoice-btn');
        const deleteBtn = e.target.closest('.delete-invoice-btn');
        
        if (editBtn) {
            const invoiceId = editBtn.dataset.id;
            openEditInvoiceModal(invoiceId, 'sale');
        }
        
        if (deleteBtn) {
            const invoiceId = deleteBtn.dataset.id;
            showConfirm(
                'حذف فاکتور',
                `آیا از حذف این فاکتور مطمئن هستید؟`,
                async () => {
                    const result = await apiCall('delete_invoice', 'POST', { id: invoiceId });
                    if (result.success) {
                        showToast('فاکتور با موفقیت حذف شد.', 'success');
                        fetchInvoices();
                    } else {
                        showToast(result.message || 'خطا در حذف فاکتور', 'error');
                    }
                }
            );
        }
    };

    initProductSearch();

    // [جدید] لیسنر جستجوی سراسری
    document.addEventListener('app:search', (e) => {
        if (e.detail.page === 'sales') {
            invoiceSearchTerm = e.detail.term;
            currentPage = 1;
            hasMoreInvoices = true;
            fetchInvoices();
        }
    });
};