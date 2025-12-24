import { apiCall, showToast, createIcons, showConfirm, toggleButtonState } from './utils.js';
import { fetchProductCategories, fetchUnits } from './category.js';

let allProducts = [];
let currentPage = 1;
let isLoading = false;
let hasMoreProducts = true;
let productSearchTerm = '';
// سلکتورهای جدید
let productsTableBody, productsCardView; 
let productForm, addProductBtn, cancelProductBtn;
let productsListView, productDetailsView, productFormView; 
let productFormTitle, cancelProductFormBtn; 
let mainScrollContainer;
let backToProductsListBtn, editProductDetailsBtn;
let detailImg, detailPlaceholder, detailStock, detailName, detailCode, detailBarcode, detailCategory, detailPurchase, detailSell, detailPriceList, detailInfo, detailDesc;
let productCategorySelect, productImageInput, productImagePreview, productImagePlaceholder, productImagePath, productImageRemoveBtn;
let browseImageLibraryBtn, imageLibraryModal, closeImageLibraryBtn, imageLibraryGrid;
let importProductExcelBtn, productExcelModal, closeProductExcelModalBtn, cancelProductExcelBtn, downloadProductTemplateBtn;
let productExcelFileInput, productExcelFileName, uploadProductExcelBtn, productExcelErrors;
let productExcelFile = null;
let parsedProductData = [];
let productStatsCountEl;
let currentDetailId = null;

// [جدید] تابع تولید تصویر پیش‌فرض جعبه (SVG)
const getDefaultProductImage = () => {
    // آیکون جعبه (Package)
    const svg = `
    <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="background-color:#f1f5f9;">
        <path d="M16.5 9.4 7.5 4.21"/>
        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
        <line x1="12" x2="12" y1="22.08" y2="12"/>
    </svg>`;
    return `data:image/svg+xml;base64,${btoa(svg)}`;
};

// [اصلاح شد] تابع کمکی برای دریافت تصویر کالا (یا پیش‌فرض)
const getProductImageSrc = (path) => {
    if (path && path.trim() !== '') return path;
    return getDefaultProductImage();
};

// --- Functions ---
export const fetchProducts = async (isLoadMore = false) => {
    if (!productsTableBody) return;
    
    if (isLoading) return;
    if (isLoadMore && !hasMoreProducts) return;

    isLoading = true;

    if (!isLoadMore) {
        currentPage = 1;
        hasMoreProducts = true;
        allProducts = [];
        
        const loadingHtml = `<tr><td colspan="6" class="table-loading-cell">در حال بارگذاری...</td></tr>`;
        productsTableBody.innerHTML = loadingHtml;
        
        if (!productsCardView) productsCardView = document.getElementById('products-card-view');
        if (productsCardView) productsCardView.innerHTML = `<div class="table-loading-cell col-span-full">در حال بارگذاری...</div>`;
    }

    const result = await apiCall(`get_products&page=${currentPage}&limit=20&term=${encodeURIComponent(productSearchTerm)}`);
    
    if (result.success) {
        const newProducts = result.data;
        
        if (result.stats && productStatsCountEl) {
            productStatsCountEl.textContent = result.stats.count;
        }
        
        if (newProducts.length < 20) {
            hasMoreProducts = false;
        }

        if (!isLoadMore) {
            allProducts = newProducts;
            renderProducts(newProducts, false);
        } else {
            allProducts = [...allProducts, ...newProducts];
            renderProducts(newProducts, true);
        }

        if (newProducts.length > 0) {
            currentPage++;
        }
        
    } else {
         if (!isLoadMore) {
             productsTableBody.innerHTML = `<tr><td colspan="6" class="table-error-cell">${result.message}</td></tr>`;
             if (productsCardView) productsCardView.innerHTML = `<div class="table-error-cell col-span-full">${result.message}</div>`;
         } else {
             showToast(result.message, 'error');
         }
    }
    
    isLoading = false;
};

const renderProducts = (products, append = false) => {
    if (!productsTableBody) return;
    if (!productsCardView) productsCardView = document.getElementById('products-card-view');

    if (!append) {
        productsTableBody.innerHTML = '';
        if (productsCardView) productsCardView.innerHTML = '';
        
        if (!products || products.length === 0) {
            productsTableBody.innerHTML = `<tr><td colspan="6" class="table-empty-cell">هیچ کالایی یافت نشد.</td></tr>`;
            if (productsCardView) productsCardView.innerHTML = `<div class="table-empty-cell col-span-full">هیچ کالایی یافت نشد.</div>`;
            return;
        }
    } else {
        if (products.length === 0) return;
    }
    
    const tableFragment = document.createDocumentFragment();
    const cardFragment = document.createDocumentFragment();

    const imgStyle = "width: 100px; height: 100px; min-width: 100px; min-height: 100px; max-width: 100px; max-height: 100px; object-fit: cover;";
    // تصویر پیش‌فرض برای ارور هندلینگ
    const defaultImgSrc = getDefaultProductImage();

    products.forEach(p => {
        const unitLabel = p.unit_name || 'عدد';
        const price1 = Number(p.prices && p.prices[0] ? p.prices[0] : 0).toLocaleString('fa-IR', { maximumFractionDigits: 0 }) + ' ریال';
        const purchasePrice = Number(p.purchase_price || 0).toLocaleString('fa-IR', { maximumFractionDigits: 0 }) + ' ریال';
        const stockDisplay = Number(p.stock || 0).toLocaleString('fa-IR', { maximumFractionDigits: 0 }) + ' ' + unitLabel;
        
        // [اصلاح شد] استفاده از تابع انتخاب تصویر
        const imgSrc = getProductImageSrc(p.image_path);

        const tr = document.createElement('tr');
        tr.className = 'border-b hover:bg-slate-50 cursor-pointer transition-colors'; 
        tr.dataset.productId = p.id;
        
        tr.innerHTML = `
            <td class="p-2 align-middle">
                <img src="${imgSrc}" 
                     alt="${p.name}" 
                     class="rounded-md border bg-slate-50"
                     style="${imgStyle}"
                     onerror="this.src='${defaultImgSrc}'; this.onerror=null;">
            </td>
            <td class="p-4 font-medium align-middle"></td>
            <td class="p-4 align-middle"></td>
            <td class="p-4 align-middle"></td>
            <td class="p-4 align-middle"></td>
            <td class="p-4 align-middle">
                <div class="flex items-center gap-2">
                    <button class="edit-btn icon-btn z-10 relative"><i data-lucide="file-pen-line" class="h-5 w-5 pointer-events-none"></i></button>
                    <button class="delete-btn icon-btn-danger z-10 relative"><i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i></button>
                </div>
            </td>`;
        
        tr.cells[1].textContent = p.name;
        tr.cells[2].textContent = stockDisplay;
        tr.cells[3].textContent = purchasePrice;
        tr.cells[4].textContent = price1;
        
        tableFragment.appendChild(tr);

        if (productsCardView) {
            const card = document.createElement('div');
            card.className = 'mobile-card bg-white border border-slate-200 rounded-lg shadow-sm p-3 relative flex items-center gap-3 cursor-pointer active:bg-slate-50 transition-colors';
            card.dataset.productId = p.id;
            
            card.innerHTML = `
                <div class="shrink-0">
                    <img src="${imgSrc}" 
                         alt="${p.name}" 
                         class="rounded-md border bg-slate-50"
                         style="${imgStyle}"
                         onerror="this.src='${defaultImgSrc}'; this.onerror=null;">
                </div>
                <div class="flex-1 min-w-0 flex flex-col justify-center gap-1.5">
                    <span class="mobile-card-title block font-bold text-slate-900 text-base line-clamp-3 leading-snug">${p.name}</span>
                    <div class="text-xs text-slate-500 flex flex-col gap-1">
                        <div class="flex justify-between items-center"><span>موجودی:</span><span class="font-bold text-slate-700">${stockDisplay}</span></div>
                        <div class="flex justify-between items-center"><span>خرید:</span><span class="text-red-600 font-medium">${purchasePrice}</span></div>
                        <div class="flex justify-between items-center"><span>فروش:</span><span class="text-green-600 font-bold">${price1}</span></div>
                    </div>
                </div>
                <div class="flex flex-col gap-2 shrink-0">
                    <button class="edit-btn icon-btn p-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors z-10 relative" title="ویرایش"><i data-lucide="file-pen-line" class="h-5 w-5 pointer-events-none"></i></button>
                    <button class="delete-btn icon-btn-danger p-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 transition-colors z-10 relative" title="حذف"><i data-lucide="trash-2" class="h-5 w-5 pointer-events-none"></i></button>
                </div>
            `;
            cardFragment.appendChild(card);
        }
    });
    
    productsTableBody.appendChild(tableFragment);
    if (productsCardView) productsCardView.appendChild(cardFragment);

    createIcons();
};

const showProductsList = () => {
    if (productsListView) productsListView.classList.remove('hidden');
    if (productDetailsView) productDetailsView.classList.add('hidden');
    if (productFormView) productFormView.classList.add('hidden');
    currentDetailId = null;
    if(mainScrollContainer) mainScrollContainer.scrollTop = 0;
};

const showProductDetails = async (product) => {
    if (!product || !productDetailsView) return;
    currentDetailId = product.id;

    if (productsListView) productsListView.classList.add('hidden');
    if (productFormView) productFormView.classList.add('hidden');
    productDetailsView.classList.remove('hidden');
    
    if(mainScrollContainer) mainScrollContainer.scrollTop = 0;

    const unitLabel = product.unit_name || 'عدد';
    
    // [اصلاح شد] استفاده از تصویر پیش‌فرض در جزئیات
    const imgSrc = getProductImageSrc(product.image_path);
    detailImg.src = imgSrc;
    detailImg.classList.remove('hidden');
    // چون همیشه یک عکس (حداقل پیش‌فرض) داریم، پلیس‌هولدر آیکونی را مخفی می‌کنیم
    if (detailPlaceholder) detailPlaceholder.classList.add('hidden'); 

    detailName.textContent = product.name;
    detailStock.textContent = Number(product.stock || 0).toLocaleString('fa-IR', { maximumFractionDigits: 0 }) + ' ' + unitLabel;
    detailCode.textContent = product.code ? `کد: ${product.code}` : '---';
    detailBarcode.textContent = product.barcode ? `بارکد: ${product.barcode}` : '---';
    
    const catOption = document.querySelector(`#product-category option[value="${product.category_id}"]`);
    detailCategory.textContent = catOption ? `دسته‌بندی: ${catOption.text}` : 'دسته‌بندی: عمومی';

    detailPurchase.textContent = Number(product.purchase_price || 0).toLocaleString('fa-IR', { maximumFractionDigits: 0 }) + ' ریال';
    detailSell.textContent = Number(product.prices && product.prices[0] ? product.prices[0] : 0).toLocaleString('fa-IR', { maximumFractionDigits: 0 }) + ' ریال';

    detailPriceList.innerHTML = '';
    if (product.prices && Array.isArray(product.prices)) {
        product.prices.forEach((price, index) => {
            const pDiv = document.createElement('div');
            pDiv.className = 'bg-slate-50 border border-slate-200 rounded p-2 text-center';
            pDiv.innerHTML = `
                <span class="block text-[10px] text-slate-500 mb-1">قیمت ${index + 1}</span>
                <span class="block text-sm font-bold text-slate-700 font-mono">${Number(price).toLocaleString('fa-IR', { maximumFractionDigits: 0 })}</span>
            `;
            detailPriceList.appendChild(pDiv);
        });
    }

    detailInfo.textContent = product.more_info || '-';
    detailDesc.textContent = product.invoice_description || '-';

    if (editProductDetailsBtn) {
        const newEditBtn = editProductDetailsBtn.cloneNode(true);
        editProductDetailsBtn.parentNode.replaceChild(newEditBtn, editProductDetailsBtn);
        editProductDetailsBtn = newEditBtn;
        
        editProductDetailsBtn.addEventListener('click', () => {
            openProductForm(product);
        });
    }
};

const resetImageUploader = () => {
    if (productImageInput) productImageInput.value = null;
    if (productImagePath) productImagePath.value = '';
    if (productImagePreview) {
        productImagePreview.src = '';
        productImagePreview.classList.add('hidden');
    }
    if (productImagePlaceholder) productImagePlaceholder.classList.remove('hidden');
    if (productImageRemoveBtn) productImageRemoveBtn.classList.add('hidden');
};

const openProductForm = async (product = null) => {
    if (!productForm || !productCategorySelect || !productFormView) return;
    
    productsListView.classList.add('hidden');
    productDetailsView.classList.add('hidden');
    productFormView.classList.remove('hidden');
    
    if(mainScrollContainer) mainScrollContainer.scrollTop = 0;

    productForm.reset();
    document.getElementById('product-id').value = '';
    resetImageUploader();
    await fetchProductCategories();
    await fetchUnits();

    for (let i = 1; i <= 10; i++) {
        const priceInput = document.getElementById(`price-${i}`);
        if (priceInput) priceInput.value = 0;
    }
    
    if (product) {
        if (productFormTitle) productFormTitle.textContent = "ویرایش کالا";
        document.getElementById('product-id').value = product.id;
        document.getElementById('product-name').value = product.name || '';
        
        const stockField = document.getElementById('product-stock');
        stockField.value = parseFloat(product.stock) || 0;
        
        if (product.category_id) productCategorySelect.value = product.category_id;
		if (product.unit_id) {
            const unitSelect = document.getElementById('product-unit');
            if (unitSelect) unitSelect.value = product.unit_id;
        }
		
        if(product.prices && Array.isArray(product.prices)) {
           product.prices.forEach((price, index) => {
                const priceInput = document.getElementById(`price-${index+1}`);
                if(priceInput) priceInput.value = parseFloat(price) || 0;
            });
        }
        document.getElementById('product-code').value = product.code || '';
        document.getElementById('product-purchase-price').value = parseFloat(product.purchase_price) || 0;
        document.getElementById('product-more-info').value = product.more_info || '';
        document.getElementById('product-invoice-description').value = product.invoice_description || '';
        document.getElementById('product-barcode').value = product.barcode || '';
        
        if (product.image_path) {
            productImagePreview.src = product.image_path + '?' + new Date().getTime();
            productImagePath.value = product.image_path;
            productImagePreview.classList.remove('hidden');
            productImagePlaceholder.classList.add('hidden');
            productImageRemoveBtn.classList.remove('hidden');
        }

    } else {
        if (productFormTitle) productFormTitle.textContent = "افزودن کالای جدید";
        document.getElementById('product-stock').disabled = false;
    }
};

const closeProductForm = () => {
    if (productFormView) productFormView.classList.add('hidden');
    
    // [جدید] هوشمندسازی دکمه بازگشت: اگر فلگ بازگشت به فاکتور روشن بود
    if (window.invoiceReturnFlag) {
        window.invoiceReturnFlag = false; // ریست کردن فلگ
        // ارسال رویداد برای بازگشت به فاکتور خرید
        document.dispatchEvent(new Event('app:return-to-invoice'));
        return;
    }
    
    if (currentDetailId) {
        showProductsList();
    } else {
        showProductsList();
    }
};

// --- سایر توابع (بدون تغییر زیاد) ---
const openImageLibrary = async () => { if (!imageLibraryGrid || !imageLibraryModal) return; imageLibraryGrid.innerHTML = '<div class="col-span-full text-center p-4 text-slate-500"><div class="spinner spinner-inline mr-2"></div> در حال بارگذاری تصاویر...</div>'; createIcons(); imageLibraryModal.classList.remove('hidden'); try { const result = await apiCall('get_uploaded_images'); if (result.success && result.data) { renderImageLibrary(result.data); } else { imageLibraryGrid.innerHTML = '<p class="col-span-full text-red-500 text-center p-4">خطا در بارگذاری کتابخانه.</p>'; } } catch (error) { imageLibraryGrid.innerHTML = `<p class="col-span-full text-red-500 text-center p-4">${error.message}</p>`; } };
const renderImageLibrary = (images) => { if (!imageLibraryGrid) return; imageLibraryGrid.innerHTML = ''; if (images.length === 0) { imageLibraryGrid.innerHTML = '<p class="col-span-full text-slate-500 text-center p-4">هیچ تصویری در کتابخانه یافت نشد.</p>'; return; } const fragment = document.createDocumentFragment(); images.forEach(imagePath => { const item = document.createElement('div'); item.className = 'library-image-item'; item.dataset.path = imagePath; const img = document.createElement('img'); img.src = imagePath; img.alt = 'Library Image'; img.loading = 'lazy'; item.appendChild(img); item.addEventListener('click', handleImageSelectFromLibrary); fragment.appendChild(item); }); imageLibraryGrid.appendChild(fragment); };
const handleImageSelectFromLibrary = (e) => { const selectedPath = e.currentTarget.dataset.path; if (productImagePath) productImagePath.value = selectedPath; if (productImagePreview) { productImagePreview.src = selectedPath; productImagePreview.classList.remove('hidden'); } if (productImagePlaceholder) productImagePlaceholder.classList.add('hidden'); if (productImageRemoveBtn) productImageRemoveBtn.classList.remove('hidden'); if (imageLibraryModal) imageLibraryModal.classList.add('hidden'); };
const openProductExcelModal = () => { productExcelFile = null; parsedProductData = []; if (productExcelFileName) productExcelFileName.textContent = ''; if (productExcelErrors) { productExcelErrors.classList.add('hidden'); productExcelErrors.textContent = ''; } if (uploadProductExcelBtn) uploadProductExcelBtn.disabled = true; if (productExcelFileInput) productExcelFileInput.value = null; if (productExcelModal) productExcelModal.classList.remove('hidden'); createIcons(); };
const closeProductExcelModal = () => { if (productExcelModal) productExcelModal.classList.add('hidden'); };
const handleProductFileSelect = (e) => { productExcelFile = e.target.files[0]; if (productExcelFile) { if (productExcelFileName) productExcelFileName.textContent = productExcelFile.name; if (uploadProductExcelBtn) uploadProductExcelBtn.disabled = false; if (productExcelErrors) productExcelErrors.classList.add('hidden'); } else { if (productExcelFileName) productExcelFileName.textContent = ''; if (uploadProductExcelBtn) uploadProductExcelBtn.disabled = true; } };
const parseProductExcel = () => { return new Promise((resolve, reject) => { if (!productExcelFile) return reject('فایلی انتخاب نشده است.'); const reader = new FileReader(); reader.onload = (e) => { try { const data = new Uint8Array(e.target.result); const workbook = XLSX.read(data, { type: 'array' }); const firstSheetName = workbook.SheetNames[0]; const worksheet = workbook.Sheets[firstSheetName]; const jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1 }); if (jsonData.length < 2) throw new Error('فایل اکسل خالی یا بدون هدر است.'); const headers = jsonData[0].map(h => String(h).trim()); const products = []; for (let i = 1; i < jsonData.length; i++) { const row = jsonData[i]; if (!row || row.length === 0 || row.every(cell => cell === null || cell === '')) continue; const product = {}; let priceData = []; headers.forEach((header, index) => { const value = row[index]; if (header.startsWith('price')) { priceData.push(parseFloat(value) || 0); } else { product[header] = value; } }); product.prices = priceData; if (!product.name || String(product.name).trim() === '') throw new Error(`ردیف ${i + 1}: نام الزامی است.`); products.push(product); } if (products.length === 0) throw new Error('هیچ داده‌ی معتبری یافت نشد.'); parsedProductData = products; resolve(); } catch (err) { console.error("Error parsing Excel:", err); reject(err.message || 'خطا در پردازش فایل اکسل.'); } }; reader.onerror = () => reject('خطا در خواندن فایل.'); reader.readAsArrayBuffer(productExcelFile); }); };
const downloadProductTemplate = () => { const headers = [ 'name', 'stock', 'code', 'purchase_price', 'barcode', 'more_info', 'invoice_description', 'price1', 'price2', 'price3', 'price4', 'price5', 'price6', 'price7', 'price8', 'price9', 'price10' ]; const exampleData = [ headers, ['کالای نمونه', 10, '1001', 150000, '123456789', 'توضیحات', 'شرح', 200000, 210000, 0, 0, 0, 0, 0, 0, 0, 0] ]; const ws = XLSX.utils.aoa_to_sheet(exampleData); const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Products'); XLSX.writeFile(wb, 'Darlen_Products_Template.xlsx'); };
const handleImagePreview = (file) => { if (!file) return; const reader = new FileReader(); reader.onload = (e) => { if (productImagePreview) { productImagePreview.src = e.target.result; productImagePreview.classList.remove('hidden'); } if (productImagePlaceholder) productImagePlaceholder.classList.add('hidden'); if (productImageRemoveBtn) productImageRemoveBtn.classList.remove('hidden'); }; reader.readAsDataURL(file); uploadImage(file); };
const uploadImage = async (file) => { const formData = new FormData(); formData.append('product_image', file); if (productImagePlaceholder) { productImagePlaceholder.innerHTML = '<div class="spinner spinner-inline"></div>'; } try { const result = await apiCall('upload_image', 'POST', formData); if (result.success) { showToast('تصویر با موفقیت آپلود شد.', 'success'); if (productImagePath) productImagePath.value = result.path; if (productImagePreview) productImagePreview.src = result.path; } else { showToast(result.message || 'خطا در آپلود تصویر', 'error'); resetImageUploader(); } } catch (error) { showToast(error.message, 'error'); resetImageUploader(); } finally { if (productImagePlaceholder) { productImagePlaceholder.innerHTML = '<i data-lucide="image" class="h-8 w-8 text-slate-400"></i>'; } createIcons(); } };

// --- Initialization ---
export const initProductLogic = () => {
    productsTableBody = document.getElementById('products-table-body');
    productsCardView = document.getElementById('products-card-view');
    // productModal حذف شد، به جای آن:
    productFormView = document.getElementById('product-form-view');
    productForm = document.getElementById('product-form');
    
    addProductBtn = document.getElementById('add-product-btn');
    cancelProductFormBtn = document.getElementById('cancel-product-form-btn');
    cancelProductBtn = document.getElementById('cancel-product-btn');
    productFormTitle = document.getElementById('product-form-title');

    productCategorySelect = document.getElementById('product-category');
    productImageInput = document.getElementById('product-image-input');
    productImagePreview = document.getElementById('product-image-preview');
    productImagePlaceholder = document.getElementById('product-image-placeholder');
    productImagePath = document.getElementById('product-image-path');
    productImageRemoveBtn = document.getElementById('product-image-remove');
    browseImageLibraryBtn = document.getElementById('browse-image-library-btn');
    imageLibraryModal = document.getElementById('image-library-modal');
    closeImageLibraryBtn = document.getElementById('close-image-library-btn');
    imageLibraryGrid = document.getElementById('image-library-grid');
    importProductExcelBtn = document.getElementById('import-product-excel-btn');
    productExcelModal = document.getElementById('product-excel-modal');
    closeProductExcelModalBtn = document.getElementById('close-product-excel-modal-btn');
    cancelProductExcelBtn = document.getElementById('cancel-product-excel-btn');
    downloadProductTemplateBtn = document.getElementById('download-product-template-btn');
    productExcelFileInput = document.getElementById('product-excel-file-input');
    productExcelFileName = document.getElementById('product-excel-file-name');
    uploadProductExcelBtn = document.getElementById('upload-product-excel-btn');
    productExcelErrors = document.getElementById('product-excel-errors');
    mainScrollContainer = document.getElementById('main-scroll-container');
	productsListView = document.getElementById('products-list-view');
    productDetailsView = document.getElementById('product-details-view');
    backToProductsListBtn = document.getElementById('back-to-products-list-btn');
    editProductDetailsBtn = document.getElementById('edit-product-details-btn');
	detailImg = document.getElementById('detail-product-image');
    detailPlaceholder = document.getElementById('detail-product-placeholder');
    detailStock = document.getElementById('detail-product-stock');
    detailName = document.getElementById('detail-product-name');
    detailCode = document.getElementById('detail-product-code');
    detailBarcode = document.getElementById('detail-product-barcode');
    detailCategory = document.getElementById('detail-product-category');
    detailPurchase = document.getElementById('detail-product-purchase-price');
    detailSell = document.getElementById('detail-product-sell-price');
    detailPriceList = document.getElementById('detail-price-list');
    detailInfo = document.getElementById('detail-product-more-info');
    detailDesc = document.getElementById('detail-product-desc');
	productStatsCountEl = document.getElementById('product-stats-count');

    if (mainScrollContainer) {
        mainScrollContainer.addEventListener('scroll', () => {
            const productsPage = document.getElementById('page-products');
            if (productsPage && !productsPage.classList.contains('hidden') && !productsListView.classList.contains('hidden')) {
                if (mainScrollContainer.scrollTop + mainScrollContainer.clientHeight >= mainScrollContainer.scrollHeight - 50) {
                    if (hasMoreProducts && !isLoading) {
                        fetchProducts(true);
                    }
                }
            }
        });
    }
	if (backToProductsListBtn) {
        backToProductsListBtn.addEventListener('click', showProductsList);
    }
    
    // --- Event listeners اصلاح شده ---
    if (addProductBtn) addProductBtn.addEventListener('click', () => {
        currentDetailId = null;
        openProductForm();
    });

    if (cancelProductFormBtn) cancelProductFormBtn.addEventListener('click', closeProductForm);
	if (cancelProductBtn) cancelProductBtn.addEventListener('click', closeProductForm);

    if (productForm) productForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const productName = document.getElementById('product-name').value;
        if (productName.trim() === '') {
            showToast('نام کالا نمی‌تواند خالی باشد.', 'error');
            return;
        }
        toggleButtonState('save-product-btn', true);
        const prices = [];
        for (let i = 1; i <= 10; i++) {
            const priceInput = document.getElementById(`price-${i}`);
            prices.push(priceInput ? parseFloat(priceInput.value) || 0 : 0);
        }
        
        const productData = { 
            id: document.getElementById('product-id').value || null, 
            name: document.getElementById('product-name').value, 
            stock: document.getElementById('product-stock').value, 
            prices: prices,
            code: document.getElementById('product-code').value,
            category_id: document.getElementById('product-category').value || null,
            unit_id: document.getElementById('product-unit').value || null,
            purchase_price: document.getElementById('product-purchase-price').value,
            more_info: document.getElementById('product-more-info').value,
            invoice_description: document.getElementById('product-invoice-description').value,
            barcode: document.getElementById('product-barcode').value,
            image_path: document.getElementById('product-image-path').value
        };
        const result = await apiCall('save_product', 'POST', productData);
        toggleButtonState('save-product-btn', false);
        if (result.success) { 
            showToast(result.message, 'success'); 
            
            closeProductForm(); 
            fetchProducts(); 
        } else { 
            showToast(result.message || 'خطا در ذخیره‌سازی', 'error'); 
        }
    });

    if (productsCardView) productsCardView.addEventListener('click', async (e) => {
        handleTableOrCardClick(e);
    });

    if (productsTableBody) productsTableBody.addEventListener('click', async (e) => {
        handleTableOrCardClick(e);
    });

    const handleTableOrCardClick = async (e) => {
        const target = e.target;
        const editBtn = target.closest('.edit-btn');
        const deleteBtn = target.closest('.delete-btn');
        const container = target.closest('tr[data-product-id], div[data-product-id]');
        
        if (!container) return;
        
        const productId = container.dataset.productId;
        
        if (deleteBtn) { 
            e.stopPropagation();
            const product = allProducts.find(p => p.id == productId);
            if(!product) return;
            
            showConfirm(
                'حذف کالا', 
                `آیا از حذف کالای «${product.name}» مطمئن هستید؟`, 
                async () => {
                    const result = await apiCall('delete_product', 'POST', { id: productId }); 
                    if (result.success) { 
                        showToast(result.message, 'success'); 
                        fetchProducts(); 
                        showProductsList(); 
                    } else {
                        showToast(result.message || 'خطا در حذف کالا', 'error');
                    }
                }
            );
            return;
        }

        if (editBtn) { 
            e.stopPropagation();
            const product = allProducts.find(p => p.id == productId);
            if(product) openProductForm(product); 
            return;
        }
        
        const product = allProducts.find(p => p.id == productId);
        if(product) showProductDetails(product);
    };

    if (productImageInput) {
        productImageInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                handleImagePreview(file);
            }
        });
    }

    if (productImageRemoveBtn) {
        productImageRemoveBtn.addEventListener('click', (e) => {
            e.preventDefault();
            resetImageUploader();
        });
    }
    
    if (browseImageLibraryBtn) { 
        browseImageLibraryBtn.addEventListener('click', (e) => {
            e.preventDefault();
            openImageLibrary();
        });
    }
    
    if (closeImageLibraryBtn) {
        closeImageLibraryBtn.addEventListener('click', () => {
            if (imageLibraryModal) imageLibraryModal.classList.add('hidden');
        });
    }

    if (importProductExcelBtn) importProductExcelBtn.addEventListener('click', openProductExcelModal);
    if (closeProductExcelModalBtn) closeProductExcelModalBtn.addEventListener('click', closeProductExcelModal);
    if (cancelProductExcelBtn) cancelProductExcelBtn.addEventListener('click', closeProductExcelModal);
    if (downloadProductTemplateBtn) downloadProductTemplateBtn.addEventListener('click', (e) => { e.preventDefault(); downloadProductTemplate(); });
    if (productExcelFileInput) productExcelFileInput.addEventListener('change', handleProductFileSelect);
    if (uploadProductExcelBtn) {
        uploadProductExcelBtn.addEventListener('click', async () => {
            toggleButtonState('upload-product-excel-btn', true);
            if(productExcelErrors) {
                productExcelErrors.classList.add('hidden');
                productExcelErrors.textContent = '';
            }
            try {
                await parseProductExcel();
                if (parsedProductData.length > 0) {
                    const result = await apiCall('batch_import_products', 'POST', { products: parsedProductData });
                    if (result.success) {
                        showToast(result.message, 'success');
                        closeProductExcelModal();
                        fetchProducts();
                    } else {
                        if (productExcelErrors) {
                            productExcelErrors.textContent = result.message || 'خطا در ذخیره‌سازی در سرور.';
                            productExcelErrors.classList.remove('hidden');
                        }
                    }
                } else {
                     if (productExcelErrors) {
                        productExcelErrors.textContent = 'هیچ داده‌ی معتبری برای آپلود یافت نشد.';
                        productExcelErrors.classList.remove('hidden');
                     }
                }
            } catch (error) {
                if (productExcelErrors) {
                    productExcelErrors.textContent = error;
                    productExcelErrors.classList.remove('hidden');
                }
            } finally {
                toggleButtonState('upload-product-excel-btn', false);
            }
        });
    }
    
    document.addEventListener('app:search', (e) => {
        if (e.detail.page === 'products') {
            productSearchTerm = e.detail.term;
            currentPage = 1;
            hasMoreProducts = true;
            fetchProducts();
        }
    });
};