<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu']);
    exit;
}

$receiver_id = $_POST['receiver_id'] ?? 0;
$content = trim($_POST['content'] ?? '');
$current_user_id = $_SESSION['user_id'];

if (!$receiver_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz alıcı ID']);
    exit;
}

if (empty($content)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Mesaj içeriği boş olamaz']);
    exit;
}

if ($receiver_id == $current_user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Kendinize mesaj gönderemezsiniz']);
    exit;
}

try {
    global $pdo;
    
    // messages tablosunun varlığını kontrol et
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    if ($checkStmt->rowCount() == 0) {
        // Tablo yoksa oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sender_id INT NOT NULL,
            receiver_id INT NOT NULL,
            content TEXT NOT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_sender (sender_id),
            INDEX idx_receiver (receiver_id),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    // Alıcının varlığını kontrol et
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$receiver_id]);
    $receiver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$receiver) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Alıcı bulunamadı']);
        exit;
    }
    
    // Engelleme kontrolü
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'blocks'");
    if ($checkStmt->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)");
        $stmt->execute([$receiver_id, $current_user_id, $current_user_id, $receiver_id]);
        $is_blocked = $stmt->fetch()['count'] > 0;
        
        if ($is_blocked) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bu kullanıcıya mesaj gönderemezsiniz']);
            exit;
        }
    }
    
    // Mesajı kaydet
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$current_user_id, $receiver_id, $content]);
    
    // Bildirim oluştur
    try {
        $checkStmt = $pdo->query("SHOW TABLES LIKE 'notifications'");
        if ($checkStmt->rowCount() > 0) {
            $currentUser = getCurrentUser();
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $receiver_id,
                'message',
                'Yeni Mesaj',
                $currentUser['name'] . ' size bir mesaj gönderdi',
                'user',
                $current_user_id
            ]);
        }
    } catch (Exception $e) {
        error_log('Notification creation error: ' . $e->getMessage());
    }
    
    echo json_encode(['success' => true, 'message' => 'Mesaj gönderildi']);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Send message error: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası: ' . $e->getMessage()]);
    error_log('Send message error: ' . $e->getMessage());
}
?>

