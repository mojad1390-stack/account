import { apiCall, showToast, createIcons, formatCurrency, toggleButtonState, showConfirm, toPersianDigits, toEnglishDigits, gregorianToJalali, jalaliToGregorian } from './utils.js';
// [اصلاح] حذف ایمپورت مودال چون دیگر استفاده نمی‌شود
// import { openEditInvoiceModal } from './invoice_edit.js'; 

// --- State ---
let allPurchaseInvoices = [];
let currentPage = 1;
let isLoading = false;
let hasMoreInvoices = true;
let purchaseSearchTerm = '';

// Product Selection State
let productSelectPage = 1;
let hasMoreProductsSelect = true;
let isProductSelectLoading = false;
let productSelectTerm = '';

// وضعیت موقت فاکتور
let currentInvoiceState = {
    id: null, // [جدید] برای تشخیص ویرایش
    accountId: null,
    accountName: '',
    items: [],
    discount: { type: 'amount', value: 0 },
    date: null,
    description: '',
    payment: 0,
    paymentSource: '', 
    redirectAfterSave: true
};

// --- Selectors ---
let purchasesListView, purchasesCreateView;
let createPurchaseInvoiceBtn, backToPurchaseInvoicesBtn, cancelPurchaseInvoiceBtn;
let purchaseInvoiceForm, purchaseInvoicesTableBody;
let purchaseInvoiceItemsBody, addPurchaseInvoiceItemBtn;
let purchaseInvoicesCardView;
let mainScrollContainer;

// سلکتورهای جدید
let vendorSelectView, productSelectView;
let vendorSearchInput, vendorListContainer;
let productSelectSearchInput, productSelectContainer, productSelectScrollArea, productSelectLoading;
let btnOpenServices, btnOpenProductList, btnCreateNewProduct;
let discountInput, discountTypeBtns, paymentInput, paymentSourceSelect;
let finalTotalEl, itemsTotalEl, discountDisplayEl;

// --- Functions ---
export const fetchPurchaseInvoices = async (isLoadMore = false) => {
    if (!purchaseInvoicesTableBody) return;

    if (isLoading) return;
    if (isLoadMore && !hasMoreInvoices) return;

    isLoading = true;

    if (!isLoadMore) {
        currentPage = 1;
        hasMoreInvoices = true;
        allPurchaseInvoices = [];
        purchaseInvoicesTableBody.innerHTML = `<tr><td colspan="5" class="table-loading-cell">در حال بارگذاری...</td></tr>`;

        if (!purchaseInvoicesCardView) purchaseInvoicesCardView = document.getElementById('purchase-invoices-card-view');
        if (purchaseInvoicesCardView) purchaseInvoicesCardView.innerHTML = `<div class="table-loading-cell">در حال بارگذاری...</div>`;
    }
    
    try {
        const result = await apiCall(`get_purchase_invoices&page=${currentPage}&limit=20&term=${encodeURIComponent(purchaseSearchTerm)}`);
        
        if (result.success) {
            const newInvoices = result.data;
            if (newInvoices.length < 20) hasMoreInvoices = false;

            if (!isLoadMore) {
                allPurchaseInvoices = newInvoices;
                renderPurchaseInvoices(newInvoices, false);
            } else {
                allPurchaseInvoices = [...allPurchaseInvoices, ...newInvoices];
                renderPurchaseInvoices(newInvoices, true);
            }
            if (newInvoices.length > 0) currentPage++;
        } else {
            if (!isLoadMore) {
                purchaseInvoicesTableBody.innerHTML = `<tr><td colspan="5" class="table-error-cell">${result.message}</td></tr>`;
                if (purchaseInvoicesCardView) purchaseInvoicesCardView.innerHTML = `<div class="table-error-cell">${result.message}</div>`; 
            } else {
                showToast(result.message, 'error');
            }
        }
    } catch (error) {
        console.error("Fetch Purchases Error:", error);
    } finally {
        isLoading = false;
    }
};

const renderPurchaseInvoices = (invoices, append = false) => {
    if (!purchaseInvoicesTableBody) return;
    if (!purchaseInvoicesCardView) purchaseInvoicesCardView = document.getElementById('purchase-invoices-card-view');

    if (!append) {
        purchaseInvoicesTableBody.innerHTML = '';
        if (purchaseInvoicesCardView) purchaseInvoicesCardView.innerHTML = '';

        if (!invoices || invoices.length === 0) {
            purchaseInvoicesTableBody.innerHTML = `<tr><td colspan="5" class="table-empty-cell">هیچ فاکتور خریدی یافت نشد.</td></tr>`;
            if (purchaseInvoicesCardView) purchaseInvoicesCardView.innerHTML = `<div class="table-empty-cell">هیچ فاکتور خریدی یافت نشد.</div>`;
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
                    <button class="edit-invoice-btn icon-btn" data-id="${inv.id}" data-type="purchase"><i data-lucide="edit" class="h-5 w-5 pointer-events-none"></i></button>
                    <button class="delete-invoice-btn icon-btn-danger" data-id="${inv.id}" data-type="purchase"><i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i></button>
                    <button class="icon-btn"><i data-lucide="printer" class="h-5 w-5"></i></button>
                </div>
            </td>`;
        tableFragment.appendChild(tr);

        if (purchaseInvoicesCardView) {
            const card = document.createElement('div');
            card.className = 'mobile-card';
            card.innerHTML = `
                <div class="mobile-card-header"><span class="mobile-card-title">فاکتور خرید #${inv.id}</span><span class="text-sm text-slate-500">${invDate}</span></div>
                <div class="mobile-card-body">
                    <div class="mobile-card-row"><span class="mobile-card-label">فروشنده:</span><span class="mobile-card-value">${inv.account_name}</span></div>
                    <div class="mobile-card-row"><span class="mobile-card-label">مبلغ کل:</span><span class="mobile-card-value text-red-600">${invTotal}</span></div>
                </div>
                <div class="mobile-card-actions">
                    <button class="edit-invoice-btn icon-btn flex-1 justify-center flex items-center gap-2 text-sm" data-id="${inv.id}" data-type="purchase"><i data-lucide="edit" class="h-5 w-5 pointer-events-none"></i><span>ویرایش</span></button>
                    <button class="delete-invoice-btn icon-btn-danger flex-1 justify-center flex items-center gap-2 text-sm" data-id="${inv.id}" data-type="purchase"><i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i><span>حذف</span></button>
                </div>`;
            cardFragment.appendChild(card);
        }
    });
    purchaseInvoicesTableBody.appendChild(tableFragment);
    if (purchaseInvoicesCardView) purchaseInvoicesCardView.appendChild(cardFragment); 
    createIcons();
};

// [جدید] مدیریت کلیک دکمه‌های جدول (ویرایش/حذف)
const handleTableOrCardClick = async (e) => {
    const editBtn = e.target.closest('.edit-invoice-btn');
    const deleteBtn = e.target.closest('.delete-invoice-btn');
    
    if (editBtn) {
        const invoiceId = editBtn.dataset.id;
        // [تغییر] به جای مودال، تابع ویرایش داخل صفحه را صدا می‌زند
        editPurchaseInvoiceInPage(invoiceId);
    }
    
    if (deleteBtn) {
        const invoiceId = deleteBtn.dataset.id;
        showConfirm(
            'حذف فاکتور',
            `آیا از حذف این فاکتور مطمئن هستید؟ تمام مبالغ و کالاها برگردانده خواهند شد.`,
            async () => {
                const result = await apiCall('delete_invoice', 'POST', { id: invoiceId });
                if (result.success) {
                    showToast('فاکتور با موفقیت حذف شد.', 'success');
                    fetchPurchaseInvoices();
                } else {
                    showToast(result.message || 'خطا در حذف فاکتور', 'error');
                }
            }
        );
    }
};

// [جدید] تابع ویرایش فاکتور در صفحه اصلی
const editPurchaseInvoiceInPage = async (invoiceId) => {
    const result = await apiCall(`get_invoice_details&id=${invoiceId}`);
    if (!result.success) {
        showToast('خطا در دریافت اطلاعات فاکتور', 'error');
        return;
    }

    const data = result.data;
    const inv = data.invoice || data; // Handle differing structure if needed

    // باز کردن فرم
    await showPurchaseInvoiceCreateView(false);

    // پر کردن State
    currentInvoiceState.id = inv.id;
    currentInvoiceState.accountId = inv.account_id;
    
    // پیدا کردن نام فروشنده (ممکن است نیاز به فچ جداگانه باشد اما فعلا از لیست اکانت‌ها که کش شده یا فچ می‌شود استفاده می‌کنیم یا نام نمایشی)
    // برای سادگی، نام را از DOM یا کش اگر موجود بود می‌گیریم، وگرنه "فروشنده (شناسه ...)"
    // راه بهتر: یک درخواست کوچک برای نام اکانت یا استفاده از لیست موجود
    currentInvoiceState.accountName = "بارگذاری...";
    apiCall(`get_account_details&id=${inv.account_id}`).then(res => {
        if(res.success) {
            currentInvoiceState.accountName = res.data.name;
            document.getElementById('purchase-vendor-name').textContent = res.data.name;
            document.getElementById('purchase-vendor-name').classList.add('text-blue-600');
        }
    });

    currentInvoiceState.date = new Date(inv.invoice_date);
    document.getElementById('purchase-invoice-date').value = gregorianToJalali(inv.invoice_date);

    // آیتم‌ها
    currentInvoiceState.items = [];
    if (inv.items && inv.items.length > 0) {
        inv.items.forEach(item => {
            currentInvoiceState.items.push({
                productId: item.productId,
                productName: item.productName,
                quantity: parseFloat(item.quantity),
                price: parseFloat(item.price)
            });
        });
    }

    // استخراج پرداخت و منبع از توضیحات (چون ستون جدا نداشتیم)
    // فرمت: [PAY:10000:fund_1]
    let description = inv.description || '';
    let payment = 0;
    let paymentSource = '';
    
    const payMatch = description.match(/\[PAY:(\d+):([a-zA-Z0-9_]+)\]/);
    if (payMatch) {
        payment = parseFloat(payMatch[1]);
        paymentSource = payMatch[2];
        // حذف تگ از توضیحات نمایشی
        description = description.replace(payMatch[0], '').trim();
    }
    
    // پاک کردن سایر تگ‌های سیستمی از توضیحات
    description = description.replace(/تخفیف:.*\|/g, '').replace(/پرداختی:.*/g, '').trim();

    currentInvoiceState.payment = payment;
    currentInvoiceState.paymentSource = paymentSource;
    currentInvoiceState.description = description;

    // محاسبه تخفیف: (جمع اقلام) - (مبلغ کل ذخیره شده)
    let itemsSum = 0;
    currentInvoiceState.items.forEach(i => itemsSum += i.quantity * i.price);
    let totalSaved = parseFloat(inv.total_amount);
    let discountVal = Math.max(0, itemsSum - totalSaved);
    
    currentInvoiceState.discount = { type: 'amount', value: discountVal };

    renderInvoiceFormFromState();
};

const showPurchaseInvoiceListView = () => { 
    purchasesListView.classList.remove('hidden'); 
    purchasesCreateView.classList.add('hidden'); 
    vendorSelectView.classList.add('hidden');
    productSelectView.classList.add('hidden');
};

const showPurchaseInvoiceCreateView = async (keepState = false) => {
    purchasesListView.classList.add('hidden');
    purchasesCreateView.classList.remove('hidden');
    
    if (paymentSourceSelect && paymentSourceSelect.options.length <= 1) {
        const [funds, banks] = await Promise.all([
            apiCall('get_treasury_items&type=funds'),
            apiCall('get_treasury_items&type=banks')
        ]);
        let options = '<option value="">انتخاب کنید...</option>';
        if (funds.success) funds.data.forEach(f => options += `<option value="fund_${f.id}">صندوق: ${f.name} (موجودی: ${formatCurrency(f.balance)})</option>`);
        if (banks.success) banks.data.forEach(b => options += `<option value="bank_${b.id}">بانک: ${b.bank_name} (موجودی: ${formatCurrency(b.balance)})</option>`);
        paymentSourceSelect.innerHTML = options;
    }

    if (!keepState) {
        currentInvoiceState = {
            id: null, // ریست کردن ID برای فاکتور جدید
            accountId: null, accountName: '', items: [],
            discount: { type: 'amount', value: 0 },
            date: new Date(), description: '', payment: 0, paymentSource: '', redirectAfterSave: true
        };
        if(typeof persianDate !== 'undefined') {
            const dateEl = document.getElementById('purchase-invoice-date');
            if(dateEl) dateEl.value = new persianDate().format('YYYY/MM/DD');
        }
    }

    renderInvoiceFormFromState();
};

const renderInvoiceFormFromState = () => {
    const vendorNameEl = document.getElementById('purchase-vendor-name');
    const vendorDetailsEl = document.getElementById('purchase-vendor-details');
    if (currentInvoiceState.accountId) {
        vendorNameEl.textContent = currentInvoiceState.accountName;
        vendorNameEl.classList.add('text-blue-600');
        vendorDetailsEl.textContent = 'برای تغییر کلیک کنید';
    } else {
        vendorNameEl.textContent = 'انتخاب فروشنده...';
        vendorNameEl.classList.remove('text-blue-600');
        vendorDetailsEl.textContent = 'برای جستجو کلیک کنید';
    }

    purchaseInvoiceItemsBody.innerHTML = '';
    if (currentInvoiceState.items.length === 0) {
        addPurchaseInvoiceItemRow(); 
    } else {
        currentInvoiceState.items.forEach(item => addPurchaseInvoiceItemRow(item));
    }

    discountInput.value = currentInvoiceState.discount.value || '';
    paymentInput.value = currentInvoiceState.payment || '';
    if(paymentSourceSelect) paymentSourceSelect.value = currentInvoiceState.paymentSource || '';
    document.getElementById('purchase-invoice-desc').value = currentInvoiceState.description;
    
    const activeTypeBtn = document.querySelector(`.discount-type-btn[data-type="${currentInvoiceState.discount.type}"]`);
    if(activeTypeBtn) {
        document.querySelectorAll('.discount-type-btn').forEach(b => b.classList.remove('active-discount', 'bg-slate-200', 'font-bold'));
        activeTypeBtn.classList.add('active-discount', 'bg-slate-200', 'font-bold');
    }

    updatePurchaseInvoiceTotal();
};

const addPurchaseInvoiceItemRow = (item = {}) => {
    const newRow = document.createElement('tr');
    newRow.className = 'purchase-invoice-item-row group hover:bg-slate-50 transition-colors';
    
    newRow.innerHTML = `
        <td class="p-2 text-center text-slate-400 text-xs row-number"></td>
        <td class="p-2">
            <div class="relative">
                <input type="hidden" class="product-id" value="${item.productId || ''}">
                <div class="flex items-center">
                    <input type="text" placeholder="نام کالا را تایپ کنید..." 
                           class="product-search form-input w-full text-sm border-slate-200 focus:border-blue-500 rounded-l-lg rounded-r-none !ring-0" 
                           value="${item.productName || ''}">
                    <button type="button" class="bg-slate-100 border border-l-0 border-slate-200 px-2 py-2 rounded-r-lg hover:bg-slate-200 text-slate-500 quick-list-btn" title="لیست کالاها">
                        <i data-lucide="list" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="search-results hidden absolute top-full right-0 w-full bg-white border border-slate-200 rounded-lg shadow-xl z-20 max-h-48 overflow-y-auto"></div>
            </div>
        </td>
        <td class="p-2"><input type="number" value="${item.quantity || 1}" min="1" class="quantity form-input w-full text-center font-bold text-slate-700"></td>
        <td class="p-2"><input type="number" value="${item.price || 0}" min="0" class="price form-input w-full text-center font-bold text-slate-700 dir-ltr"></td>
        <td class="p-2"><div class="row-total text-left font-bold text-slate-800 text-sm pl-2">${formatCurrency(item.total || 0)}</div></td>
        <td class="p-2 text-center">
            <button type="button" class="delete-item-btn p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors">
                <i data-lucide="trash" class="h-4 w-4 pointer-events-none"></i>
            </button>
        </td>
    `;
    
    purchaseInvoiceItemsBody.appendChild(newRow);
    updateRowNumbers();
    createIcons();

    if (!item.productId) {
        setTimeout(() => newRow.querySelector('.product-search').focus(), 50);
    }
};

const updateRowNumbers = () => {
    document.querySelectorAll('#purchase-invoice-items-body tr').forEach((row, index) => {
        row.querySelector('.row-number').textContent = index + 1;
    });
};

const updatePurchaseInvoiceTotal = () => {
    let itemsTotal = 0;
    
    document.querySelectorAll('#purchase-invoice-items-body .purchase-invoice-item-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.quantity').value) || 0;
        const prc = parseFloat(row.querySelector('.price').value) || 0;
        const tot = qty * prc;
        row.querySelector('.row-total').textContent = Number(tot).toLocaleString('fa-IR');
        itemsTotal += tot;
    });

    itemsTotalEl.textContent = formatCurrency(itemsTotal);

    let discountVal = parseFloat(discountInput.value) || 0;
    let discountAmount = 0;
    
    if (currentInvoiceState.discount.type === 'percent') {
        if(discountVal > 100) discountVal = 100;
        discountAmount = Math.round((itemsTotal * discountVal) / 100);
        discountDisplayEl.textContent = `${formatCurrency(discountAmount)} کسر شد`;
        discountDisplayEl.classList.remove('hidden');
    } else {
        discountAmount = discountVal;
        discountDisplayEl.classList.add('hidden');
    }

    let paymentVal = parseFloat(paymentInput.value) || 0;
    const finalTotal = itemsTotal - discountAmount - paymentVal;
    
    finalTotalEl.textContent = Number(finalTotal).toLocaleString('fa-IR');
    
    if (finalTotal < 0) {
        finalTotalEl.classList.add('text-green-600');
        finalTotalEl.classList.remove('text-black');
    } else {
        finalTotalEl.classList.remove('text-green-600');
        finalTotalEl.classList.add('text-black');
    }
};

// --- Selection Logic (Vendor & Product) ---

const openVendorSelection = async (searchTerm = '') => {
    purchasesCreateView.classList.add('hidden');
    vendorSelectView.classList.remove('hidden');
    
    if (searchTerm === '') {
        vendorSearchInput.value = '';
        vendorListContainer.innerHTML = '<div class="col-span-full text-center p-4">در حال بارگذاری...</div>';
    }
    
    const res = await apiCall(`get_accounts&type=supplier&term=${encodeURIComponent(searchTerm)}`);
    vendorListContainer.innerHTML = '';
    
    if (res.success && res.data) {
        if(res.data.length === 0) {
            vendorListContainer.innerHTML = '<div class="col-span-full text-center p-4 text-slate-500">فروشنده‌ای یافت نشد.</div>';
            return;
        }
        res.data.forEach(acc => {
            const div = document.createElement('div');
            div.className = 'bg-white border hover:border-blue-400 p-3 rounded-xl cursor-pointer shadow-sm transition-all flex items-center gap-3';
            div.innerHTML = `
                <div class="bg-blue-50 text-blue-600 w-10 h-10 rounded-full flex items-center justify-center font-bold text-lg">${acc.name.charAt(0)}</div>
                <div><div class="font-bold text-slate-800">${acc.name}</div><div class="text-xs text-slate-500">${acc.phone || 'بدون شماره'}</div></div>
            `;
            div.onclick = () => {
                currentInvoiceState.accountId = acc.id;
                currentInvoiceState.accountName = acc.name;
                vendorSelectView.classList.add('hidden');
                purchasesCreateView.classList.remove('hidden');
                renderInvoiceFormFromState();
            };
            vendorListContainer.appendChild(div);
        });
    }
};

const openProductSelection = (forServices = false) => {
    purchasesCreateView.classList.add('hidden');
    productSelectView.classList.remove('hidden');
    document.getElementById('product-select-title').textContent = forServices ? 'انتخاب خدمات' : 'انتخاب کالا';
    
    productSelectSearchInput.value = '';
    productSelectTerm = '';
    productSelectPage = 1;
    hasMoreProductsSelect = true;
    productSelectContainer.innerHTML = '';
    
    fetchProductsForSelection();
};

const fetchProductsForSelection = async () => {
    if (isProductSelectLoading || !hasMoreProductsSelect) return;
    
    isProductSelectLoading = true;
    productSelectLoading.classList.remove('hidden');
    
    try {
        const result = await apiCall(`get_products&page=${productSelectPage}&limit=20&term=${encodeURIComponent(productSelectTerm)}`);
        
        if (result.success) {
            const products = result.data;
            if (products.length < 20) hasMoreProductsSelect = false;
            
            if (productSelectPage === 1 && products.length === 0) {
                productSelectContainer.innerHTML = '<div class="text-center p-4 text-slate-500">موردی یافت نشد.</div>';
            } else {
                renderProductSelectionItems(products);
            }
            
            if(products.length > 0) productSelectPage++;
        }
    } catch (e) { console.error(e); } 
    finally {
        isProductSelectLoading = false;
        productSelectLoading.classList.add('hidden');
    }
};

const renderProductSelectionItems = (products) => {
    const fragment = document.createDocumentFragment();
    products.forEach(prod => {
        const div = document.createElement('div');
        div.className = 'bg-white border-b p-3 hover:bg-slate-50 cursor-pointer flex justify-between items-center';
        div.innerHTML = `
            <div>
                <div class="font-bold text-sm text-slate-800">${prod.name}</div>
                <div class="text-xs text-slate-500 mt-1">موجودی: ${prod.stock} ${prod.unit_name || ''} | قیمت خرید: <span class="text-slate-700 font-bold">${formatCurrency(prod.purchase_price)}</span></div>
            </div>
            <button class="bg-blue-50 text-blue-600 px-3 py-1 rounded text-xs font-bold hover:bg-blue-100">انتخاب</button>
        `;
        div.onclick = () => {
            currentInvoiceState.items.push({
                productId: prod.id,
                productName: prod.name,
                quantity: 1,
                price: parseFloat(prod.purchase_price) || 0
            });
            productSelectView.classList.add('hidden');
            purchasesCreateView.classList.remove('hidden');
            renderInvoiceFormFromState();
            showToast(`"${prod.name}" به فاکتور اضافه شد`, 'success');
        };
        fragment.appendChild(div);
    });
    productSelectContainer.appendChild(fragment);
};

const saveCurrentState = () => {
    const rows = document.querySelectorAll('#purchase-invoice-items-body .purchase-invoice-item-row');
    currentInvoiceState.items = [];
    rows.forEach(row => {
        const pid = row.querySelector('.product-id').value;
        if(pid) {
            currentInvoiceState.items.push({
                productId: pid,
                productName: row.querySelector('.product-search').value,
                quantity: parseFloat(row.querySelector('.quantity').value) || 1,
                price: parseFloat(row.querySelector('.price').value) || 0
            });
        }
    });
    
    currentInvoiceState.discount.value = parseFloat(discountInput.value) || 0;
    currentInvoiceState.payment = parseFloat(paymentInput.value) || 0;
    if(paymentSourceSelect) currentInvoiceState.paymentSource = paymentSourceSelect.value;
    document.getElementById('purchase-invoice-desc').value = currentInvoiceState.description;
};

// --- Initialization ---
export const initPurchaseLogic = () => {
    purchasesListView = document.getElementById('purchases-list-view');
    purchasesCreateView = document.getElementById('purchases-create-view');
    vendorSelectView = document.getElementById('purchase-vendor-select-view');
    productSelectView = document.getElementById('purchase-product-select-view');
    
    createPurchaseInvoiceBtn = document.getElementById('create-purchase-invoice-btn');
    backToPurchaseInvoicesBtn = document.getElementById('back-to-purchase-invoices-btn');
    cancelPurchaseInvoiceBtn = document.getElementById('cancel-purchase-invoice-btn');
    
    purchaseInvoiceForm = document.getElementById('purchase-invoice-form');
    purchaseInvoicesTableBody = document.getElementById('purchase-invoices-table-body');
    purchaseInvoiceItemsBody = document.getElementById('purchase-invoice-items-body');
    addPurchaseInvoiceItemBtn = document.getElementById('add-purchase-invoice-item-btn');
    
    itemsTotalEl = document.getElementById('purchase-items-total');
    finalTotalEl = document.getElementById('purchase-final-total');
    discountDisplayEl = document.getElementById('purchase-discount-display');
    discountInput = document.getElementById('purchase-discount-input');
    paymentInput = document.getElementById('purchase-payment-amount');
    paymentSourceSelect = document.getElementById('purchase-payment-source');
    
    vendorSearchInput = document.getElementById('vendor-search-input');
    vendorListContainer = document.getElementById('vendor-list-container');
    productSelectSearchInput = document.getElementById('product-select-search-input');
    productSelectContainer = document.getElementById('product-select-container');
    productSelectScrollArea = document.getElementById('product-select-scroll-area');
    productSelectLoading = document.getElementById('product-select-loading');

    // Button Events
    if (createPurchaseInvoiceBtn) createPurchaseInvoiceBtn.addEventListener('click', () => showPurchaseInvoiceCreateView(false));
    if (backToPurchaseInvoicesBtn) backToPurchaseInvoicesBtn.addEventListener('click', showPurchaseInvoiceListView);
    if (cancelPurchaseInvoiceBtn) cancelPurchaseInvoiceBtn.addEventListener('click', showPurchaseInvoiceListView);
    
    document.getElementById('purchase-vendor-selector').addEventListener('click', () => { saveCurrentState(); openVendorSelection(); });
    document.getElementById('close-vendor-select-btn').addEventListener('click', () => { vendorSelectView.classList.add('hidden'); purchasesCreateView.classList.remove('hidden'); });
    
    document.getElementById('btn-open-product-list').addEventListener('click', () => { saveCurrentState(); openProductSelection(false); });
    document.getElementById('btn-open-services').addEventListener('click', () => { saveCurrentState(); openProductSelection(true); });
    document.getElementById('close-product-select-btn').addEventListener('click', () => { productSelectView.classList.add('hidden'); purchasesCreateView.classList.remove('hidden'); });

    let vendorSearchTimeout;
    if(vendorSearchInput) {
        vendorSearchInput.addEventListener('input', (e) => {
            clearTimeout(vendorSearchTimeout);
            vendorSearchTimeout = setTimeout(() => openVendorSelection(e.target.value), 500);
        });
    }

    let productSelectSearchTimeout;
    if(productSelectSearchInput) {
        productSelectSearchInput.addEventListener('input', (e) => {
            clearTimeout(productSelectSearchTimeout);
            productSelectSearchTimeout = setTimeout(() => {
                productSelectTerm = e.target.value;
                productSelectPage = 1;
                hasMoreProductsSelect = true;
                productSelectContainer.innerHTML = '';
                fetchProductsForSelection();
            }, 500);
        });
    }
    
    if(productSelectScrollArea) {
        productSelectScrollArea.addEventListener('scroll', () => {
            if (productSelectScrollArea.scrollTop + productSelectScrollArea.clientHeight >= productSelectScrollArea.scrollHeight - 50) {
                fetchProductsForSelection();
            }
        });
    }

    document.getElementById('btn-create-new-product').addEventListener('click', () => {
        saveCurrentState();
        window.invoiceReturnFlag = true; 
        const productsLink = document.querySelector('[data-page="products"]');
        if(productsLink) productsLink.click();
        setTimeout(() => {
            const addBtn = document.getElementById('add-product-btn');
            if(addBtn) addBtn.click();
        }, 500);
    });

    document.addEventListener('app:return-to-invoice', () => {
        if (window.handleNavigation) {
            window.handleNavigation('purchases');
        } else {
            document.querySelectorAll('.page').forEach(p => p.classList.add('hidden'));
            document.getElementById('page-purchases').classList.remove('hidden');
        }
        
        setTimeout(() => {
            showPurchaseInvoiceCreateView(true);
        }, 100);
    });

    if (addPurchaseInvoiceItemBtn) addPurchaseInvoiceItemBtn.addEventListener('click', () => addPurchaseInvoiceItemRow());

    document.querySelectorAll('.discount-type-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.discount-type-btn').forEach(b => b.classList.remove('active-discount', 'bg-slate-200', 'font-bold'));
            e.target.classList.add('active-discount', 'bg-slate-200', 'font-bold');
            currentInvoiceState.discount.type = e.target.dataset.type;
            updatePurchaseInvoiceTotal();
        });
    });

    if(discountInput) discountInput.addEventListener('input', updatePurchaseInvoiceTotal);
    
    if(paymentInput) paymentInput.addEventListener('input', updatePurchaseInvoiceTotal);

    if (purchaseInvoicesTableBody) {
        purchaseInvoicesTableBody.addEventListener('click', async (e) => {
            handleTableOrCardClick(e);
        });
    }
    
    if (purchaseInvoicesCardView) {
        purchaseInvoicesCardView.addEventListener('click', async (e) => {
            handleTableOrCardClick(e);
        });
    }

    if (purchaseInvoiceItemsBody) {
        purchaseInvoiceItemsBody.addEventListener('click', (e) => {
            if (e.target.closest('.delete-item-btn')) {
                e.target.closest('tr').remove();
                updateRowNumbers();
                updatePurchaseInvoiceTotal();
            }
            if (e.target.closest('.quick-list-btn')) {
                saveCurrentState();
                openProductSelection(false);
            }
        });

        purchaseInvoiceItemsBody.addEventListener('input', (e) => {
            if (e.target.classList.contains('quantity') || e.target.classList.contains('price')) {
                updatePurchaseInvoiceTotal();
            }
        });

        let searchTimeout;
        purchaseInvoiceItemsBody.addEventListener('input', (e) => {
            if (!e.target.classList.contains('product-search')) return;
            const input = e.target;
            const resultsContainer = input.parentElement.parentElement.querySelector('.search-results');
            const term = input.value.trim();
            
            clearTimeout(searchTimeout);
            if (term.length < 2) { resultsContainer.classList.add('hidden'); return; }

            searchTimeout = setTimeout(async () => {
                const res = await apiCall(`get_products&term=${encodeURIComponent(term)}`);
                resultsContainer.innerHTML = '';
                if(res.success && res.data.length > 0) {
                    res.data.forEach(p => {
                        const div = document.createElement('div');
                        div.className = "p-2 hover:bg-blue-50 cursor-pointer border-b text-sm";
                        div.innerHTML = `<div class="font-bold">${p.name}</div><div class="text-xs text-slate-500">موجودی: ${p.stock} | خرید: ${formatCurrency(p.purchase_price)}</div>`;
                        div.onclick = () => {
                            const row = input.closest('tr');
                            row.querySelector('.product-id').value = p.id;
                            input.value = p.name;
                            row.querySelector('.price').value = p.purchase_price;
                            resultsContainer.classList.add('hidden');
                            updatePurchaseInvoiceTotal();
                            row.querySelector('.quantity').focus();
                        };
                        resultsContainer.appendChild(div);
                    });
                    resultsContainer.classList.remove('hidden');
                } else { resultsContainer.classList.add('hidden'); }
            }, 300);
        });

        document.addEventListener('click', (e) => {
            if(!e.target.closest('.search-results') && !e.target.classList.contains('product-search')) {
                document.querySelectorAll('.search-results').forEach(el => el.classList.add('hidden'));
            }
        });

        purchaseInvoiceItemsBody.addEventListener('keydown', (e) => {
            if((e.key === 'Tab' && !e.shiftKey) || e.key === 'Enter') {
                if(e.target.classList.contains('price')) {
                    const row = e.target.closest('tr');
                    if(row === purchaseInvoiceItemsBody.lastElementChild) {
                        e.preventDefault();
                        addPurchaseInvoiceItemRow();
                    }
                }
            }
        });
    }

    if (purchaseInvoiceForm) purchaseInvoiceForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        saveCurrentState(); 

        if (!currentInvoiceState.accountId) return showToast('لطفاً فروشنده را انتخاب کنید.', 'error');
        if (currentInvoiceState.items.length === 0) return showToast('فاکتور خالی است.', 'error');
        
        if (currentInvoiceState.payment > 0 && !currentInvoiceState.paymentSource) {
            return showToast('لطفاً منبع پرداخت (صندوق/بانک) را انتخاب کنید.', 'error');
        }

        toggleButtonState('save-purchase-invoice-btn', true);

        // محاسبه مبلغ کل فاکتور برای ارسال به دیتابیس (بدون کسر پرداخت)
        let itemsTotal = 0;
        let discountVal = parseFloat(discountInput.value) || 0;
        let discountAmount = 0;

        currentInvoiceState.items.forEach(i => {
            itemsTotal += i.quantity * i.price;
        });

        if (currentInvoiceState.discount.type === 'percent') {
            if(discountVal > 100) discountVal = 100;
            discountAmount = Math.round((itemsTotal * discountVal) / 100);
        } else {
            discountAmount = discountVal;
        }
        
        const invoiceRealTotal = Math.max(0, itemsTotal - discountAmount);

        const payload = {
            id: currentInvoiceState.id, // [مهم] ارسال ID برای ویرایش
            accountId: currentInvoiceState.accountId,
            invoiceDate: jalaliToGregorian(document.getElementById('purchase-invoice-date').value),
            totalAmount: invoiceRealTotal,
            discount: currentInvoiceState.discount,
            paymentAmount: currentInvoiceState.payment,
            paymentSource: currentInvoiceState.paymentSource, 
            description: currentInvoiceState.description,
            itemDetails: currentInvoiceState.items.map(i => ({ 
                item: { productId: i.productId, quantity: i.quantity, price: i.price }, 
                total: i.quantity * i.price 
            }))
        };

        const result = await apiCall('save_purchase_invoice', 'POST', payload);
        toggleButtonState('save-purchase-invoice-btn', false);

        if (result.success) {
            showToast(result.message, 'success');
            const redirect = document.getElementById('purchase-redirect-check').checked;
            if(redirect) {
                showPurchaseInvoiceListView();
                fetchPurchaseInvoices();
            } else {
                showPurchaseInvoiceCreateView(false);
            }
        } else {
            showToast(result.message, 'error');
        }
    });

    if (window.returnToPurchaseInvoice) {
        window.returnToPurchaseInvoice = false;
        const salesLink = document.querySelector('[data-page="purchases"]');
        if(salesLink) salesLink.click();
        setTimeout(() => {
            showPurchaseInvoiceCreateView(true);
        }, 100);
    }
};