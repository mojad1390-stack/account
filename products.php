<?php
// This file is included from api.php
// It assumes $action, $input, and $conn are available.

switch ($action) {
    // --- Product Actions ---
    case 'get_products':
        $term = $_GET['term'] ?? '';
        $searchTerm = "%{$term}%";
        
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20; 
        $offset = ($page - 1) * $limit;

        // محاسبه تعداد کل نتایج
        $statsSql = "SELECT COUNT(*) as total_count FROM products WHERE name LIKE ?";
        $statsStmt = $conn->prepare($statsSql);
        $statsStmt->bind_param("s", $searchTerm);
        $statsStmt->execute();
        $statsStmt->bind_result($totalCount);
        $statsStmt->fetch();
        $statsStmt->close();

        // کوئری اصلی دریافت کالاها
        $query = "SELECT p.id, p.name, p.stock, p.prices, p.code, p.category_id, p.unit_id, p.purchase_price, p.more_info, p.invoice_description, p.barcode, p.image_path, u.name as unit_name 
                  FROM products p 
                  LEFT JOIN units u ON p.unit_id = u.id
                  WHERE p.name LIKE ? 
                  ORDER BY p.id DESC 
                  LIMIT ? OFFSET ?";
                  
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sii", $searchTerm, $limit, $offset);
        $stmt->execute();
        
        $stmt->store_result();
        
        $stmt->bind_result(
            $id, $name, $stock, $prices, 
            $code, $categoryId, $unitId, $purchasePrice, $moreInfo, 
            $invoiceDescription, $barcode, $imagePath, $unitName
        );
        
        $products = [];
        while ($stmt->fetch()) {
            $products[] = [
                'id' => $id, 'name' => $name, 'stock' => $stock,
                'prices' => json_decode($prices, true), 'code' => $code, 'category_id' => $categoryId,
                'unit_id' => $unitId, 'purchase_price' => $purchasePrice, 'more_info' => $moreInfo,
                'invoice_description' => $invoiceDescription, 'barcode' => $barcode, 'image_path' => $imagePath,
                'unit_name' => $unitName
            ];
        }
        $stmt->close();
        
        echo json_encode([
            'success' => true, 
            'data' => $products, 
            'page' => $page,
            'stats' => ['count' => $totalCount ?? 0]
        ]);
        break;

    // [جدید] دریافت جزئیات یک کالا برای ویرایش
    case 'get_product_details':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'شناسه کالا الزامی است.']);
            exit;
        }
        
        $query = "SELECT p.id, p.name, p.stock, p.prices, p.code, p.category_id, p.unit_id, p.purchase_price, p.more_info, p.invoice_description, p.barcode, p.image_path, u.name as unit_name 
                  FROM products p 
                  LEFT JOIN units u ON p.unit_id = u.id
                  WHERE p.id = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($id, $name, $stock, $prices, $code, $categoryId, $unitId, $purchasePrice, $moreInfo, $invoiceDescription, $barcode, $imagePath, $unitName);
        
        if ($stmt->fetch()) {
             $product = [
                'id' => $id, 'name' => $name, 'stock' => $stock,
                'prices' => json_decode($prices, true), 'code' => $code, 'category_id' => $categoryId,
                'unit_id' => $unitId, 'purchase_price' => $purchasePrice, 'more_info' => $moreInfo,
                'invoice_description' => $invoiceDescription, 'barcode' => $barcode, 'image_path' => $imagePath,
                'unit_name' => $unitName
            ];
            echo json_encode(['success' => true, 'data' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'کالا یافت نشد.']);
        }
        $stmt->close();
        break;

    case 'save_product':
        $productId = $input['id'] ?? null;
        $name = $input['name'] ?? '';
        $stock = $input['stock'] ?? 0;
        $prices = json_encode($input['prices'] ?? []);
        $code = $input['code'] ?? null;
        $categoryId = $input['category_id'] ?? null;
        $unitId = $input['unit_id'] ?? null;
        $purchasePrice = $input['purchase_price'] ?? 0.00;
        $moreInfo = $input['more_info'] ?? null;
        $invoiceDescription = $input['invoice_description'] ?? null;
        $barcode = $input['barcode'] ?? null;
        $imagePath = $input['image_path'] ?? null;

        if ($categoryId === '') $categoryId = null;
        if ($unitId === '') $unitId = null;

        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'نام کالا نمی‌تواند خالی باشد.']);
            break;
        }

         if ($productId) {
            // آپدیت کالا
            $query = "UPDATE products SET 
                        name = ?, prices = ?, code = ?, category_id = ?, unit_id = ?, 
                        purchase_price = ?, more_info = ?, invoice_description = ?, 
                        barcode = ?, image_path = ? 
                      WHERE id = ?";
            $stmt = $conn->prepare($query);
            
            $stmt->bind_param(
                "sssiidssssi", 
                $name, $prices, $code, $categoryId, $unitId, 
                $purchasePrice, $moreInfo, $invoiceDescription, 
                $barcode, $imagePath, $productId
            );
            $message = 'کالا با موفقیت به‌روزرسانی شد.';
            $action_type = 'edit_product';
            $log_target_id = $productId;
        } else {
            // درج کالا
            $query = "INSERT INTO products (
                        name, stock, 
                        prices, code, category_id, unit_id, 
                        purchase_price, more_info, invoice_description, 
                        barcode, image_path
                      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            
            $stmt->bind_param(
                "sdssiidssss",
                $name, $stock, 
                $prices, $code, $categoryId, $unitId, 
                $purchasePrice, $moreInfo, $invoiceDescription, 
                $barcode, $imagePath
            );
            $message = 'کالا با موفقیت اضافه شد.';
            $action_type = 'create_product';
            $log_target_id = null; 
        }

        try {
            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }
            if ($action_type === 'create_product') {
                $log_target_id = $conn->insert_id;
            }
            $stmt->close();
            
            if (function_exists('logActivity')) {
                logActivity($action_type, $log_target_id, "Product '{$name}' (ID: {$log_target_id}) was saved.");
            }
            
            echo json_encode(['success' => true, 'message' => $message]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در ذخیره کالا: ' . $e->getMessage()]);
        }
        break;

    case 'delete_product':
        $productId = $input['id'] ?? null;
        if (!$productId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'شناسه کالا مشخص نشده است.']);
            break;
        }

        $product_name = 'Unknown';
        $nameStmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
        $nameStmt->bind_param("i", $productId);
        $nameStmt->execute();
        $nameStmt->bind_result($product_name);
        $nameStmt->fetch();
        $nameStmt->close();

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $productId);

        try {
            $stmt->execute();
            $stmt->close();
            if (function_exists('logActivity')) {
                logActivity('delete_product', $productId, "Product '{$product_name}' (ID: {$productId}) was deleted.");
            }
            echo json_encode(['success' => true, 'message' => 'کالا با موفقیت حذف شد.']);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1451) {
                 echo json_encode(['success' => false, 'message' => 'خطا: این کالا در فاکتورها استفاده شده و قابل حذف نیست.']);
            } else {
                 echo json_encode(['success' => false, 'message' => 'خطا در حذف کالا: ' . $e->getMessage()]);
            }
        }
        break;

    case 'batch_import_products':
        $products = $input['products'] ?? [];
        if (empty($products)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'هیچ کالایی برای افزودن ارسال نشده است.']);
            break;
        }

        $conn->begin_transaction();
        try {
            $query = "INSERT INTO products (
                        name, 
                        stock, 
                        prices, code, purchase_price, 
                        barcode, more_info, invoice_description
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            
            $importedCount = 0;
            foreach ($products as $p) {
                $name = $p['name'] ?? null;
                if (empty($name) || !isset($p['stock']) || $p['stock'] === '') {
                    continue; 
                }
                
                $stock = $p['stock'] ?? 0;
                $prices = json_encode($p['prices'] ?? []);
                $code = $p['code'] ?? null;
                $purchasePrice = $p['purchase_price'] ?? 0.00;
                $barcode = $p['barcode'] ?? null;
                $moreInfo = $p['more_info'] ?? null;
                $invoiceDescription = $p['invoice_description'] ?? null;

                $stmt->bind_param(
                    "sdssdsss",
                    $name,
                    $stock,
                    $prices, $code, $purchasePrice,
                    $barcode, $moreInfo, $invoiceDescription
                );
                $stmt->execute();
                $importedCount++;
            }
            
            $stmt->close();
            $conn->commit();

            if (function_exists('logActivity')) {
                logActivity('batch_import_products', $importedCount, "Batch imported {$importedCount} products via Excel.");
            }

            echo json_encode(['success' => true, 'message' => "تعداد {$importedCount} کالا با موفقیت اضافه شد."]);

        } catch (Exception $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'خطا در افزودن دسته‌ای کالاها: ' . $e->getMessage()]);
        }
        break;
}