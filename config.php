<?php
// --- ERROR REPORTING (Disable in production) ---
ini_set('display_errors', 0);
ini_set('display_startup_errors', 1);

error_reporting(E_ALL);

// --- 1. DATABASE CONFIGURATION ---
// ** این بخش را با اطلاعات دیتابیس خود ویرایش کنید **
define('DB_HOST', 'localhost');
define('DB_NAME', 'darlene3_test'); // نام دیتابیسی که با فایل .sql ساختید
define('DB_USER', 'darlene3_test'); // یوزرنیم دیتابیس
define('DB_PASS', 'XN6BHAh-9g-C');   // پسورد دیتابیس

// --- 2. Application Settings ---
define('APP_NAME', 'نرم‌افزار حسابداری دارلِن');
?>