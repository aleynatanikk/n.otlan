<?php
require_once '../includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$title = trim($data['title'] ?? '');
$message = trim($data['message'] ?? '');
$type = $data['type'] ?? 'info';

if (empty($title) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Başlık ve mesaj boş olamaz']);
    exit;
}

if (!in_array($type, ['info', 'success', 'warning', 'danger'])) {
    $type = 'info';
}

try {
    // Tablo var mı kontrol et, yoksa oluştur
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'site_announcements'");
    if ($checkStmt->rowCount() == 0) {
        // Tabloyu oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
            is_active BOOLEAN DEFAULT TRUE,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        // user_announcement_views tablosunu da oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_announcement_views (
            user_id INT NOT NULL,
            announcement_id INT NOT NULL,
            viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, announcement_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (announcement_id) REFERENCES site_announcements(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    $stmt = $pdo->prepare("INSERT INTO site_announcements (title, message, type, created_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $message, $type, $_SESSION['user_id']]);
    
    echo json_encode(['success' => true, 'message' => 'Site uyarısı başarıyla eklendi']);
} catch (PDOException $e) {
    error_log('Add announcement error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu: ' . $e->getMessage()]);
}

