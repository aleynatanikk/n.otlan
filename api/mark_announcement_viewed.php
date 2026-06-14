<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$announcement_id = intval($data['announcement_id'] ?? 0);

if ($announcement_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
    exit;
}

try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'user_announcement_views'");
    if ($checkStmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'message' => 'Tablo bulunamadı']);
        exit;
    }
    
    // Zaten görüldü mü kontrol et
    $checkView = $pdo->prepare("SELECT COUNT(*) as count FROM user_announcement_views WHERE user_id = ? AND announcement_id = ?");
    $checkView->execute([$_SESSION['user_id'], $announcement_id]);
    $exists = $checkView->fetch()['count'] > 0;
    
    if (!$exists) {
        $stmt = $pdo->prepare("INSERT INTO user_announcement_views (user_id, announcement_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $announcement_id]);
    }
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('Mark announcement viewed error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu']);
}

