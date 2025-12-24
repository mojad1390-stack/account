<?php
// This file is included from api.php
// It assumes $action, $input, and $conn are available.

switch ($action) {
    // --- Product Category Actions ---
    case 'get_product_categories':
        $stmt = $conn->prepare("SELECT id, name FROM product_categories ORDER BY name");
        $stmt->execute();
        $stmt->bind_result($id, $name);
        $categories = [];
        while ($stmt->fetch()) {
            $categories[] = ['id' => $id, 'name' => $name];
        }
        $stmt->close();
        echo json_encode(['success' => true, 'data' => $categories]);
        break;
        
    case 'get_units':
        $stmt = $conn->prepare("SELECT id, name, symbol FROM units ORDER BY name");
        $stmt->execute();
        $stmt->bind_result($id, $name, $symbol);
        $units = [];
        while ($stmt->fetch()) {
            $units[] = ['id' => $id, 'name' => $name, 'symbol' => $symbol];
        }
        $stmt->close();
        echo json_encode(['success' => true, 'data' => $units]);
        break;

    case 'save_product_category':
        $categoryId = $input['id'] ?? null;
        $name = $input['name'] ?? '';
        $parentId = $input['parent_id'] ?? null;

        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'نام گروه کالایی نمی‌تواند خالی باشد.']);
            break;
        }

        if ($categoryId) {
            $stmt = $conn->prepare("UPDATE product_categories SET name = ?, parent_id = ? WHERE id = ?");
            $stmt->bind_param("sii", $name, $parentId, $categoryId);
            $message = 'گروه کالایی با موفقیت به‌روزرسانی شد.';
        } else {
            $stmt = $conn->prepare("INSERT INTO product_categories (name, parent_id) VALUES (?, ?)");
            $stmt->bind_param("si", $name, $parentId);
            $message = 'گروه کالایی با موفقیت اضافه شد.';
        }

        if ($stmt->execute()) {
            $newCategoryId = $categoryId ?: $stmt->insert_id;
            $stmt->close();
            echo json_encode(['success' => true, 'message' => $message, 'id' => $newCategoryId]);
        } else {
            $stmt->close();
            echo json_encode(['success' => false, 'message' => 'خطا در ذخیره گروه کالایی.']);
        }
        break;

    // --- Temporary Action to Update Password Hashes (REMOVE AFTER USE) ---
    case 'update_password_hashes':
        if ($_SESSION['user_name'] !== 'مدیر سیستم') {
            echo json_encode(['success' => false, 'message' => 'دسترسی غیر مجاز']);
            break;
        }
        
        $result = $conn->query("SELECT id, password_hash FROM users");
        $updated = 0;
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $new_hash = hashPassword('admin');
                $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $row['id']);
                $update_stmt->execute();
                $update_stmt->close();
                $updated++;
            }
            $result->close();
        }
        
        echo json_encode(['success' => true, 'message' => "{$updated} پسورد بروزرسانی شد. حالا می‌توانید با پسورد 'admin' وارد شوید."]);
        break;
}