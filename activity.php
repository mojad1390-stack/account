<?php
// This file is included from api.php
// It assumes $action, $input, and $conn are available.

function ensureActivityTableExists($conn) {
    try {
        $check = $conn->query("SHOW TABLES LIKE 'activity_log'");
        if ($check && $check->num_rows == 0) {
            $sql = "CREATE TABLE activity_log (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT(11) NOT NULL,
                user_name VARCHAR(100) NOT NULL,
                action_type VARCHAR(50) NOT NULL,
                target_id INT(11) DEFAULT NULL,
                description TEXT NOT NULL,
                timestamp DATETIME NOT NULL DEFAULT current_timestamp()
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci";
            $conn->query($sql);
        }
    } catch (Exception $e) {
        // نادیده گرفتن خطا
    }
}

switch ($action) {
    case 'get_activity_log':
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = ($page - 1) * $limit;

        // [جدید] پارامتر جستجو
        $term = $_GET['term'] ?? '';
        $searchTerm = "%{$term}%";

        // [اصلاح شد] کوئری با قابلیت جستجو در توضیحات
        $sql = "SELECT id, action_type, description, timestamp, user_name 
                FROM activity_log 
                WHERE description LIKE ?
                ORDER BY timestamp DESC 
                LIMIT ? OFFSET ?";
        
        try {
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                if ($conn->errno == 1146) { // Table doesn't exist
                    ensureActivityTableExists($conn);
                    $stmt = $conn->prepare($sql);
                }
            }
            
            if (!$stmt) throw new Exception("خطای دیتابیس: " . $conn->error);

            // sii: string, int, int
            $stmt->bind_param("sii", $searchTerm, $limit, $offset);
            $stmt->execute();
            
            $stmt->bind_result($id, $actionType, $description, $createdAt, $username);
            
            $logs = [];
            while ($stmt->fetch()) {
                $logs[] = [
                    'id' => $id,
                    'action_type' => $actionType,
                    'description' => $description,
                    'created_at' => $createdAt,
                    'username' => $username
                ];
            }
            $stmt->close();
            
            echo json_encode(['success' => true, 'data' => $logs, 'page' => $page]);

        } catch (Exception $e) {
            echo json_encode(['success' => true, 'data' => [], 'page' => $page, 'message' => 'خطا در دریافت لاگ‌ها: ' . $e->getMessage()]);
        }
        break;
}