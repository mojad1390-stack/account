<?php
// --- API ROUTER ---
require_once 'core.php'; 

$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input'), true);

// [مهم] بررسی ویژه برای آپلود فایل
if ($action === 'upload_image') {
    checkAuthApi();
    include_once 'api/upload.php';
    exit;
}

// برای تمام اکشن‌های دیگر، هدر JSON ست می‌شود
header('Content-Type: application/json');

// --- Temporary Public Action to Generate Hash (TO BE REMOVED LATER) ---
if ($action === 'generate_hash') {
    $admin_password = $_GET['password'] ?? 'admin';
    if (empty($admin_password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'لطفاً رمز عبور را مشخص کنید.']);
        exit;
    }
    $new_hash = hashPassword($admin_password);
    echo json_encode(['success' => true, 'hash' => $new_hash, 'message' => 'هش رمز عبور با موفقیت ایجاد شد.']);
    exit;
}

// --- Public (Login) Actions ---
if ($action === 'login') {
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    $result = attemptLogin($username, $password); 
    echo json_encode($result);
    exit;
}

// --- Protected Actions ---
checkAuthApi();
$conn = getDbConnection();

switch ($action) {
    // --- Session / Logout ---
    case 'get_session':
        echo json_encode(['success' => true, 'data' => ['name' => $_SESSION['user_name'] ?? '']]);
        break;
    
    case 'logout':
        logout();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        break;

    // --- Product Actions ---
    case 'get_products':
    case 'get_product_details': // [جدید] اضافه شد
    case 'save_product':
    case 'delete_product':
    case 'batch_import_products':
        include_once 'api/products.php';
        break;

    // --- Account Actions ---
    case 'get_accounts':
	case 'get_account_details':
    case 'save_account':
    case 'delete_account':
    case 'batch_import_accounts':
        include_once 'api/accounts.php';
        break;
        
    // --- Invoice Actions ---
    case 'get_invoices':
    case 'save_sale_invoice':
    case 'get_purchase_invoices':
    case 'save_purchase_invoice':
    case 'get_invoice_details':
    case 'delete_invoice':
        include_once 'api/invoices.php';
        break;

	case 'get_expense_categories':
case 'save_expense_category':
case 'delete_expense_category':
    include 'api/treasury.php';
    break;
	
    // --- Utility & Other Actions ---
    case 'get_product_categories':
    case 'get_units':
    case 'save_product_category':
    case 'update_password_hashes': // (Temporary)
        include_once 'api/utils.php';
        break;

    // --- Activity Log Actions ---
    case 'get_activity_log':
        include_once 'api/activity.php';
        break;
        
	
    // --- Image Library Action ---
    case 'get_uploaded_images':
        include_once 'api/library.php';
        break;
		
	// --- Treasury Actions (اصلاح شده) ---
    case 'get_treasury_items':   // قبلا get_treasury_data بود که اشتباه بود
    case 'get_treasury_details': // این مورد اضافه شد
    case 'save_treasury_item':
    case 'delete_treasury_item':
        include_once 'api/treasury.php';
        break;
		
    default:
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Action not found.']);
}