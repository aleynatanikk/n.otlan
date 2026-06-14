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
$current_user_id = $_SESSION['user_id'];

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı ID']);
    exit;
}

// Kendi hesabını silmeye çalışıyorsa engelle
if ($user_id == $current_user_id) {
    echo json_encode(['success' => false, 'message' => 'Kendi hesabınızı silemezsiniz']);
    exit;
}

// Kullanıcıyı kontrol et
$stmt = $pdo->prepare("SELECT id, is_admin FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
    exit;
}

// Admin kullanıcıyı silmeye çalışıyorsa engelle
if ($user['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Admin kullanıcı silinemez']);
    exit;
}

try {
    // Kullanıcıyı sil (CASCADE ile tüm ilişkili veriler de silinir)
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt->execute([$user_id])) {
        echo json_encode(['success' => true, 'message' => 'Kullanıcı başarıyla silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Kullanıcı silinirken bir hata oluştu']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Delete user error: ' . $e->getMessage());
}
?>

