<?php
// This file is included from api.php
// It assumes $action, $input, and $conn are available.

function ensureInitialBalanceExists($conn) {
    try {
        $check = $conn->query("SHOW COLUMNS FROM accounts LIKE 'initial_balance'");
        if ($check && $check->num_rows == 0) {
            $conn->query("ALTER TABLE accounts ADD COLUMN initial_balance DECIMAL(15,0) DEFAULT 0 AFTER phone");
        }
    } catch (Exception $e) { }
}

switch ($action) {
    case 'get_accounts':
        try {
            $term = $_GET['term'] ?? '';
            $searchTerm = "%{$term}%";
            $typeFilter = $_GET['type'] ?? 'all';

            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            $offset = ($page - 1) * $limit;

            // [اصلاح شد] محاسبه آمار کلی (تعداد و جمع مانده) قبل از اعمال Limit
            // این کوئری باید دقیقاً همان شروط WHERE کوئری اصلی را داشته باشد
            $statsSql = "SELECT COUNT(*) as total_count, SUM(initial_balance) as total_balance FROM accounts WHERE name LIKE ?";
            $statsParams = [$searchTerm];
            $statsTypes = "s";

            if ($typeFilter !== 'all') {
                $statsSql .= " AND type = ?";
                $statsParams[] = $typeFilter;
                $statsTypes .= "s";
            }

            $statsStmt = $conn->prepare($statsSql);
            $statsStmt->bind_param($statsTypes, ...$statsParams);
            $statsStmt->execute();
            $statsStmt->bind_result($totalCount, $totalBalance);
            $statsStmt->fetch();
            $statsStmt->close();

            // دریافت لیست (با Limit)
            $columns = "id, name, type, phone, initial_balance, address, postal_code, birth_date, national_id, economic_code, more_info, image_path";
            
            if ($typeFilter !== 'all') {
                $sql = "SELECT $columns FROM accounts WHERE name LIKE ? AND type = ? ORDER BY id DESC LIMIT ? OFFSET ?";
                // تلاش اول
                try {
                    $stmt = $conn->prepare($sql);
                } catch (mysqli_sql_exception $e) {
                    if ($e->getCode() == 1054 || strpos($e->getMessage(), 'initial_balance') !== false) {
                        ensureInitialBalanceExists($conn);
                        $stmt = $conn->prepare($sql);
                    } else { throw $e; }
                }
                
                if (!$stmt) throw new Exception("خطای SQL: " . $conn->error);
                $stmt->bind_param("ssii", $searchTerm, $typeFilter, $limit, $offset);

            } else {
                $sql = "SELECT $columns FROM accounts WHERE name LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?";
                try {
                    $stmt = $conn->prepare($sql);
                } catch (mysqli_sql_exception $e) {
                    if ($e->getCode() == 1054 || strpos($e->getMessage(), 'initial_balance') !== false) {
                        ensureInitialBalanceExists($conn);
                        $stmt = $conn->prepare($sql);
                    } else { throw $e; }
                }

                if (!$stmt) throw new Exception("خطای SQL: " . $conn->error);
                $stmt->bind_param("sii", $searchTerm, $limit, $offset);
            }
            
            if (!$stmt->execute()) {
                if ($conn->errno == 1054) {
                    ensureInitialBalanceExists($conn);
                    $stmt->execute();
                } else {
                    throw new Exception("خطا در اجرا: " . $stmt->error);
                }
            }
            
            $stmt->store_result();
            $stmt->bind_result($id, $name, $type, $phone, $initial_balance, $address, $postal_code, $birth_date, $national_id, $economic_code, $more_info, $image_path);
            
            $accounts = [];
            while ($stmt->fetch()) {
                $accounts[] = [
                    'id' => $id, 
                    'name' => $name, 
                    'type' => $type, 
                    'phone' => $phone,
                    'initial_balance' => $initial_balance,
                    'address' => $address,
                    'postal_code' => $postal_code, 
                    'birth_date' => $birth_date,
                    'national_id' => $national_id, 
                    'economic_code' => $economic_code,
                    'more_info' => $more_info, 
                    'image_path' => $image_path
                ];
            }
            $stmt->close();
            
            // [اصلاح شد] ارسال stats همراه با داده‌ها
            echo json_encode([
                'success' => true, 
                'data' => $accounts, 
                'page' => $page,
                'stats' => [
                    'count' => $totalCount ?? 0,
                    'balance' => $totalBalance ?? 0
                ]
            ]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'save_account':
        try {
            $id = $input['id'] ?? null;
            $name = $input['name'] ?? '';
            $type = $input['type'] ?? 'customer';
            $phone = $input['phone'] ?? null;
            $initial_balance = $input['initial_balance'] ?? 0;
            $address = $input['address'] ?? null;
            $postal_code = $input['postal_code'] ?? null;
            $birth_date = $input['birth_date'] ?? null;
            $national_id = $input['national_id'] ?? null;
            $economic_code = $input['economic_code'] ?? null;
            $more_info = $input['more_info'] ?? null;
            $image_path = $input['image_path'] ?? null;

            if (empty($name)) throw new Exception('نام طرف حساب الزامی است.');
            if (empty($birth_date)) $birth_date = null;

            try {
                if ($id) {
                    $sql = "UPDATE accounts SET name=?, type=?, phone=?, initial_balance=?, address=?, postal_code=?, birth_date=?, national_id=?, economic_code=?, more_info=?, image_path=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssdsssssssi", $name, $type, $phone, $initial_balance, $address, $postal_code, $birth_date, $national_id, $economic_code, $more_info, $image_path, $id);
                    $actType = 'edit_account';
                } else {
                    $sql = "INSERT INTO accounts (name, type, phone, initial_balance, address, postal_code, birth_date, national_id, economic_code, more_info, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssdsssssss", $name, $type, $phone, $initial_balance, $address, $postal_code, $birth_date, $national_id, $economic_code, $more_info, $image_path);
                    $actType = 'create_account';
                }
                $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                 if ($e->getCode() == 1054 || strpos($e->getMessage(), 'initial_balance') !== false) {
                    ensureInitialBalanceExists($conn);
                    if ($id) {
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("sssdsssssssi", $name, $type, $phone, $initial_balance, $address, $postal_code, $birth_date, $national_id, $economic_code, $more_info, $image_path, $id);
                    } else {
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("sssdsssssss", $name, $type, $phone, $initial_balance, $address, $postal_code, $birth_date, $national_id, $economic_code, $more_info, $image_path);
                    }
                    $stmt->execute();
                 } else { throw $e; }
            }

            $targetId = $id ? $id : $conn->insert_id;
            if (function_exists('logActivity')) {
                logActivity($actType, $targetId, "Account '{$name}' ($type) was saved.");
            }
            
            echo json_encode(['success' => true, 'message' => ($id ? 'طرف حساب بروزرسانی شد.' : 'طرف حساب جدید ذخیره شد.')]);
            $stmt->close();

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'delete_account':
        try {
            $id = $input['id'] ?? null;
            if (!$id) throw new Exception('شناسه نامعتبر است.');

            $accName = 'Unknown';
            $nameStmt = $conn->prepare("SELECT name FROM accounts WHERE id = ?");
            if ($nameStmt) {
                $nameStmt->bind_param("i", $id);
                $nameStmt->execute();
                $nameStmt->bind_result($accName);
                $nameStmt->fetch();
                $nameStmt->close();
            }

            $stmt = $conn->prepare("DELETE FROM accounts WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            if (function_exists('logActivity')) logActivity('delete_account', $id, "Account '{$accName}' was deleted.");
            
            echo json_encode(['success' => true, 'message' => 'طرف حساب حذف شد.']);
            $stmt->close();

        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1451) {
                echo json_encode(['success' => false, 'message' => 'این طرف حساب دارای سوابق مالی است و قابل حذف نیست.']);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'خطای دیتابیس: ' . $e->getMessage()]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
case 'get_account_details':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'شناسه طرف حساب الزامی است.']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT * FROM accounts WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $account = $result->fetch_assoc();
        $stmt->close();
        
        if ($account) {
            echo json_encode(['success' => true, 'data' => $account]);
        } else {
            echo json_encode(['success' => false, 'message' => 'طرف حساب یافت نشد.']);
        }
        break;
    case 'batch_import_accounts':
        try {
            $accounts = $input['accounts'] ?? [];
            if (empty($accounts)) throw new Exception('لیست خالی است.');

            $conn->begin_transaction();
            ensureInitialBalanceExists($conn);

            $stmt = $conn->prepare("INSERT INTO accounts (name, type, phone, initial_balance, address, postal_code, national_id, economic_code, more_info) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $count = 0;
            foreach ($accounts as $acc) {
                $name = $acc['name'];
                if (empty($name)) continue;
                
                $type = $acc['type'] ?? 'customer';
                $phone = $acc['phone'] ?? null;
                $bal = $acc['initial_balance'] ?? 0;
                $addr = $acc['address'] ?? null;
                $postal = $acc['postal_code'] ?? null;
                $nid = $acc['national_id'] ?? null;
                $eco = $acc['economic_code'] ?? null;
                $info = $acc['more_info'] ?? null;

                $stmt->bind_param("sssdsssss", $name, $type, $phone, $bal, $addr, $postal, $nid, $eco, $info);
                $stmt->execute();
                $count++;
            }
            $stmt->close();
            $conn->commit();
            
            if (function_exists('logActivity')) logActivity('batch_import_accounts', $count, "Imported $count accounts.");
            
            echo json_encode(['success' => true, 'message' => "$count طرف حساب اضافه شد."]);

        } catch (Exception $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در ایمپورت: ' . $e->getMessage()]);
        }
        break;
}