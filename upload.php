<?php
// این فایل از api.php فراخوانی می‌شود
// و فرض می‌کند که core.php و checkAuthApi() قبلاً اجرا شده‌اند.

// مقصد آپلود (پوشه‌ای که در ریشه پروژه ساختید)
$upload_dir = __DIR__ . '/../uploads/';
// URL پایه برای دسترسی به فایل‌ها از طریق مرورگر
$base_url = 'uploads/'; // فرض می‌کنیم پوشه آپلود در ریشه قابل دسترسی است

// اطمینان از وجود پوشه آپلود
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطا: امکان ایجاد پوشه آپلود وجود ندارد.']);
        exit;
    }
}
// اطمینان از قابل نوشتن بودن پوشه
if (!is_writable($upload_dir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطا: پوشه آپلود قابل نوشتن نیست.']);
    exit;
}

if (isset($_FILES['product_image'])) {
    $file = $_FILES['product_image'];

    // بررسی خطاهای آپلود
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'خطا در آپلود فایل.']);
        exit;
    }

    // بررسی نوع فایل (MIME type)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);
    // لیست مجاز MIME types (شامل PDF طبق درخواست)
    $allowed_mime_types = ['image/jpeg', 'image/png', 'application/pdf', 'image/webp'];

    if (!in_array($mime_type, $allowed_mime_types)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'فرمت فایل مجاز نیست. فقط (JPG, PNG, PDF, WebP).']);
        exit;
    }

    // بررسی دقیق پسوند فایل (امنیت بیشتر)
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf', 'webp'];

    if (!in_array($file_extension, $allowed_extensions)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'پسوند فایل مجاز نیست.']);
        exit;
    }

    // بررسی حجم فایل (مثلاً 5 مگابایت)
    if ($file['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'حجم فایل بیش از حد مجاز (5MB) است.']);
        exit;
    }

    // ایجاد نام منحصر به فرد برای فایل
    // از متغیر $file_extension که در بالا اعتبارسنجی شد استفاده می‌کنیم
    $safe_filename = uniqid('prod_') . '.' . $file_extension;
    $target_path = $upload_dir . $safe_filename;
    
    // انتقال فایل به مقصد
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $public_path = $base_url . $safe_filename;
        echo json_encode(['success' => true, 'path' => $public_path]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطا در ذخیره‌سازی فایل در سرور.']);
    }

} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'هیچ فایلی برای آپلود ارسال نشده است.']);
}