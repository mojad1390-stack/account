<?php
// این فایل از api.php فراخوانی می‌شود
// و فرض می‌کند که core.php و checkAuthApi() قبلاً اجرا شده‌اند.

$upload_dir = __DIR__ . '/../uploads/';
$base_url = 'uploads/'; // URL پایه برای دسترسی از مرورگر
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$images = [];

try {
    if (is_dir($upload_dir)) {
        $files = scandir($upload_dir);
        if ($files === false) {
             throw new Exception('امکان خواندن پوشه آپلود وجود ندارد.');
        }
        
        foreach ($files as $file) {
            $file_path = $upload_dir . $file;
            $file_ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            
            // فقط فایل‌ها را در نظر بگیر و '.' و '..' را نادیده بگیر
            if (is_file($file_path) && in_array($file_ext, $allowed_extensions)) {
                $images[] = $base_url . $file; // مسیر عمومی را برگردان
            }
        }
        
        // مرتب‌سازی بر اساس جدیدترین فایل‌ها (اگر سرور از filemtime پشتیبانی کند)
        // در غیر این صورت، بر اساس نام مرتب می‌شوند
        usort($images, function($a, $b) use ($upload_dir) {
            $file_a = $upload_dir . basename($a);
            $file_b = $upload_dir . basename($b);
            // بررسی وجود فایل قبل از خواندن زمان
            if (file_exists($file_a) && file_exists($file_b)) {
                return filemtime($file_b) - filemtime($file_a); // sort descending
            }
            return 0;
        });

    } else {
        // اگر پوشه آپلود وجود نداشته باشد، خطایی برنگردان، فقط لیست خالی بده
        // throw new Exception('پوشه آپلود یافت نشد.');
    }
    
    echo json_encode(['success' => true, 'data' => $images]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}