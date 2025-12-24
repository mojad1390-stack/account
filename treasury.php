<?php
// This file is included from api.php

if (!headers_sent()) {
    header('Content-Type: application/json');
}

if (!isset($conn)) {
    $conn = getDbConnection();
}

$type = $_GET['type'] ?? $input['type'] ?? '';

// [اصلاح مهم] اگر اکشن مربوط به دسته‌بندی‌هاست، تایپ را به صورت خودکار تنظیم کن تا از خطای اعتبارسنجی جلوگیری شود
if (in_array($action, ['get_expense_categories', 'save_expense_category', 'delete_expense_category'])) {
    $type = 'categories';
}

$validTypes = ['expenses', 'checks', 'funds', 'banks', 'categories'];

if (!in_array($type, $validTypes)) {
    echo json_encode(['success' => false, 'message' => 'نوع درخواست نامعتبر است.']);
    exit;
}

$tableMap = [
    'expenses' => 'expenses', 
    'checks' => 'checks', 
    'funds' => 'cash_funds', 
    'banks' => 'bank_accounts',
    'categories' => 'expense_categories'
];

// [اصلاح] استفاده از ?? برای جلوگیری از خطای Undefined Index
$table = $tableMap[$type] ?? null;

switch ($action) {
    case 'get_treasury_items':
        $term = $_GET['term'] ?? '';
        $searchTerm = "%{$term}%";
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $whereSql = "WHERE 1=1";
        $params = [];
        $types = "";

        if ($type == 'expenses') { 
            // [اصلاح] اضافه شدن JOIN با جدول expense_categories برای دریافت نام دسته
            $sql = "SELECT e.*, 
                           c.name as category_name,
                           CASE 
                               WHEN e.source_type = 'fund' THEN f.name 
                               WHEN e.source_type = 'bank' THEN b.bank_name 
                               ELSE NULL 
                           END as source_name
                    FROM expenses e
                    LEFT JOIN expense_categories c ON e.category_id = c.id
                    LEFT JOIN cash_funds f ON e.source_type = 'fund' AND e.source_id = f.id
                    LEFT JOIN bank_accounts b ON e.source_type = 'bank' AND e.source_id = b.id
                    WHERE e.title LIKE ? ORDER BY e.id DESC LIMIT ? OFFSET ?";
            
            
            $countSql = "SELECT COUNT(*) as total_count, SUM(amount) as total_amount FROM expenses WHERE title LIKE ?";
            
            // اجرای کوئری شمارش
            $stmtCount = $conn->prepare($countSql);
            $stmtCount->bind_param("s", $searchTerm);
            $stmtCount->execute();
            $statsResult = $stmtCount->get_result()->fetch_assoc();
            $stmtCount->close();

            // اجرای کوئری اصلی
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sii", $searchTerm, $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            $items = $result->fetch_all(MYSQLI_ASSOC);

        } else {
            // [اصلاح] جلوگیری از اجرا برای دسته‌بندی‌ها در این بخش
            if ($type == 'categories') {
                echo json_encode(['success' => false, 'message' => 'Invalid endpoint for categories']);
                exit;
            }

            // منطق قبلی برای سایر تب‌ها
            if ($type == 'checks') { 
                $whereSql .= " AND (payer LIKE ? OR payee LIKE ?)"; 
                $params[] = $searchTerm; 
                $params[] = $searchTerm; 
                $types .= "ss"; 
            } elseif ($type == 'banks') { 
                $whereSql .= " AND bank_name LIKE ?"; 
                $params[] = $searchTerm; 
                $types .= "s"; 
            } else { 
                $whereSql .= " AND name LIKE ?"; 
                $params[] = $searchTerm; 
                $types .= "s"; 
            }

            $sumColumn = ($type == 'checks') ? 'amount' : 'balance';
            
            $statsSql = "SELECT COUNT(*) as total_count, SUM($sumColumn) as total_amount FROM {$table} {$whereSql}";
            $statsStmt = $conn->prepare($statsSql);
            if ($params) $statsStmt->bind_param($types, ...$params);
            $statsStmt->execute();
            $statsResult = $statsStmt->get_result()->fetch_assoc();
            $statsStmt->close();

            $sql = "SELECT * FROM {$table} {$whereSql} ORDER BY id DESC LIMIT ? OFFSET ?";
            $params[] = $limit; 
            $params[] = $offset; 
            $types .= "ii";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $items = $result->fetch_all(MYSQLI_ASSOC);
        }
        
        echo json_encode([
            'success' => true, 
            'data' => $items,
            'stats' => [
                'count' => $statsResult['total_count'] ?? 0,
                'sum' => $statsResult['total_amount'] ?? 0
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        
        if(isset($stmt)) $stmt->close();
        break;

    case 'get_treasury_details':
        $id = $_GET['id'];
        
        if ($type == 'expenses') {
             // [اصلاح] اضافه شدن JOIN برای دریافت نام دسته در جزئیات تکی
             $stmt = $conn->prepare("SELECT e.*, 
                           c.name as category_name,
                           CASE 
                               WHEN e.source_type = 'fund' THEN f.name 
                               WHEN e.source_type = 'bank' THEN b.bank_name 
                               ELSE NULL 
                           END as source_name
                    FROM expenses e
                    LEFT JOIN expense_categories c ON e.category_id = c.id
                    LEFT JOIN cash_funds f ON e.source_type = 'fund' AND e.source_id = f.id
                    LEFT JOIN bank_accounts b ON e.source_type = 'bank' AND e.source_id = b.id
                    WHERE e.id = ?");
        } else {
             $stmt = $conn->prepare("SELECT * FROM {$table} WHERE id = ?");
        }
        
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        break;

    case 'save_treasury_item':
        // ... (کدهای ذخیره سازی بدون تغییر باقی می‌مانند چون منطق PHP درست است و مشکل در JS بود) ...
        $id = $input['id'] ?? null;
        $image_path = $input['image_path'] ?? null;
        $desc = $input['description'] ?? '';
        $stmt = false;

        try {
            if ($type == 'expenses') {
                $title = $input['title'] ?? 'بدون عنوان';
                $amount = !empty($input['amount']) ? $input['amount'] : 0;
                $date = !empty($input['expense_date']) ? $input['expense_date'] : date('Y-m-d H:i:s');
                $catId = !empty($input['category_id']) ? $input['category_id'] : null;
                $dateFrom = !empty($input['date_from']) ? $input['date_from'] : null;
                $dateTo = !empty($input['date_to']) ? $input['date_to'] : null;
                
                $sourceType = ($input['source_type'] === 'none') ? null : $input['source_type'];
                $sourceId = !empty($input['source_id']) ? $input['source_id'] : null;
				if (!is_numeric($amount) || $amount <= 0) {
					echo json_encode(['success' => false, 'message' => 'مبلغ هزینه باید عددی مثبت و بزرگتر از صفر باشد.']);
					exit;
				}
                if ($id) {
                    $oldQuery = $conn->query("SELECT amount, source_type, source_id FROM expenses WHERE id = $id");
                    $oldData = $oldQuery->fetch_assoc();

                    $stmt = $conn->prepare("UPDATE expenses SET title=?, amount=?, expense_date=?, image_path=?, description=?, category_id=?, date_from=?, date_to=?, source_type=?, source_id=? WHERE id=?");
                    if ($stmt) $stmt->bind_param("sdsssisssii", $title, $amount, $date, $image_path, $desc, $catId, $dateFrom, $dateTo, $sourceType, $sourceId, $id);
                    
                    if ($stmt && $stmt->execute()) {
                        if ($oldData && $oldData['source_type'] && $oldData['source_type'] !== 'none' && $oldData['source_id']) {
                            $oldTable = ($oldData['source_type'] == 'fund') ? 'cash_funds' : 'bank_accounts';
                            $revertStmt = $conn->prepare("UPDATE $oldTable SET balance = balance + ?, total_out = total_out - ? WHERE id = ?");
                            if ($revertStmt) {
                                $revertStmt->bind_param("ddi", $oldData['amount'], $oldData['amount'], $oldData['source_id']);
                                $revertStmt->execute();
                                $revertStmt->close();
                            }
                        }
                        if ($sourceType && $sourceId) {
                            $newTable = ($sourceType == 'fund') ? 'cash_funds' : 'bank_accounts';
                            $applyStmt = $conn->prepare("UPDATE $newTable SET balance = balance - ?, total_out = total_out + ? WHERE id = ?");
                            if ($applyStmt) {
                                $applyStmt->bind_param("ddi", $amount, $amount, $sourceId);
                                $applyStmt->execute();
                                $applyStmt->close();
                            }
                        }
                        echo json_encode(['success' => true, 'message' => 'هزینه ویرایش شد.']);
                        $stmt->close();
                        exit;
                    }
                } else {
                    $stmt = $conn->prepare("INSERT INTO expenses (title, amount, expense_date, image_path, description, category_id, date_from, date_to, source_type, source_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) $stmt->bind_param("sdsssisssi", $title, $amount, $date, $image_path, $desc, $catId, $dateFrom, $dateTo, $sourceType, $sourceId);
                    
                    if ($stmt && $stmt->execute()) {
                        if ($sourceType && $sourceId) {
                            $targetTable = ($sourceType == 'fund') ? 'cash_funds' : 'bank_accounts';
                            $updateBal = $conn->prepare("UPDATE $targetTable SET balance = balance - ?, total_out = total_out + ? WHERE id = ?");
                            if ($updateBal) {
                                $updateBal->bind_param("ddi", $amount, $amount, $sourceId);
                                $updateBal->execute();
                                $updateBal->close();
                            }
                        }
                        echo json_encode(['success' => true, 'message' => 'هزینه ثبت شد.']);
                        $stmt->close();
                        exit;
                    }
                }
            } elseif ($type == 'checks') {
                $checkType = $input['check_type'] ?? 'pay';
                $payer = $input['payer'] ?? '';
                $payee = $input['payee'] ?? '';
                $amount = !empty($input['amount']) ? $input['amount'] : 0;
                $due = !empty($input['due_date']) ? $input['due_date'] : date('Y-m-d');
                $status = $input['status'] ?? 'pending';
				if (!is_numeric($amount) || $amount <= 0) {
					echo json_encode(['success' => false, 'message' => 'مبلغ چک باید عددی مثبت باشد.']);
					exit;
				}
                if ($id) {
                    $stmt = $conn->prepare("UPDATE checks SET type=?, payer=?, payee=?, amount=?, due_date=?, status=?, image_path=?, description=? WHERE id=?");
                    if ($stmt) $stmt->bind_param("sssdssssi", $checkType, $payer, $payee, $amount, $due, $status, $image_path, $desc, $id);
                } else {
                    $stmt = $conn->prepare("INSERT INTO checks (type, payer, payee, amount, due_date, status, image_path, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) $stmt->bind_param("sssdssss", $checkType, $payer, $payee, $amount, $due, $status, $image_path, $desc);
                }
            } elseif ($type == 'funds') {
                $name = $input['name'] ?? 'صندوق';
                $balance = !empty($input['balance']) ? $input['balance'] : 0;
                if ($id) {
                    $stmt = $conn->prepare("UPDATE cash_funds SET name=?, balance=?, image_path=?, description=? WHERE id=?");
                    $stmt->bind_param("sdssi", $name, $balance, $image_path, $desc, $id);
                } else {
                    $stmt = $conn->prepare("INSERT INTO cash_funds (name, balance, image_path, description) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("sdss", $name, $balance, $image_path, $desc);
                }
            } elseif ($type == 'banks') {
                $name = $input['bank_name'] ?? 'بانک';
                $accNum = $input['account_number'] ?? '';
                $balance = !empty($input['balance']) ? $input['balance'] : 0;
                if ($id) {
                    $stmt = $conn->prepare("UPDATE bank_accounts SET bank_name=?, account_number=?, balance=?, image_path=?, description=? WHERE id=?");
                    $stmt->bind_param("ssdssi", $name, $accNum, $balance, $image_path, $desc, $id);
                } else {
                    $stmt = $conn->prepare("INSERT INTO bank_accounts (bank_name, account_number, balance, image_path, description) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssdss", $name, $accNum, $balance, $image_path, $desc);
                }
            }

            if (!$stmt) throw new Exception("خطا در آماده‌سازی کوئری: " . $conn->error);
            if ($stmt->execute()) echo json_encode(['success' => true, 'message' => 'ذخیره شد.']);
            else echo json_encode(['success' => false, 'message' => 'خطا در اجرا: ' . $stmt->error]);
            $stmt->close();

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'delete_treasury_item':
        $id = $input['id'];
        
        if ($type == 'expenses') {
            $stmt = $conn->prepare("SELECT amount, source_type, source_id FROM expenses WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $oldData = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($oldData && $oldData['source_type'] && $oldData['source_type'] !== 'none' && $oldData['source_id']) {
                $oldTable = ($oldData['source_type'] == 'fund') ? 'cash_funds' : 'bank_accounts';
                $revertStmt = $conn->prepare("UPDATE $oldTable SET balance = balance + ?, total_out = total_out - ? WHERE id = ?");
                if ($revertStmt) {
                    $revertStmt->bind_param("ddi", $oldData['amount'], $oldData['amount'], $oldData['source_id']);
                    $revertStmt->execute();
                    $revertStmt->close();
                }
            }
        }

        $stmt = $conn->prepare("DELETE FROM {$table} WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) echo json_encode(['success' => true]);
        else echo json_encode(['success' => false, 'message' => $stmt->error]);
        
        $stmt->close();
        break;

    // --- مدیریت دسته‌بندی‌ها (جدید) ---
    case 'get_expense_categories':
        $result = $conn->query("SELECT * FROM expense_categories ORDER BY id DESC");
        $cats = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $cats], JSON_UNESCAPED_UNICODE);
        break;

    case 'save_expense_category':
        $id = $input['id'] ?? null;
        $name = $input['name'] ?? '';
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'نام دسته الزامی است.']);
            exit;
        }

        if ($id) {
            $stmt = $conn->prepare("UPDATE expense_categories SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO expense_categories (name) VALUES (?)");
            $stmt->bind_param("s", $name);
        }

        if ($stmt->execute()) echo json_encode(['success' => true, 'message' => 'دسته ذخیره شد.']);
        else echo json_encode(['success' => false, 'message' => $conn->error]);
        $stmt->close();
        break;

    case 'delete_expense_category':
        $id = $input['id'];
        // بررسی استفاده از دسته
        $check = $conn->prepare("SELECT COUNT(*) as count FROM expenses WHERE category_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $cnt = $check->get_result()->fetch_assoc()['count'];
        $check->close();

        if ($cnt > 0) {
            echo json_encode(['success' => false, 'message' => 'این دسته در هزینه‌ها استفاده شده و قابل حذف نیست.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM expense_categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) echo json_encode(['success' => true, 'message' => 'دسته حذف شد.']);
        else echo json_encode(['success' => false, 'message' => $conn->error]);
        $stmt->close();
        break;
}