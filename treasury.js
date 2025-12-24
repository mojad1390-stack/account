import { apiCall, showToast, createIcons, showConfirm, formatCurrency, formatDate, formatDateTime, toPersianDigits, initPersianDatepicker, gregorianToJalali, gregorianToJalaliDateTime, jalaliToGregorian } from './utils.js';

let currentTab = 'expenses';
let treasuryTableBody, treasuryCardView, treasuryTableHeader, treasuryDetailsView, treasuryFormView, treasuryMainView;
let sourceSelectView, categorySelectView; 
let currentDetailId = null;
let statsCountEl, statsSumEl; 

const defaultImages = {
    expenses: 'https://placehold.co/100x100/f1f5f9/94a3b8?text=Exp',
    checks: 'https://placehold.co/100x100/f1f5f9/94a3b8?text=Check',
    funds: 'https://placehold.co/100x100/f1f5f9/94a3b8?text=Fund',
    banks: 'https://placehold.co/100x100/f1f5f9/94a3b8?text=Bank'
};

let trImageInput, trImagePreview, trImagePlaceholder, trImagePath, trImageRemoveBtn, trBrowseLibraryBtn;

export const initTreasuryLogic = () => {
    treasuryTableBody = document.getElementById('treasury-table-body');
    treasuryCardView = document.getElementById('treasury-card-view');
    treasuryTableHeader = document.getElementById('treasury-table-header');
    
    treasuryDetailsView = document.getElementById('treasury-details-view');
    treasuryFormView = document.getElementById('treasury-form-view');
    treasuryMainView = document.getElementById('treasury-main-view');
    
    sourceSelectView = document.getElementById('treasury-source-select-view');
    categorySelectView = document.getElementById('treasury-category-select-view');
    
    statsCountEl = document.getElementById('treasury-stats-count');
    statsSumEl = document.getElementById('treasury-stats-sum');

    trImageInput = document.getElementById('treasury-image-input');
    trImagePreview = document.getElementById('treasury-image-preview');
    trImagePlaceholder = document.getElementById('treasury-image-placeholder');
    trImagePath = document.getElementById('treasury-image-path');
    trImageRemoveBtn = document.getElementById('treasury-image-remove');
    trBrowseLibraryBtn = document.getElementById('browse-treasury-image-library-btn');

    initPersianDatepicker();

    document.querySelectorAll('.treasury-tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.treasury-tab-btn').forEach(b => {
                b.className = 'treasury-tab-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors';
            });
            e.target.className = 'treasury-tab-btn px-3 py-1 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100 transition-colors';
            
            currentTab = e.target.dataset.tab;
            updateAddButtonLabel();
            updateSearchPlaceholder();
            fetchTreasuryItems();
        });
    });

    const addBtn = document.getElementById('add-treasury-btn');
    if(addBtn) addBtn.addEventListener('click', () => { currentDetailId = null; openTreasuryForm(); });

    // [اصلاح] اضافه کردن شرط وجود المنت برای جلوگیری از خطا
    const backBtn = document.getElementById('back-to-treasury-list');
    if(backBtn) backBtn.addEventListener('click', resetTreasuryView);

    const cancelHeadBtn = document.getElementById('cancel-treasury-form-head');
    if(cancelHeadBtn) cancelHeadBtn.addEventListener('click', closeForm);

    const cancelBtn = document.getElementById('cancel-treasury-btn');
    if(cancelBtn) cancelBtn.addEventListener('click', closeForm);

    const formEl = document.getElementById('treasury-form');
    if(formEl) formEl.addEventListener('submit', handleFormSubmit);

    const delItemBtn = document.getElementById('delete-treasury-item-btn');
    if(delItemBtn) delItemBtn.addEventListener('click', deleteCurrentItem);

    const editItemBtn = document.getElementById('edit-treasury-item-btn');
    if(editItemBtn) editItemBtn.addEventListener('click', () => { if(currentDetailId) fetchAndEdit(currentDetailId); });

    if (trImageInput) trImageInput.addEventListener('change', (e) => handleImagePreview(e.target.files[0]));
    if (trImageRemoveBtn) trImageRemoveBtn.addEventListener('click', resetImageUploader);
    
    if (trBrowseLibraryBtn) {
        trBrowseLibraryBtn.addEventListener('click', () => {
            openImageLibraryModal((selectedPath) => {
                trImagePath.value = selectedPath;
                trImagePreview.src = selectedPath;
                trImagePreview.classList.remove('hidden');
                trImagePlaceholder.classList.add('hidden');
                trImageRemoveBtn.classList.remove('hidden');
            });
        });
    }

    const catSelectBtn = document.getElementById('tr-open-category-select');
    if(catSelectBtn) catSelectBtn.addEventListener('click', openCategorySelection);
    
    const closeCatBtn = document.getElementById('close-category-select-btn');
    if(closeCatBtn) {
        closeCatBtn.addEventListener('click', () => {
            if(categorySelectView) categorySelectView.classList.add('hidden');
            if(treasuryFormView) treasuryFormView.classList.remove('hidden');
        });
    }

    // [تغییر] حذف لیسنر دستی و استفاده از onclick در HTML برای اطمینان بیشتر
    // const addCategoryBtn = document.getElementById('add-category-btn');
    // if(addCategoryBtn) addCategoryBtn.addEventListener('click', addNewCategory);

    const catContainer = document.getElementById('category-list-container');
    if(catContainer) {
        catContainer.addEventListener('click', (e) => {
            if (e.target.closest('.cat-action-btn')) return;
            const item = e.target.closest('.category-item-row');
            if(item) {
                document.getElementById('tr-exp-category-id').value = item.dataset.id;
                document.getElementById('tr-exp-category-name').value = item.dataset.name;
                categorySelectView.classList.add('hidden');
                treasuryFormView.classList.remove('hidden');
            }
        });
    }

    const sourceSelectBtn = document.getElementById('tr-open-source-select');
    if(sourceSelectBtn) sourceSelectBtn.addEventListener('click', openSourceSelection);

    const closeSourceBtn = document.getElementById('close-source-select-btn');
    if(closeSourceBtn) {
        closeSourceBtn.addEventListener('click', () => {
            if(sourceSelectView) sourceSelectView.classList.add('hidden');
            if(treasuryFormView) treasuryFormView.classList.remove('hidden');
        });
    }

    const sourceSearch = document.getElementById('source-search-input');
    if(sourceSearch) {
        sourceSearch.addEventListener('input', (e) => {
            loadSourcesForSelection(e.target.value);
        });
    }

    document.addEventListener('app:search', (e) => {
        if (e.detail.page === 'treasury') fetchTreasuryItems(e.detail.term);
    });

    updateSearchPlaceholder();
};

export const resetTreasuryView = () => {
    if (treasuryDetailsView) treasuryDetailsView.classList.add('hidden');
    if (treasuryFormView) treasuryFormView.classList.add('hidden');
    if (sourceSelectView) sourceSelectView.classList.add('hidden');
    if (categorySelectView) categorySelectView.classList.add('hidden');
    
    if (treasuryMainView) treasuryMainView.classList.remove('hidden');
    
    currentDetailId = null;
    updateSearchPlaceholder();
    fetchTreasuryItems();
};

export const fetchTreasuryItems = async (term = '') => {
    if (!treasuryTableBody) return;
    treasuryTableBody.innerHTML = `<tr><td colspan="5" class="table-loading-cell">در حال بارگذاری...</td></tr>`;
    treasuryCardView.innerHTML = `<div class="table-loading-cell">در حال بارگذاری...</div>`;
    const result = await apiCall(`get_treasury_items&type=${currentTab}&term=${term}`);
    if (result.success && result.stats) {
        if (statsCountEl) statsCountEl.textContent = toPersianDigits(result.stats.count);
        if (statsSumEl) statsSumEl.textContent = Number(result.stats.sum).toLocaleString('fa-IR');
    }
    renderTreasury(result.success ? result.data : []);
};

const renderTreasury = (items) => {
    treasuryTableBody.innerHTML = '';
    treasuryCardView.innerHTML = '';
    
    updateTableHeaders();

    if (!items || items.length === 0) {
        treasuryTableBody.innerHTML = `<tr><td colspan="5" class="table-empty-cell">موردی یافت نشد.</td></tr>`;
        treasuryCardView.innerHTML = `<div class="table-empty-cell">موردی یافت نشد.</div>`;
        return;
    }

    const imgStyle = "width: 40px; height: 40px; object-fit: cover; border-radius: 6px;";

    items.forEach(item => {
        const tr = document.createElement('tr');
        tr.className = 'border-b hover:bg-slate-50 cursor-pointer transition-colors';
        tr.onclick = (e) => { if(!e.target.closest('.action-btn')) openDetails(item); };

        const imgUrl = item.image_path || defaultImages[currentTab];
        const imgTag = `<img src="${imgUrl}" style="${imgStyle}" class="border bg-white" onerror="this.src='${defaultImages[currentTab]}';this.onerror=null;">`;
        
        let trContent = '';
        if (currentTab === 'expenses') {
            trContent = `
                <td class="p-4 align-middle"><div class="flex items-center gap-3">${imgTag}<span class="font-medium text-slate-900">${item.title}</span></div></td>
                <td class="p-4 align-middle font-bold text-red-600 dir-ltr">${formatCurrency(item.amount)}</td>
                <td class="p-4 align-middle text-slate-500">${formatDate(item.expense_date)}</td>
            `;
        } else if (currentTab === 'checks') {
            const statusColors = { 'passed': 'bg-green-100 text-green-700', 'pending': 'bg-yellow-100 text-yellow-700', 'bounced': 'bg-red-100 text-red-700' };
            const statusNames = { 'passed': 'پاس شده', 'pending': 'پاس نشده', 'bounced': 'برگشتی' };
            trContent = `
                <td class="p-4 align-middle"><div class="flex items-center gap-3">${imgTag}<div class="flex flex-col"><span class="font-medium text-slate-900">${item.payer} به ${item.payee}</span><span class="text-xs text-slate-400">سررسید: ${formatDate(item.due_date)}</span></div></div></td>
                <td class="p-4 align-middle font-bold text-slate-700 dir-ltr">${formatCurrency(item.amount)}</td>
                <td class="p-4 align-middle"><span class="px-2 py-1 rounded text-xs ${statusColors[item.status]}">${statusNames[item.status]}</span></td>
            `;
        } else { // Funds & Banks
            const name = item.name || item.bank_name;
            trContent = `
                <td class="p-4 align-middle"><div class="flex items-center gap-3">${imgTag}<span class="font-medium text-slate-900">${name}</span></div></td>
                <td class="p-4 align-middle font-bold text-blue-600 dir-ltr">${formatCurrency(item.balance)}</td>
                <td class="p-4 align-middle text-xs text-slate-500">ورودی: ${formatCurrency(item.total_in || 0)}</td>
            `;
        }

        trContent += `
            <td class="p-4 align-middle">
                <div class="flex items-center gap-2">
                    <button class="action-btn p-2 hover:bg-blue-50 text-blue-600 rounded-lg transition-colors" onclick="event.stopPropagation(); window.editT(${item.id})"><i data-lucide="edit" class="w-4 h-4 pointer-events-none"></i></button>
                    <button class="action-btn p-2 hover:bg-red-50 text-red-600 rounded-lg transition-colors" onclick="event.stopPropagation(); window.delT(${item.id})"><i data-lucide="trash-2" class="w-4 h-4 pointer-events-none"></i></button>
                </div>
            </td>
        `;
        tr.innerHTML = trContent;
        treasuryTableBody.appendChild(tr);

        // --- Card ---
        const card = document.createElement('div');
        card.className = "mobile-card bg-white border border-slate-200 rounded-lg shadow-sm p-3 relative flex items-center gap-3 cursor-pointer transition-colors hover:border-blue-300";
        card.onclick = (e) => { if(!e.target.closest('.action-btn')) openDetails(item); };
        
        let infoHtml = '';
        if (currentTab === 'expenses') {
            infoHtml = `<div class="flex-1 min-w-0"><span class="font-bold text-slate-900 text-sm line-clamp-1">${item.title}</span><span class="text-sm font-bold text-red-600 block mt-1">${formatCurrency(item.amount)}</span><span class="text-xs text-slate-400 block mt-0.5">${formatDate(item.expense_date)}</span></div>`;
        } else if (currentTab === 'checks') {
            infoHtml = `<div class="flex-1 min-w-0"><span class="font-bold text-slate-900 text-sm line-clamp-1">${item.payer} ➜ ${item.payee}</span><span class="text-sm font-bold text-slate-700 block mt-1">${formatCurrency(item.amount)}</span><span class="text-xs text-slate-400 block mt-0.5">${formatDate(item.due_date)}</span></div>`;
        } else {
            const name = item.name || item.bank_name;
            infoHtml = `<div class="flex-1 min-w-0"><span class="font-bold text-slate-900 text-sm">${name}</span><span class="text-xs font-bold text-blue-700 block mt-1">موجودی: ${formatCurrency(item.balance)}</span></div>`;
        }

        card.innerHTML = `<div class="shrink-0"><img src="${imgUrl}" class="rounded-md border bg-white" style="width: 60px; height: 60px; object-fit: cover;" onerror="this.src='${defaultImages[currentTab]}';this.onerror=null;"></div>${infoHtml}<div class="flex flex-col gap-2 shrink-0"><button class="action-btn p-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100" onclick="event.stopPropagation(); window.editT(${item.id})"><i data-lucide="edit" class="w-4 h-4"></i></button><button class="action-btn p-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100" onclick="event.stopPropagation(); window.delT(${item.id})"><i data-lucide="trash-2" class="w-4 h-4"></i></button></div>`;
        treasuryCardView.appendChild(card);
    });
    
    createIcons();
};

const updateTableHeaders = () => {
    let headers = '';
    if (currentTab === 'expenses') {
        headers = `<th class="p-4 font-semibold">عنوان هزینه</th><th class="p-4 font-semibold">مبلغ</th><th class="p-4 font-semibold">تاریخ</th><th class="p-4 font-semibold w-24">عملیات</th>`;
    } else if (currentTab === 'checks') {
        headers = `<th class="p-4 font-semibold">اطلاعات چک</th><th class="p-4 font-semibold">مبلغ</th><th class="p-4 font-semibold">وضعیت</th><th class="p-4 font-semibold w-24">عملیات</th>`;
    } else {
        headers = `<th class="p-4 font-semibold">نام حساب/صندوق</th><th class="p-4 font-semibold">موجودی</th><th class="p-4 font-semibold">گردش</th><th class="p-4 font-semibold w-24">عملیات</th>`;
    }
    treasuryTableHeader.innerHTML = headers;
};

// Global helpers
window.editT = (id) => { currentDetailId = id; fetchAndEdit(id); };
window.delT = (id) => { currentDetailId = id; deleteCurrentItem(); };

// --- Other Functions ---
const openDetails = (item) => {
    currentDetailId = item.id;
    treasuryMainView.classList.add('hidden');
    treasuryDetailsView.classList.remove('hidden');

    const img = document.getElementById('treasury-detail-img');
    if(img) img.src = item.image_path || defaultImages[currentTab];
    
    const grid = document.getElementById('treasury-detail-grid');
    if(grid) {
        grid.innerHTML = '';
        document.getElementById('treasury-detail-desc').textContent = item.description || '-';
        const titleEl = document.getElementById('treasury-detail-title');
        const subtitleEl = document.getElementById('treasury-detail-subtitle');
        if(subtitleEl) subtitleEl.textContent = formatDate(item.expense_date || item.created_at) || '';

        if(currentTab === 'expenses') {
            if(titleEl) titleEl.textContent = item.title;
            addDetailItem(grid, 'مبلغ هزینه', formatCurrency(item.amount), 'font-bold text-red-600');
            // [اصلاح] نمایش دسته‌بندی
            if(item.category_name) addDetailItem(grid, 'دسته‌بندی', item.category_name, 'text-slate-700');
            
            addDetailItem(grid, 'تاریخ ثبت', formatDateTime(item.expense_date), 'text-xs text-slate-400');
            addDetailItem(grid, 'از تاریخ', formatDate(item.date_from));
            addDetailItem(grid, 'تا تاریخ', formatDate(item.date_to));
            
            if(item.source_type && item.source_type !== 'none') {
                const sourceName = item.source_name || `(شناسه ${toPersianDigits(item.source_id)})`;
                const typeName = item.source_type === 'fund' ? 'صندوق' : 'حساب بانکی';
                addDetailItem(grid, 'وضعیت پرداخت', `پرداخت شده از ${typeName}: ${sourceName}`, 'text-green-600');
            } else {
                addDetailItem(grid, 'وضعیت پرداخت', 'ثبت شده (بدون پرداخت)', 'text-slate-500');
            }
        } else if (currentTab === 'checks') {
            if(titleEl) titleEl.textContent = 'چک ' + (item.type === 'pay' ? 'پرداختی' : 'دریافتی');
            addDetailItem(grid, 'مبلغ', formatCurrency(item.amount));
            addDetailItem(grid, 'طرفین', `${item.payer} به ${item.payee}`);
            addDetailItem(grid, 'سررسید', formatDate(item.due_date));
            addDetailItem(grid, 'وضعیت', item.status);
        } else {
            if(titleEl) titleEl.textContent = item.name || item.bank_name;
            if(item.account_number) addDetailItem(grid, 'شماره حساب', toPersianDigits(item.account_number));
            addDetailItem(grid, 'موجودی فعلی', formatCurrency(item.balance), 'text-blue-600 font-bold');
        }
    }
};

const addDetailItem = (container, label, value, valueClass = 'text-slate-800') => {
    container.innerHTML += `<div class="flex justify-between p-3 border-b border-white last:border-0 bg-white rounded-lg mb-2"><span class="text-xs text-slate-500">${label}</span><span class="text-sm font-medium ${valueClass}">${value}</span></div>`;
};

const openTreasuryForm = (data = null) => {
    treasuryMainView.classList.add('hidden');
    treasuryDetailsView.classList.add('hidden');
    treasuryFormView.classList.remove('hidden');
    
    const form = document.getElementById('treasury-form');
    if(form) form.reset();
    document.getElementById('treasury-id').value = '';

    resetImageUploader();
    selectSource('none', null, 'انتخاب حساب یا صندوق...');
    
    document.querySelectorAll('[class^="field-group-"]').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll(`.field-group-${currentTab}`).forEach(el => el.classList.remove('hidden'));

    if (typeof persianDate !== 'undefined') {
        const now = new persianDate();
        document.getElementById('tr-exp-datetime').value = now.format('YYYY/MM/DD HH:mm');
    }

    const nameLabel = document.getElementById('label-fund-bank-name');
    if(nameLabel) nameLabel.textContent = (currentTab === 'banks') ? 'نام بانک' : 'نام صندوق';

    if (data) {
        document.getElementById('treasury-id').value = data.id;
        if(data.image_path) {
            trImagePath.value = data.image_path;
            trImagePreview.src = data.image_path;
            trImagePreview.classList.remove('hidden');
            trImagePlaceholder.classList.add('hidden');
            trImageRemoveBtn.classList.remove('hidden');
        }
        document.getElementById('tr-desc').value = data.description || '';
        
        if(currentTab === 'expenses') {
            document.getElementById('tr-exp-title').value = data.title;
            document.getElementById('tr-amount').value = data.amount;
            
            if(data.expense_date) document.getElementById('tr-exp-datetime').value = gregorianToJalaliDateTime(data.expense_date);
            document.getElementById('tr-exp-date-from').value = gregorianToJalali(data.date_from);
            document.getElementById('tr-exp-date-to').value = gregorianToJalali(data.date_to);
            
            // [اصلاح] پر کردن فیلد نام دسته‌بندی برای نمایش در فرم
            document.getElementById('tr-exp-category-id').value = data.category_id || '';
            document.getElementById('tr-exp-category-name').value = data.category_name || '';
            
            if(data.source_type && data.source_type !== 'none') {
                const sourceName = data.source_name || `(شناسه ${toPersianDigits(data.source_id)})`;
                const typeName = data.source_type === 'fund' ? 'صندوق' : 'بانک';
                selectSource(data.source_type, data.source_id, `پرداخت شده از ${typeName}: ${sourceName}`);
            }
        }  else if (currentTab === 'checks') {
            document.getElementById('tr-chk-type').value = data.type;
            document.getElementById('tr-chk-payer').value = data.payer;
            document.getElementById('tr-chk-payee').value = data.payee;
            document.getElementById('tr-chk-amount').value = data.amount;
            document.getElementById('tr-chk-due').value = gregorianToJalali(data.due_date);
            document.getElementById('tr-chk-status').value = data.status;
        } else {
            document.getElementById('tr-fund-name').value = data.name || data.bank_name;
            document.getElementById('tr-fund-balance').value = data.balance;
            if(data.account_number) document.getElementById('tr-bank-acc').value = data.account_number;
        }
    }
};

const handleFormSubmit = async (e) => {
    e.preventDefault();
    const idVal = document.getElementById('treasury-id').value;
    const id = (idVal && idVal !== '') ? idVal : null;
    
    let amountVal = 0;
    if (currentTab === 'expenses') amountVal = document.getElementById('tr-amount').value;
    else if (currentTab === 'checks') amountVal = document.getElementById('tr-chk-amount').value;
    else amountVal = document.getElementById('tr-fund-balance').value;

    // [اصلاح] اعتبارسنجی فیلدهای اجباری برای هزینه‌ها
    if (currentTab === 'expenses') {
        const title = document.getElementById('tr-exp-title').value;
        const expDate = document.getElementById('tr-exp-datetime').value;
        const srcId = document.getElementById('tr-source-id').value;
        const srcType = document.getElementById('tr-source-type').value;

        if (!title || title.trim() === '') return showToast('عنوان هزینه الزامی است.', 'error');
        if (!amountVal || amountVal <= 0) return showToast('مبلغ هزینه الزامی است.', 'error');
        if (!expDate) return showToast('تاریخ ثبت الزامی است.', 'error');
        if (!srcId || srcType === 'none') return showToast('انتخاب حساب بانکی یا صندوق الزامی است.', 'error');
    }

    const body = {
        id: id,
        type: currentTab,
        image_path: document.getElementById('treasury-image-path').value,
        description: document.getElementById('tr-desc').value,
        
        title: document.getElementById('tr-exp-title').value,
        amount: amountVal,
        expense_date: jalaliToGregorian(document.getElementById('tr-exp-datetime').value),
        category_id: document.getElementById('tr-exp-category-id').value,
        date_from: jalaliToGregorian(document.getElementById('tr-exp-date-from').value),
        date_to: jalaliToGregorian(document.getElementById('tr-exp-date-to').value),
        source_type: document.getElementById('tr-source-type').value,
        source_id: document.getElementById('tr-source-id').value,

        check_type: document.getElementById('tr-chk-type').value,
        payer: document.getElementById('tr-chk-payer').value,
        payee: document.getElementById('tr-chk-payee').value,
        due_date: jalaliToGregorian(document.getElementById('tr-chk-due').value),
        status: document.getElementById('tr-chk-status').value,

        balance: amountVal,
        name: document.getElementById('tr-fund-name').value,
        bank_name: document.getElementById('tr-fund-name').value,
        account_number: document.getElementById('tr-bank-acc').value
    };

    const res = await apiCall(`save_treasury_item&type=${currentTab}`, 'POST', body);
    if(res.success) { showToast('ذخیره شد', 'success'); resetTreasuryView(); } 
    else showToast(res.message, 'error');
};

const closeForm = () => { if(currentDetailId) { if(treasuryFormView) treasuryFormView.classList.add('hidden'); if(treasuryDetailsView) treasuryDetailsView.classList.remove('hidden'); } else { resetTreasuryView(); } };
const fetchAndEdit = async (id) => { const res = await apiCall(`get_treasury_details&type=${currentTab}&id=${id}`); if(res.success) openTreasuryForm(res.data); };
const deleteCurrentItem = () => { showConfirm('حذف', 'آیا مطمئن هستید؟', async () => { await apiCall('delete_treasury_item', 'POST', { id: currentDetailId, type: currentTab }); resetTreasuryView(); }); };

const openImageLibraryModal = (onSelectCallback) => {
    const modal = document.getElementById('image-library-modal');
    const grid = document.getElementById('image-library-grid');
    const closeBtn = document.getElementById('close-image-library-btn');
    if(!modal) return;
    modal.classList.remove('hidden');
    grid.innerHTML = '<div class="col-span-full text-center p-4">در حال بارگذاری...</div>';
    apiCall('get_uploaded_images').then(res => {
        if(res.success && res.data) {
            grid.innerHTML = '';
            res.data.forEach(imgUrl => {
                const div = document.createElement('div');
                div.className = 'library-image-item aspect-square bg-slate-100 rounded-lg relative overflow-hidden cursor-pointer border hover:border-blue-500';
                div.innerHTML = `<img src="${imgUrl}" class="w-full h-full object-cover">`;
                div.addEventListener('click', () => { onSelectCallback(imgUrl); modal.classList.add('hidden'); });
                grid.appendChild(div);
            });
        } else { grid.innerHTML = '<div class="col-span-full text-center p-4">تصویری یافت نشد.</div>'; }
    });
    closeBtn.onclick = () => modal.classList.add('hidden');
};

const openCategorySelection = () => { 
    if(treasuryFormView) treasuryFormView.classList.add('hidden'); 
    if(categorySelectView) categorySelectView.classList.remove('hidden');
    loadCategories(); 
};

const openSourceSelection = () => { if(treasuryFormView) treasuryFormView.classList.add('hidden'); if(sourceSelectView) sourceSelectView.classList.remove('hidden'); loadSourcesForSelection(); };

const loadSourcesForSelection = async (term = '') => {
    const container = document.getElementById('source-list-container');
    container.innerHTML = '<div class="text-center p-4 text-sm text-slate-500">در حال بارگذاری...</div>';
    const [fundsRes, banksRes] = await Promise.all([apiCall(`get_treasury_items&type=funds&term=${term}`), apiCall(`get_treasury_items&type=banks&term=${term}`)]);
    container.innerHTML = '';
    
    if(fundsRes.success && fundsRes.data) fundsRes.data.forEach(fund => container.appendChild(createSourceItem('fund', fund)));
    if(banksRes.success && banksRes.data) banksRes.data.forEach(bank => container.appendChild(createSourceItem('bank', bank)));
};

const createSourceItem = (type, item) => {
    const div = document.createElement('div');
    div.className = "p-3 border rounded-lg hover:bg-blue-50 cursor-pointer mb-2 flex items-center justify-between";
    const name = type === 'bank' ? item.bank_name : item.name;
    const icon = type === 'bank' ? 'landmark' : 'box';
    const typeLabel = type === 'bank' ? 'حساب بانکی' : 'صندوق';
    div.innerHTML = `<div class="flex items-center gap-3"><div class="bg-slate-100 p-2 rounded-lg text-slate-500"><i data-lucide="${icon}" class="w-5 h-5"></i></div><div><div class="font-bold text-slate-800 text-sm">${name}</div><div class="text-xs text-slate-500">${typeLabel}</div></div></div><div class="text-sm font-bold text-blue-600 dir-ltr">${formatCurrency(item.balance)}</div>`;
    div.onclick = () => selectSource(type, item.id, `${name} (موجودی: ${formatCurrency(item.balance)})`);
    return div;
};

const selectSource = (type, id, displayText) => {
    document.getElementById('tr-source-type').value = type;
    document.getElementById('tr-source-id').value = id || '';
    document.getElementById('tr-source-display-text').textContent = displayText;
    document.getElementById('tr-source-display-text').classList.add('text-slate-900', 'font-bold');
    if(sourceSelectView) sourceSelectView.classList.add('hidden');
    if(treasuryFormView) treasuryFormView.classList.remove('hidden');
    createIcons();
};

const loadCategories = async () => {
    const container = document.getElementById('category-list-container');
    container.innerHTML = '<div class="text-center p-4 text-sm text-slate-500">در حال بارگذاری...</div>';
    const res = await apiCall('get_expense_categories');
    container.innerHTML = '';
    
    if(res.success && res.data) {
        if(res.data.length === 0) {
            container.innerHTML = '<div class="text-center p-4 text-sm text-slate-500">دسته‌ای تعریف نشده است.</div>';
            return;
        }
        res.data.forEach(cat => {
            const div = document.createElement('div');
            div.className = 'category-item-row flex items-center justify-between p-3 border-b hover:bg-slate-50 transition-colors cursor-pointer group';
            div.dataset.id = cat.id;
            div.dataset.name = cat.name;
            
            div.innerHTML = `
                <div class="font-medium text-slate-700 flex-1">${cat.name}</div>
                <div class="flex items-center gap-2 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                    <button type="button" class="cat-action-btn p-2 text-blue-600 hover:bg-blue-100 rounded-lg transition-colors" onclick="window.editCat(${cat.id}, '${cat.name}')">
                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                    </button>
                    <button type="button" class="cat-action-btn p-2 text-red-600 hover:bg-red-100 rounded-lg transition-colors" onclick="window.delCat(${cat.id})">
                        <i data-lucide="trash" class="w-4 h-4"></i>
                    </button>
                </div>
            `;
            container.appendChild(div);
        });
        createIcons();
    } else {
        container.innerHTML = '<div class="text-center p-4 text-red-500">خطا در بارگذاری.</div>';
    }
};

const addNewCategory = async () => {
    console.log('addNewCategory called');
    const name = prompt('نام گروه هزینه جدید را وارد کنید:');
    if(name && name.trim() !== '') {
        const res = await apiCall('save_expense_category', 'POST', { name: name.trim() });
        if(res.success) {
            showToast('دسته با موفقیت افزوده شد.', 'success');
            loadCategories();
        } else {
            showToast(res.message, 'error');
        }
    }
};

const editCategory = async (id, oldName) => {
    const name = prompt('نام جدید را وارد کنید:', oldName);
    if(name && name.trim() !== '' && name !== oldName) {
        const res = await apiCall('save_expense_category', 'POST', { id: id, name: name.trim() });
        if(res.success) {
            showToast('دسته ویرایش شد.', 'success');
            loadCategories();
        } else {
            showToast(res.message, 'error');
        }
    }
};

const deleteCategory = (id) => {
    showConfirm('حذف دسته', 'آیا از حذف این دسته مطمئن هستید؟', async () => {
        const res = await apiCall('delete_expense_category', 'POST', { id: id });
        if(res.success) {
            showToast('دسته حذف شد.', 'success');
            loadCategories();
        } else {
            showToast(res.message, 'error');
        }
    });
};

// [اصلاح] اتصال توابع به window برای دسترسی از onclick در HTML
window.editCat = editCategory;
window.delCat = deleteCategory;
window.addNewCategory = addNewCategory;

const updateSearchPlaceholder = () => {
    const searchInput = document.getElementById('global-search-input');
    if (!searchInput) return;
    const Placeholders = { expenses: 'جستجو در هزینه‌ها...', checks: 'جستجو در چک‌ها...', funds: 'جستجو در صندوق‌ها...', banks: 'جستجو در حساب‌ها...' };
    searchInput.placeholder = Placeholders[currentTab] || 'جستجو...';
};

const updateAddButtonLabel = () => {
    const labels = { expenses: 'ثبت هزینه', checks: 'ثبت چک', funds: 'تعریف صندوق', banks: 'تعریف حساب' };
    const labelEl = document.getElementById('add-treasury-label');
    if(labelEl) labelEl.textContent = labels[currentTab];
};

const resetImageUploader = () => {
    if(trImageInput) trImageInput.value = null;
    if(trImagePath) trImagePath.value = '';
    if(trImagePreview) { trImagePreview.src = ''; trImagePreview.classList.add('hidden'); }
    if(trImagePlaceholder) trImagePlaceholder.classList.remove('hidden');
    if(trImageRemoveBtn) trImageRemoveBtn.classList.add('hidden');
};

const handleImagePreview = (file) => {
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        if(trImagePreview) { trImagePreview.src = e.target.result; trImagePreview.classList.remove('hidden'); }
        if(trImagePlaceholder) trImagePlaceholder.classList.add('hidden');
        if(trImageRemoveBtn) trImageRemoveBtn.classList.remove('hidden');
    };
    reader.readAsDataURL(file);
    uploadImage(file);
};

const uploadImage = async (file) => {
    const formData = new FormData();
    formData.append('product_image', file); 
    if(trImagePlaceholder) trImagePlaceholder.innerHTML = '<div class="spinner spinner-inline"></div>';
    try {
        const result = await apiCall('upload_image', 'POST', formData);
        if (result.success) {
            showToast('تصویر آپلود شد.', 'success');
            if(trImagePath) trImagePath.value = result.path;
            if(trImagePreview) trImagePreview.src = result.path;
        } else { showToast(result.message, 'error'); resetImageUploader(); }
    } catch (err) { showToast(err.message, 'error'); resetImageUploader(); } finally {
        if(trImagePlaceholder) trImagePlaceholder.innerHTML = '<i data-lucide="image-plus" class="h-8 w-8 text-slate-400"></i>';
        createIcons();
    }
};