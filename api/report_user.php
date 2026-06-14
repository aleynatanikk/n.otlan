<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu']);
    exit;
}

$user_id_to_report = $_POST['user_id'] ?? 0;
$reason = trim($_POST['reason'] ?? '');
$description = trim($_POST['description'] ?? '');
$current_user_id = $_SESSION['user_id'];

if (!$user_id_to_report) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı ID']);
    exit;
}

if ($user_id_to_report == $current_user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Kendinizi rapor edemezsiniz']);
    exit;
}

if (empty($reason)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Rapor nedeni gereklidir']);
    exit;
}

if (empty($description)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Rapor açıklaması gereklidir']);
    exit;
}

try {
    global $pdo;
    
    // reports tablosunun varlığını kontrol et
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'reports'");
    if ($checkStmt->rowCount() == 0) {
        // Tablo yoksa oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reporter_id INT NOT NULL,
            reported_id INT NOT NULL,
            reason VARCHAR(255) NOT NULL,
            description TEXT,
            status ENUM('pending', 'reviewed', 'resolved', 'dismissed') DEFAULT 'pending',
            admin_notes TEXT,
            reviewed_by INT NULL,
            reviewed_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (reported_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_reporter (reporter_id),
            INDEX idx_reported (reported_id),
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    // Kullanıcının varlığını kontrol et
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$user_id_to_report]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Rapor edilecek kullanıcı bulunamadı']);
        exit;
    }
    
    // Rapor oluştur
    $stmt = $pdo->prepare("INSERT INTO reports (reporter_id, reported_id, reason, description) VALUES (?, ?, ?, ?)");
    $stmt->execute([$current_user_id, $user_id_to_report, $reason, $description]);
    
    echo json_encode(['success' => true, 'message' => 'Rapor başarıyla gönderildi. Admin tarafından incelenecektir.']);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Report user error: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası: ' . $e->getMessage()]);
    error_log('Report user error: ' . $e->getMessage());
}
?>

