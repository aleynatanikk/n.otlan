<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Sadece POST istekleri kabul edilir']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$item_type = $input['item_type'] ?? $_POST['item_type'] ?? '';
$item_id = intval($input['item_id'] ?? $_POST['item_id'] ?? 0);
$rating = intval($input['rating'] ?? $_POST['rating'] ?? 0);

// Validasyon
if (!in_array($item_type, ['note', 'pdf', 'exam', 'project'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz içerik tipi']);
    exit;
}

if ($item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz içerik ID']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Puan 1-5 arasında olmalıdır']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Ratings tablosunun varlığını kontrol et
    $checkTable = $pdo->query("SHOW TABLES LIKE 'ratings'");
    if ($checkTable->rowCount() == 0) {
        // Tablo yoksa oluştur
        $createTable = "CREATE TABLE IF NOT EXISTS ratings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            item_type ENUM('note', 'pdf', 'exam', 'project') NOT NULL,
            item_id INT NOT NULL,
            rating INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_rating (user_id, item_type, item_id),
            INDEX idx_item (item_type, item_id),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($createTable);
    }
    
    // Mevcut puanı kontrol et
    $stmt = $pdo->prepare("SELECT id, rating FROM ratings WHERE user_id = ? AND item_type = ? AND item_id = ?");
    $stmt->execute([$user_id, $item_type, $item_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Güncelle
        $stmt = $pdo->prepare("UPDATE ratings SET rating = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$rating, $existing['id']]);
    } else {
        // Yeni puan ekle
        $stmt = $pdo->prepare("INSERT INTO ratings (user_id, item_type, item_id, rating) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $item_type, $item_id, $rating]);
    }
    
    // Ortalama puanı hesapla
    $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM ratings WHERE item_type = ? AND item_id = ?");
    $avgStmt->execute([$item_type, $item_id]);
    $avgData = $avgStmt->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Puan başarıyla kaydedildi',
        'avg_rating' => round($avgData['avg_rating'], 2),
        'total_ratings' => intval($avgData['total_ratings']),
        'user_rating' => $rating
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>

