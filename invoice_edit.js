import { apiCall, showToast, createIcons, formatCurrency, toggleButtonState } from './utils.js';

// --- Selectors (Declare only) ---
let editInvoiceModal, editInvoiceForm, editInvoiceItemsBody, editInvoiceTotalAmountEl;
let addEditInvoiceItemBtn, closeEditInvoiceModalBtn, cancelEditInvoiceBtn;

// --- Functions ---
export const openEditInvoiceModal = async (invoiceId, invoiceType) => {
    if (!editInvoiceModal) return;
    
    const result = await apiCall(`get_invoice_details&id=${invoiceId}`);
    if (!result.success) {
        showToast('خطا در دریافت اطلاعات فاکتور', 'error');
        return;
    }

    const invoice = result.data;
    
    document.getElementById('edit-invoice-id').value = invoice.id;
    document.getElementById('edit-invoice-type').value = invoiceType;
    document.getElementById('edit-invoice-date').value = invoice.invoice_date;
    
    const accountsResult = await apiCall('get_accounts');
    const accountSelect = document.getElementById('edit-invoice-account-id');
    if (accountSelect && accountsResult.success) {
        const accountType = invoiceType === 'sale' ? 'customer' : 'supplier';
        const filteredAccounts = accountsResult.data.filter(a => a.type === accountType);
        accountSelect.innerHTML = '<option value="">انتخاب کنید...</option>' + 
            filteredAccounts.map(a => `<option value="${a.id}" ${a.id == invoice.account_id ? 'selected' : ''}>${a.name}</option>`).join('');
    }

    if (editInvoiceItemsBody) editInvoiceItemsBody.innerHTML = '';
    if (invoice.items && invoice.items.length > 0) {
        invoice.items.forEach(item => {
            addEditInvoiceItemRow(item);
        });
    }
    updateEditInvoiceTotal();
    editInvoiceModal.classList.remove('hidden');
};

const addEditInvoiceItemRow = (item = {}) => {
    const newRow = document.createElement('tr');
    newRow.className = 'edit-invoice-item-row border-b';
    newRow.innerHTML = `
        <td class="p-2 align-top">
            <div class="relative">
                <input type="hidden" class="product-id" value="${item.productId || ''}">
                <input type="text" placeholder="جستجوی کالا..." class="product-search form-input w-full" value="${item.productName || ''}">
                <div class="search-results hidden"></div>
            </div>
        </td>
        <td class="p-2 align-top"><input type="number" value="${item.quantity || 1}" min="0" class="quantity form-input w-24"></td>
        <td class="p-2 align-top"><input type="number" value="${item.price || 0}" min="0" class="price form-input w-32"></td>
        <td class="p-2 align-top"><span class="row-total font-semibold">${formatCurrency(item.total || 0)}</span></td>
        <td class="p-2 align-top text-center"><button type="button" class="delete-item-btn icon-btn-danger"><i data-lucide="x-circle" class="h-5 w-5 pointer-events-none"></i></button></td>
    `;
    if (editInvoiceItemsBody) editInvoiceItemsBody.appendChild(newRow);
    createIcons();
};

const updateEditInvoiceTotal = () => {
    let total = 0;
    document.querySelectorAll('#edit-invoice-items-body .edit-invoice-item-row').forEach(row => {
        const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        const price = parseFloat(row.querySelector('.price').value) || 0;
        const rowTotal = quantity * price;
        row.querySelector('.row-total').textContent = formatCurrency(rowTotal);
        total += rowTotal;
    });
    if (editInvoiceTotalAmountEl) editInvoiceTotalAmountEl.textContent = formatCurrency(total);
};

// --- Product Search ---
let editSearchTimeout;
const initEditProductSearch = () => {
    if (!editInvoiceItemsBody) return;
    
    editInvoiceItemsBody.addEventListener('input', (e) => {
        if (!e.target.classList.contains('product-search')) return;
        const input = e.target;
        const resultsContainer = input.nextElementSibling;
        const searchTerm = input.value.trim();
        
        clearTimeout(editSearchTimeout);
        if (searchTerm.length < 2) { 
            resultsContainer.classList.add('hidden'); 
            resultsContainer.innerHTML = '';
            return; 
        }
        
        editSearchTimeout = setTimeout(async () => {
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
                    div.textContent = `${p.name} (موجودی: ${p.stock})`;
                    fragment.appendChild(div);
                });
                resultsContainer.appendChild(fragment);
                resultsContainer.classList.remove('hidden');
            } else { 
                resultsContainer.classList.add('hidden'); 
            }
        }, 300);
    });

    editInvoiceItemsBody.addEventListener('click', (e) => {
        if (e.target.closest('.search-results')) {
            const targetDiv = e.target.closest('div[data-id]');
            if (!targetDiv) return;
            const row = e.target.closest('tr');
            row.querySelector('.product-id').value = targetDiv.dataset.id;
            row.querySelector('.product-search').value = targetDiv.dataset.name;
            row.querySelector('.price').value = targetDiv.dataset.price;
            targetDiv.parentElement.classList.add('hidden');
            updateEditInvoiceTotal();
        }
    });
};


// --- Initialization ---
export const initEditInvoiceLogic = () => {
    // [اصلاح شد] Selectors ها به اینجا منتقل شدند
    editInvoiceModal = document.getElementById('edit-invoice-modal');
    editInvoiceForm = document.getElementById('edit-invoice-form');
    editInvoiceItemsBody = document.getElementById('edit-invoice-items-body');
    editInvoiceTotalAmountEl = document.getElementById('edit-invoice-total-amount');
    addEditInvoiceItemBtn = document.getElementById('add-edit-invoice-item-btn');
    closeEditInvoiceModalBtn = document.getElementById('close-edit-invoice-modal-btn');
    cancelEditInvoiceBtn = document.getElementById('cancel-edit-invoice-btn');

    // [اصلاح شد] Event listeners ها با بررسی null بودن
    if (addEditInvoiceItemBtn) addEditInvoiceItemBtn.addEventListener('click', () => addEditInvoiceItemRow());
    if (closeEditInvoiceModalBtn) closeEditInvoiceModalBtn.addEventListener('click', () => editInvoiceModal.classList.add('hidden'));
    if (cancelEditInvoiceBtn) cancelEditInvoiceBtn.addEventListener('click', () => editInvoiceModal.classList.add('hidden'));

    if (editInvoiceItemsBody) {
        editInvoiceItemsBody.addEventListener('click', (e) => {
            if (e.target.closest('.delete-item-btn')) {
                e.target.closest('tr').remove();
                updateEditInvoiceTotal();
            }
        });

        editInvoiceItemsBody.addEventListener('input', (e) => {
            if (e.target.classList.contains('quantity') || e.target.classList.contains('price')) {
                updateEditInvoiceTotal();
            }
        });
    }

    if (editInvoiceForm) editInvoiceForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const accountId = document.getElementById('edit-invoice-account-id').value;
        if (!accountId || accountId === '') {
            showToast('لطفاً طرف حساب را انتخاب کنید.', 'error');
            return;
        }
        toggleButtonState('save-edit-invoice-btn', true);

        const invoiceType = document.getElementById('edit-invoice-type').value;
        
        let totalAmount = 0;
        const itemDetails = [];
        
        document.querySelectorAll('#edit-invoice-items-body .edit-invoice-item-row').forEach(row => {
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
            id: document.getElementById('edit-invoice-id').value,
            accountId: document.getElementById('edit-invoice-account-id').value, 
            invoiceDate: document.getElementById('edit-invoice-date').value,
            totalAmount: totalAmount,
            itemDetails: itemDetails
        };

        if (invoiceData.itemDetails.length === 0) {
            showToast('فاکتور حداقل باید شامل یک کالا باشد.', 'error');
            toggleButtonState('save-edit-invoice-btn', false);
            return;
        }

        const action = invoiceType === 'sale' ? 'save_sale_invoice' : 'save_purchase_invoice';
        const result = await apiCall(action, 'POST', invoiceData);
        toggleButtonState('save-edit-invoice-btn', false);
        
        if (result.success) { 
            showToast('فاکتور با موفقیت به‌روزرسانی شد.', 'success'); 
            editInvoiceModal.classList.add('hidden');
            
            // Send custom event to refetch
            if (invoiceType === 'sale') {
                document.dispatchEvent(new CustomEvent('refetch-sales'));
            } else {
                document.dispatchEvent(new CustomEvent('refetch-purchases'));
            }
        } else { 
            showToast(result.message || 'خطا در به‌روزرسانی فاکتور', 'error'); 
        }
    });

    initEditProductSearch();
};