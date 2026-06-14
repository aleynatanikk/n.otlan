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

$id = intval($data['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
    exit;
}

try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'site_announcements'");
    if ($checkStmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'message' => 'Site uyarıları tablosu bulunamadı']);
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM site_announcements WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Site uyarısı silindi']);
} catch (PDOException $e) {
    error_log('Delete announcement error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu']);
}

