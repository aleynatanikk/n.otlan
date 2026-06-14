<?php
require_once '../includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
$warning_message = trim($_POST['warning_message'] ?? '');

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı ID']);
    exit;
}

if (empty($warning_message)) {
    echo json_encode(['success' => false, 'message' => 'Uyarı mesajı boş olamaz']);
    exit;
}

// Kullanıcıyı kontrol et
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
    exit;
}

try {
    // Uyarı bildirimi oluştur
    $admin_name = getCurrentUser()['name'] ?? 'Admin';
    $title = 'Uyarı';
    $message = "Admin tarafından uyarıldınız: " . htmlspecialchars($warning_message);
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, 'admin', ?, ?, NULL, NULL)");
    if ($stmt->execute([$user_id, $title, $message])) {
        echo json_encode(['success' => true, 'message' => 'Uyarı başarıyla gönderildi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Uyarı gönderilirken bir hata oluştu']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Send warning error: ' . $e->getMessage());
}
?>

