<?php
require_once 'core.php';
// اگر کاربر لاگین نکرده، ریدایرکت شود
checkAuthPage();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نرم‌افزار حسابداری دارلین</title>
    <!-- External Libs -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    
    <!-- [جدید] کتابخانه‌های تقویم شمسی -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css">
    <script src="https://unpkg.com/persian-date@1.1.0/dist/persian-date.min.js"></script>
    <script src="https://unpkg.com/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>

    <!-- Local Styles -->
    <link href="style.css" rel="stylesheet">
    <!-- [جدید] اضافه کردن فایل استایل‌های انیمیشن -->
    <link href="ui_enhancements.css" rel="stylesheet">

    <style>
        .datepicker-plot-area { font-family: 'Vazirmatn', sans-serif; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; }
        .datepicker-day-view .table-days td span { border-radius: 8px; }
        .datepicker-day-view .table-days td.selected span { background-color: #1e293b !important; text-shadow: none; }
        .datepicker-day-view .table-days td:hover span { background-color: #f1f5f9 !important; color: #1e293b; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800">

    <div id="app-container" class="grid md:grid-cols-[240px_1fr] h-screen w-full">
        
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 right-0 z-50 w-64 bg-white border-l border-slate-200 p-4 flex flex-col h-full
                       transform translate-x-full md:translate-x-0 md:static md:inset-auto md:z-auto md:w-full
                       transition-transform duration-300 ease-in-out shadow-2xl md:shadow-none">
            
            <div class="flex items-center gap-3 px-2 mb-8 mt-2">
                <div class="bg-slate-900 text-white p-2 rounded-lg">
                    <i data-lucide="layout-grid" class="w-6 h-6"></i>
                </div>
                <div>
                    <h1 class="font-bold text-lg text-slate-800">حسابداری دارلین</h1>
                    <p class="text-xs text-slate-400">نسخه ۳.۰.۰</p>
                </div>
            </div>

            <nav class="space-y-1 flex-1 overflow-y-auto">
                <button data-page="dashboard" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                    <i data-lucide="home" class="w-5 h-5 sidebar-icon"></i>
                    <span class="font-medium">داشبورد</span>
                </button>
                <button data-page="products" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                    <i data-lucide="package" class="w-5 h-5 sidebar-icon"></i>
                    <span class="font-medium">کالا و خدمات</span>
                </button>
                <button data-page="accounts" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                    <i data-lucide="users" class="w-5 h-5 sidebar-icon"></i>
                    <span class="font-medium">طرف حساب‌ها</span>
                </button>
                
                <div class="pt-4 pb-2">
                    <p class="px-3 text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">امور مالی</p>
                    <button data-page="sales" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                        <i data-lucide="shopping-cart" class="w-5 h-5 sidebar-icon"></i>
                        <span class="font-medium">فاکتور فروش</span>
                    </button>
                    <button data-page="purchases" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                        <i data-lucide="shopping-bag" class="w-5 h-5 sidebar-icon"></i>
                        <span class="font-medium">فاکتور خرید</span>
                    </button>
                    <!-- لینک خزانه -->
                    <button data-page="treasury" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                        <i data-lucide="landmark" class="w-5 h-5 sidebar-icon"></i>
                        <span class="font-medium">خزانه داری</span>
                    </button>
                </div>

                 <div class="pt-2">
                    <p class="px-3 text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">گزارشات</p>
                    <button data-page="activity" class="nav-link w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                        <i data-lucide="activity" class="w-5 h-5 sidebar-icon"></i>
                        <span class="font-medium">گزارش فعالیت‌ها</span>
                    </button>
                </div>
            </nav>

            <div class="border-t border-slate-100 pt-4 mt-auto">
                <div class="flex items-center gap-3 px-3 mb-3">
                    <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-500">
                        <i data-lucide="user" class="w-4 h-4"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-slate-700 truncate" id="user-name-placeholder">کاربر سیستم</p>
                        <p class="text-xs text-slate-400 truncate">مدیر کل</p>
                    </div>
                </div>
                <button id="logout-btn" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-red-50 hover:text-red-600 hover:border-red-100 transition-colors text-sm font-medium">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span>خروج از سیستم</span>
                </button>
            </div>
        </aside>

        <!-- [مهم] Overlay for mobile sidebar -->
        <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden md:hidden glass-effect"></div>

        <!-- Main Content -->
        <main class="flex flex-col h-screen overflow-hidden relative">
            
            <!-- Top Header -->
            <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 z-30 shrink-0">
                <div class="flex items-center gap-4">
                    <!-- [مهم] Sidebar Toggle Button -->
                    <button id="sidebar-toggle" class="md:hidden p-2 -mr-2 text-slate-500 hover:bg-slate-100 rounded-lg">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                    <h2 id="page-title" class="text-xl font-bold text-slate-800 hidden sm:block">داشبورد</h2>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Global Search -->
                    <div id="global-search-container" class="relative hidden sm:block">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400"></i>
                        </div>
                        <input type="text" id="global-search-input" 
                               class="w-64 py-2 pr-10 pl-8 text-sm text-slate-700 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-slate-500 focus:border-transparent transition-all"
                               placeholder="جستجو در کل سیستم...">
                         <button id="global-search-clear" class="absolute inset-y-0 left-0 flex items-center pl-2 text-slate-400 hover:text-slate-600 hidden">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </div>
                    <button id="global-filter-btn" class="p-2 text-slate-500 hover:bg-slate-100 rounded-lg relative sm:hidden">
                        <i data-lucide="search" class="w-5 h-5"></i>
                    </button>

                    <div class="h-8 w-px bg-slate-200 mx-1"></div>
                    
                    <button class="p-2 text-slate-500 hover:bg-slate-100 rounded-lg relative">
                        <i data-lucide="bell" class="w-5 h-5"></i>
                        <span class="absolute top-2 left-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                    </button>
                </div>
            </header>
            
            <!-- Scrollable Page Content -->
            <div id="main-scroll-container" class="flex-1 overflow-y-auto p-4 sm:p-6 scroll-smooth">
                
                <!-- Page: Dashboard -->
                <div id="page-dashboard" class="page">
                    <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-2xl p-8 text-white shadow-xl mb-6 relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-full h-full opacity-10 pointer-events-none">
                            <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                                <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white" />
                            </svg>
                        </div>
                        <div class="relative z-10">
                            <h2 class="text-3xl font-bold mb-2">خوش آمدید، <span id="dashboard-user-name">...</span> 👋</h2>
                            <p class="text-slate-300 max-w-xl">به سیستم حسابداری دارلین خوش آمدید. برای شروع می‌توانید از منوی سمت راست یکی از بخش‌ها را انتخاب کنید.</p>
                            <div class="mt-6 flex gap-3">
                                <button onclick="handleNavigation('sales')" class="bg-white text-slate-900 px-4 py-2 rounded-lg font-medium text-sm hover:bg-slate-100 transition-colors">ثبت فاکتور جدید</button>
                                <button onclick="handleNavigation('products')" class="bg-slate-700 text-white px-4 py-2 rounded-lg font-medium text-sm hover:bg-slate-600 transition-colors">مدیریت کالاها</button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Page: Products -->
                <div id="page-products" class="page hidden">
                    
                    <!-- 1. لیست کالاها -->
                    <div id="products-list-view">
                        <div class="sticky top-0 z-20 bg-slate-100 pb-2">
                            <div class="bg-slate-200 text-slate-800 px-4 py-2 flex items-center text-xs font-medium shadow-sm">
                                <span>تعداد کالاها: <span id="product-stats-count" class="font-bold">...</span> نوع</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-4 gap-2 flex-wrap mt-2">
                            <h2 class="text-xl font-bold text-slate-800 md:hidden">کالاها و خدمات</h2>
                            <div class="flex gap-2 mr-auto">
                                 <button id="import-product-excel-btn" class="btn-secondary flex items-center gap-2 text-xs">
                                    <i data-lucide="file-up" class="h-4 w-4"></i>
                                    <span class="hidden sm:inline">اکسل</span>
                                </button>
                                <button id="add-product-btn" class="btn-primary text-xs flex items-center gap-1">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    <span>جدید</span>
                                </button>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold w-16">تصویر</th>
                                            <th class="p-4 font-semibold">نام کالا</th>
                                            <th class="p-4 font-semibold">موجودی</th>
                                            <th class="p-4 font-semibold">قیمت خرید</th>
                                            <th class="p-4 font-semibold">قیمت فروش ۱</th>
                                            <th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="products-table-body"></tbody>
                                </table>
                            </div>
                            <div id="products-card-view" class="flex flex-col gap-2 p-2 md:hidden bg-slate-100"></div>
                        </div>
                    </div>

                    <!-- 2. جزئیات کالا -->
                    <div id="product-details-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden min-h-[500px]">
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="back-to-products-list-btn" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 class="text-lg font-bold text-slate-800">اطلاعات کالا</h2>
                            </div>
                            <button id="edit-product-details-btn" class="btn-primary text-xs flex items-center gap-2">
                                <i data-lucide="edit" class="w-4 h-4"></i>
                                <span>ویرایش</span>
                            </button>
                        </div>

                        <div class="p-6 overflow-y-auto h-full">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                                <!-- ستون تصویر -->
                                <div class="md:col-span-1">
                                    <div class="aspect-square bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-center overflow-hidden mb-4 relative group">
                                        <img id="detail-product-image" src="" alt="Product" class="w-full h-full object-cover">
                                        <div id="detail-product-placeholder" class="flex flex-col items-center text-slate-400">
                                            <i data-lucide="image" class="w-16 h-16 mb-2"></i>
                                            <span class="text-sm">بدون تصویر</span>
                                        </div>
                                    </div>
                                    <div class="bg-blue-50 text-blue-800 rounded-lg p-3 text-center">
                                        <span class="block text-xs text-blue-600 mb-1">موجودی فعلی</span>
                                        <span id="detail-product-stock" class="text-xl font-bold font-mono">...</span>
                                    </div>
                                </div>

                                <!-- ستون اطلاعات -->
                                <div class="md:col-span-2 space-y-6">
                                    <div>
                                        <h1 id="detail-product-name" class="text-2xl font-bold text-slate-900 mb-2 leading-snug">...</h1>
                                        <div class="flex flex-wrap gap-2">
                                            <span id="detail-product-code" class="px-2 py-1 bg-slate-100 text-slate-600 rounded text-xs font-mono">کد: ---</span>
                                            <span id="detail-product-barcode" class="px-2 py-1 bg-slate-100 text-slate-600 rounded text-xs font-mono">بارکد: ---</span>
                                            <span id="detail-product-category" class="px-2 py-1 bg-purple-50 text-purple-700 rounded text-xs">دسته‌بندی: ---</span>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="p-4 border border-slate-200 rounded-xl">
                                            <span class="text-xs text-slate-500 block mb-1">قیمت خرید</span>
                                            <span id="detail-product-purchase-price" class="text-lg font-bold text-red-600 font-mono">...</span>
                                        </div>
                                        <div class="p-4 border border-slate-200 rounded-xl bg-green-50/50 border-green-100">
                                            <span class="text-xs text-green-600 block mb-1">قیمت فروش (پایه)</span>
                                            <span id="detail-product-sell-price" class="text-lg font-bold text-green-700 font-mono">...</span>
                                        </div>
                                    </div>

                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                                            <i data-lucide="tag" class="w-4 h-4 text-slate-500"></i> لیست قیمت‌های فروش
                                        </h3>
                                        <div id="detail-price-list" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2"></div>
                                    </div>

                                    <div class="space-y-4">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1">اطلاعات بیشتر</h3>
                                            <p id="detail-product-more-info" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1">شرح در فاکتور</h3>
                                            <p id="detail-product-desc" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. فرم افزودن/ویرایش کالا (تبدیل شده از مودال به صفحه) -->
                    <div id="product-form-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
                        <!-- هدر فرم -->
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="cancel-product-form-btn" type="button" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 id="product-form-title" class="text-lg font-bold text-slate-800">افزودن/ویرایش کالا</h2>
                            </div>
                        </div>

                        <!-- بدنه فرم -->
                        <form id="product-form" class="flex-1 flex flex-col overflow-hidden">
                            <div class="p-6 overflow-y-auto flex-1">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 max-w-4xl mx-auto">
                                    <input type="hidden" id="product-id">
                                    
                                    <!-- 1. تصویر کالا -->
                                    <div class="md:col-span-2">
                                        <label class="form-label">تصویر محصول</label>
                                        <div class="flex items-center gap-4">
                                            <div class="relative">
                                                <img id="product-image-preview" src="" alt="پیش‌نمایش تصویر" 
                                                     class="w-32 h-32 object-cover rounded-lg border border-slate-300 hidden"
                                                     onerror="this.classList.add('hidden'); document.getElementById('product-image-placeholder').classList.remove('hidden');">
                                                
                                                <div id="product-image-placeholder" class="w-32 h-32 bg-slate-100 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center">
                                                <i data-lucide="image" class="h-8 w-8 text-slate-400"></i>
                                                </div>
                                                <input type="file" id="product-image-input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                                <input type="hidden" id="product-image-path">
                                            </div>
                                            <div class="flex-1 space-y-2">
                                                <button type="button" id="browse-image-library-btn" class="flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800">
                                                    <i data-lucide="folder-search" class="h-4 w-4"></i>
                                                    انتخاب از کتابخانه
                                                </button>
                                                
                                                <button type="button" id="product-image-remove" class="flex items-center gap-2 text-sm text-red-500 hover:text-red-700 hidden">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                    حذف تصویر
                                                </button>
                                                <p class="text-xs text-slate-500 mt-2">فرمت‌های مجاز: JPEG, PNG, GIF, WebP</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. نام کالا -->
                                    <div class="md:col-span-2"><label for="product-name" class="form-label">نام کالا <span class="text-red-500">*</span></label><input type="text" id="product-name" required class="form-input"></div>
                                    
                                    <!-- 3. کد کالا -->
                                    <div>
                                        <label for="product-code" class="form-label">کد کالا</label>
                                        <input type="number" id="product-code" class="form-input" placeholder="فقط عدد">
                                    </div>

                                    <!-- 4. گروه کالایی -->
                                    <div>
                                        <label for="product-category" class="form-label">گروه کالایی</label>
                                        <div class="flex gap-2">
                                            <select id="product-category" class="form-input flex-1">
                                                <option value="">انتخاب کنید...</option>
                                            </select>
                                            <button type="button" id="add-category-btn" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-slate-50 flex items-center justify-center">
                                                <i data-lucide="plus" class="h-5 w-5"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- 5. واحد شمارش -->
                                    <div>
                                        <label for="product-unit" class="form-label">واحد شمارش</label>
                                        <select id="product-unit" class="form-input">
                                            <option value="">انتخاب کنید...</option>
                                        </select>
                                    </div>

                                    <!-- 6. موجودی اولیه -->
                                    <div><label for="product-stock" class="form-label">موجودی اولیه</label><input type="number" id="product-stock" value="0" class="form-input"></div>

                                    <!-- 7. قیمت خرید -->
                                    <div>
                                        <label for="product-purchase-price" class="form-label">قیمت خرید (ریال)</label>
                                        <input type="number" id="product-purchase-price" class="form-input" value="0" min="0">
                                    </div>
                                    
                                    <div></div>

                                    <!-- 8. قیمت فروش (1 تا 10) -->
                                    <div class="md:col-span-2 mt-4 border-t pt-4">
                                        <p class="font-semibold mb-2">تیپ قیمت فروش (ریال)</p>
                                        <div id="product-prices-container" class="grid grid-cols-2 md:grid-cols-5 gap-4">
                                            <div><label for="price-1" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۱</label><input type="number" id="price-1" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-2" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۲</label><input type="number" id="price-2" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-3" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۳</label><input type="number" id="price-3" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-4" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۴</label><input type="number" id="price-4" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-5" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۵</label><input type="number" id="price-5" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-6" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۶</label><input type="number" id="price-6" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-7" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۷</label><input type="number" id="price-7" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-8" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۸</label><input type="number" id="price-8" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-9" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۹</label><input type="number" id="price-9" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-10" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۱۰</label><input type="number" id="price-10" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                        </div>
                                    </div>

                                    <!-- 9. (اطلاعات تکمیلی) -->
                                    <div class="md:col-span-2 mt-4 border-t pt-4">
                                        <p class="font-semibold mb-2">اطلاعات تکمیلی</p>
                                    </div>

                                    <!-- 10. اطلاعات بیشتر -->
                                    <div class="md:col-span-2">
                                        <label for="product-more-info" class="form-label">اطلاعات بیشتر</label>
                                        <textarea id="product-more-info" rows="3" class="form-input" placeholder="توضیحات اضافی درباره کالا"></textarea>
                                    </div>
                            
                                    <!-- 11. شرح در فاکتور -->
                                    <div class="md:col-span-2">
                                        <label for="product-invoice-description" class="form-label">شرح در فاکتور</label>
                                        <textarea id="product-invoice-description" rows="2" class="form-input" placeholder="توضیحی که در فاکتور نمایش داده می‌شود"></textarea>
                                    </div>

                                    <!-- 12. بارکد -->
                                    <div>
                                        <label for="product-barcode" class="form-label">بارکد</label>
                                        <div class="flex gap-2">
                                            <input type="text" id="product-barcode" class="form-input flex-1" placeholder="بارکد">
                                            <button type="button" id="product-barcode-scan" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-slate-50">
                                                <i data-lucide="camera" class="h-5 w-5"></i>
                                            </button>
                                        </div>
                                    </div>

                                </div> <!-- پایان div.grid -->
                            </div> <!-- پایان div.p-6.overflow-y-auto -->
                               
                            <div class="p-4 bg-slate-50 border-t flex justify-end gap-3">
                                <button id="cancel-product-btn" type="button" class="btn-secondary">انصراف</button>
                                <button id="save-product-btn" type="submit" class="btn-primary">
                                    <span id="save-product-btn-text">ثبت و ذخیره</span>
                                    <div id="save-product-spinner" class="spinner"></div>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
                
                <!-- Page: Accounts -->
                <div id="page-accounts" class="page hidden">
                    
                    <!-- 1. بخش لیست طرف حساب‌ها -->
                    <div id="accounts-list-view">
                        <!-- هدر چسبان آمار و فیلتر -->
                        <div class="sticky top-0 z-20 bg-slate-100 pb-2">
                            <!-- مستطیل اول: آمار -->
                            <div class="bg-slate-200 text-slate-800 px-4 py-2 flex justify-between items-center text-xs font-medium shadow-sm">
                                <span>تعداد شخص: <span id="account-stats-count" class="font-bold">...</span> نفر</span>
                                <span>مانده حساب اشخاص: <span id="account-stats-balance" class="font-bold dir-ltr">...</span> ریال</span>
                            </div>
                            
                            <!-- مستطیل دوم: فیلتر -->
                            <div class="bg-slate-200 border-t border-slate-300 px-4 py-2 shadow-sm">
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="font-medium text-slate-600">نمایش:</span>
                                    <div class="flex bg-white rounded-md border border-slate-300 overflow-hidden" id="account-filter-group">
                                        <button class="account-filter-btn px-3 py-1 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100 transition-colors" data-value="all">همه</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-value="customer">مشتری</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-value="supplier">فروشنده</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-value="other">سایر</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-4 gap-4 flex-wrap mt-2">
                            <div class="flex gap-2 mr-auto w-full md:w-auto justify-end">
                                 <button id="import-account-excel-btn" class="btn-secondary flex items-center gap-2 text-xs">
                                    <i data-lucide="file-up" class="h-4 w-4"></i>
                                    <span class="hidden sm:inline">اکسل</span>
                                </button>
                                <button id="add-account-btn" class="btn-primary text-xs flex items-center gap-1">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    <span>جدید</span>
                                </button>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold">نام</th><th class="p-4 font-semibold">وضعیت مالی</th><th class="p-4 font-semibold">تلفن</th><th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="accounts-table-body"></tbody>
                                </table>
                            </div>
                            <div id="accounts-card-view" class="flex flex-col gap-2 p-2 md:hidden bg-slate-100"></div>
                        </div>
                    </div>

                    <!-- 2. بخش جزئیات طرف حساب -->
                    <div id="account-details-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden min-h-[500px]">
                        <!-- هدر جزئیات -->
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="back-to-accounts-list-btn" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 class="text-lg font-bold text-slate-800">اطلاعات طرف حساب</h2>
                            </div>
                            <div class="flex gap-2">
                                <button id="detail-account-delete-btn" class="btn-danger text-xs flex items-center gap-2">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    <span class="hidden sm:inline">حذف</span>
                                </button>
                                <button id="detail-account-edit-btn" class="btn-primary text-xs flex items-center gap-2">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                    <span>ویرایش</span>
                                </button>
                            </div>
                        </div>

                        <div class="p-6 overflow-y-auto h-full">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                                <!-- ستون تصویر و وضعیت مالی -->
                                <div class="md:col-span-1 space-y-4">
                                    <div class="aspect-square bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-center overflow-hidden relative group mx-auto w-48 md:w-full">
                                        <img id="detail-account-image" src="" alt="Account" class="w-full h-full object-cover hidden">
                                        <div id="detail-account-placeholder" class="flex flex-col items-center text-slate-400">
                                            <i data-lucide="user" class="w-16 h-16 mb-2"></i>
                                            <span class="text-sm">بدون تصویر</span>
                                        </div>
                                    </div>
                                    
                                    <div id="detail-account-balance-box" class="rounded-lg p-4 text-center border">
                                        <span class="block text-xs mb-1 text-slate-500">وضعیت حساب</span>
                                        <span id="detail-account-balance" class="text-xl font-bold font-mono dir-ltr block">...</span>
                                        <span id="detail-account-balance-label" class="text-xs mt-1 block font-medium">...</span>
                                    </div>
                                </div>

                                <!-- ستون اطلاعات -->
                                <div class="md:col-span-2 space-y-6">
                                    <div>
                                        <h1 id="detail-account-name" class="text-2xl font-bold text-slate-900 mb-2 leading-snug">...</h1>
                                        <span id="detail-account-type" class="px-3 py-1 bg-slate-100 text-slate-600 rounded-full text-xs font-medium">...</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">شماره موبایل</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="phone" class="w-4 h-4"></i>
                                                <span id="detail-account-phone" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">کد ملی</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                                <span id="detail-account-national-id" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">کد اقتصادی</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="briefcase" class="w-4 h-4"></i>
                                                <span id="detail-account-economic-code" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">کد پستی</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="map-pin" class="w-4 h-4"></i>
                                                <span id="detail-account-postal-code" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">تاریخ تولد</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="calendar" class="w-4 h-4"></i>
                                                <span id="detail-account-birth-date" class="font-mono">-</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- آدرس و توضیحات -->
                                    <div class="space-y-4">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-1"><i data-lucide="map" class="w-4 h-4"></i> آدرس</h3>
                                            <p id="detail-account-address" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-1"><i data-lucide="file-text" class="w-4 h-4"></i> توضیحات تکمیلی</h3>
                                            <p id="detail-account-more-info" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. بخش فرم افزودن/ویرایش طرف حساب -->
                    <div id="account-form-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
                        <!-- هدر فرم -->
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="cancel-account-form-btn" type="button" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 id="account-form-title" class="text-lg font-bold text-slate-800">افزودن/ویرایش طرف حساب</h2>
                            </div>
                        </div>

                        <!-- بدنه فرم -->
                        <form id="account-form" class="flex-1 flex flex-col overflow-hidden">
                            <input type="hidden" id="account-id">
                            <div class="p-6 overflow-y-auto flex-1">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 max-w-4xl mx-auto">
                                    
                                    <!-- 1. تصویر -->
                                    <div class="md:col-span-2">
                                        <label class="form-label">تصویر طرف حساب</label>
                                        <div class="flex items-center gap-4">
                                            <div class="relative">
                                                <img id="account-image-preview" src="" alt="پیش‌نمایش" class="w-32 h-32 object-cover rounded-lg border border-slate-300 hidden">
                                                <div id="account-image-placeholder" class="w-32 h-32 bg-slate-100 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center">
                                                    <i data-lucide="user" class="h-8 w-8 text-slate-400"></i>
                                                </div>
                                                <input type="file" id="account-image-input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                                <input type="hidden" id="account-image-path">
                                            </div>
                                            <div class="flex-1 space-y-2">
                                                <button type="button" id="browse-account-image-library-btn" class="text-sm text-blue-600 hover:text-blue-800 flex items-center gap-2"><i data-lucide="folder-search" class="h-4 w-4"></i> انتخاب از کتابخانه</button>
                                                <button type="button" id="account-image-remove" class="text-sm text-red-500 hover:text-red-700 flex items-center gap-2 hidden"><i data-lucide="trash-2" class="h-4 w-4"></i> حذف تصویر</button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. نام -->
                                    <div class="md:col-span-2">
                                        <label for="account-name" class="form-label">نام طرف حساب <span class="text-red-500">*</span></label>
                                        <input type="text" id="account-name" required class="form-input">
                                    </div>

                                    <!-- 3. نوع و موبایل -->
                                    <div>
                                        <label for="account-type" class="form-label">نوع</label>
                                        <select id="account-type" class="form-input">
                                            <option value="customer">مشتری</option>
                                            <option value="supplier">فروشنده</option>
                                            <option value="other">سایر</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="account-phone" class="form-label">شماره موبایل</label>
                                        <input type="text" id="account-phone" class="form-input">
                                    </div>

                                    <!-- 4. حساب اولیه -->
                                    <div>
                                        <label for="account-balance" class="form-label">حساب قبلی (ریال)</label>
                                        <input type="number" id="account-balance" value="0" class="form-input">
                                    </div>
                                    
                                    <!-- 5. آدرس -->
                                    <div class="md:col-span-2">
                                        <label for="account-address" class="form-label">آدرس</label>
                                        <textarea id="account-address" rows="2" class="form-input"></textarea>
                                    </div>
                                    
                                    <div class="md:col-span-2 mt-4 border-t pt-4"><p class="font-semibold mb-2 text-sm text-slate-500">اطلاعات تکمیلی</p></div>

                                    <div><label for="account-postal-code" class="form-label">کد پستی</label><input type="text" id="account-postal-code" class="form-input"></div>
                                    <div><label for="account-birth-date" class="form-label">تاریخ تولد</label><input type="text" id="account-birth-date" class="form-input date-picker"></div>
                                    <div><label for="account-national-id" class="form-label">شناسه ملی</label><input type="text" id="account-national-id" class="form-input"></div>
                                    <div><label for="account-economic-code" class="form-label">کد اقتصادی</label><input type="text" id="account-economic-code" class="form-input"></div>
                                    
                                    <div class="md:col-span-2">
                                        <label for="account-more-info" class="form-label">سایر توضیحات</label>
                                        <textarea id="account-more-info" rows="2" class="form-input"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- فوتر فرم -->
                            <div class="p-4 bg-slate-50 border-t flex justify-between items-center">
                                <div class="flex items-center">
                                    <input id="go-to-sales" type="checkbox" class="h-4 w-4 text-slate-600 border-slate-300 rounded focus:ring-slate-500">
                                    <label for="go-to-sales" class="mr-2 text-sm text-slate-700">بعد از ذخیره، برو به ثبت فروش</label>
                                </div>
                                <div class="flex gap-3">
                                    <button id="cancel-account-btn" type="button" class="btn-secondary">انصراف</button>
                                    <button id="save-account-btn" type="submit" class="btn-primary px-6">
                                        <span id="save-account-btn-text">ثبت و ذخیره</span>
                                        <div id="save-account-spinner" class="spinner"></div>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                </div>
                
                <!-- Page: Sales -->
                <div id="page-sales" class="page hidden">
                     <div id="sales-list-view">
                         <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-bold text-slate-800 md:hidden">فروش</h2>
                            <button id="create-invoice-btn" class="btn-primary mr-auto"><i data-lucide="plus" class="h-5 w-5"></i><span>فاکتور جدید</span></button>
                        </div>
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold">شماره</th><th class="p-4 font-semibold">تاریخ</th><th class="p-4 font-semibold">مشتری</th><th class="p-4 font-semibold">مبلغ کل (ریال)</th><th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoices-table-body"></tbody>
                                </table>
                            </div>
                            <div id="invoices-card-view" class="space-y-4 p-4 md:hidden"></div>
                        </div>
                     </div>
                     <div id="sales-create-view" class="hidden bg-white p-6 rounded-xl shadow">
                        <div class="flex justify-between items-center mb-6 border-b pb-4">
                            <h2 class="text-2xl font-bold">ایجاد فاکتور فروش</h2>
                            <button id="back-to-invoices-btn" class="text-slate-600 hover:text-slate-900 flex items-center gap-2"><i data-lucide="arrow-right"></i><span>بازگشت</span></button>
                        </div>
                        <form id="invoice-form">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                                <div>
                                    <label for="invoice-account-id" class="block text-sm font-medium text-slate-700 mb-1">مشتری<span class="text-red-500">*</span></label>
                                    <select id="invoice-account-id" required class="w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500"></select>
                                </div>
                                 <div><label class="form-label">تاریخ فاکتور</label><input type="text" id="invoice-date" class="form-input date-picker" required></div>
                            </div>

                            <h3 class="text-lg font-semibold mb-2 border-t pt-4">اقلام فاکتور</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b">
                                            <th class="p-2 text-right font-semibold w-2/5">کالا</th>
                                            <th class="p-2 text-right font-semibold">تعداد</th>
                                            <th class="p-2 text-right font-semibold">قیمت واحد</th>
                                            <th class="p-2 text-right font-semibold">قیمت کل</th>
                                            <th class="p-2"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoice-items-body"></tbody>
                                </table>
                            </div>
                            <button id="add-invoice-item-btn" type="button" class="mt-4 text-slate-600 hover:text-slate-900 flex items-center gap-2 text-sm"><i data-lucide="plus-circle" class="h-4 w-4"></i> افزودن ردیف</button>
                            
                            <div class="flex justify-end mt-6 border-t pt-4">
                                <div class="w-full max-w-sm text-right space-y-2">
                                    <div class="flex justify-between">
                                        <span class="font-semibold">جمع کل:</span>
                                        <span id="invoice-total-amount" class="font-bold">0 ریال</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-8 flex justify-end gap-3">
                                <button id="cancel-invoice-btn" type="button" class="btn-secondary">انصراف</button>
                                <button id="save-invoice-btn" type="submit" class="btn-primary">
                                    <span id="save-invoice-btn-text">ثبت نهایی</span>
                                    <div id="save-invoice-spinner" class="spinner"></div>
                                </button>
                            </div>
                        </form>
                     </div>
                </div>
				<!-- Page: Purchases -->
                <div id="page-purchases" class="page hidden relative h-full">
                    <!-- نمای لیست فاکتورهای خرید -->
                    <div id="purchases-list-view" class="flex flex-col h-full">
                        <div class="flex justify-between items-center mb-4 px-4 sm:px-0 shrink-0">
                            <h2 class="text-xl font-bold text-slate-800 md:hidden">خرید</h2>
                            <button id="create-purchase-invoice-btn" class="btn-primary mr-auto flex items-center gap-2">
                                <i data-lucide="plus" class="h-5 w-5"></i>
                                <span>فاکتور خرید جدید</span>
                            </button>
                        </div>
                        <div class="bg-white rounded-xl shadow overflow-hidden flex-1 relative">
                            <div class="absolute inset-0 overflow-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b sticky top-0 z-10 shadow-sm">
                                        <tr>
                                            <th class="p-4 font-semibold text-slate-600">شماره</th>
                                            <th class="p-4 font-semibold text-slate-600">تاریخ</th>
                                            <th class="p-4 font-semibold text-slate-600">فروشنده</th>
                                            <th class="p-4 font-semibold text-slate-600">مبلغ کل (ریال)</th>
                                            <th class="p-4 font-semibold text-slate-600 w-24">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="purchase-invoices-table-body" class="divide-y divide-slate-100"></tbody>
                                </table>
                                <div id="purchase-invoices-card-view" class="space-y-3 p-4 md:hidden"></div>
                            </div>
                        </div>
                    </div>

                    <!-- نمای ایجاد فاکتور خرید (تمام صفحه) -->
                    <div id="purchases-create-view" class="hidden bg-white flex-col h-full absolute inset-0 z-10">
                        <!-- هدر ثابت -->
                        <div class="bg-white border-b border-slate-200 px-4 py-3 flex justify-between items-center shadow-sm shrink-0">
                            <h2 class="text-lg font-bold text-slate-800">فاکتور خرید جدید</h2>
                            <button id="back-to-purchase-invoices-btn" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                <i data-lucide="arrow-right" class="w-5 h-5"></i>
                            </button>
                        </div>

                        <!-- بدنه اسکرول‌خور -->
                        <div class="flex-1 overflow-y-auto p-4 bg-slate-50">
                            <form id="purchase-invoice-form" class="space-y-6 max-w-5xl mx-auto pb-20">
                                
                                <!-- بخش ۱: فروشنده و خریدار -->
                                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <!-- باکس انتخاب فروشنده -->
                                    <div class="cursor-pointer group" id="purchase-vendor-selector">
                                        <label class="block text-xs font-medium text-slate-500 mb-1.5">فروشنده</label>
                                        <div class="border border-slate-300 rounded-lg p-3 flex items-center justify-between bg-white group-hover:border-blue-400 group-hover:bg-blue-50/50 transition-all">
                                            <div class="flex items-center gap-3">
                                                <div class="bg-orange-100 text-orange-600 p-2 rounded-lg">
                                                    <i data-lucide="store" class="w-5 h-5"></i>
                                                </div>
                                                <div>
                                                    <span id="purchase-vendor-name" class="block font-bold text-slate-800 text-sm">انتخاب فروشنده...</span>
                                                    <span id="purchase-vendor-details" class="block text-xs text-slate-400 mt-0.5">برای جستجو کلیک کنید</span>
                                                </div>
                                            </div>
                                            <i data-lucide="chevron-left" class="w-5 h-5 text-slate-400"></i>
                                        </div>
                                    </div>

                                    <!-- باکس خریدار (ثابت) -->
                                    <div class="opacity-75">
                                        <label class="block text-xs font-medium text-slate-500 mb-1.5">خریدار</label>
                                        <div class="border border-slate-200 bg-slate-50 rounded-lg p-3 flex items-center gap-3">
                                            <div class="bg-slate-200 text-slate-600 p-2 rounded-lg">
                                                <i data-lucide="user" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <span class="block font-bold text-slate-700 text-sm">خودم (فروشگاه)</span>
                                                <span class="block text-xs text-slate-400 mt-0.5">پیش‌فرض سیستم</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- بخش ۲: اقلام فاکتور -->
                                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                                    <div class="bg-slate-50 px-4 py-3 border-b border-slate-200 flex justify-between items-center">
                                        <h3 class="font-bold text-slate-700 text-sm flex items-center gap-2">
                                            <i data-lucide="shopping-cart" class="w-4 h-4 text-slate-500"></i>
                                            اقلام فاکتور
                                        </h3>
                                        <div class="flex gap-2">
                                            <button type="button" id="btn-open-services" class="text-xs bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                                                <i data-lucide="wrench" class="w-3 h-3"></i> خدمات
                                            </button>
                                            <button type="button" id="btn-open-product-list" class="text-xs bg-blue-50 text-blue-600 border border-blue-100 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                                                <i data-lucide="list" class="w-3 h-3"></i> لیست کالاها
                                            </button>
                                        </div>
                                    </div>

                                    <div class="overflow-x-auto">
                                        <table class="w-full text-sm">
                                            <thead class="bg-slate-50 text-slate-500 font-medium border-b">
                                                <tr>
                                                    <th class="p-3 text-right w-12">#</th>
                                                    <th class="p-3 text-right min-w-[200px]">شرح کالا / خدمات</th>
                                                    <th class="p-3 text-center w-24">تعداد</th>
                                                    <th class="p-3 text-center w-36">فی (ریال)</th>
                                                    <th class="p-3 text-left w-36">مبلغ کل</th>
                                                    <th class="p-3 w-10"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="purchase-invoice-items-body" class="divide-y divide-slate-100"></tbody>
                                        </table>
                                    </div>

                                    <div class="p-3 bg-slate-50 border-t border-slate-200 flex flex-wrap gap-2">
                                        <button type="button" id="add-purchase-invoice-item-btn" class="text-sm text-slate-600 hover:text-slate-900 bg-white border border-slate-300 hover:border-slate-400 px-4 py-2 rounded-lg transition-all flex items-center gap-2 shadow-sm">
                                            <i data-lucide="plus" class="w-4 h-4"></i> ردیف جدید
                                        </button>
                                        <button type="button" id="btn-create-new-product" class="text-sm text-green-700 hover:text-green-800 bg-green-50 border border-green-200 hover:bg-green-100 px-4 py-2 rounded-lg transition-all flex items-center gap-2 ml-auto">
                                            <i data-lucide="package-plus" class="w-4 h-4"></i> تعریف کالای جدید
                                        </button>
                                    </div>
                                </div>

                                <!-- بخش ۳: محاسبات و پرداخت -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="md:col-span-2 space-y-4">
                                        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-4">
                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">تاریخ خرید</label>
                                                <input type="text" id="purchase-invoice-date" class="form-input date-picker w-full">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">توضیحات فاکتور</label>
                                                <textarea id="purchase-invoice-desc" rows="2" class="form-input w-full" placeholder="توضیحات، شماره فاکتور فروشنده و..."></textarea>
                                            </div>
                                        </div>

                                        <!-- بخش پرداخت‌ها -->
                                        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                                            <h4 class="font-bold text-slate-700 text-sm mb-3 flex items-center gap-2">
                                                <i data-lucide="wallet" class="w-4 h-4 text-slate-500"></i> ثبت پرداخت
                                            </h4>
                                            
                                            <div class="space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">منبع پرداخت (صندوق/بانک)</label>
                                                    <select id="purchase-payment-source" class="form-input w-full text-sm">
                                                        <option value="">انتخاب کنید...</option>
                                                        <!-- توسط JS پر می‌شود -->
                                                    </select>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">مبلغ پرداختی (نقد/کارت)</label>
                                                        <input type="number" id="purchase-payment-amount" class="form-input w-full font-bold text-slate-800 dir-ltr" placeholder="0">
                                                    </div>
                                                    <div class="flex items-end">
                                                        <button type="button" class="w-full py-2.5 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition-colors text-sm font-medium flex justify-center items-center gap-2 opacity-50 cursor-not-allowed" title="به زودی">
                                                            <i data-lucide="layers" class="w-4 h-4"></i> پرداختی مرکب
                                                        </button>
                                                    </div>
                                                </div>
                                                <button type="button" class="w-full py-2 border-2 border-dashed border-slate-300 text-slate-500 rounded-lg hover:border-blue-400 hover:text-blue-600 transition-all text-sm font-medium flex justify-center items-center gap-2 opacity-50 cursor-not-allowed">
                                                    <i data-lucide="banknote" class="w-4 h-4"></i> ثبت چک جدید
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ستون جمع کل -->
                                    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit space-y-4">
                                        <div class="flex justify-between items-center text-sm text-slate-600">
                                            <span>جمع اقلام:</span>
                                            <span id="purchase-items-total" class="font-bold">0</span>
                                        </div>
                                        <div class="border-t border-dashed border-slate-200 pt-3">
                                            <div class="flex justify-between items-center mb-2">
                                                <span class="text-xs font-medium text-slate-500">تخفیف</span>
                                                <div class="flex bg-slate-100 rounded-md p-0.5">
                                                    <button type="button" class="discount-type-btn px-2 py-0.5 text-xs rounded active-discount" data-type="amount">مبلغ</button>
                                                    <button type="button" class="discount-type-btn px-2 py-0.5 text-xs rounded" data-type="percent">%</button>
                                                </div>
                                            </div>
                                            <input type="number" id="purchase-discount-input" class="form-input w-full text-center font-bold text-slate-700 mb-1" placeholder="0">
                                            <div class="text-right text-xs text-red-500 hidden" id="purchase-discount-display">0 ریال</div>
                                        </div>
                                        <div class="border-t-2 border-slate-800 pt-4 mt-2">
                                            <div class="flex justify-between items-center text-lg">
                                                <span class="font-bold text-slate-800">مبلغ قابل پرداخت:</span>
                                            </div>
                                            <div class="text-center mt-2">
                                                <span id="purchase-final-total" class="text-2xl font-black text-slate-900">0</span>
                                                <span class="text-xs text-slate-500 mr-1">ریال</span>
                                            </div>
                                        </div>
                                        <div class="pt-4 space-y-3">
                                            <div class="flex items-center gap-2">
                                                <input type="checkbox" id="purchase-redirect-check" class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500" checked>
                                                <label for="purchase-redirect-check" class="text-sm text-slate-600">نمایش فاکتور پس از ثبت</label>
                                            </div>
                                            <button id="save-purchase-invoice-btn" type="submit" class="w-full btn-primary py-3 shadow-lg shadow-blue-500/20 text-base">
                                                <span id="save-purchase-invoice-btn-text">ثبت نهایی فاکتور</span>
                                                <div id="save-purchase-invoice-spinner" class="spinner"></div>
                                            </button>
                                            <button id="cancel-purchase-invoice-btn" type="button" class="w-full btn-secondary">انصراف</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- View: انتخاب فروشنده (Full Page) -->
                    <div id="purchase-vendor-select-view" class="hidden bg-white flex flex-col h-full absolute inset-0 z-20">
                        <div class="border-b px-4 py-3 flex items-center gap-3 bg-white shadow-sm sticky top-0 z-10">
                            <button id="close-vendor-select-btn" class="flex items-center gap-2 text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition-colors">
                                <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                <span class="text-sm font-bold">بازگشت</span>
                            </button>
                            <div class="relative flex-1">
                                <i data-lucide="search" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                                <input type="text" id="vendor-search-input" class="w-full bg-slate-50 border-none rounded-lg text-sm py-2.5 pr-10 pl-4 focus:ring-2 focus:ring-blue-500" placeholder="جستجوی فروشنده...">
                            </div>
                        </div>
                        <div class="p-4 overflow-y-auto bg-slate-50 flex-1">
                            <div id="vendor-list-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3"></div>
                        </div>
                    </div>

                    <!-- View: انتخاب کالا/خدمات (Full Page) -->
                    <div id="purchase-product-select-view" class="hidden bg-white flex flex-col h-full absolute inset-0 z-20">
                        <div class="border-b px-4 py-3 flex items-center gap-3 bg-white shadow-sm sticky top-0 z-10">
                            <button id="close-product-select-btn" class="flex items-center gap-2 text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition-colors">
                                <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                <span class="text-sm font-bold">بازگشت</span>
                            </button>
                            <div class="relative flex-1">
                                <i data-lucide="search" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                                <input type="text" id="product-select-search-input" class="w-full bg-slate-50 border-none rounded-lg text-sm py-2.5 pr-10 pl-4 focus:ring-2 focus:ring-blue-500" placeholder="جستجوی کالا...">
                            </div>
                        </div>
                        <div id="product-select-scroll-area" class="p-4 overflow-y-auto bg-slate-50 flex-1">
                            <h3 id="product-select-title" class="text-sm font-bold text-slate-500 mb-3 px-1">لیست کالاها</h3>
                            <div id="product-select-container" class="space-y-2"></div>
                            <div id="product-select-loading" class="text-center p-4 text-slate-400 hidden text-sm">در حال بارگذاری...</div>
                        </div>
                    </div>
                </div>
                <!-- Page: Products -->
                <div id="page-products" class="page hidden">
                    
                    <!-- 1. لیست کالاها -->
                    <div id="products-list-view">
                        <div class="sticky top-0 z-20 bg-slate-100 pb-2">
                            <div class="bg-slate-200 text-slate-800 px-4 py-2 flex items-center text-xs font-medium shadow-sm">
                                <span>تعداد کالاها: <span id="product-stats-count" class="font-bold">...</span> نوع</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-4 gap-2 flex-wrap mt-2">
                            <h2 class="text-xl font-bold text-slate-800 md:hidden">کالاها و خدمات</h2>
                            <div class="flex gap-2 mr-auto">
                                 <button id="import-product-excel-btn" class="btn-secondary flex items-center gap-2 text-xs">
                                    <i data-lucide="file-up" class="h-4 w-4"></i>
                                    <span class="hidden sm:inline">اکسل</span>
                                </button>
                                <button id="add-product-btn" class="btn-primary text-xs flex items-center gap-1">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    <span>جدید</span>
                                </button>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold w-16">تصویر</th>
                                            <th class="p-4 font-semibold">نام کالا</th>
                                            <th class="p-4 font-semibold">موجودی</th>
                                            <th class="p-4 font-semibold">قیمت خرید</th>
                                            <th class="p-4 font-semibold">قیمت فروش ۱</th>
                                            <th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="products-table-body"></tbody>
                                </table>
                            </div>
                            <div id="products-card-view" class="flex flex-col gap-2 p-2 md:hidden bg-slate-100"></div>
                        </div>
                    </div>

                    <!-- 2. جزئیات کالا -->
                    <div id="product-details-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden min-h-[500px]">
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="back-to-products-list-btn" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 class="text-lg font-bold text-slate-800">اطلاعات کالا</h2>
                            </div>
                            <button id="edit-product-details-btn" class="btn-primary text-xs flex items-center gap-2">
                                <i data-lucide="edit" class="w-4 h-4"></i>
                                <span>ویرایش</span>
                            </button>
                        </div>

                        <div class="p-6 overflow-y-auto h-full">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                                <!-- ستون تصویر -->
                                <div class="md:col-span-1">
                                    <div class="aspect-square bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-center overflow-hidden mb-4 relative group">
                                        <img id="detail-product-image" src="" alt="Product" class="w-full h-full object-cover">
                                        <div id="detail-product-placeholder" class="flex flex-col items-center text-slate-400">
                                            <i data-lucide="image" class="w-16 h-16 mb-2"></i>
                                            <span class="text-sm">بدون تصویر</span>
                                        </div>
                                    </div>
                                    <div class="bg-blue-50 text-blue-800 rounded-lg p-3 text-center">
                                        <span class="block text-xs text-blue-600 mb-1">موجودی فعلی</span>
                                        <span id="detail-product-stock" class="text-xl font-bold font-mono">...</span>
                                    </div>
                                </div>

                                <!-- ستون اطلاعات -->
                                <div class="md:col-span-2 space-y-6">
                                    <div>
                                        <h1 id="detail-product-name" class="text-2xl font-bold text-slate-900 mb-2 leading-snug">...</h1>
                                        <div class="flex flex-wrap gap-2">
                                            <span id="detail-product-code" class="px-2 py-1 bg-slate-100 text-slate-600 rounded text-xs font-mono">کد: ---</span>
                                            <span id="detail-product-barcode" class="px-2 py-1 bg-slate-100 text-slate-600 rounded text-xs font-mono">بارکد: ---</span>
                                            <span id="detail-product-category" class="px-2 py-1 bg-purple-50 text-purple-700 rounded text-xs">دسته‌بندی: ---</span>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="p-4 border border-slate-200 rounded-xl">
                                            <span class="text-xs text-slate-500 block mb-1">قیمت خرید</span>
                                            <span id="detail-product-purchase-price" class="text-lg font-bold text-red-600 font-mono">...</span>
                                        </div>
                                        <div class="p-4 border border-slate-200 rounded-xl bg-green-50/50 border-green-100">
                                            <span class="text-xs text-green-600 block mb-1">قیمت فروش (پایه)</span>
                                            <span id="detail-product-sell-price" class="text-lg font-bold text-green-700 font-mono">...</span>
                                        </div>
                                    </div>

                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                                            <i data-lucide="tag" class="w-4 h-4 text-slate-500"></i> لیست قیمت‌های فروش
                                        </h3>
                                        <div id="detail-price-list" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2"></div>
                                    </div>

                                    <div class="space-y-4">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1">اطلاعات بیشتر</h3>
                                            <p id="detail-product-more-info" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1">شرح در فاکتور</h3>
                                            <p id="detail-product-desc" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. فرم افزودن/ویرایش کالا (تبدیل شده از مودال به صفحه) -->
                    <div id="product-form-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
                        <!-- هدر فرم -->
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="cancel-product-form-btn" type="button" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 id="product-form-title" class="text-lg font-bold text-slate-800">افزودن/ویرایش کالا</h2>
                            </div>
                        </div>

                        <!-- بدنه فرم -->
                        <form id="product-form" class="flex-1 flex flex-col overflow-hidden">
                            <div class="p-6 overflow-y-auto flex-1">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 max-w-4xl mx-auto">
                                    <input type="hidden" id="product-id">
                                    
                                    <!-- 1. تصویر کالا -->
                                    <div class="md:col-span-2">
                                        <label class="form-label">تصویر محصول</label>
                                        <div class="flex items-center gap-4">
                                            <div class="relative">
                                                <img id="product-image-preview" src="" alt="پیش‌نمایش تصویر" 
                                                     class="w-32 h-32 object-cover rounded-lg border border-slate-300 hidden"
                                                     onerror="this.classList.add('hidden'); document.getElementById('product-image-placeholder').classList.remove('hidden');">
                                                
                                                <div id="product-image-placeholder" class="w-32 h-32 bg-slate-100 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center">
                                                <i data-lucide="image" class="h-8 w-8 text-slate-400"></i>
                                                </div>
                                                <input type="file" id="product-image-input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                                <input type="hidden" id="product-image-path">
                                            </div>
                                            <div class="flex-1 space-y-2">
                                                <button type="button" id="browse-image-library-btn" class="flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800">
                                                    <i data-lucide="folder-search" class="h-4 w-4"></i>
                                                    انتخاب از کتابخانه
                                                </button>
                                                
                                                <button type="button" id="product-image-remove" class="flex items-center gap-2 text-sm text-red-500 hover:text-red-700 hidden">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                    حذف تصویر
                                                </button>
                                                <p class="text-xs text-slate-500 mt-2">فرمت‌های مجاز: JPEG, PNG, GIF, WebP</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. نام کالا -->
                                    <div class="md:col-span-2"><label for="product-name" class="form-label">نام کالا <span class="text-red-500">*</span></label><input type="text" id="product-name" required class="form-input"></div>
                                    
                                    <!-- 3. کد کالا -->
                                    <div>
                                        <label for="product-code" class="form-label">کد کالا</label>
                                        <input type="number" id="product-code" class="form-input" placeholder="فقط عدد">
                                    </div>

                                    <!-- 4. گروه کالایی -->
                                    <div>
                                        <label for="product-category" class="form-label">گروه کالایی</label>
                                        <div class="flex gap-2">
                                            <select id="product-category" class="form-input flex-1">
                                                <option value="">انتخاب کنید...</option>
                                            </select>
                                            <button type="button" id="add-category-btn" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-slate-50 flex items-center justify-center">
                                                <i data-lucide="plus" class="h-5 w-5"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- 5. واحد شمارش -->
                                    <div>
                                        <label for="product-unit" class="form-label">واحد شمارش</label>
                                        <select id="product-unit" class="form-input">
                                            <option value="">انتخاب کنید...</option>
                                        </select>
                                    </div>

                                    <!-- 6. موجودی اولیه -->
                                    <div><label for="product-stock" class="form-label">موجودی اولیه</label><input type="number" id="product-stock" value="0" class="form-input"></div>

                                    <!-- 7. قیمت خرید -->
                                    <div>
                                        <label for="product-purchase-price" class="form-label">قیمت خرید (ریال)</label>
                                        <input type="number" id="product-purchase-price" class="form-input" value="0" min="0">
                                    </div>
                                    
                                    <div></div>

                                    <!-- 8. قیمت فروش (1 تا 10) -->
                                    <div class="md:col-span-2 mt-4 border-t pt-4">
                                        <p class="font-semibold mb-2">تیپ قیمت فروش (ریال)</p>
                                        <div id="product-prices-container" class="grid grid-cols-2 md:grid-cols-5 gap-4">
                                            <div><label for="price-1" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۱</label><input type="number" id="price-1" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-2" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۲</label><input type="number" id="price-2" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-3" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۳</label><input type="number" id="price-3" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-4" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۴</label><input type="number" id="price-4" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-5" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۵</label><input type="number" id="price-5" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-6" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۶</label><input type="number" id="price-6" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-7" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۷</label><input type="number" id="price-7" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-8" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۸</label><input type="number" id="price-8" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-9" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۹</label><input type="number" id="price-9" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                            <div><label for="price-10" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۱۰</label><input type="number" id="price-10" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0"></div>
                                        </div>
                                    </div>

                                    <!-- 9. (اطلاعات تکمیلی) -->
                                    <div class="md:col-span-2 mt-4 border-t pt-4">
                                        <p class="font-semibold mb-2">اطلاعات تکمیلی</p>
                                    </div>

                                    <!-- 10. اطلاعات بیشتر -->
                                    <div class="md:col-span-2">
                                        <label for="product-more-info" class="form-label">اطلاعات بیشتر</label>
                                        <textarea id="product-more-info" rows="3" class="form-input" placeholder="توضیحات اضافی درباره کالا"></textarea>
                                    </div>
                            
                                    <!-- 11. شرح در فاکتور -->
                                    <div class="md:col-span-2">
                                        <label for="product-invoice-description" class="form-label">شرح در فاکتور</label>
                                        <textarea id="product-invoice-description" rows="2" class="form-input" placeholder="توضیحی که در فاکتور نمایش داده می‌شود"></textarea>
                                    </div>

                                    <!-- 12. بارکد -->
                                    <div>
                                        <label for="product-barcode" class="form-label">بارکد</label>
                                        <div class="flex gap-2">
                                            <input type="text" id="product-barcode" class="form-input flex-1" placeholder="بارکد">
                                            <button type="button" id="product-barcode-scan" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-slate-50">
                                                <i data-lucide="camera" class="h-5 w-5"></i>
                                            </button>
                                        </div>
                                    </div>

                                </div> <!-- پایان div.grid -->
                            </div> <!-- پایان div.p-6.overflow-y-auto -->
                               
                            <div class="p-4 bg-slate-50 border-t flex justify-end gap-3">
                                <button id="cancel-product-btn" type="button" class="btn-secondary">انصراف</button>
                                <button id="save-product-btn" type="submit" class="btn-primary">
                                    <span id="save-product-btn-text">ثبت و ذخیره</span>
                                    <div id="save-product-spinner" class="spinner"></div>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
                
                <!-- Page: Accounts -->
                <div id="page-accounts" class="page hidden">
                    
                    <!-- 1. بخش لیست طرف حساب‌ها -->
                    <div id="accounts-list-view">
                        <!-- هدر چسبان آمار و فیلتر -->
                        <div class="sticky top-0 z-20 bg-slate-100 pb-2">
                            <!-- مستطیل اول: آمار -->
                            <div class="bg-slate-200 text-slate-800 px-4 py-2 flex justify-between items-center text-xs font-medium shadow-sm">
                                <span>تعداد شخص: <span id="account-stats-count" class="font-bold">...</span> نفر</span>
                                <span>مانده حساب اشخاص: <span id="account-stats-balance" class="font-bold dir-ltr">...</span> ریال</span>
                            </div>
                            
                            <!-- مستطیل دوم: فیلتر -->
                            <div class="bg-slate-200 border-t border-slate-300 px-4 py-2 shadow-sm">
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="font-medium text-slate-600">نمایش:</span>
                                    <div class="flex bg-white rounded-md border border-slate-300 overflow-hidden" id="account-filter-group">
                                        <button class="account-filter-btn px-3 py-1 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100 transition-colors" data-value="all">همه</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-value="customer">مشتری</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-value="supplier">فروشنده</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="account-filter-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-value="other">سایر</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-4 gap-4 flex-wrap mt-2">
                            <div class="flex gap-2 mr-auto w-full md:w-auto justify-end">
                                 <button id="import-account-excel-btn" class="btn-secondary flex items-center gap-2 text-xs">
                                    <i data-lucide="file-up" class="h-4 w-4"></i>
                                    <span class="hidden sm:inline">اکسل</span>
                                </button>
                                <button id="add-account-btn" class="btn-primary text-xs flex items-center gap-1">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    <span>جدید</span>
                                </button>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold">نام</th><th class="p-4 font-semibold">وضعیت مالی</th><th class="p-4 font-semibold">تلفن</th><th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="accounts-table-body"></tbody>
                                </table>
                            </div>
                            <div id="accounts-card-view" class="flex flex-col gap-2 p-2 md:hidden bg-slate-100"></div>
                        </div>
                    </div>

                    <!-- 2. بخش جزئیات طرف حساب -->
                    <div id="account-details-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden min-h-[500px]">
                        <!-- هدر جزئیات -->
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="back-to-accounts-list-btn" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 class="text-lg font-bold text-slate-800">اطلاعات طرف حساب</h2>
                            </div>
                            <div class="flex gap-2">
                                <button id="detail-account-delete-btn" class="btn-danger text-xs flex items-center gap-2">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    <span class="hidden sm:inline">حذف</span>
                                </button>
                                <button id="detail-account-edit-btn" class="btn-primary text-xs flex items-center gap-2">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                    <span>ویرایش</span>
                                </button>
                            </div>
                        </div>

                        <div class="p-6 overflow-y-auto h-full">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                                <!-- ستون تصویر و وضعیت مالی -->
                                <div class="md:col-span-1 space-y-4">
                                    <div class="aspect-square bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-center overflow-hidden relative group mx-auto w-48 md:w-full">
                                        <img id="detail-account-image" src="" alt="Account" class="w-full h-full object-cover hidden">
                                        <div id="detail-account-placeholder" class="flex flex-col items-center text-slate-400">
                                            <i data-lucide="user" class="w-16 h-16 mb-2"></i>
                                            <span class="text-sm">بدون تصویر</span>
                                        </div>
                                    </div>
                                    
                                    <div id="detail-account-balance-box" class="rounded-lg p-4 text-center border">
                                        <span class="block text-xs mb-1 text-slate-500">وضعیت حساب</span>
                                        <span id="detail-account-balance" class="text-xl font-bold font-mono dir-ltr block">...</span>
                                        <span id="detail-account-balance-label" class="text-xs mt-1 block font-medium">...</span>
                                    </div>
                                </div>

                                <!-- ستون اطلاعات -->
                                <div class="md:col-span-2 space-y-6">
                                    <div>
                                        <h1 id="detail-account-name" class="text-2xl font-bold text-slate-900 mb-2 leading-snug">...</h1>
                                        <span id="detail-account-type" class="px-3 py-1 bg-slate-100 text-slate-600 rounded-full text-xs font-medium">...</span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">شماره موبایل</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="phone" class="w-4 h-4"></i>
                                                <span id="detail-account-phone" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">کد ملی</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                                <span id="detail-account-national-id" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">کد اقتصادی</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="briefcase" class="w-4 h-4"></i>
                                                <span id="detail-account-economic-code" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">کد پستی</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="map-pin" class="w-4 h-4"></i>
                                                <span id="detail-account-postal-code" class="font-mono">-</span>
                                            </div>
                                        </div>
                                        <div class="p-3 border border-slate-100 rounded-lg">
                                            <span class="text-xs text-slate-400 block mb-1">تاریخ تولد</span>
                                            <div class="flex items-center gap-2 text-slate-700 font-medium">
                                                <i data-lucide="calendar" class="w-4 h-4"></i>
                                                <span id="detail-account-birth-date" class="font-mono">-</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- آدرس و توضیحات -->
                                    <div class="space-y-4">
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-1"><i data-lucide="map" class="w-4 h-4"></i> آدرس</h3>
                                            <p id="detail-account-address" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-1"><i data-lucide="file-text" class="w-4 h-4"></i> توضیحات تکمیلی</h3>
                                            <p id="detail-account-more-info" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg min-h-[3rem]">-</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. بخش فرم افزودن/ویرایش طرف حساب -->
                    <div id="account-form-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
                        <!-- هدر فرم -->
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="cancel-account-form-btn" type="button" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 id="account-form-title" class="text-lg font-bold text-slate-800">افزودن/ویرایش طرف حساب</h2>
                            </div>
                        </div>

                        <!-- بدنه فرم -->
                        <form id="account-form" class="flex-1 flex flex-col overflow-hidden">
                            <input type="hidden" id="account-id">
                            <div class="p-6 overflow-y-auto flex-1">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 max-w-4xl mx-auto">
                                    
                                    <!-- 1. تصویر -->
                                    <div class="md:col-span-2">
                                        <label class="form-label">تصویر طرف حساب</label>
                                        <div class="flex items-center gap-4">
                                            <div class="relative">
                                                <img id="account-image-preview" src="" alt="پیش‌نمایش" class="w-32 h-32 object-cover rounded-lg border border-slate-300 hidden">
                                                <div id="account-image-placeholder" class="w-32 h-32 bg-slate-100 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center">
                                                    <i data-lucide="user" class="h-8 w-8 text-slate-400"></i>
                                                </div>
                                                <input type="file" id="account-image-input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                                <input type="hidden" id="account-image-path">
                                            </div>
                                            <div class="flex-1 space-y-2">
                                                <button type="button" id="browse-account-image-library-btn" class="text-sm text-blue-600 hover:text-blue-800 flex items-center gap-2"><i data-lucide="folder-search" class="h-4 w-4"></i> انتخاب از کتابخانه</button>
                                                <button type="button" id="account-image-remove" class="text-sm text-red-500 hover:text-red-700 flex items-center gap-2 hidden"><i data-lucide="trash-2" class="h-4 w-4"></i> حذف تصویر</button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. نام -->
                                    <div class="md:col-span-2">
                                        <label for="account-name" class="form-label">نام طرف حساب <span class="text-red-500">*</span></label>
                                        <input type="text" id="account-name" required class="form-input">
                                    </div>

                                    <!-- 3. نوع و موبایل -->
                                    <div>
                                        <label for="account-type" class="form-label">نوع</label>
                                        <select id="account-type" class="form-input">
                                            <option value="customer">مشتری</option>
                                            <option value="supplier">فروشنده</option>
                                            <option value="other">سایر</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="account-phone" class="form-label">شماره موبایل</label>
                                        <input type="text" id="account-phone" class="form-input">
                                    </div>

                                    <!-- 4. حساب اولیه -->
                                    <div>
                                        <label for="account-balance" class="form-label">حساب قبلی (ریال)</label>
                                        <input type="number" id="account-balance" value="0" class="form-input">
                                    </div>
                                    
                                    <!-- 5. آدرس -->
                                    <div class="md:col-span-2">
                                        <label for="account-address" class="form-label">آدرس</label>
                                        <textarea id="account-address" rows="2" class="form-input"></textarea>
                                    </div>
                                    
                                    <div class="md:col-span-2 mt-4 border-t pt-4"><p class="font-semibold mb-2 text-sm text-slate-500">اطلاعات تکمیلی</p></div>

                                    <div><label for="account-postal-code" class="form-label">کد پستی</label><input type="text" id="account-postal-code" class="form-input"></div>
                                    <div><label for="account-birth-date" class="form-label">تاریخ تولد</label><input type="text" id="account-birth-date" class="form-input date-picker"></div>
                                    <div><label for="account-national-id" class="form-label">شناسه ملی</label><input type="text" id="account-national-id" class="form-input"></div>
                                    <div><label for="account-economic-code" class="form-label">کد اقتصادی</label><input type="text" id="account-economic-code" class="form-input"></div>
                                    
                                    <div class="md:col-span-2">
                                        <label for="account-more-info" class="form-label">سایر توضیحات</label>
                                        <textarea id="account-more-info" rows="2" class="form-input"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- فوتر فرم -->
                            <div class="p-4 bg-slate-50 border-t flex justify-between items-center">
                                <div class="flex items-center">
                                    <input id="go-to-sales" type="checkbox" class="h-4 w-4 text-slate-600 border-slate-300 rounded focus:ring-slate-500">
                                    <label for="go-to-sales" class="mr-2 text-sm text-slate-700">بعد از ذخیره، برو به ثبت فروش</label>
                                </div>
                                <div class="flex gap-3">
                                    <button id="cancel-account-btn" type="button" class="btn-secondary">انصراف</button>
                                    <button id="save-account-btn" type="submit" class="btn-primary px-6">
                                        <span id="save-account-btn-text">ثبت و ذخیره</span>
                                        <div id="save-account-spinner" class="spinner"></div>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                </div>
                
                <!-- Page: Sales -->
                <div id="page-sales" class="page hidden">
                     <div id="sales-list-view">
                         <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-bold text-slate-800 md:hidden">فروش</h2>
                            <button id="create-invoice-btn" class="btn-primary mr-auto"><i data-lucide="plus" class="h-5 w-5"></i><span>فاکتور جدید</span></button>
                        </div>
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold">شماره</th><th class="p-4 font-semibold">تاریخ</th><th class="p-4 font-semibold">مشتری</th><th class="p-4 font-semibold">مبلغ کل (ریال)</th><th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoices-table-body"></tbody>
                                </table>
                            </div>
                            <div id="invoices-card-view" class="space-y-4 p-4 md:hidden"></div>
                        </div>
                     </div>
                     <div id="sales-create-view" class="hidden bg-white p-6 rounded-xl shadow">
                        <div class="flex justify-between items-center mb-6 border-b pb-4">
                            <h2 class="text-2xl font-bold">ایجاد فاکتور فروش</h2>
                            <button id="back-to-invoices-btn" class="text-slate-600 hover:text-slate-900 flex items-center gap-2"><i data-lucide="arrow-right"></i><span>بازگشت</span></button>
                        </div>
                        <form id="invoice-form">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                                <div>
                                    <label for="invoice-account-id" class="block text-sm font-medium text-slate-700 mb-1">مشتری<span class="text-red-500">*</span></label>
                                    <select id="invoice-account-id" required class="w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500"></select>
                                </div>
                                 <div><label class="form-label">تاریخ فاکتور</label><input type="text" id="invoice-date" class="form-input date-picker" required></div>
                            </div>

                            <h3 class="text-lg font-semibold mb-2 border-t pt-4">اقلام فاکتور</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b">
                                            <th class="p-2 text-right font-semibold w-2/5">کالا</th>
                                            <th class="p-2 text-right font-semibold">تعداد</th>
                                            <th class="p-2 text-right font-semibold">قیمت واحد</th>
                                            <th class="p-2 text-right font-semibold">قیمت کل</th>
                                            <th class="p-2"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoice-items-body"></tbody>
                                </table>
                            </div>
                            <button id="add-invoice-item-btn" type="button" class="mt-4 text-slate-600 hover:text-slate-900 flex items-center gap-2 text-sm"><i data-lucide="plus-circle" class="h-4 w-4"></i> افزودن ردیف</button>
                            
                            <div class="flex justify-end mt-6 border-t pt-4">
                                <div class="w-full max-w-sm text-right space-y-2">
                                    <div class="flex justify-between">
                                        <span class="font-semibold">جمع کل:</span>
                                        <span id="invoice-total-amount" class="font-bold">0 ریال</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-8 flex justify-end gap-3">
                                <button id="cancel-invoice-btn" type="button" class="btn-secondary">انصراف</button>
                                <button id="save-invoice-btn" type="submit" class="btn-primary">
                                    <span id="save-invoice-btn-text">ثبت نهایی</span>
                                    <div id="save-invoice-spinner" class="spinner"></div>
                                </button>
                            </div>
                        </form>
                     </div>
                </div>
				<!-- Page: Purchases -->
                <div id="page-purchases" class="page hidden">
                    <div id="purchases-list-view">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-xl font-bold text-slate-800 md:hidden">خرید</h2>
                            <button id="create-purchase-invoice-btn" class="btn-primary mr-auto">
                                <i data-lucide="plus" class="h-5 w-5"></i>
                                <span>فاکتور خرید جدید</span>
                            </button>
                        </div>
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr>
                                            <th class="p-4 font-semibold">شماره</th>
                                            <th class="p-4 font-semibold">تاریخ</th>
                                            <th class="p-4 font-semibold">فروشنده</th>
                                            <th class="p-4 font-semibold">مبلغ کل (ریال)</th>
                                            <th class="p-4 font-semibold">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody id="purchase-invoices-table-body"></tbody>
                                </table>
                            </div>
                            <div id="purchase-invoices-card-view" class="space-y-4 p-4 md:hidden"></div>
                        </div>
                    </div>
                    <!-- (ادامه کد بخش ایجاد خرید مشابه فروش که به دلیل محدودیت فضا تکرار نمی‌کنم، ولی در فایل اصلی وجود دارد) -->
                    <div id="purchases-create-view" class="hidden bg-white p-6 rounded-xl shadow">
                        <!-- محتوای فرم خرید مشابه فروش -->
                         <div class="flex justify-between items-center mb-6 border-b pb-4">
                            <h2 class="text-2xl font-bold">ایجاد فاکتور خرید</h2>
                            <button id="back-to-purchase-invoices-btn" class="text-slate-600 hover:text-slate-900 flex items-center gap-2"><i data-lucide="arrow-right"></i><span>بازگشت</span></button>
                        </div>
                        <form id="purchase-invoice-form">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                                <div>
                                    <label for="purchase-invoice-account-id" class="block text-sm font-medium text-slate-700 mb-1">فروشنده<span class="text-red-500">*</span></label>
                                    <select id="purchase-invoice-account-id" required class="w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500"></select>
                                </div>
                                <div>
									<label class="form-label">فروشنده</label>
									<select id="purchase-invoice-account-id" class="form-input" required>
									<option value="">انتخاب کنید...</option>
									</select>
								</div>

                            </div>
                            <h3 class="text-lg font-semibold mb-2 border-t pt-4">اقلام فاکتور</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b">
                                            <th class="p-2 text-right font-semibold w-2/5">کالا</th>
                                            <th class="p-2 text-right font-semibold">تعداد</th>
                                            <th class="p-2 text-right font-semibold">قیمت واحد</th>
                                            <th class="p-2 text-right font-semibold">قیمت کل</th>
                                            <th class="p-2"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="purchase-invoice-items-body"></tbody>
                                </table>
                            </div>
                            <button id="add-purchase-invoice-item-btn" type="button" class="mt-4 text-slate-600 hover:text-slate-900 flex items-center gap-2 text-sm">
                                <i data-lucide="plus-circle" class="h-4 w-4"></i> افزودن ردیف
                            </button>
                            <div class="flex justify-end mt-6 border-t pt-4">
                                <div class="w-full max-w-sm text-right space-y-2">
                                    <div class="flex justify-between">
                                        <span class="font-semibold">جمع کل:</span>
                                        <span id="purchase-invoice-total-amount" class="font-bold">0 ریال</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-8 flex justify-end gap-3">
                                <button id="cancel-purchase-invoice-btn" type="button" class="btn-secondary">انصراف</button>
                                <button id="save-purchase-invoice-btn" type="submit" class="btn-primary">
                                    <span id="save-purchase-invoice-btn-text">ثبت نهایی</span>
                                    <div id="save-purchase-invoice-spinner" class="spinner"></div>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
				<!-- Page: Treasury -->
				<div id="page-treasury" class="page hidden">
                    <div id="treasury-main-view">
                        <!-- Stats & Filters -->
                        <div class="sticky top-0 z-20 bg-slate-100 pb-2">
                            <div class="bg-slate-200 text-slate-800 px-4 py-2 flex justify-between items-center text-xs font-medium shadow-sm">
                                <span>تعداد: <span id="treasury-stats-count" class="font-bold">...</span> مورد</span>
                                <span>مجموع مبلغ: <span id="treasury-stats-sum" class="font-bold dir-ltr">...</span> ریال</span>
                            </div>
                            <div class="bg-slate-200 border-t border-slate-300 px-4 py-2 shadow-sm">
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="font-medium text-slate-600">بخش:</span>
                                    <div class="flex bg-white rounded-md border border-slate-300 overflow-hidden">
                                        <button class="treasury-tab-btn px-3 py-1 bg-blue-50 text-blue-700 font-bold hover:bg-blue-100 transition-colors" data-tab="expenses">هزینه‌ها</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="treasury-tab-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-tab="checks">چک‌ها</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="treasury-tab-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-tab="funds">صندوق</button>
                                        <div class="w-px bg-slate-300"></div>
                                        <button class="treasury-tab-btn px-3 py-1 text-slate-600 hover:bg-slate-50 transition-colors" data-tab="banks">حساب بانکی</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-4 gap-4 flex-wrap mt-2">
                            <div class="flex gap-2 mr-auto w-full md:w-auto justify-end">
                                <button id="add-treasury-btn" class="btn-primary text-xs flex items-center gap-1">
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                    <span id="add-treasury-label">ثبت هزینه جدید</span>
                                </button>
                            </div>
                        </div>

                        <!-- List Table -->
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-right hidden md:table">
                                    <thead class="bg-slate-50 border-b">
                                        <tr id="treasury-table-header"></tr>
                                    </thead>
                                    <tbody id="treasury-table-body"></tbody>
                                </table>
                            </div>
                            <div id="treasury-card-view" class="flex flex-col gap-2 p-2 md:hidden bg-slate-100"></div>
                        </div>
                    </div>

                    <!-- Treasury Details View -->
                    <div id="treasury-details-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden min-h-[500px]">
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="back-to-treasury-list" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 class="text-lg font-bold text-slate-800">جزئیات</h2>
                            </div>
                            <div class="flex gap-2">
                                <button id="delete-treasury-item-btn" class="btn-danger text-xs flex items-center gap-2"><i data-lucide="trash-2" class="w-4 h-4"></i> <span>حذف</span></button>
                                <button id="edit-treasury-item-btn" class="btn-primary text-xs flex items-center gap-2"><i data-lucide="edit" class="w-4 h-4"></i> <span>ویرایش</span></button>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="flex flex-col items-center mb-6">
                                <img id="treasury-detail-img" src="" class="w-24 h-24 rounded-xl object-cover border mb-3">
                                <h1 id="treasury-detail-title" class="text-xl font-bold text-slate-800"></h1>
                                <span id="treasury-detail-subtitle" class="text-slate-500 text-sm mt-1"></span>
                            </div>
                            <div id="treasury-detail-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-100"></div>
                            <div class="mt-4">
                                <h3 class="font-bold text-sm mb-2">توضیحات:</h3>
                                <p id="treasury-detail-desc" class="text-sm text-slate-600 leading-relaxed bg-slate-50 p-3 rounded-lg"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Treasury Form View -->
                    <div id="treasury-form-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full">
                        <div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
                            <div class="flex items-center gap-3">
                                <button id="cancel-treasury-form-head" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
                                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                                </button>
                                <h2 id="treasury-form-title" class="text-lg font-bold text-slate-800">افزودن</h2>
                            </div>
                        </div>
                        <form id="treasury-form" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 overflow-y-auto">
                            <input type="hidden" id="treasury-id">
                            <!-- Image Section -->
                            <div class="md:col-span-2 flex items-center gap-4 border-b pb-6">
                                <div class="relative group">
                                    <img id="treasury-image-preview" src="" class="w-24 h-24 object-cover rounded-xl border border-slate-200 shadow-sm hidden">
                                    <div id="treasury-image-placeholder" class="w-24 h-24 bg-slate-50 rounded-xl border-2 border-dashed border-slate-300 flex items-center justify-center group-hover:border-blue-400 transition-colors">
                                        <i data-lucide="image-plus" class="h-8 w-8 text-slate-400"></i>
                                    </div>
                                    <input type="file" id="treasury-image-input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <input type="hidden" id="treasury-image-path">
                                </div>
                                <div class="flex-1 space-y-2">
                                    <p class="text-sm font-bold text-slate-700">تصویر ضمیمه</p>
                                    <div class="flex gap-2">
                                        <button type="button" id="browse-treasury-image-library-btn" class="text-xs bg-blue-50 text-blue-600 px-3 py-1.5 rounded-lg hover:bg-blue-100 transition-colors flex items-center gap-1"><i data-lucide="folder-search" class="w-3 h-3"></i> انتخاب</button>
                                        <button type="button" id="treasury-image-remove" class="text-xs bg-red-50 text-red-600 px-3 py-1.5 rounded-lg hover:bg-red-100 transition-colors flex items-center gap-1 hidden"><i data-lucide="trash-2" class="w-3 h-3"></i> حذف</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Expenses Fields -->
                            <div class="field-group-expenses w-full md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2"><label class="form-label">عنوان هزینه</label><input type="text" id="tr-exp-title" class="form-input"></div>
                                <div class="md:col-span-2">
                                    <label class="form-label">گروه هزینه</label>
                                    <div class="relative cursor-pointer" id="tr-open-category-select">
                                        <input type="text" id="tr-exp-category-name" class="form-input cursor-pointer" placeholder="انتخاب کنید..." readonly>
                                        <input type="hidden" id="tr-exp-category-id">
                                        <i data-lucide="chevron-left" class="absolute left-3 top-3 w-4 h-4 text-slate-400"></i>
                                    </div>
                                </div>
                                <div><label class="form-label">مبلغ هزینه</label><input type="number" id="tr-amount" class="form-input dir-ltr font-bold"></div>
                                
                                <!-- [مهم] فیلدهای تاریخ تبدیل به text و کلاس date-picker -->
                                <div class="md:col-span-2"><label class="form-label">تاریخ ثبت</label><input type="text" id="tr-exp-datetime" class="form-input dir-ltr date-time-picker"></div>
                                <div><label class="form-label">از تاریخ</label><input type="text" id="tr-exp-date-from" class="form-input date-picker"></div>
                                <div><label class="form-label">تا تاریخ</label><input type="text" id="tr-exp-date-to" class="form-input date-picker"></div>
                                
                                <div class="md:col-span-2 bg-slate-50 p-4 rounded-xl border border-slate-200">
                                    <label class="form-label mb-2 block">برداشت وجه از:</label>
                                    <div class="relative cursor-pointer" id="tr-open-source-select">
                                        <div class="form-input bg-white min-h-[42px] flex items-center justify-between">
                                            <span id="tr-source-display-text" class="text-slate-500">انتخاب حساب یا صندوق...</span>
                                            <input type="hidden" id="tr-source-id">
                                            <input type="hidden" id="tr-source-type" value="none">
                                            <i data-lucide="chevron-left" class="w-4 h-4 text-slate-400"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Checks Fields -->
                            <div class="field-group-checks w-full md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 hidden">
                                <div><label class="form-label">نوع چک</label><select id="tr-chk-type" class="form-input"><option value="pay">پرداختی</option><option value="receive">دریافتی</option></select></div>
                                <div><label class="form-label">مبلغ چک</label><input type="number" id="tr-chk-amount" class="form-input"></div>
                                <div><label class="form-label">پرداخت کننده</label><input type="text" id="tr-chk-payer" class="form-input"></div>
                                <div><label class="form-label">دریافت کننده</label><input type="text" id="tr-chk-payee" class="form-input"></div>
                                <!-- [مهم] فیلد تاریخ چک -->
                                <div><label class="form-label">تاریخ سررسید</label><input type="text" id="tr-chk-due" class="form-input date-picker"></div>
                                <div><label class="form-label">وضعیت</label><select id="tr-chk-status" class="form-input"><option value="pending">پاس نشده</option><option value="passed">پاس شده</option><option value="bounced">برگشتی</option></select></div>
                            </div>

                            <!-- Funds/Banks Fields -->
                            <div class="field-group-funds field-group-banks w-full md:col-span-2 space-y-4 hidden">
                                <div><label class="form-label" id="label-fund-bank-name">نام</label><input type="text" id="tr-fund-name" class="form-input"></div>
                                <div class="field-group-banks hidden"><label class="form-label">شماره حساب</label><input type="text" id="tr-bank-acc" class="form-input"></div>
                                <div><label class="form-label">موجودی اولیه</label><input type="number" id="tr-fund-balance" class="form-input"></div>
                            </div>

                            <div class="md:col-span-2"><label class="form-label">توضیحات</label><textarea id="tr-desc" rows="3" class="form-input"></textarea></div>
                            <div class="md:col-span-2 flex justify-end gap-3 mt-4 border-t pt-4">
                                <button type="button" id="cancel-treasury-btn" class="btn-secondary">انصراف</button>
                                <button type="submit" class="btn-primary px-6">ذخیره</button>
                            </div>
                        </form>
                    </div>

                    <!-- Select Views (Source/Category) -->
                    <div id="treasury-source-select-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full absolute inset-0 z-50">
                        <div class="border-b px-4 py-4 flex items-center gap-3 bg-white sticky top-0"><button id="close-source-select-btn" class="p-2 hover:bg-slate-100 rounded-full"><i data-lucide="arrow-right" class="w-5 h-5"></i></button><input type="text" id="source-search-input" class="flex-1 bg-slate-50 border-none rounded-lg text-sm p-2 focus:ring-0" placeholder="جستجو..."></div>
                        <div class="p-4 overflow-y-auto space-y-2" id="source-list-container"></div>
                    </div>
                    <div id="treasury-category-select-view" class="hidden bg-white rounded-xl shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
					<div class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-10">
						<div class="flex items-center gap-3">
							<button id="close-category-select-btn" type="button" class="p-2 hover:bg-slate-100 rounded-full transition-colors text-slate-600">
								<i data-lucide="arrow-right" class="w-5 h-5"></i>
							</button>
							<h2 class="text-lg font-bold text-slate-800">انتخاب دسته‌بندی</h2>
						</div>
						<!-- [اصلاح] اضافه شدن onclick برای اطمینان از عملکرد دکمه -->
						<button id="add-category-btn" type="button" onclick="window.addNewCategory()" class="flex items-center gap-2 bg-blue-50 text-blue-600 px-3 py-1.5 rounded-lg hover:bg-blue-100 transition-colors text-sm font-bold">
							<i data-lucide="plus" class="w-4 h-4"></i>
							<span>افزودن گروه</span>
						</button>
					</div>
					<div class="p-4 overflow-y-auto flex-1">
						<div id="category-list-container" class="space-y-1">
							<!-- لیست دسته‌ها توسط JS در اینجا قرار می‌گیرد -->
						</div>
					</div>
				</div>
                </div>
                <!-- Page: Activity Log -->
                <div id="page-activity" class="page hidden">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold text-slate-800 md:hidden">آخرین تغییرات</h2>
                    </div>
                    <div class="bg-white rounded-xl shadow overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-right hidden md:table">
                                <thead class="bg-slate-50 border-b">
                                    <tr>
                                        <th class="p-4 font-semibold">زمان</th>
                                        <th class="p-4 font-semibold">کاربر</th>
                                        <th class="p-4 font-semibold">نوع عملیات</th>
                                        <th class="p-4 font-semibold">توضیحات</th>
                                    </tr>
                                </thead>
                                <tbody id="activity-log-table-body"></tbody>
                            </table>
                        </div>
                        <div id="activity-log-card-view" class="space-y-4 p-4 md:hidden"></div>
                    </div>
                </div>
				<!-- 1. صفحه واریزی جدید -->

<div id="page-new-deposit" class="page hidden space-y-6">
<div class="flex items-center justify-between">
<h2 class="text-2xl font-bold text-slate-800">ثبت واریزی جدید</h2>
</div>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
<form id="deposit-form" class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="space-y-2">
<label class="form-label">طرف حساب (اختیاری)</label>
<select name="account_id" class="form-input"></select>
</div>
<div class="space-y-2">
<label class="form-label">واریز به (صندوق یا بانک)</label>
<select name="source_id" class="form-input" required></select>
</div>
<div class="space-y-2">
<label class="form-label">مبلغ واریزی (ریال)</label>
<input type="number" name="amount" class="form-input font-bold text-green-600" required>
</div>
<div class="space-y-2">
<label class="form-label">تاریخ واریز</label>
<input type="text" name="date" class="form-input" id="deposit-date-picker" readonly>
</div>
<div class="md:col-span-2 space-y-2">
<label class="form-label">توضیحات</label>
<textarea name="description" class="form-input h-24" placeholder="جزئیات واریز..."></textarea>
</div>
<div class="md:col-span-2 flex justify-end gap-3 pt-4">
<button type="submit" id="save-deposit-btn" class="btn-primary px-8">ذخیره واریزی</button>
</div>
</form>
</div>
</div>

<!-- 2. صفحه برداشت جدید -->

<div id="page-new-withdrawal" class="page hidden space-y-6">
<div class="flex items-center justify-between">
<h2 class="text-2xl font-bold text-slate-800">ثبت برداشت جدید</h2>
</div>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
<form id="withdrawal-form" class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="space-y-2">
<label class="form-label">پرداخت به (اختیاری)</label>
<select name="account_id" class="form-input"></select>
</div>
<div class="space-y-2">
<label class="form-label">برداشت از (صندوق یا بانک)</label>
<select name="source_id" class="form-input" required></select>
</div>
<div class="space-y-2">
<label class="form-label">مبلغ پرداختی (ریال)</label>
<input type="number" name="amount" class="form-input font-bold text-red-600" required>
</div>
<div class="space-y-2">
<label class="form-label">تاریخ پرداخت</label>
<input type="text" name="date" class="form-input" id="withdrawal-date-picker" readonly>
</div>
<div class="md:col-span-2 space-y-2">
<label class="form-label">توضیحات</label>
<textarea name="description" class="form-input h-24" placeholder="علت برداشت..."></textarea>
</div>
<div class="md:col-span-2 flex justify-end gap-3 pt-4">
<button type="submit" id="save-withdrawal-btn" class="btn-primary bg-red-600 hover:bg-red-700 px-8">ذخیره برداشت</button>
</div>
</form>
</div>
</div>

<!-- 3. لیست واریز و برداشت -->

<div id="page-transactions-list" class="page hidden space-y-6">
<div class="flex items-center justify-between">
<h2 class="text-2xl font-bold text-slate-800">تاریخچه تراکنش‌های نقدی</h2>
</div>
<div class="hidden md:block bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
<table class="w-full text-right">
<thead>
<tr>
<th class="p-4">تاریخ</th>
<th class="p-4">نوع</th>
<th class="p-4">طرف حساب</th>
<th class="p-4">منبع مالی</th>
<th class="p-4 text-right">مبلغ</th>
<th class="p-4 text-left">عملیات</th>
</tr>
</thead>
<tbody id="transactions-table-body"></tbody>
</table>
</div>
<div id="transactions-card-view" class="md:hidden space-y-4"></div>
</div>

<!-- 4. اطلاعات واریزی -->

<div id="page-deposit-details" class="page hidden space-y-6">
<div class="flex items-center gap-4">
<button onclick="handleNavigation('transactions-list')" class="p-2 hover:bg-slate-100 rounded-full transition-colors"><i data-lucide="arrow-right" class="h-6 w-6"></i></button>
<h2 class="text-2xl font-bold text-slate-800">جزئیات واریزی</h2>
</div>
<div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden animate-slideUpFade">
<div class="p-8 space-y-8">
<div class="grid grid-cols-2 md:grid-cols-4 gap-8">
<div><div class="text-xs text-slate-400 mb-1">تاریخ ثبت</div><div id="dep-detail-date" class="font-bold"></div></div>
<div><div class="text-xs text-slate-400 mb-1">طرف حساب</div><div id="dep-detail-account" class="font-bold text-blue-600"></div></div>
<div><div class="text-xs text-slate-400 mb-1">واریز به</div><div id="dep-detail-source" class="font-bold"></div></div>
<div><div class="text-xs text-slate-400 mb-1">مبلغ نهایی</div><div id="dep-detail-amount" class="font-bold text-green-600 text-lg"></div></div>
</div>
<div class="bg-slate-50 rounded-2xl p-6">
<div class="text-xs text-slate-400 mb-2">توضیحات و شرح</div>
<p id="dep-detail-desc" class="text-slate-700 leading-relaxed"></p>
</div>
</div>
</div>
</div>

<!-- 5. اطلاعات برداشت -->

<div id="page-withdrawal-details" class="page hidden space-y-6">
<div class="flex items-center gap-4">
<button onclick="handleNavigation('transactions-list')" class="p-2 hover:bg-slate-100 rounded-full transition-colors"><i data-lucide="arrow-right" class="h-6 w-6"></i></button>
<h2 class="text-2xl font-bold text-slate-800">جزئیات برداشت/پرداخت</h2>
</div>
<div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden animate-slideUpFade">
<div class="p-8 space-y-8">
<div class="grid grid-cols-2 md:grid-cols-4 gap-8">
<div><div class="text-xs text-slate-400 mb-1">تاریخ ثبت</div><div id="wd-detail-date" class="font-bold"></div></div>
<div><div class="text-xs text-slate-400 mb-1">پرداخت به</div><div id="wd-detail-account" class="font-bold text-blue-600"></div></div>
<div><div class="text-xs text-slate-400 mb-1">برداشت از</div><div id="wd-detail-source" class="font-bold"></div></div>
<div><div class="text-xs text-slate-400 mb-1">مبلغ پرداختی</div><div id="wd-detail-amount" class="font-bold text-red-600 text-lg"></div></div>
</div>
<div class="bg-slate-50 rounded-2xl p-6">
<div class="text-xs text-slate-400 mb-2">توضیحات و شرح</div>
<p id="wd-detail-desc" class="text-slate-700 leading-relaxed"></p>
</div>
</div>
</div>
</div>
            </div>
        </main>
    </div>

    <!-- Modals -->
    <div id="product-modal" class="modal-backdrop hidden">
        <div class="modal-content max-w-3xl">
            <div class="modal-header"><h3 id="product-modal-title" class="text-lg font-bold"></h3><button id="close-product-modal-btn" class="modal-close-btn"><i data-lucide="x" class="h-6 w-6"></i></button></div>
            <form id="product-form" class="flex-1 flex flex-col overflow-hidden">
                <div class="p-6 overflow-y-auto">
                    <!-- [*** چیدمان اصلاح شده و پاکسازی شده ***] -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                        <input type="hidden" id="product-id">
                        
                        <!-- 1. تصویر کالا -->
                        <div class="md:col-span-2">
                            <label class="form-label">تصویر محصول</label>
                            <div class="flex items-center gap-4">
                                <div class="relative">
                                    <img id="product-image-preview" src="" alt="پیش‌نمایش تصویر" 
                                         class="w-32 h-32 object-cover rounded-lg border border-slate-300 hidden"
                                         onerror="this.classList.add('hidden'); document.getElementById('product-image-placeholder').classList.remove('hidden');">
                                    
                                    <div id="product-image-placeholder" class="w-32 h-32 bg-slate-100 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center">
									<i data-lucide="image" class="h-8 w-8 text-slate-400"></i>
                                    </div>
                                    <input type="file" id="product-image-input" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <input type="hidden" id="product-image-path">
                                </div>
                                <div class="flex-1 space-y-2">
                                    <button type="button" id="browse-image-library-btn" class="flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800">
                                        <i data-lucide="folder-search" class="h-4 w-4"></i>
                                        انتخاب از کتابخانه
                                    </button>
                                    
                                    <button type="button" id="product-image-remove" class="flex items-center gap-2 text-sm text-red-500 hover:text-red-700 hidden">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        حذف تصویر
                                    </button>
                                    <p class="text-xs text-slate-500 mt-2">فرمت‌های مجاز: JPEG, PNG, GIF, WebP</p>
                                </div>
                            </div>
                        </div>

                        <!-- 2. نام کالا -->
                        <div class="md:col-span-2"><label for="product-name" class="form-label">نام کالا <span class="text-red-500">*</span></label><input type="text" id="product-name" required class="form-input"></div>
                        
                        <!-- 3. کد کالا -->
                        <div>
                            <label for="product-code" class="form-label">کد کالا</label>
                            <input type="number" id="product-code" class="form-input" placeholder="فقط عدد">
                        </div>

                        <!-- 4. گروه کالایی -->
                        <div>
                            <label for="product-category" class="form-label">گروه کالایی</label>
                            <div class="flex gap-2">
                                <select id="product-category" class="form-input flex-1">
                                    <option value="">انتخاب کنید...</option>
                                </select>
                                <button type="button" id="add-category-btn" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-slate-50 flex items-center justify-center">
                                    <i data-lucide="plus" class="h-5 w-5"></i>
                                </button>
                            </div>
                        </div>

                        <!-- 5. واحد شمارش -->
                        <div>
                            <label for="product-unit" class="form-label">واحد شمارش</label>
                            <select id="product-unit" class="form-input">
                                <option value="">انتخاب کنید...</option>
                            </select>
                        </div>

                        <!-- 6. موجودی اولیه -->
                        <div><label for="product-stock" class="form-label">موجودی اولیه</label><input type="number" id="product-stock" value="0" class="form-input"></div>

                        <!-- 7. قیمت خرید -->
                        <div>
                            <label for="product-purchase-price" class="form-label">قیمت خرید (ریال)</label>
                            <input type="number" id="product-purchase-price" class="form-input" value="0" min="0">
                        </div>
                        
                        <!-- [اصلاح شد] فیلد خالی برای تراز نگه داشتن گرید -->
                        <div></div>

                        <!-- 8. قیمت فروش (1 تا 10) -->
                        <div class="md:col-span-2 mt-4 border-t pt-4">
                            <p class="font-semibold mb-2">تیپ قیمت فروش (ریال)</p>
                            <div id="product-prices-container" class="grid grid-cols-2 md:grid-cols-5 gap-4">
                                <div>
                                    <label for="price-1" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۱</label>
                                    <input type="number" id="price-1" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-2" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۲</label>
                                    <input type="number" id="price-2" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-3" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۳</label>
                                    <input type="number" id="price-3" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-4" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۴</label>
                                    <input type="number" id="price-4" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-5" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۵</label>
                                    <input type="number" id="price-5" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-6" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۶</label>
                                    <input type="number" id="price-6" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-7" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۷</label>
                                    <input type="number" id="price-7" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-8" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۸</label>
                                    <input type="number" id="price-8" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-9" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۹</label>
                                    <input type="number" id="price-9" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                                <div>
                                    <label for="price-10" class="block text-xs font-medium text-slate-500 mb-1">قیمت ۱۰</label>
                                    <input type="number" id="price-10" class="price-input w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500" value="0">
                                </div>
                            </div>
                        </div>

                        <!-- 9. (اطلاعات تکمیلی) -->
                        <div class="md:col-span-2 mt-4 border-t pt-4">
                            <p class="font-semibold mb-2">اطلاعات تکمیلی</p>
                        </div>

                        <!-- 10. اطلاعات بیشتر -->
                        <div class="md:col-span-2">
                            <label for="product-more-info" class="form-label">اطلاعات بیشتر</label>
                            <textarea id="product-more-info" rows="3" class="form-input" placeholder="توضیحات اضافی درباره کالا"></textarea>
                        </div>
                
                        <!-- 11. شرح در فاکتور -->
                        <div class="md:col-span-2">
                            <label for="product-invoice-description" class="form-label">شرح در فاکتور</label>
                            <textarea id="product-invoice-description" rows="2" class="form-input" placeholder="توضیحی که در فاکتور نمایش داده می‌شود"></textarea>
                        </div>

                        <!-- 12. بارکد -->
                        <div>
                            <label for="product-barcode" class="form-label">بارکد</label>
                            <div class="flex gap-2">
                                <input type="text" id="product-barcode" class="form-input flex-1" placeholder="بارکد">
                                <button type="button" id="product-barcode-scan" class="px-3 py-2 border border-slate-300 rounded-lg hover:bg-slate-50">
                                    <i data-lucide="camera" class="h-5 w-5"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- [اصلاح شد] فیلدهای برند، مدل و کنترل موجودی به طور کامل حذف شدند -->

                    </div> <!-- پایان div.grid -->
                </div> <!-- پایان div.p-6.overflow-y-auto -->
                   
                <div class="modal-footer">
                    <button id="cancel-product-btn" type="button" class="btn-secondary">انصراف</button>
                    <button id="save-product-btn" type="submit" class="btn-primary">
                        <span id="save-product-btn-text">ذخیره</span>
                        <div id="save-product-spinner" class="spinner"></div>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    
    
    <!-- Custom Confirm Modal -->
    <div id="confirm-modal" class="modal-backdrop hidden">
        <div class="modal-content max-w-sm">
             <div class="p-6 text-center">
                <i data-lucide="alert-triangle" class="h-12 w-12 text-red-500 mx-auto mb-4"></i>
                <h3 class="text-lg font-semibold text-slate-800" id="confirm-modal-title">آیا مطمئن هستید؟</h3>
                <p class="text-sm text-slate-500 mt-2" id="confirm-modal-text"></p>
            </div>
            <div class="modal-footer">
                <button id="confirm-modal-cancel" type="button" class="btn-secondary">انصراف</button>
                <button id="confirm-modal-ok" type="button" class="btn-danger">بله، حذف کن</button>
            </div>
        </div>
    </div>


<!-- Edit Invoice Modal -->
<div id="edit-invoice-modal" class="modal-backdrop hidden">
    <div class="modal-content max-w-4xl">
        <div class="modal-header">
            <h3 id="edit-invoice-modal-title" class="text-lg font-bold">ویرایش فاکتور</h3>
            <button id="close-edit-invoice-modal-btn" class="modal-close-btn">
                <i data-lucide="x" class="h-6 w-6"></i>
            </button>
        </div>
        <form id="edit-invoice-form" class="flex-1 flex flex-col overflow-hidden">
            <div class="p-6 overflow-y-auto">
                <input type="hidden" id="edit-invoice-id">
                <input type="hidden" id="edit-invoice-type">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div>
                        <label for="edit-invoice-account-id" class="block text-sm font-medium text-slate-700 mb-1">طرف حساب<span class="text-red-500">*</span></label>
                        <select id="edit-invoice-account-id" required class="w-full border-slate-300 rounded-lg shadow-sm focus:border-slate-500 focus:ring-slate-500"></select>
                    </div>
                    <div><label class="form-label">تاریخ فاکتور</label>
					<input type="text" id="edit-invoice-date" class="form-input date-picker" required>
					</div>
				</div>
            </div>

                <h3 class="text-lg font-semibold mb-2 border-t pt-4">اقلام فاکتور</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="p-2 text-right font-semibold w-2/5">کالا</th>
                                <th class="p-2 text-right font-semibold">تعداد</th>
                                <th class="p-2 text-right font-semibold">قیمت واحد</th>
                                <th class="p-2 text-right font-semibold">قیمت کل</th>
                                <th class="p-2"></th>
                            </tr>
                        </thead>
                        <tbody id="edit-invoice-items-body"></tbody>
                    </table>
                </div>
                <button id="add-edit-invoice-item-btn" type="button" class="mt-4 text-slate-600 hover:text-slate-900 flex items-center gap-2 text-sm">
                    <i data-lucide="plus-circle" class="h-4 w-4"></i> افزودن ردیف
                </button>

                <div class="flex justify-end mt-6 border-t pt-4">
                    <div class="w-full max-w-sm text-right space-y-2">
                        <div class="flex justify-between">
                            <span class="font-semibold">جمع کل:</span>
                            <span id="edit-invoice-total-amount" class="font-bold">0 ریال</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button id="cancel-edit-invoice-btn" type="button" class="btn-secondary">انصراف</button>
                <button id="save-edit-invoice-btn" type="submit" class="btn-primary">
                    <span id="save-edit-invoice-btn-text">ذخیره تغییرات</span>
                    <div id="save-edit-invoice-spinner" class="spinner"></div>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Category Modal -->
<div id="category-modal" class="modal-backdrop hidden">
    <div class="modal-content max-w-md">
        <div class="modal-header">
            <h3 id="category-modal-title" class="text-lg font-bold">افزودن گروه کالایی جدید</h3>
            <button id="close-category-modal-btn" class="modal-close-btn">
                <i data-lucide="x" class="h-6 w-6"></i>
            </button>
        </div>
        <form id="category-form" class="flex-1 flex flex-col overflow-hidden p-6">
            <input type="hidden" id="category-id">
            <div class="space-y-4">
                <div>
                    <label for="category-name" class="form-label">نام گروه کالایی <span class="text-red-500">*</span></label>
                    <input type="text" id="category-name" required class="form-input">
                </div>
                <div>
                    <label for="category-parent" class="form-label">گروه والد (اختیاری)</label>
                    <select id="category-parent" class="form-input">
                        <option value="">بدون گروه والد</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer mt-auto -m-6 pt-6">
                <button id="cancel-category-btn" type="button" class="btn-secondary">انصراف</button>
                <button id="save-category-btn" type="submit" class="btn-primary">
                    <span id="save-category-btn-text">ذخیره</span>
                    <div id="save-category-spinner" class="spinner"></div>
                </button>
            </div>
        </form>
    </div>
</div>


<!-- START: مودال آپلود اکسل کالاها (جدید) -->
<div id="product-excel-modal" class="modal-backdrop hidden">
    <div class="modal-content max-w-xl">
        <div class="modal-header">
            <h3 class="text-lg font-bold">افزودن کالاها از فایل اکسل</h3>
            <button id="close-product-excel-modal-btn" class="modal-close-btn"><i data-lucide="x" class="h-6 w-6"></i></button>
        </div>
        <div class="p-6">
            <p class="text-sm text-slate-600 mb-4">
                برای افزودن دسته‌ای کالاها، ابتدا فایل الگو را دانلود کنید، اطلاعات خود را مطابق ستون‌ها وارد نمایید و سپس فایل را آپلود کنید.
                <br>
                <strong>توجه:</strong> ستون‌های <code class="text-xs">name</code> و <code class="text-xs">stock</code> الزامی هستند.
            </p>
            <a href="#" id="download-product-template-btn" class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 mb-6">
                <i data-lucide="file-down" class="h-4 w-4"></i>
                دانلود فایل الگوی اکسل (Products)
            </a>
            
            <div class="border-2 border-dashed border-slate-300 rounded-lg p-6 text-center">
                <i data-lucide="upload-cloud" class="h-12 w-12 text-slate-400 mx-auto mb-3"></i>
                <label for="product-excel-file-input" class="font-semibold text-slate-700 cursor-pointer">
                    فایل اکسل را بکشید و رها کنید یا <span class="text-blue-600">اینجا کلیک کنید</span>
                </label>
                <input type="file" id="product-excel-file-input" accept=".xlsx, .xls" class="hidden">
                <p id="product-excel-file-name" class="text-sm text-slate-500 mt-2"></p>
            </div>
            
            <div id="product-excel-errors" class="text-red-600 text-sm mt-4 hidden"></div>
        </div>
        <div class="modal-footer">
            <button id="cancel-product-excel-btn" type="button" class="btn-secondary">انصراف</button>
            <button id="upload-product-excel-btn" type="button" class="btn-primary" disabled>
                <span id="upload-product-excel-btn-text">آپلود و ذخیره</span>
                <div id="upload-product-excel-spinner" class="spinner"></div>
            </button>
        </div>
    </div>
</div>
<!-- END: مودال آپلود اکسل کالاها -->

<!-- START: مودال آپلود اکسل طرف حساب‌ها (جدید) -->
<div id="account-excel-modal" class="modal-backdrop hidden">
    <div class="modal-content max-w-xl">
        <div class="modal-header">
            <h3 class="text-lg font-bold">افزودن طرف حساب‌ها از فایل اکسل</h3>
            <button id="close-account-excel-modal-btn" class="modal-close-btn"><i data-lucide="x" class="h-6 w-6"></i></button>
        </div>
        <div class="p-6">
            <p class="text-sm text-slate-600 mb-4">
                فایل الگو را دانلود کنید و اطلاعات طرف حساب‌ها را وارد نمایید.
                <br>
                <strong>توجه:</strong> ستون <code class="text-xs">name</code> الزامی است. ستون <code class="text-xs">type</code> باید یکی از مقادیر (customer, supplier, other) باشد.
            </p>
            <a href="#" id="download-account-template-btn" class="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-800 mb-6">
                <i data-lucide="file-down" class="h-4 w-4"></i>
                دانلود فایل الگوی اکسل (Accounts)
            </a>
            
            <div class="border-2 border-dashed border-slate-300 rounded-lg p-6 text-center">
                <i data-lucide="upload-cloud" class="h-12 w-12 text-slate-400 mx-auto mb-3"></i>
                <label for="account-excel-file-input" class="font-semibold text-slate-700 cursor-pointer">
                    فایل اکسل را بکشید و رها کنید یا <span class="text-blue-600">اینجا کلیک کنید</span>
                </label>
                <input type="file" id="account-excel-file-input" accept=".xlsx, .xls" class="hidden">
                <p id="account-excel-file-name" class="text-sm text-slate-500 mt-2"></p>
            </div>
            
            <div id="account-excel-errors" class="text-red-600 text-sm mt-4 hidden"></div>
        </div>
        <div class="modal-footer">
            <button id="cancel-account-excel-btn" type="button" class="btn-secondary">انصراف</button>
            <button id="upload-account-excel-btn" type="button" class="btn-primary" disabled>
                <span id="upload-account-excel-btn-text">آپلود و ذخیره</span>
                <div id="upload-account-excel-spinner" class="spinner"></div>
            </button>
        </div>
    </div>
</div>
<!-- END: مودال آپلود اکسل طرف حساب‌ها -->
<!-- START: [جدید] Image Library Modal -->
<div id="image-library-modal" class="modal-backdrop hidden">
    <div class="modal-content max-w-4xl">
        <div class="modal-header">
            <h3 class="text-lg font-bold">کتابخانه تصاویر</h3>
            <button id="close-image-library-btn" class="modal-close-btn"><i data-lucide="x" class="h-6 w-6"></i></button>
        </div>
        <div class="p-6 overflow-y-auto" style="max-height: 70vh;">
            <div id="image-library-grid" class="image-library-grid">
                <!-- تصاویر توسط JS بارگذاری می‌شوند -->
            </div>
        </div>
    </div>
</div>
<!-- END: Image Library Modal -->

    <!-- Toast Container -->
    <div id="toast-container"></div>
    
    <!-- Main Application Script -->
    <script src="main.js" type="module"></script>
</body>
</html>