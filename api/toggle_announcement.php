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
$is_active = $data['is_active'] === true || $data['is_active'] === 'true' || $data['is_active'] === 1;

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
    
    $stmt = $pdo->prepare("UPDATE site_announcements SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active ? 1 : 0, $id]);
    
    echo json_encode(['success' => true, 'message' => 'Durum güncellendi']);
} catch (PDOException $e) {
    error_log('Toggle announcement error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu']);
}

