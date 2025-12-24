import { apiCall, showToast, toggleButtonState } from './utils.js';

// --- Selectors (Declare only) ---
let categoryModal, categoryForm, addCategoryBtn, productCategorySelect, categoryParentSelect, cancelCategoryBtn;

// --- Functions ---
export const fetchProductCategories = async () => {
    const result = await apiCall('get_product_categories');
    if (result.success) {
        renderCategorySelects(result.data);
    }
};

export const fetchUnits = async () => {
    const result = await apiCall('get_units');
    if (result.success) {
        renderUnitSelect(result.data);
    }
};

const renderUnitSelect = (units) => {
    const unitSelect = document.getElementById('product-unit');
    if (!unitSelect) return;
    
    unitSelect.innerHTML = '<option value="">انتخاب کنید...</option>';
    units.forEach(unit => {
        const option = document.createElement('option');
        option.value = unit.id;
        option.textContent = unit.name + ' (' + unit.symbol + ')';
        unitSelect.appendChild(option);
    });
};

const renderCategorySelects = (categories) => {
    if (productCategorySelect) {
        productCategorySelect.innerHTML = '<option value="">انتخاب کنید...</option>';
        categories.forEach(cat => {
            const option1 = document.createElement('option');
            option1.value = cat.id;
            option1.textContent = cat.name;
            productCategorySelect.appendChild(option1);
        });
    }
    
    if (categoryParentSelect) {
        categoryParentSelect.innerHTML = '<option value="">بدون گروه والد</option>';
        categories.forEach(cat => {
            const option2 = document.createElement('option');
            option2.value = cat.id;
            option2.textContent = cat.name;
            categoryParentSelect.appendChild(option2);
        });
    }
};

const openCategoryModal = (category = null) => {
    if (!categoryForm || !categoryModal) return;
    
    categoryForm.reset();
    document.getElementById('category-id').value = '';
    
    if (category) {
        document.getElementById('category-modal-title').textContent = "ویرایش گروه کالایی";
        document.getElementById('category-id').value = category.id;
        document.getElementById('category-name').value = category.name;
        document.getElementById('category-parent').value = category.parent_id || '';
    } else {
        document.getElementById('category-modal-title').textContent = "افزودن گروه کالایی جدید";
    }
    
    categoryModal.classList.remove('hidden');
};

const closeCategoryModal = () => {
    if (categoryModal) categoryModal.classList.add('hidden');
};

// --- Initialization ---
export const initCategoryLogic = () => {
    // [اصلاح شد] Selectors ها به اینجا منتقل شدند
    categoryModal = document.getElementById('category-modal');
    categoryForm = document.getElementById('category-form');
    addCategoryBtn = document.getElementById('add-category-btn');
    productCategorySelect = document.getElementById('product-category');
    categoryParentSelect = document.getElementById('category-parent');
    cancelCategoryBtn = document.getElementById('cancel-category-btn');

    // [اصلاح شد] Event listeners ها با بررسی null بودن
    if (addCategoryBtn) addCategoryBtn.addEventListener('click', () => openCategoryModal());
    
    const closeCategoryModalBtn = document.getElementById('close-category-modal-btn');
    if (closeCategoryModalBtn) closeCategoryModalBtn.addEventListener('click', closeCategoryModal);
    
    if (cancelCategoryBtn) cancelCategoryBtn.addEventListener('click', closeCategoryModal);

    if (categoryForm) categoryForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const categoryName = document.getElementById('category-name').value;
        if (categoryName.trim() === '') {
            showToast('نام گروه کالایی نمی‌تواند خالی باشد.', 'error');
            return;
        }
        toggleButtonState('save-category-btn', true);
        
        const categoryData = {
            id: document.getElementById('category-id').value || null,
            name: document.getElementById('category-name').value,
            parent_id: document.getElementById('category-parent').value || null
        };
        
        const result = await apiCall('save_product_category', 'POST', categoryData);
        toggleButtonState('save-category-btn', false);
        
        if (result.success) {
            showToast(result.message, 'success');
            closeCategoryModal();
            await fetchProductCategories();
            
            if (result.id && !categoryData.id && productCategorySelect) {
                productCategorySelect.value = result.id;
            }
        } else {
            showToast(result.message || 'خطا در ذخیره گروه کالایی', 'error');
        }
    });
};