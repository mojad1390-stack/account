// --- Helper to render icons safely ---
export const createIcons = () => {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
};

// --- تبدیل اعداد انگلیسی به فارسی ---
export const toPersianDigits = (str) => {
    if (str === null || str === undefined) return '';
    const id = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return String(str).replace(/[0-9]/g, function (w) {
        return id[+w];
    });
};

// --- تبدیل اعداد فارسی به انگلیسی ---
export const toEnglishDigits = (str) => {
    if (!str) return str;
    return String(str).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
};

// --- فرمت پول (ریال) با اعداد فارسی ---
export const formatCurrency = (num) => {
    return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 0 }).format(Number(num) || 0) + ' ریال';
};

// --- تبدیل تاریخ میلادی به شمسی (فقط برای نمایش) ---
export const formatDate = (dateString) => {
    if (!dateString || dateString.startsWith('0000')) return '-';
    
    // پارس کردن دستی برای جلوگیری از مشکلات Timezone
    // فرمت ورودی از دیتابیس معمولا: YYYY-MM-DD HH:mm:ss
    const parts = dateString.split(/[- :T]/);
    if (parts.length < 3) return dateString;

    const y = parseInt(parts[0]);
    const m = parseInt(parts[1]) - 1; // ماه در JS از 0 شروع می‌شود
    const d = parseInt(parts[2]);
    const h = parts[3] ? parseInt(parts[3]) : 0;
    const min = parts[4] ? parseInt(parts[4]) : 0;
    const s = parts[5] ? parseInt(parts[5]) : 0;

    // ساخت آبجکت تاریخ به وقت محلی سیستم کاربر
    const jsDate = new Date(y, m, d, h, min, s);

    if (typeof persianDate !== 'undefined') {
        try {
            return new persianDate(jsDate).format('YYYY/MM/DD');
        } catch (e) {
            return toPersianDigits(dateString);
        }
    }
    
    return new Intl.DateTimeFormat('fa-IR', { calendar: 'persian', dateStyle: 'short' }).format(jsDate);
};

export const formatDateTime = (dateString) => {
    if (!dateString || dateString.startsWith('0000')) return '-';
    
    // [اصلاح مهم] پارس کردن دقیق تاریخ برای جلوگیری از تبدیل خودکار به UTC
    const engDateStr = toEnglishDigits(dateString);
    const parts = engDateStr.split(/[- :T]/);
    
    const y = parseInt(parts[0]);
    const m = parseInt(parts[1]) - 1;
    const d = parseInt(parts[2]);
    const h = parts[3] ? parseInt(parts[3]) : 0;
    const min = parts[4] ? parseInt(parts[4]) : 0;
    const s = parts[5] ? parseInt(parts[5]) : 0;

    const jsDate = new Date(y, m, d, h, min, s);

    if (typeof persianDate !== 'undefined') {
        try {
            return new persianDate(jsDate).format('YYYY/MM/DD HH:mm');
        } catch (e) { return toPersianDigits(dateString); }
    }

    return new Intl.DateTimeFormat('fa-IR', { calendar: 'persian', dateStyle: 'short', timeStyle: 'short' }).format(jsDate);
};

// --- تبدیل تاریخ میلادی به شمسی (برای مقداردهی اولیه اینپوت‌ها) ---
export const gregorianToJalali = (gDateStr) => {
    if (!gDateStr || gDateStr.startsWith('0000')) return '';
    return formatDate(gDateStr); 
};

export const gregorianToJalaliDateTime = (gDateStr) => {
    if (!gDateStr || gDateStr.startsWith('0000')) return '';
    return formatDateTime(gDateStr);
};

// --- تبدیل تاریخ شمسی اینپوت به میلادی (برای ارسال به سرور) ---
export const jalaliToGregorian = (jDateStr) => {
    if (!jDateStr) return null;
    if (typeof persianDate === 'undefined') return jDateStr;

    try {
        // 1. نرمال‌سازی اعداد به انگلیسی
        const engDateStr = toEnglishDigits(jDateStr).trim();
        
        // [اصلاح نهایی] استفاده از Regex دقیق برای یافتن تاریخ و ساعت
        // این روش مستقل از فرمت‌بندی‌های خاص فاصله یا کاراکترهای اضافی عمل می‌کند
        
        // یافتن تاریخ (YYYY/MM/DD یا YYYY-MM-DD)
        const dateMatch = engDateStr.match(/(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/);
        if (!dateMatch) return null;

        const y = parseInt(dateMatch[1]);
        const m = parseInt(dateMatch[2]);
        const d = parseInt(dateMatch[3]);

        // یافتن ساعت (HH:mm یا HH:mm:ss)
        // این پترن دنبال دو عدد که با دو نقطه جدا شده‌اند می‌گردد
        const timeMatch = engDateStr.match(/(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?/);
        
        let h = 0, min = 0, s = 0;
        if (timeMatch) {
            h = parseInt(timeMatch[1]);
            min = parseInt(timeMatch[2]);
            s = timeMatch[3] ? parseInt(timeMatch[3]) : 0;
        }

        // ساخت آبجکت persianDate با مقادیر دقیق
        // وقتی مقادیر مستقیم داده شوند، کتابخانه ساعت را تغییر نمی‌دهد (No Timezone shift issues locally)
        const pDate = new persianDate([y, m, d, h, min, s]);
        
        // تبدیل به میلادی با فرمت استاندارد دیتابیس
        return pDate.toCalendar('gregorian').toLocale('en').format('YYYY-MM-DD HH:mm:ss');

    } catch (e) {
        console.error("Error converting jalali to gregorian:", e);
        return null;
    }
};

// --- راه‌اندازی دیت‌پیکر روی اینپوت‌ها ---
export const initPersianDatepicker = () => {
    if (typeof $ === 'undefined' || !$.fn.pDatepicker) return;

    // تنظیمات مشترک تول‌باکس با دکمه تایید
    const commonToolbox = {
        enabled: true,
        calendarSwitch: { enabled: false }, 
        submitButton: { enabled: true, text: { btn: "تایید" }, theme: "blue" },
        text: { btn: "امروز" }
    };

    $('.date-picker').pDatepicker({
        format: 'YYYY/MM/DD',
        autoClose: true, // بسته شدن خودکار برای تاریخ ساده
        initialValue: false,
        toolbox: commonToolbox,
        calendar: { persian: { locale: 'fa' } }
    });

    $('.date-time-picker').pDatepicker({
        format: 'YYYY/MM/DD HH:mm',
        timePicker: { 
            enabled: true, 
            step: 1,
            hour: { enabled: true, step: 1 },
            minute: { enabled: true, step: 1 },
            second: { enabled: false, step: null }
        },
        autoClose: false, // برای انتخاب ساعت نباید بسته شود تا دکمه تایید زده شود
        initialValue: false,
        toolbox: commonToolbox,
        calendar: { persian: { locale: 'fa' } }
    });
};

export const showToast = (message, type = 'success') => {
    const toastContainer = document.getElementById('toast-container');
    if (!toastContainer) return;
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message; 
    toastContainer.appendChild(toast);
    
    // استفاده از requestAnimationFrame برای انیمیشن نرم‌تر
    requestAnimationFrame(() => {
        toast.classList.add('show');
    });

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
};

export const toggleButtonState = (btnId, isSaving) => {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    
    const textEl = document.getElementById(`${btnId}-text`);
    const spinnerEl = document.getElementById(btnId.replace('btn', 'spinner')); // فرض نام‌گذاری استاندارد
    
    btn.disabled = isSaving;
    if (textEl) textEl.style.opacity = isSaving ? '0.5' : '1';
    
    // اگر اسپینر داخل دکمه نبود، شاید با آیدی خاصی باشد
    const actualSpinner = spinnerEl || btn.querySelector('.spinner');
    if (actualSpinner) {
        actualSpinner.style.display = isSaving ? 'inline-block' : 'none';
    }
};

export const showConfirm = (title, message, onConfirm) => {
    const modalBackdrop = document.createElement('div');
    modalBackdrop.className = 'fixed inset-0 bg-slate-900/50 z-[100] flex items-center justify-center p-4 backdrop-blur-sm modal-backdrop'; // کلاس انیمیشن اضافه شد
    
    const modalContent = document.createElement('div');
    modalContent.className = 'bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden transform transition-all modal-content';
    
    modalContent.innerHTML = `
        <div class="p-6 text-center">
            <div class="w-12 h-12 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-800 mb-2">${title}</h3>
            <p class="text-slate-500 text-sm">${message}</p>
        </div>
        <div class="flex border-t border-slate-100">
            <button id="confirm-yes-btn" class="flex-1 py-3 text-sm font-medium text-white bg-red-600 hover:bg-red-700 transition-colors">بله، مطمئنم</button>
            <button id="confirm-no-btn" class="flex-1 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50 transition-colors">انصراف</button>
        </div>
    `;
    
    modalBackdrop.appendChild(modalContent);
    document.body.appendChild(modalBackdrop);
    
    if (typeof lucide !== 'undefined') lucide.createIcons({ root: modalContent });

    const close = () => { 
        modalBackdrop.classList.add('opacity-0'); // انیمیشن خروج
        setTimeout(() => modalBackdrop.remove(), 200);
    };

    modalContent.querySelector('#confirm-yes-btn').onclick = () => { onConfirm(); close(); };
    modalContent.querySelector('#confirm-no-btn').onclick = close;
    modalBackdrop.onclick = (e) => { if (e.target === modalBackdrop) close(); };
};

export const apiCall = async (action, method = 'GET', body = null) => {
    try {
        const options = { method };
        if (body) {
            if (body instanceof FormData) { options.body = body; } 
            else { options.headers = { 'Content-Type': 'application/json' }; options.body = JSON.stringify(body); }
        }
        
        const response = await fetch(`api.php?action=${action}`, options);
        if (response.status === 401) { window.location.href = 'index.html'; return { success: false }; }

        const responseText = await response.text();
        try { return JSON.parse(responseText); } 
        catch(e) { throw new Error(responseText || `Error ${response.status}`); }
    } catch (error) {
        showToast(error.message || 'خطا در ارتباط', 'error');
        return { success: false, message: error.message };
    }
};