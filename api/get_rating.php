<?php
require_once '../includes/auth.php';

header('Content-Type: application/json');

$item_type = $_GET['item_type'] ?? '';
$item_id = intval($_GET['item_id'] ?? 0);

// Validasyon
if (!in_array($item_type, ['note', 'pdf', 'exam', 'project'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz içerik tipi']);
    exit;
}

if ($item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz içerik ID']);
    exit;
}

try {
    // Ratings tablosunun varlığını kontrol et
    $checkTable = $pdo->query("SHOW TABLES LIKE 'ratings'");
    if ($checkTable->rowCount() == 0) {
        echo json_encode([
            'success' => true,
            'avg_rating' => 0,
            'total_ratings' => 0,
            'user_rating' => 0
        ]);
        exit;
    }
    
    // Ortalama puan ve toplam puan sayısı
    $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM ratings WHERE item_type = ? AND item_id = ?");
    $avgStmt->execute([$item_type, $item_id]);
    $avgData = $avgStmt->fetch();
    
    // Kullanıcının puanı (giriş yapmışsa)
    $user_rating = 0;
    if (isLoggedIn()) {
        $userStmt = $pdo->prepare("SELECT rating FROM ratings WHERE user_id = ? AND item_type = ? AND item_id = ?");
        $userStmt->execute([$_SESSION['user_id'], $item_type, $item_id]);
        $userRatingData = $userStmt->fetch();
        if ($userRatingData) {
            $user_rating = intval($userRatingData['rating']);
        }
    }
    
    echo json_encode([
        'success' => true,
        'avg_rating' => $avgData['avg_rating'] ? round($avgData['avg_rating'], 2) : 0,
        'total_ratings' => intval($avgData['total_ratings']),
        'user_rating' => $user_rating
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>

