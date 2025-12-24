<?php
// account.darlene.ir/api/invoices.php

// فرض بر این است که $action, $input, و $conn از فایل والد (api.php) در دسترس هستند.

switch ($action) {
    // --- دریافت لیست فاکتورهای فروش ---
    case 'get_invoices':
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = ($page - 1) * $limit;
        
        $term = $_GET['term'] ?? '';
        $searchTerm = "%{$term}%";

        // استفاده از LEFT JOIN برای اطمینان از نمایش فاکتور حتی اگر حساب کاربری حذف شده باشد
        $query = "
            SELECT i.id, i.invoice_date, i.total_amount, i.type, a.name as account_name 
            FROM invoices i 
            LEFT JOIN accounts a ON i.account_id = a.id
            WHERE i.type = 'sale' AND (a.name LIKE ? OR i.id LIKE ?)
            ORDER BY i.invoice_date DESC, i.id DESC 
            LIMIT ? OFFSET ?";
            
        $stmt = $conn->prepare($query);
        if (!$stmt) {
             http_response_code(500);
             echo json_encode(['success' => false, 'message' => 'خطا در آماده‌سازی کوئری: ' . $conn->error]);
             break;
        }
        $stmt->bind_param("ssii", $searchTerm, $searchTerm, $limit, $offset);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $invoices = [];
        while ($row = $result->fetch_assoc()) {
            $invoices[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $invoices, 'page' => $page]);
        break;

    // --- ثبت/ویرایش فاکتور فروش ---
    case 'save_sale_invoice':
        $invoiceId = $input['id'] ?? null;
        $accountId = $input['accountId'] ?? null;
        $invoiceDate = $input['invoiceDate'] ?? date('Y-m-d');
        $totalAmount = $input['totalAmount'] ?? 0;
        $itemDetails = $input['itemDetails'] ?? [];

        if (!$accountId || empty($itemDetails)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'اطلاعات فاکتور ناقص است.']);
            break;
        }

        try {
            $conn->autocommit(FALSE); // شروع تراکنش

            if ($invoiceId) {
                // --- ویرایش: بازگرداندن موجودی کالاهای قبلی ---
                $oldItems = [];
                $oldItemsStmt = $conn->prepare("SELECT product_id, quantity FROM invoice_items WHERE invoice_id = ?");
                $oldItemsStmt->bind_param("i", $invoiceId); 
                $oldItemsStmt->execute();
                $resultOld = $oldItemsStmt->get_result();
                while ($row = $resultOld->fetch_assoc()) {
                    $oldItems[] = $row;
                }
                $oldItemsStmt->close();
                
                // آماده‌سازی کوئری آپدیت موجودی (بیرون حلقه برای پرفورمنس)
                $restoreStmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                foreach ($oldItems as $oldItem) {
                    $restoreStmt->bind_param("di", $oldItem['quantity'], $oldItem['product_id']);
                    $restoreStmt->execute();
                }
                $restoreStmt->close();
                
                // حذف اقلام قبلی
                $deleteItemsStmt = $conn->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
                $deleteItemsStmt->bind_param("i", $invoiceId); 
                $deleteItemsStmt->execute(); 
                $deleteItemsStmt->close();
                
                // آپدیت سربرگ فاکتور
                $stmt = $conn->prepare("UPDATE invoices SET account_id = ?, invoice_date = ?, total_amount = ? WHERE id = ?");
                $stmt->bind_param("isdi", $accountId, $invoiceDate, $totalAmount, $invoiceId);
                $stmt->execute(); 
                $stmt->close();
                
                $finalInvoiceId = $invoiceId;
                $message = 'فاکتور با موفقیت ویرایش شد.';
                $action_type = 'edit_sale_invoice';
            } else {
                // --- ایجاد: ثبت سربرگ جدید ---
                $stmt = $conn->prepare("INSERT INTO invoices (account_id, invoice_date, total_amount, type) VALUES (?, ?, ?, 'sale')");
                $stmt->bind_param("isd", $accountId, $invoiceDate, $totalAmount);
                $stmt->execute();
                $finalInvoiceId = $stmt->insert_id;
                $stmt->close();
                $message = 'فاکتور با موفقیت ثبت شد.';
                $action_type = 'create_sale_invoice';
            }

            // --- ثبت اقلام جدید و کسر موجودی ---
            // آماده‌سازی کوئری‌ها بیرون از حلقه
            $itemStmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
            $stockStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($itemDetails as $detail) {
                $item = $detail['item'];
                $itemTotal = $detail['total'];
                
                // iiddd: int, int, double(qty), double(price), double(total)
                $itemStmt->bind_param("iiddd", $finalInvoiceId, $item['productId'], $item['quantity'], $item['price'], $itemTotal);
                $itemStmt->execute();
                
                $stockStmt->bind_param("di", $item['quantity'], $item['productId']);
                $stockStmt->execute();
            }
            $itemStmt->close();
            $stockStmt->close();
            
            $conn->commit(); // تایید نهایی تراکنش
            
            if (function_exists('logActivity')) {
                logActivity($action_type, $finalInvoiceId, "Sale Invoice (ID: {$finalInvoiceId}) for account {$accountId} saved. Total: {$totalAmount}");
            }

            echo json_encode(['success' => true, 'message' => $message, 'invoiceId' => $finalInvoiceId]);

        } catch (Exception $e) {
            $conn->rollback(); // بازگشت در صورت خطا
            error_log("Error in save_sale_invoice: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در ثبت فاکتور: ' . $e->getMessage()]);
        } finally {
            $conn->autocommit(TRUE);
        }
        break;
    
    // --- دریافت لیست فاکتورهای خرید ---
    case 'get_purchase_invoices':
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = ($page - 1) * $limit;

        $term = $_GET['term'] ?? '';
        $searchTerm = "%{$term}%";

        $query = "
            SELECT i.id, i.invoice_date, i.total_amount, i.type, a.name as account_name 
            FROM invoices i 
            LEFT JOIN accounts a ON i.account_id = a.id
            WHERE i.type = 'purchase' AND (a.name LIKE ? OR i.id LIKE ?)
            ORDER BY i.invoice_date DESC, i.id DESC 
            LIMIT ? OFFSET ?";
            
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssii", $searchTerm, $searchTerm, $limit, $offset);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $invoices = [];
        while ($row = $result->fetch_assoc()) {
            $invoices[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $invoices, 'page' => $page]);
        break;

    // --- ثبت/ویرایش فاکتور خرید ---
    case 'save_purchase_invoice':
        $invoiceId = $input['id'] ?? null;
        $accountId = $input['accountId'] ?? null;
        $invoiceDate = $input['invoiceDate'] ?? date('Y-m-d');
        // مبلغ نهایی محاسبه شده توسط فرانت
        $totalAmount = $input['totalAmount'] ?? 0; 
        $itemDetails = $input['itemDetails'] ?? [];
        
        // داده‌های جدید (صرفاً جهت محاسبات منطقی سمت سرور، در دیتابیس ذخیره نمی‌شوند چون ستون ندارند)
        $paymentAmount = $input['paymentAmount'] ?? 0;
        $paymentSource = $input['paymentSource'] ?? ''; 

        if (!$accountId || empty($itemDetails)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'اطلاعات فاکتور ناقص است.']);
            break;
        }

        try {
            $conn->autocommit(FALSE);

            if ($invoiceId) {
                // --- ویرایش ---
                // ۱. بازگرداندن موجودی کالا (کم کردن موجودی چون قبلاً اضافه شده بود)
                $oldItems = [];
                $oldItemsStmt = $conn->prepare("SELECT product_id, quantity FROM invoice_items WHERE invoice_id = ?");
                $oldItemsStmt->bind_param("i", $invoiceId); 
                $oldItemsStmt->execute();
                $resultOld = $oldItemsStmt->get_result();
                while ($row = $resultOld->fetch_assoc()) {
                    $oldItems[] = $row;
                }
                $oldItemsStmt->close();
                
                $restoreStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                foreach ($oldItems as $oldItem) {
                    $restoreStmt->bind_param("di", $oldItem['quantity'], $oldItem['product_id']);
                    $restoreStmt->execute();
                }
                $restoreStmt->close();
                
                // ۲. حذف آیتم‌های قدیمی
                $deleteItemsStmt = $conn->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
                $deleteItemsStmt->bind_param("i", $invoiceId); 
                $deleteItemsStmt->execute(); 
                $deleteItemsStmt->close();
                
                // ۳. آپدیت خود فاکتور (بدون ستون توضیحات)
                $stmt = $conn->prepare("UPDATE invoices SET account_id = ?, invoice_date = ?, total_amount = ? WHERE id = ?");
                $stmt->bind_param("isdi", $accountId, $invoiceDate, $totalAmount, $invoiceId);
                $stmt->execute(); 
                $stmt->close();
                
                // نکته: در ویرایش، منطق مالی پیچیده‌ای وجود دارد (اصلاح پرداخت قبلی). 
                // چون ستون پرداخت نداریم، فرض می‌کنیم پرداخت جدیدی انجام نمی‌شود یا دستی مدیریت می‌شود.
                // اگر بخواهیم اختلاف پرداخت را اعمال کنیم نیاز به دانستن پرداخت قبلی است که نداریم.
                
                $finalInvoiceId = $invoiceId;
                $message = 'فاکتور خرید با موفقیت ویرایش شد.';
                $action_type = 'edit_purchase_invoice';
            } else {
                // --- ایجاد ---
                // [اصلاح شد] حذف ستون description/invoice_desc از کوئری چون وجود ندارد
                $stmt = $conn->prepare("INSERT INTO invoices (account_id, invoice_date, total_amount, type) VALUES (?, ?, ?, 'purchase')");
                $stmt->bind_param("isd", $accountId, $invoiceDate, $totalAmount);
                
                if ($stmt->execute()) {
                    $finalInvoiceId = $stmt->insert_id;
                    $stmt->close();
                    
                    // [منطق مالی ۱] کسر مبلغ پرداختی از صندوق/بانک
                    if ($paymentAmount > 0 && !empty($paymentSource)) {
                        $parts = explode('_', $paymentSource);
                        if (count($parts) === 2) {
                            $sourceType = $parts[0];
                            $sourceId = $parts[1];
                            $sourceTable = ($sourceType === 'fund') ? 'cash_funds' : 'bank_accounts';
                            
                            $payStmt = $conn->prepare("UPDATE $sourceTable SET balance = balance - ? WHERE id = ?");
                            if ($payStmt) {
                                $payStmt->bind_param("di", $paymentAmount, $sourceId);
                                $payStmt->execute();
                                $payStmt->close();
                            }
                        }
                    }

                    // [منطق مالی ۲] اعمال بدهی/طلب در حساب فروشنده (accounts)
                    // فرمول: مانده جدید = مانده قبلی + (پرداختی ما - مبلغ فاکتور)
                    // (پرداختی - مبلغ فاکتور) اگر مثبت باشد یعنی ما طلبکار شدیم، اگر منفی باشد یعنی بدهکار
                    // چون `initial_balance` معمولا برای "بدهی مشتری به ما" مثبت است، برای فروشنده باید برعکس رفتار کنیم یا استاندارد نگه داریم.
                    // استاندارد سیستم شما: مثبت = بدهکاری طرف به ما، منفی = بستانکاری طرف از ما.
                    // وقتی خرید می‌کنیم (فاکتور خرید)، ما به فروشنده بدهکار می‌شویم (سمت منفی).
                    // پس باید مبلغ فاکتور را از مانده کم کنیم، و مبلغ پرداختی را اضافه کنیم.
                    // یعنی: NewBalance = OldBalance + Payment - TotalAmount
                    
                    $balanceDiff = $paymentAmount - $totalAmount;
                    $accStmt = $conn->prepare("UPDATE accounts SET initial_balance = initial_balance + ? WHERE id = ?");
                    if ($accStmt) {
                        $accStmt->bind_param("di", $balanceDiff, $accountId);
                        $accStmt->execute();
                        $accStmt->close();
                    }

                } else {
                    throw new Exception("خطا در درج فاکتور: " . $stmt->error);
                }

                $message = 'فاکتور خرید با موفقیت ثبت شد.';
                $action_type = 'create_purchase_invoice';
            }

            // --- ثبت اقلام جدید و افزایش موجودی ---
            $itemStmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
            $stockStmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");

            foreach ($itemDetails as $detail) {
                $item = $detail['item']; 
                $itemTotal = $detail['total'];
                
                // [اصلاح شده] استفاده از productId
                $itemStmt->bind_param("iiddd", $finalInvoiceId, $item['productId'], $item['quantity'], $item['price'], $itemTotal);
                $itemStmt->execute();
                
                $stockStmt->bind_param("di", $item['quantity'], $item['productId']);
                $stockStmt->execute();
            }
            $itemStmt->close();
            $stockStmt->close();
            
            $conn->commit();
            
            if (function_exists('logActivity')) {
                logActivity($action_type, $finalInvoiceId, "Purchase Invoice (ID: {$finalInvoiceId}) saved. Paid: {$paymentAmount}");
            }
            
            echo json_encode(['success' => true, 'message' => $message, 'invoiceId' => $finalInvoiceId]);

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error in save_purchase_invoice: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در ثبت فاکتور خرید: ' . $e->getMessage()]);
        } finally {
            $conn->autocommit(TRUE);
        }
        break;
        
    // --- دریافت جزئیات یک فاکتور ---
    case 'get_invoice_details':
        $invoiceId = $_GET['id'] ?? null;
        if (!$invoiceId) {
            http_response_code(400); 
            echo json_encode(['success' => false, 'message' => 'شناسه فاکتور مشخص نشده است.']);
            break;
        }
        try {
            // [اصلاح شد] حذف description از SELECT چون وجود ندارد
            $stmt = $conn->prepare("SELECT id, account_id, invoice_date, total_amount, type FROM invoices WHERE id = ?");
            
            $stmt->bind_param("i", $invoiceId); 
            $stmt->execute();
            $stmt->bind_result($id, $account_id, $invoice_date, $total_amount, $type);
            
            if (!$stmt->fetch()) {
                http_response_code(404); 
                echo json_encode(['success' => false, 'message' => 'فاکتور یافت نشد.']);
                $stmt->close(); 
                break;
            }
            $stmt->close();

            $stmt = $conn->prepare("
                SELECT ii.product_id, ii.quantity, ii.unit_price, ii.total_price, p.name as product_name 
                FROM invoice_items ii 
                LEFT JOIN products p ON ii.product_id = p.id 
                WHERE ii.invoice_id = ?");
            $stmt->bind_param("i", $invoiceId); 
            $stmt->execute();
            $stmt->bind_result($product_id, $quantity, $unit_price, $total_price, $product_name);
            
            $items = [];
            while ($stmt->fetch()) {
                $items[] = [
                    'productId' => $product_id, 
                    'productName' => $product_name ?? 'نامشخص (حذف شده)', 
                    'quantity' => $quantity,
                    'price' => $unit_price, 
                    'total' => $total_price
                ];
            }
            $stmt->close();
            
            echo json_encode(['success' => true, 'data' => [
                'id' => $id, 
                'account_id' => $account_id,
                'invoice_date' => $invoice_date, 
                'total_amount' => $total_amount, 
                'type' => $type,
                'description' => '', // مقدار خالی برای سازگاری با فرانت
                'items' => $items
            ]]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در دریافت اطلاعات فاکتور: ' . $e->getMessage()]);
        }
        break;

    // --- حذف فاکتور ---
    case 'delete_invoice':
        $invoiceId = $input['id'] ?? null;
        if (!$invoiceId) {
            http_response_code(400); 
            echo json_encode(['success' => false, 'message' => 'شناسه فاکتور مشخص نشده است.']);
            break;
        }

        $conn->begin_transaction();
        try {
            // [اصلاح شد] حذف description از SELECT
            $stmt = $conn->prepare("SELECT type, total_amount, account_id FROM invoices WHERE id = ?");
            $stmt->bind_param("i", $invoiceId); 
            $stmt->execute();
            $stmt->bind_result($invoiceType, $invTotal, $invAccId);
            
            if (!$stmt->fetch()) {
                $stmt->close(); 
                $conn->rollback(); 
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'فاکتور یافت نشد.']);
                break;
            }
            $stmt->close();

            if ($invoiceType === 'purchase') {
                // چون ستون پرداخت نداریم، فرض می‌کنیم پرداخت ۰ بوده (حالت نسیه) برای اصلاح حساب.
                // موقع حذف: باید مبلغ فاکتور به حساب فروشنده برگردد (چون قبلاً کم شده بود)
                // قبلاً: Balance = Balance + (Payment - Total)
                // حالا حذف: Balance = Balance - (Payment - Total) => Balance = Balance + (Total - Payment)
                // با فرض Payment=0 => Balance = Balance + Total
                
                $accStmt = $conn->prepare("UPDATE accounts SET initial_balance = initial_balance + ? WHERE id = ?");
                if ($accStmt) {
                    $accStmt->bind_param("di", $invTotal, $invAccId);
                    $accStmt->execute();
                    $accStmt->close();
                }
            }

            // دریافت اقلام برای اصلاح موجودی
            $itemsStmt = $conn->prepare("SELECT product_id, quantity FROM invoice_items WHERE invoice_id = ?");
            $itemsStmt->bind_param("i", $invoiceId); 
            $itemsStmt->execute();
            $itemsStmt->bind_result($product_id, $quantity);
            
            $itemsToRestore = [];
            while ($itemsStmt->fetch()) {
                $itemsToRestore[] = ['product_id' => $product_id, 'quantity' => $quantity];
            }
            $itemsStmt->close();

            // آماده‌سازی کوئری آپدیت استوک قبل از حلقه
            if ($invoiceType == 'sale') {
                $updateStmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            } else {
                $updateStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            }

            foreach ($itemsToRestore as $item) {
                $updateStmt->bind_param("di", $item['quantity'], $item['product_id']);
                $updateStmt->execute();
            }
            $updateStmt->close();

            // حذف اقلام و خود فاکتور
            $stmt = $conn->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
            $stmt->bind_param("i", $invoiceId); 
            $stmt->execute(); 
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM invoices WHERE id = ?");
            $stmt->bind_param("i", $invoiceId); 
            $stmt->execute(); 
            $stmt->close();

            $conn->commit();
            
            if (function_exists('logActivity')) {
                logActivity("delete_invoice_{$invoiceType}", $invoiceId, "Invoice (ID: {$invoiceId}, Type: {$invoiceType}) was deleted.");
            }

            echo json_encode(['success' => true, 'message' => 'فاکتور با موفقیت حذف شد.']);

        } catch (Exception $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در حذف فاکتور: ' . $e->getMessage()]);
        }
        break;  
}