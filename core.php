<?php
require_once 'config.php';

// Start session on all pages that include this
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- DATABASE CONNECTION ---
function getDbConnection() {
    static $conn = null; // Static connection to reuse
    if ($conn === null) {
        // Report errors for better debugging, especially connection issues
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            // Set charset for proper Persian/UTF8 support
            $conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            // Check if this is an API request or page load
            if (isset($_GET['action'])) {
                header('Content-Type: application/json');
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Database connection error. Check your config.php']);
                exit;
            } else {
                die("<div style='font-family: Vazirmatn, sans-serif; direction: rtl; padding: 20px; text-align: center;'><h1>خطا در اتصال به پایگاه داده</h1><p>لطفا اطلاعات اتصال به دیتابیس را در فایل config.php بررسی کنید.</p></div>");
            }
        }
    }
    return $conn;
}

// --- [جدید] تابع ثبت فعالیت ---
/**
 * یک فعالیت را در جدول activity_log ثبت می‌کند.
 *
 * @param string $action_type نوع عملیات (e.g., 'create_product', 'delete_invoice')
 * @param int|null $target_id شناسه آیتم مرتبط (e.g., product_id, invoice_id)
 * @param string $description توضیح خوانا از عملیات
 */
function logActivity($action_type, $target_id, $description) {
    try {
        $user_id = $_SESSION['user_id'] ?? 0; // 0 for system/unknown if session fails
        $user_name = $_SESSION['user_name'] ?? 'System';

        if ($user_id === 0) {
            return; // Don't log if user is not properly set
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("INSERT INTO activity_log (user_id, user_name, action_type, target_id, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issis", $user_id, $user_name, $action_type, $target_id, $description);
        $stmt->execute();
        $stmt->close();
    } catch (Exception $e) {
        // Log error to a file, but don't stop the main execution
        error_log("Failed to log activity: " . $e->getMessage());
    }
}
// --- پایان تابع ثبت فعالیت ---


// --- AUTHENTICATION UTILITIES ---

/**
 * Creates a SHA256 hash of the password.
 * @param string $password The plain text password.
 * @return string The SHA256 hash.
 */
function hashPassword($password) {
    $salt = 'darlene_account_salt_2024';
    return hash('sha256', $password . $salt);
}

/**
 * Verifies a password against the stored hash.
 * @param string $password The plain text password.
 * @param string $hash The stored hash.
 * @return bool True if password matches, false otherwise.
 */
function verifyPassword($password, $hash) {
    $salt = 'darlene_account_salt_2024';
    return hash('sha256', $password . $salt) === $hash;
}

/**
 * Checks if the user is logged in for a web page.
 * If not logged in, redirects to the login page (index.html).
 */
function checkAuthPage() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.html');
        exit;
    }
}

/**
 * Checks if the user is logged in for an API request.
 * If not logged in, sends a 401 Unauthorized JSON response.
 */
function checkAuthApi() {
    if (!isset($_SESSION['user_id'])) {
        header('Content-Type: application/json');
        http_response_code(401); // Unauthorized
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
        exit;
    }
}

/**
 * Logs the user out by destroying the session.
 */
function logout() {
    logActivity('logout', $_SESSION['user_id'] ?? 0, 'User logged out');
    
    $_SESSION = array();

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();
}

/**
 * Attempts to log in a user.
 * @param string $username
 * @param string $password
 * @return array ['success' => bool, 'message' => string]
 */
function attemptLogin($username, $password) {
    $conn = getDbConnection();
    
    $stmt = $conn->prepare("SELECT id, name, password_hash FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result(); 
    
    $login_success = false;
    $message = 'نام کاربری یا رمز عبور اشتباه است.';

    if ($stmt->num_rows === 1) {
        $user_id = null;
        $user_name = null;
        $stored_hash = null;
        $stmt->bind_result($user_id, $user_name, $stored_hash);
        $stmt->fetch();
        
        if (verifyPassword($password, $stored_hash)) {
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $user_name;
            $login_success = true;
            $message = 'ورود موفقیت‌آمیز بود.';
            
            // Log successful login
            // We log this *after* setting the session
            logActivity('login', $user_id, 'User logged in');
        }
    }
    
    $stmt->close();
    return ['success' => $login_success, 'message' => $message];
}

// --- Sanitize Input ---
function sanitizeInput($data) {
    $conn = getDbConnection();
    $data = trim($data);
    $data = stripslashes($data);
    $data = $conn->real_escape_string($data);
    return $data;
}

// --- Helper Functions for Data Formatting ---
// (formatCurrency and formatJalaliDate remain unchanged)
function formatCurrency($number, $decimals = 0) {
    $number = (float)$number;
    $formatted = number_format($number, $decimals, '.', ',');
    $formatted = str_replace(',', '،', $formatted);
    return $formatted . ' تومان';
}

function formatJalaliDate($isoDate) {
    return $isoDate; 
}