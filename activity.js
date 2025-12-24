import { apiCall, showToast } from './utils.js';

// --- State ---
let allLogs = [];
let currentPage = 1;
let isLoading = false;
let hasMoreLogs = true;
// [جدید] متغیر جستجو
let activitySearchTerm = '';

// --- Selectors ---
let activityTableBody;
let activityCardView;
let mainScrollContainer;

// --- Functions ---

export const fetchActivityLogs = async (isLoadMore = false) => {
    if (!activityTableBody) return;

    if (isLoading) return;
    if (isLoadMore && !hasMoreLogs) return;

    isLoading = true;

    if (!isLoadMore) {
        currentPage = 1;
        hasMoreLogs = true;
        allLogs = [];
        activityTableBody.innerHTML = `<tr><td colspan="4" class="table-loading-cell">در حال بارگذاری...</td></tr>`;
        if (activityCardView) activityCardView.innerHTML = `<div class="table-loading-cell col-span-full">در حال بارگذاری...</div>`;
    }

    try {
        // [اصلاح شد] ارسال پارامتر جستجو
        const result = await apiCall(`get_activity_log&page=${currentPage}&limit=20&term=${encodeURIComponent(activitySearchTerm)}`);

        if (result.success) {
            const newLogs = result.data;

            if (newLogs.length < 20) {
                hasMoreLogs = false;
            }

            if (!isLoadMore) {
                allLogs = newLogs;
                renderLogs(newLogs, false);
            } else {
                allLogs = [...allLogs, ...newLogs];
                renderLogs(newLogs, true);
            }

            if (newLogs.length > 0) {
                currentPage++;
            }
        } else {
            if (!isLoadMore) {
                activityTableBody.innerHTML = `<tr><td colspan="4" class="table-error-cell">${result.message}</td></tr>`;
                if (activityCardView) activityCardView.innerHTML = `<div class="table-error-cell col-span-full">${result.message}</div>`;
            } else {
                showToast(result.message, 'error');
            }
        }
    } catch (error) {
        console.error("Fetch Activity Error:", error);
        showToast('خطا در دریافت اطلاعات', 'error');
    } finally {
        isLoading = false;
    }
};

const renderLogs = (logs, append = false) => {
    if (!activityTableBody) return;
    if (!activityCardView) activityCardView = document.getElementById('activity-log-card-view');

    if (!append) {
        activityTableBody.innerHTML = '';
        if (activityCardView) activityCardView.innerHTML = '';
        
        if (!logs || logs.length === 0) {
            activityTableBody.innerHTML = `<tr><td colspan="4" class="table-empty-cell">هیچ فعالیتی یافت نشد.</td></tr>`;
            if (activityCardView) activityCardView.innerHTML = `<div class="table-empty-cell col-span-full">هیچ فعالیتی یافت نشد.</div>`;
            return;
        }
    }

    const tableFragment = document.createDocumentFragment();
    const cardFragment = document.createDocumentFragment();

    logs.forEach(log => {
        let actionLabel = log.action_type;
        let actionClass = 'bg-gray-100 text-gray-800';
        
        if (log.action_type === 'create_product') { actionLabel = 'افزودن کالا'; actionClass = 'bg-green-100 text-green-800'; }
        else if (log.action_type === 'edit_product') { actionLabel = 'ویرایش کالا'; actionClass = 'bg-blue-100 text-blue-800'; }
        else if (log.action_type === 'delete_product') { actionLabel = 'حذف کالا'; actionClass = 'bg-red-100 text-red-800'; }
        else if (log.action_type === 'create_account') { actionLabel = 'افزودن طرف حساب'; actionClass = 'bg-green-100 text-green-800'; }
        else if (log.action_type === 'edit_account') { actionLabel = 'ویرایش طرف حساب'; actionClass = 'bg-blue-100 text-blue-800'; }
        
        const dateObj = new Date(log.created_at);
        const dateStr = dateObj.toLocaleDateString('fa-IR');
        const timeStr = dateObj.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });

        const tr = document.createElement('tr');
        tr.className = 'border-b hover:bg-slate-50';
        tr.innerHTML = `
            <td class="p-4 align-middle text-slate-600 dir-ltr text-right">${dateStr} <span class="text-xs text-slate-400 mx-1">|</span> ${timeStr}</td>
            <td class="p-4 align-middle font-medium">${log.username}</td>
            <td class="p-4 align-middle"><span class="px-2 py-1 rounded text-xs font-semibold ${actionClass}">${actionLabel}</span></td>
            <td class="p-4 align-middle text-slate-600 truncate max-w-xs" title="${log.description}">${log.description}</td>
        `;
        tableFragment.appendChild(tr);

        if (activityCardView) {
            const card = document.createElement('div');
            card.className = 'mobile-card';
            card.innerHTML = `
                <div class="mobile-card-header">
                    <span class="px-2 py-1 rounded text-[10px] font-semibold ${actionClass}">${actionLabel}</span>
                    <span class="text-xs text-slate-500 dir-ltr">${timeStr} - ${dateStr}</span>
                </div>
                <div class="mobile-card-body">
                    <div class="mobile-card-row">
                        <span class="mobile-card-label">کاربر:</span>
                        <span class="mobile-card-value font-medium">${log.username}</span>
                    </div>
                    <div class="mt-2 text-sm text-slate-600 leading-relaxed border-t pt-2 border-slate-100">
                        ${log.description}
                    </div>
                </div>
            `;
            cardFragment.appendChild(card);
        }
    });

    activityTableBody.appendChild(tableFragment);
    if (activityCardView) activityCardView.appendChild(cardFragment);
};

export const initActivityLogic = () => {
    activityTableBody = document.getElementById('activity-log-table-body');
    activityCardView = document.getElementById('activity-log-card-view');
    mainScrollContainer = document.getElementById('main-scroll-container');

    if (mainScrollContainer) {
        mainScrollContainer.addEventListener('scroll', () => {
            const activityPage = document.getElementById('page-activity');
            
            if (activityPage && !activityPage.classList.contains('hidden')) {
                const { scrollTop, clientHeight, scrollHeight } = mainScrollContainer;
                
                if (scrollTop + clientHeight >= scrollHeight - 150) {
                    if (hasMoreLogs && !isLoading) {
                        fetchActivityLogs(true);
                    }
                }
            }
        });
    }

    // [جدید] لیسنر جستجو
    document.addEventListener('app:search', (e) => {
        if (e.detail.page === 'activity') {
            activitySearchTerm = e.detail.term;
            currentPage = 1;
            hasMoreLogs = true;
            fetchActivityLogs();
        }
    });
};