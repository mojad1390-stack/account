import { apiCall, showToast, createIcons, showConfirm, toggleButtonState } from './utils.js';

// --- State ---
let allAccounts = [];
let currentPage = 1;
let isLoading = false;
let hasMoreAccounts = true;
let accountSearchTerm = '';
let accountTypeFilter = 'all'; 

// --- Selectors ---
let accountsTableBody;
let accountsCardView; 
let accountModal, accountForm, addAccountBtn, closeAccountModalBtn, cancelAccountBtn;
let mainScrollContainer;
let accountImageInput, accountImagePreview, accountImagePlaceholder, accountImagePath, accountImageRemoveBtn;
let browseAccountImageLibraryBtn;
let importAccountExcelBtn, accountExcelModal, closeAccountExcelModalBtn, cancelAccountExcelBtn, downloadAccountTemplateBtn;
let accountExcelFileInput, accountExcelFileName, uploadAccountExcelBtn, accountExcelErrors;
let accountExcelFile = null;
let parsedAccountData = [];
let accountTypeFilterSelect;
let accountStatsCountEl, accountStatsBalanceEl;

// [جدید] سلکتورهای صفحه جزئیات و فرم
let accountsListView, accountDetailsView, accountFormView, backToAccountsListBtn;
let accountFormTitle, cancelAccountFormBtn; 
let detailAccountName, detailAccountType, detailAccountPhone, detailAccountNationalId, detailAccountEconomicCode, detailAccountPostalCode, detailAccountBirthDate, detailAccountAddress, detailAccountMoreInfo, detailAccountImage, detailAccountPlaceholder, detailAccountBalance, detailAccountBalanceLabel, detailAccountBalanceBox;
let detailAccountEditBtn, detailAccountDeleteBtn;
let currentDetailId = null;

// [جدید] تابع تولید تصویر پیش‌فرض هوشمند (SVG) بر اساس نوع طرف حساب
const getDefaultAccountImage = (type) => {
    let iconPath = '';
    let bgColor = '#f1f5f9';
    let strokeColor = '#64748b';

    switch (type) {
        case 'customer':
            // آیکون User (مشتری) - تم آبی
            iconPath = `<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>`;
            bgColor = '#eff6ff'; // blue-50
            strokeColor = '#3b82f6'; // blue-500
            break;
        case 'supplier':
            // آیکون Briefcase/Truck (فروشنده/تامین کننده) - تم زرد/نارنجی
            iconPath = `<rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>`;
            bgColor = '#fff7ed'; // orange-50
            strokeColor = '#f97316'; // orange-500
            break;
        default: // other
             // آیکون Users (عمومی) - تم خاکستری
            iconPath = `<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>`;
            bgColor = '#f8fafc'; // slate-50
            strokeColor = '#64748b'; // slate-500
            break;
    }

    const svg = `
    <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 24 24" fill="none" stroke="${strokeColor}" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="background-color:${bgColor};">
        ${iconPath}
    </svg>`;
    return `data:image/svg+xml;base64,${btoa(svg)}`;
};

// [اصلاح شد] تابع کمکی برای دریافت تصویر طرف حساب
const getAccountImageSrc = (path, type) => {
    if (path && path.trim() !== '') return path;
    return getDefaultAccountImage(type);
};

// --- Functions ---

export const fetchAccounts = async (isLoadMore = false) => {
    if (!accountsTableBody) return;

    if (isLoading) return;
    if (isLoadMore && !hasMoreAccounts) return;

    isLoading = true;

    if (!isLoadMore) {
        currentPage = 1;
        hasMoreAccounts = true;
        allAccounts = [];
        
        const loadingHtml = `<tr><td colspan="5" class="table-loading-cell">در حال بارگذاری...</td></tr>`;
        accountsTableBody.innerHTML = loadingHtml;

        if (!accountsCardView) accountsCardView = document.getElementById('accounts-card-view');
        if (accountsCardView) accountsCardView.innerHTML = `<div class="table-loading-cell col-span-full">در حال بارگذاری...</div>`;
    }

    try {
        const result = await apiCall(`get_accounts&page=${currentPage}&limit=20&term=${encodeURIComponent(accountSearchTerm)}&type=${accountTypeFilter}`);

        if (result.success) {
            const newAccounts = result.data;
            
            if (result.stats && !isLoadMore) {
                updateAccountStats(result.stats);
            }

            if (newAccounts.length < 20) {
                hasMoreAccounts = false;
            }

            if (!isLoadMore) {
                allAccounts = newAccounts;
                renderAccounts(newAccounts, false);
            } else {
                allAccounts = [...allAccounts, ...newAccounts];
                renderAccounts(newAccounts, true);
            }

            if (newAccounts.length > 0) {
                currentPage++;
            }
        } else {
            if (!isLoadMore) {
                accountsTableBody.innerHTML = `<tr><td colspan="5" class="table-error-cell">${result.message}</td></tr>`;
                if (accountsCardView) accountsCardView.innerHTML = `<div class="table-error-cell col-span-full">${result.message}</div>`;
            } else {
                showToast(result.message, 'error');
            }
        }
    } catch (error) {
        console.error("Fetch Accounts Error:", error);
        showToast('خطا در ارتباط با سرور', 'error');
    } finally {
        isLoading = false;
    }
};

const updateAccountStats = (stats) => {
    if (accountStatsCountEl) accountStatsCountEl.textContent = stats.count;
    if (accountStatsBalanceEl) {
        const balance = Math.round(Number(stats.balance || 0));
        accountStatsBalanceEl.textContent = balance.toLocaleString('fa-IR');
        if (balance > 0) accountStatsBalanceEl.className = "font-bold text-red-600 dir-ltr";
        else if (balance < 0) accountStatsBalanceEl.className = "font-bold text-green-600 dir-ltr";
        else accountStatsBalanceEl.className = "font-bold text-slate-800 dir-ltr";
    }
};

const renderAccounts = (accounts, append = false) => {
    if (!accountsTableBody) return;
    if (!accountsCardView) accountsCardView = document.getElementById('accounts-card-view');

    if (!append) {
        accountsTableBody.innerHTML = '';
        if (accountsCardView) accountsCardView.innerHTML = '';

        if (!accounts || accounts.length === 0) {
            accountsTableBody.innerHTML = `<tr><td colspan="5" class="table-empty-cell">هیچ طرف حسابی یافت نشد.</td></tr>`;
            if (accountsCardView) accountsCardView.innerHTML = `<div class="table-empty-cell col-span-full">هیچ طرف حسابی یافت نشد.</div>`;
            return;
        }
    }

    const tableFragment = document.createDocumentFragment();
    const cardFragment = document.createDocumentFragment();
    const imgStyle = "width: 100px; height: 100px; min-width: 100px; min-height: 100px; max-width: 100px; max-height: 100px; object-fit: cover;";

    accounts.forEach(acc => {
        const rawBalance = Number(acc.initial_balance || 0);
        const absBalance = Math.abs(rawBalance).toLocaleString('fa-IR', { maximumFractionDigits: 0 });
        let balanceLabel = '';
        let balanceColorClass = 'text-slate-700';

        if (rawBalance > 0) {
            balanceLabel = `بدهی کلی شخص: ${absBalance} ریال`;
            balanceColorClass = 'text-red-600';
        } else if (rawBalance < 0) {
            balanceLabel = `طلب کلی شخص: ${absBalance} ریال`;
            balanceColorClass = 'text-green-600';
        } else {
            balanceLabel = `بدهی کلی : 0`;
            balanceColorClass = 'text-slate-500';
        }

        // [اصلاح شد] انتخاب تصویر هوشمند
        const imgSrc = getAccountImageSrc(acc.image_path, acc.type);
        // اگر عکس واقعی داشت ولی لود نشد، عکس هوشمند بگذار
        const fallbackSrc = getDefaultAccountImage(acc.type);

        // --- Table Row ---
        const tr = document.createElement('tr');
        tr.className = 'border-b hover:bg-slate-50 cursor-pointer transition-colors';
        tr.dataset.accountId = acc.id;
        tr.innerHTML = `
            <td class="p-2 align-middle">
                 <div class="flex items-center gap-3">
                    <img src="${imgSrc}" 
                         class="rounded-md border bg-slate-50" style="${imgStyle}"
                         onerror="this.src='${fallbackSrc}'; this.onerror=null;">
                    <span class="font-medium">${acc.name}</span>
                </div>
            </td>
            <td class="p-4 align-middle"><span class="text-sm font-medium ${balanceColorClass}">${balanceLabel}</span></td>
            <td class="p-4 align-middle text-slate-600">${acc.phone || '-'}</td>
            <td class="p-4 align-middle">
                <div class="flex items-center gap-2">
                    <button class="edit-btn icon-btn z-10 relative"><i data-lucide="file-pen-line" class="h-5 w-5 pointer-events-none"></i></button>
                    <button class="delete-btn icon-btn-danger z-10 relative"><i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i></button>
                </div>
            </td>
        `;
        tableFragment.appendChild(tr);

        // --- Mobile Card ---
        if (accountsCardView) {
            const card = document.createElement('div');
            card.className = 'mobile-card bg-white border border-slate-200 rounded-lg shadow-sm p-3 relative flex items-center gap-3 cursor-pointer transition-colors hover:border-blue-300';
            card.dataset.accountId = acc.id;
            card.innerHTML = `
                <div class="shrink-0">
                    <img src="${imgSrc}" 
                         class="rounded-md border bg-slate-50" style="${imgStyle}"
                         onerror="this.src='${fallbackSrc}'; this.onerror=null;">
                </div>
                <div class="flex-1 min-w-0 flex flex-col justify-center gap-1">
                    <span class="font-bold text-slate-900 text-base line-clamp-3">${acc.name}</span>
                    <span class="text-xs font-medium ${balanceColorClass}">${balanceLabel}</span>
                    <div class="text-xs text-slate-500 line-clamp-3 flex items-center gap-1">
                        <i data-lucide="phone" class="w-3 h-3"></i>
                        <span>${acc.phone || '-'}</span>
                    </div>
                </div>
                <div class="flex flex-col gap-2 shrink-0">
                    <button class="edit-btn icon-btn p-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors z-10 relative"><i data-lucide="file-pen-line" class="h-5 w-5 pointer-events-none"></i></button>
                    <button class="delete-btn icon-btn-danger p-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 transition-colors z-10 relative"><i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i></button>
                </div>
            `;
            cardFragment.appendChild(card);
        }
    });

    accountsTableBody.appendChild(tableFragment);
    if (accountsCardView) accountsCardView.appendChild(cardFragment);
    createIcons();
};

const openAccountDetails = async (id) => {
    const result = await apiCall(`get_account_details&id=${id}`);
    
    if (result.success) {
        const acc = result.data;
        currentDetailId = acc.id;
        
        detailAccountName.textContent = acc.name || '-';
        
        const typeMap = { 'customer': 'مشتری', 'supplier': 'فروشنده', 'other': 'سایر' };
        detailAccountType.textContent = typeMap[acc.type] || acc.type;
        
        detailAccountPhone.textContent = acc.phone || '-';
        detailAccountNationalId.textContent = acc.national_id || '-';
        detailAccountEconomicCode.textContent = acc.economic_code || '-';
        detailAccountPostalCode.textContent = acc.postal_code || '-';
        detailAccountBirthDate.textContent = acc.birth_date || '-';
        detailAccountAddress.textContent = acc.address || '-';
        detailAccountMoreInfo.textContent = acc.more_info || '-';

        // [اصلاح شد] نمایش تصویر هوشمند در جزئیات
        const imgSrc = getAccountImageSrc(acc.image_path, acc.type);
        detailAccountImage.src = imgSrc;
        detailAccountImage.classList.remove('hidden');
        if(detailAccountPlaceholder) detailAccountPlaceholder.classList.add('hidden');

        const rawBalance = Number(acc.initial_balance || 0);
        const absBalance = Math.abs(rawBalance).toLocaleString('fa-IR');
        detailAccountBalance.textContent = absBalance + ' ریال';
        
        detailAccountBalanceBox.className = "rounded-lg p-4 text-center border"; 
        if (rawBalance > 0) {
            detailAccountBalanceLabel.textContent = "بدهکار";
            detailAccountBalanceBox.classList.add("bg-red-50", "border-red-100", "text-red-700");
        } else if (rawBalance < 0) {
            detailAccountBalanceLabel.textContent = "بستانکار";
            detailAccountBalanceBox.classList.add("bg-green-50", "border-green-100", "text-green-700");
        } else {
            detailAccountBalanceLabel.textContent = "بی‌حساب";
            detailAccountBalanceBox.classList.add("bg-slate-50", "border-slate-100", "text-slate-700");
        }

        accountsListView.classList.add('hidden');
        accountDetailsView.classList.remove('hidden');
        
        if(mainScrollContainer) mainScrollContainer.scrollTop = 0;

    } else {
        showToast(result.message || 'خطا در دریافت اطلاعات', 'error');
    }
};

const closeAccountDetails = () => {
    accountDetailsView.classList.add('hidden');
    accountsListView.classList.remove('hidden');
    currentDetailId = null;
    if(mainScrollContainer) mainScrollContainer.scrollTop = 0;
};

// --- سایر توابع (بدون تغییر زیاد) ---

const resetImageUploader = () => {
    if (accountImageInput) accountImageInput.value = null;
    if (accountImagePath) accountImagePath.value = '';
    if (accountImagePreview) {
        accountImagePreview.src = '';
        accountImagePreview.classList.add('hidden');
    }
    if (accountImagePlaceholder) accountImagePlaceholder.classList.remove('hidden');
    if (accountImageRemoveBtn) accountImageRemoveBtn.classList.add('hidden');
};

const openAccountForm = (account = null) => {
    if (!accountForm || !accountFormView) return;

    accountsListView.classList.add('hidden');
    accountDetailsView.classList.add('hidden');
    accountFormView.classList.remove('hidden');
    
    if(mainScrollContainer) mainScrollContainer.scrollTop = 0;

    accountForm.reset();
    document.getElementById('account-id').value = '';
    resetImageUploader();

    if (account) {
        if(accountFormTitle) accountFormTitle.textContent = "ویرایش طرف حساب";
        document.getElementById('account-id').value = account.id;
        document.getElementById('account-name').value = account.name || '';
        document.getElementById('account-type').value = account.type || 'customer';
        document.getElementById('account-phone').value = account.phone || '';
        document.getElementById('account-balance').value = parseFloat(account.initial_balance) || 0;
        document.getElementById('account-address').value = account.address || '';
        document.getElementById('account-more-info').value = account.more_info || '';
        document.getElementById('account-postal-code').value = account.postal_code || '';
        document.getElementById('account-birth-date').value = account.birth_date || '';
        document.getElementById('account-national-id').value = account.national_id || '';
        document.getElementById('account-economic-code').value = account.economic_code || '';

        if (account.image_path) {
            accountImagePreview.src = account.image_path + '?' + new Date().getTime();
            accountImagePath.value = account.image_path;
            accountImagePreview.classList.remove('hidden');
            accountImagePlaceholder.classList.add('hidden');
            accountImageRemoveBtn.classList.remove('hidden');
        }
    } else {
        if(accountFormTitle) accountFormTitle.textContent = "افزودن طرف حساب جدید";
        document.getElementById('account-balance').value = 0;
    }
};

const closeAccountForm = () => { 
    if (!accountFormView) return;
    accountFormView.classList.add('hidden');
    
    if (currentDetailId) {
        accountDetailsView.classList.remove('hidden');
    } else {
        accountsListView.classList.remove('hidden');
    }
    
    if(mainScrollContainer) mainScrollContainer.scrollTop = 0;
};

const openAccountExcelModal = () => { accountExcelFile = null; parsedAccountData = []; if (accountExcelFileName) accountExcelFileName.textContent = ''; if (accountExcelErrors) { accountExcelErrors.classList.add('hidden'); accountExcelErrors.textContent = ''; } if (uploadAccountExcelBtn) uploadAccountExcelBtn.disabled = true; if (accountExcelFileInput) accountExcelFileInput.value = null; if (accountExcelModal) accountExcelModal.classList.remove('hidden'); createIcons(); };
const closeAccountExcelModal = () => { if (accountExcelModal) accountExcelModal.classList.add('hidden'); };
const handleAccountFileSelect = (e) => { accountExcelFile = e.target.files[0]; if (accountExcelFile) { if (accountExcelFileName) accountExcelFileName.textContent = accountExcelFile.name; if (uploadAccountExcelBtn) uploadAccountExcelBtn.disabled = false; if (accountExcelErrors) accountExcelErrors.classList.add('hidden'); } else { if (accountExcelFileName) accountExcelFileName.textContent = ''; if (uploadAccountExcelBtn) uploadAccountExcelBtn.disabled = true; } };
const parseAccountExcel = () => { return new Promise((resolve, reject) => { if (!accountExcelFile) return reject('فایلی انتخاب نشده است.'); const reader = new FileReader(); reader.onload = (e) => { try { const data = new Uint8Array(e.target.result); const workbook = XLSX.read(data, { type: 'array' }); const firstSheetName = workbook.SheetNames[0]; const worksheet = workbook.Sheets[firstSheetName]; const jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1 }); if (jsonData.length < 2) throw new Error('فایل اکسل خالی یا بدون هدر است.'); const headers = jsonData[0].map(h => String(h).trim()); const accounts = []; for (let i = 1; i < jsonData.length; i++) { const row = jsonData[i]; if (!row || row.length === 0 || row.every(c => c === null || c === '')) continue; const acc = {}; headers.forEach((h, idx) => acc[h] = row[idx]); if (!acc.name) throw new Error(`ردیف ${i+1}: نام الزامی است.`); const validTypes = ['customer', 'supplier', 'other']; if (acc.type && !validTypes.includes(acc.type.toLowerCase())) { acc.type = 'customer'; } if (!acc.type) acc.type = 'customer'; accounts.push(acc); } if (accounts.length === 0) throw new Error('هیچ داده معتبری یافت نشد.'); parsedAccountData = accounts; resolve(); } catch (err) { console.error(err); reject(err.message || 'خطا در پردازش فایل.'); } }; reader.onerror = () => reject('خطا در خواندن فایل.'); reader.readAsArrayBuffer(accountExcelFile); }); };
const downloadAccountTemplate = () => { const headers = ['name', 'type', 'phone', 'initial_balance', 'address', 'postal_code', 'national_id', 'economic_code', 'more_info']; const exampleData = [ headers, ['مشتری نمونه', 'customer', '09120000000', 0, 'آدرس نمونه', '1234567890', '10100000000', '411000000000', 'توضیحات'] ]; const ws = XLSX.utils.aoa_to_sheet(exampleData); const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Accounts'); XLSX.writeFile(wb, 'Darlen_Accounts_Template.xlsx'); };
const handleImagePreview = (file) => { if (!file) return; const reader = new FileReader(); reader.onload = (e) => { if (accountImagePreview) { accountImagePreview.src = e.target.result; accountImagePreview.classList.remove('hidden'); } if (accountImagePlaceholder) accountImagePlaceholder.classList.add('hidden'); if (accountImageRemoveBtn) accountImageRemoveBtn.classList.remove('hidden'); }; reader.readAsDataURL(file); uploadImage(file); };
const uploadImage = async (file) => { const formData = new FormData(); formData.append('account_image', file); if (accountImagePlaceholder) accountImagePlaceholder.innerHTML = '<div class="spinner spinner-inline"></div>'; try { const result = await apiCall('upload_image', 'POST', formData); if (result.success) { showToast('تصویر آپلود شد.', 'success'); if (accountImagePath) accountImagePath.value = result.path; if (accountImagePreview) accountImagePreview.src = result.path; } else { showToast(result.message || 'خطا در آپلود', 'error'); resetImageUploader(); } } catch (err) { showToast(err.message, 'error'); resetImageUploader(); } finally { if (accountImagePlaceholder) accountImagePlaceholder.innerHTML = '<i data-lucide="user" class="h-8 w-8 text-slate-400"></i>'; createIcons(); } };

export const initAccountLogic = () => {
    accountsTableBody = document.getElementById('accounts-table-body');
    accountsCardView = document.getElementById('accounts-card-view');
    // دیگر خبری از accountModal نیست، از accountFormView استفاده می‌کنیم
    accountFormView = document.getElementById('account-form-view'); 
    accountForm = document.getElementById('account-form');
    addAccountBtn = document.getElementById('add-account-btn');
    // دکمه‌های بستن و انصراف
    cancelAccountFormBtn = document.getElementById('cancel-account-form-btn');
    cancelAccountBtn = document.getElementById('cancel-account-btn');
    accountFormTitle = document.getElementById('account-form-title');

    mainScrollContainer = document.getElementById('main-scroll-container');
    
    // سلکتورهای صفحه جزئیات
    accountsListView = document.getElementById('accounts-list-view');
    accountDetailsView = document.getElementById('account-details-view');
    backToAccountsListBtn = document.getElementById('back-to-accounts-list-btn');
    
    detailAccountName = document.getElementById('detail-account-name');
    detailAccountType = document.getElementById('detail-account-type');
    detailAccountPhone = document.getElementById('detail-account-phone');
    detailAccountNationalId = document.getElementById('detail-account-national-id');
    detailAccountEconomicCode = document.getElementById('detail-account-economic-code');
    detailAccountPostalCode = document.getElementById('detail-account-postal-code');
    detailAccountBirthDate = document.getElementById('detail-account-birth-date');
    detailAccountAddress = document.getElementById('detail-account-address');
    detailAccountMoreInfo = document.getElementById('detail-account-more-info');
    detailAccountImage = document.getElementById('detail-account-image');
    detailAccountPlaceholder = document.getElementById('detail-account-placeholder');
    detailAccountBalance = document.getElementById('detail-account-balance');
    detailAccountBalanceLabel = document.getElementById('detail-account-balance-label');
    detailAccountBalanceBox = document.getElementById('detail-account-balance-box');
    
    detailAccountEditBtn = document.getElementById('detail-account-edit-btn');
    detailAccountDeleteBtn = document.getElementById('detail-account-delete-btn');

    accountImageInput = document.getElementById('account-image-input');
    accountImagePreview = document.getElementById('account-image-preview');
    accountImagePlaceholder = document.getElementById('account-image-placeholder');
    accountImagePath = document.getElementById('account-image-path');
    accountImageRemoveBtn = document.getElementById('account-image-remove');
    browseAccountImageLibraryBtn = document.getElementById('browse-account-image-library-btn');
    
    importAccountExcelBtn = document.getElementById('import-account-excel-btn');
    accountExcelModal = document.getElementById('account-excel-modal');
    closeAccountExcelModalBtn = document.getElementById('close-account-excel-modal-btn');
    cancelAccountExcelBtn = document.getElementById('cancel-account-excel-btn');
    downloadAccountTemplateBtn = document.getElementById('download-account-template-btn');
    accountExcelFileInput = document.getElementById('account-excel-file-input');
    accountExcelFileName = document.getElementById('account-excel-file-name');
    uploadAccountExcelBtn = document.getElementById('upload-account-excel-btn');
    accountExcelErrors = document.getElementById('account-excel-errors');
    accountTypeFilterSelect = document.getElementById('account-type-filter');
    accountStatsCountEl = document.getElementById('account-stats-count');
    accountStatsBalanceEl = document.getElementById('account-stats-balance');

    document.querySelectorAll('.account-filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.account-filter-btn').forEach(b => {
                b.className = 'account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors';
            });
            e.target.className = 'account-filter-btn px-3 py-1 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100 transition-colors';
            accountTypeFilter = e.target.dataset.value;
            fetchAccounts(false);
        });
    });

    if (mainScrollContainer) {
        mainScrollContainer.addEventListener('scroll', () => {
            const accountsPage = document.getElementById('page-accounts');
            // فقط وقتی در حالت لیست هستیم اسکرول بی‌نهایت کار کند
            if (accountsPage && !accountsPage.classList.contains('hidden') && !accountsListView.classList.contains('hidden')) {
                const { scrollTop, clientHeight, scrollHeight } = mainScrollContainer;
                if (scrollTop + clientHeight >= scrollHeight - 150) {
                    if (hasMoreAccounts && !isLoading) {
                        fetchAccounts(true);
                    }
                }
            }
        });
    }

    if (addAccountBtn) addAccountBtn.addEventListener('click', () => {
        currentDetailId = null;
        openAccountForm();
    });
    
    if (cancelAccountFormBtn) cancelAccountFormBtn.addEventListener('click', closeAccountForm);
    if (cancelAccountBtn) cancelAccountBtn.addEventListener('click', closeAccountForm);
    
    if (backToAccountsListBtn) backToAccountsListBtn.addEventListener('click', closeAccountDetails);

    if (detailAccountEditBtn) {
        detailAccountEditBtn.addEventListener('click', async () => {
            if (!currentDetailId) return;
            const result = await apiCall(`get_account_details&id=${currentDetailId}`);
            if (result.success) {
                openAccountForm(result.data); 
            }
        });
    }

    if (detailAccountDeleteBtn) {
        detailAccountDeleteBtn.addEventListener('click', () => {
            if (!currentDetailId) return;
            showConfirm('حذف طرف حساب', `آیا از حذف این شخص مطمئن هستید؟`, async () => {
                const res = await apiCall('delete_account', 'POST', { id: currentDetailId });
                if (res.success) {
                    showToast(res.message, 'success');
                    closeAccountDetails();
                    fetchAccounts();
                } else {
                    showToast(res.message || 'خطا در حذف', 'error');
                }
            });
        });
    }

    if (accountForm) {
        accountForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('account-name').value;
            if (name.trim() === '') {
                showToast('نام طرف حساب الزامی است.', 'error');
                return;
            }

            toggleButtonState('save-account-btn', true);
            
            const accountData = {
                id: document.getElementById('account-id').value || null,
                name: name,
                type: document.getElementById('account-type').value,
                phone: document.getElementById('account-phone').value,
                initial_balance: document.getElementById('account-balance').value,
                address: document.getElementById('account-address').value,
                postal_code: document.getElementById('account-postal-code').value,
                birth_date: document.getElementById('account-birth-date').value,
                national_id: document.getElementById('account-national-id').value,
                economic_code: document.getElementById('account-economic-code').value,
                more_info: document.getElementById('account-more-info').value,
                image_path: document.getElementById('account-image-path').value
            };
            
            const goToSales = document.getElementById('go-to-sales')?.checked;

            const result = await apiCall('save_account', 'POST', accountData);
            toggleButtonState('save-account-btn', false);

            if (result.success) {
                showToast(result.message, 'success');
                
                const savedId = accountData.id || result.id;
                
                if (currentDetailId && currentDetailId == savedId) {
                    await openAccountDetails(savedId); 
                    accountFormView.classList.add('hidden'); 
                    accountDetailsView.classList.remove('hidden'); 
                } else {
                     closeAccountForm();
                     fetchAccounts(); 
                }
                
                if (goToSales && window.handleNavigation) {
                   window.handleNavigation('sales');
                }

            } else {
                showToast(result.message || 'خطا در ذخیره سازی', 'error');
            }
        });
    }

    if (accountImageInput) {
        accountImageInput.addEventListener('change', (e) => handleImagePreview(e.target.files[0]));
    }
    if (accountImageRemoveBtn) {
        accountImageRemoveBtn.addEventListener('click', (e) => { e.preventDefault(); resetImageUploader(); });
    }

    const handleAccountClick = (e) => {
        const editBtn = e.target.closest('.edit-btn');
        const deleteBtn = e.target.closest('.delete-btn');
        const container = e.target.closest('tr[data-account-id], div[data-account-id]');

        if (!container) return;
        const id = container.dataset.accountId;
        
        if (editBtn) {
            e.stopPropagation(); 
            const account = allAccounts.find(a => a.id == id);
            if (account) {
                 currentDetailId = null; 
                 openAccountForm(account);
            }
            return;
        }
        
        if (deleteBtn) {
            e.stopPropagation();
            const account = allAccounts.find(a => a.id == id);
            if (!account) return;
            showConfirm('حذف طرف حساب', `آیا از حذف «${account.name}» مطمئن هستید؟`, async () => {
                const res = await apiCall('delete_account', 'POST', { id });
                if (res.success) {
                    showToast(res.message, 'success');
                    fetchAccounts();
                } else {
                    showToast(res.message || 'خطا در حذف', 'error');
                }
            });
            return;
        }

        openAccountDetails(id);
    };

    if (accountsTableBody) accountsTableBody.addEventListener('click', handleAccountClick);
    if (accountsCardView) accountsCardView.addEventListener('click', handleAccountClick);

    if (importAccountExcelBtn) importAccountExcelBtn.addEventListener('click', openAccountExcelModal);
    if (closeAccountExcelModalBtn) closeAccountExcelModalBtn.addEventListener('click', closeAccountExcelModal);
    if (cancelAccountExcelBtn) cancelAccountExcelBtn.addEventListener('click', closeAccountExcelModal);
    if (downloadAccountTemplateBtn) downloadAccountTemplateBtn.addEventListener('click', (e) => { e.preventDefault(); downloadAccountTemplate(); });
    if (accountExcelFileInput) accountExcelFileInput.addEventListener('change', handleAccountFileSelect);
    
    if (uploadAccountExcelBtn) {
        uploadAccountExcelBtn.addEventListener('click', async () => {
            toggleButtonState('upload-account-excel-btn', true);
            if(accountExcelErrors) accountExcelErrors.classList.add('hidden');

            try {
                await parseAccountExcel();
                if (parsedAccountData.length > 0) {
                    const res = await apiCall('batch_import_accounts', 'POST', { accounts: parsedAccountData });
                    if (res.success) {
                        showToast(res.message, 'success');
                        closeAccountExcelModal();
                        fetchAccounts();
                    } else {
                        if (accountExcelErrors) {
                            accountExcelErrors.textContent = res.message || 'خطای سرور';
                            accountExcelErrors.classList.remove('hidden');
                        }
                    }
                } else {
                    if (accountExcelErrors) {
                        accountExcelErrors.textContent = 'داده‌ای یافت نشد.';
                        accountExcelErrors.classList.remove('hidden');
                    }
                }
            } catch (err) {
                if (accountExcelErrors) {
                    accountExcelErrors.textContent = err;
                    accountExcelErrors.classList.remove('hidden');
                }
            } finally {
                toggleButtonState('upload-account-excel-btn', false);
            }
        });
    }
    
    document.addEventListener('app:search', (e) => {
        if (e.detail.page === 'accounts') {
            accountSearchTerm = e.detail.term;
            currentPage = 1;
            hasMoreAccounts = true;
            fetchAccounts();
        }
    });
};