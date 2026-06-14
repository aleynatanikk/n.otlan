<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_id = $_POST['note_id'] ?? 0;
    $user_id = $_SESSION['user_id'];
    
    if (!$note_id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz not ID']);
        exit;
    }
    
    // Notu kontrol et
    $stmt = $pdo->prepare("SELECT author_id FROM notes WHERE id = ?");
    $stmt->execute([$note_id]);
    $note = $stmt->fetch();
    
    if (!$note) {
        echo json_encode(['success' => false, 'message' => 'Not bulunamadı']);
        exit;
    }
    
    // Sahip mi veya admin mi kontrol et
    $is_admin = isAdmin();
    $is_owner = ($note['author_id'] == $user_id);
    
    if (!$is_owner && !$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok']);
        exit;
    }
    
    // Notu sil
    $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ?");
    if ($stmt->execute([$note_id])) {
        echo json_encode(['success' => true, 'message' => 'Not başarıyla silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Silme işlemi başarısız']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>

