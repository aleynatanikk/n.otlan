<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu']);
    exit;
}

$user_id_to_block = $_POST['user_id'] ?? 0;
$current_user_id = $_SESSION['user_id'];

if (!$user_id_to_block) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı ID']);
    exit;
}

if ($user_id_to_block == $current_user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Kendinizi engelleyemezsiniz']);
    exit;
}

try {
    global $pdo;
    
    // blocks tablosunun varlığını kontrol et
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'blocks'");
    if ($checkStmt->rowCount() == 0) {
        // Tablo yoksa oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS blocks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            blocker_id INT NOT NULL,
            blocked_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (blocker_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (blocked_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_block (blocker_id, blocked_id),
            INDEX idx_blocker (blocker_id),
            INDEX idx_blocked (blocked_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    // Kullanıcının varlığını kontrol et
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$user_id_to_block]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
        exit;
    }
    
    // Engelleme durumunu kontrol et
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
    $stmt->execute([$current_user_id, $user_id_to_block]);
    $is_blocked = $stmt->fetch()['count'] > 0;
    
    if ($is_blocked) {
        // Engeli kaldır
        $stmt = $pdo->prepare("DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
        $stmt->execute([$current_user_id, $user_id_to_block]);
        echo json_encode(['success' => true, 'is_blocked' => false, 'message' => 'Engel kaldırıldı']);
    } else {
        // Engelle
        $stmt = $pdo->prepare("INSERT INTO blocks (blocker_id, blocked_id) VALUES (?, ?)");
        $stmt->execute([$current_user_id, $user_id_to_block]);
        echo json_encode(['success' => true, 'is_blocked' => true, 'message' => 'Kullanıcı engellendi']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Toggle block error: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası: ' . $e->getMessage()]);
    error_log('Toggle block error: ' . $e->getMessage());
}
?>

