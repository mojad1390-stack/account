import { apiCall, showToast, createIcons } from './utils.js';
import { initProductLogic, fetchProducts } from './product.js';
import { initAccountLogic, fetchAccounts } from './account.js';
import { initSalesLogic, fetchInvoices } from './sale_invoice.js';
import { initPurchaseLogic, fetchPurchaseInvoices } from './purchase_invoice.js';
import { initEditInvoiceLogic } from './invoice_edit.js';
import { initCategoryLogic } from './category.js';
// [اصلاح] ایمپورت تابع reset
import { initTreasuryLogic, fetchTreasuryItems, resetTreasuryView } from './treasury.js';
import { initActivityLogic, fetchActivityLogs } from './activity.js';
import { initTransactionsLogic, fetchTransactions } from './transactions.js';

document.addEventListener('DOMContentLoaded', () => {
    
    // --- Selectors ---
    const pages = document.querySelectorAll('.page');
    const navLinks = document.querySelectorAll('.nav-link');
    const pageTitle = document.getElementById('page-title');
    const logoutBtn = document.getElementById('logout-btn');
    
    // سلکتورهای جستجوی سراسری
    const globalSearchContainer = document.getElementById('global-search-container');
    const globalSearchInput = document.getElementById('global-search-input');
    const globalSearchClear = document.getElementById('global-search-clear');
    const globalFilterBtn = document.getElementById('global-filter-btn');

    // تنظیمات صفحات برای هدر
    const pageHeaderConfig = {
        'dashboard': { title: 'داشبورد', search: false },
        'products': { title: 'مدیریت کالا و خدمات', search: true },
        'accounts': { title: 'طرف حساب‌ها', search: true },
        'sales': { title: 'فاکتورهای فروش', search: true },
        'purchases': { title: 'فاکتورهای خرید', search: true },
        'activity': { title: 'گزارش فعالیت‌ها', search: true },
        'treasury': { title: 'امور خزانه داری', search: true }, 
		'new-deposit': { title: 'واریزی جدید', search: false },
		'new-withdrawal': { title: 'برداشت جدید', search: false },
		'transactions-list': { title: 'تاریخچه تراکنش‌ها', search: true },
		'deposit-details': { title: 'جزئیات واریز', search: false },
		'withdrawal-details': { title: 'جزئیات برداشت', search: false }
    };

    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    // --- Init Modules ---
    initProductLogic();
    initAccountLogic();
    initSalesLogic();
    initPurchaseLogic();
    initEditInvoiceLogic();
    initCategoryLogic();
    initTreasuryLogic();
    initActivityLogic();
	initTransactionsLogic();


    const userName = document.getElementById('dashboard-user-name');
    if(userName) userName.textContent = "مدیر سیستم"; 

    // --- Navigation Logic ---
    const handleNavigation = (pageId) => {
        pages.forEach(page => page.classList.add('hidden'));
        
        const targetPage = document.getElementById(`page-${pageId}`);
        if (targetPage) {
            targetPage.classList.remove('hidden');
            
            if (pageId === 'products') fetchProducts();
            if (pageId === 'accounts') fetchAccounts();
            if (pageId === 'sales') fetchInvoices();
            if (pageId === 'purchases') fetchPurchaseInvoices();
            if (pageId === 'activity') fetchActivityLogs();
			if (pageId === 'transactions-list') fetchTransactions();
            
            // [اصلاح] فراخوانی تابع بازنشانی نمای خزانه
            if (pageId === 'treasury') {
                resetTreasuryView();
            }
        }

        navLinks.forEach(link => {
            if (link.dataset.page === pageId) {
                link.classList.remove('text-slate-600', 'hover:bg-slate-50');
                link.classList.add('bg-slate-100', 'text-slate-900');
            } else {
                link.classList.add('text-slate-600', 'hover:bg-slate-50');
                link.classList.remove('bg-slate-100', 'text-slate-900');
            }
        });

        updateHeaderUI(pageId);

        if (window.innerWidth < 768) {
            closeSidebar();
        }
    };

    const updateHeaderUI = (pageId) => {
        const config = pageHeaderConfig[pageId] || { title: 'حسابداری دارلین', search: false };
        
        if (pageTitle) pageTitle.textContent = config.title;
        
        if (globalSearchContainer) {
            if (config.search) {
                globalSearchContainer.classList.remove('hidden');
                if (globalSearchInput) globalSearchInput.value = '';
                if (globalSearchClear) globalSearchClear.classList.add('hidden');
                
                if (pageId !== 'treasury') {
                    globalSearchInput.placeholder = "جستجو در کل سیستم...";
                }
            } else {
                globalSearchContainer.classList.add('hidden');
            }
        }
        
        if (globalFilterBtn) {
             if (config.search) globalFilterBtn.classList.remove('hidden');
             else globalFilterBtn.classList.add('hidden');
        }
    };

    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault(); 
            const page = link.dataset.page;
            handleNavigation(page);
        });
    });

    if (logoutBtn) {
        logoutBtn.addEventListener('click', async () => {
            const result = await apiCall('logout', 'POST');
            if (result.success) {
                window.location.href = 'index.html';
            } else {
                showToast('خطا در خروج', 'error');
            }
        });
    }

    const openSidebar = () => {
        sidebar.classList.remove('translate-x-full');
        sidebarOverlay.classList.remove('hidden');
    };
    const closeSidebar = () => {
        sidebar.classList.add('translate-x-full');
        sidebarOverlay.classList.add('hidden');
    };

    if (sidebarToggle) sidebarToggle.addEventListener('click', openSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    window.handleNavigation = handleNavigation;

    handleNavigation('dashboard');
    createIcons();

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown-toggle')) {
            document.querySelectorAll('.dropdown-menu').forEach(el => el.classList.add('hidden')); 
        } 
    });

    let searchTimeout;
    if (globalSearchInput) {
        globalSearchInput.addEventListener('input', (e) => {
            const term = e.target.value.trim();
            const activeLink = document.querySelector('.nav-link.bg-slate-100');
            const activePage = activeLink ? activeLink.dataset.page : '';
            
            if (term.length > 0) {
                globalSearchClear.classList.remove('hidden');
            } else {
                globalSearchClear.classList.add('hidden');
            }

            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.dispatchEvent(new CustomEvent('app:search', { 
                    detail: { term: term, page: activePage } 
                }));
            }, 600); 
        });
    }

    if (globalSearchClear) {
        globalSearchClear.addEventListener('click', () => {
            globalSearchInput.value = '';
            globalSearchClear.classList.add('hidden');
            globalSearchInput.focus();
            globalSearchInput.dispatchEvent(new Event('input'));
        });
    }
});