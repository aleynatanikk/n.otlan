<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_id = $_POST['exam_id'] ?? 0;
    $user_id = $_SESSION['user_id'];
    
    if (!$exam_id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz sınav ID']);
        exit;
    }
    
    // Sınavı kontrol et
    $stmt = $pdo->prepare("SELECT author_id FROM exams WHERE id = ?");
    $stmt->execute([$exam_id]);
    $exam = $stmt->fetch();
    
    if (!$exam) {
        echo json_encode(['success' => false, 'message' => 'Sınav bulunamadı']);
        exit;
    }
    
    // Sahip mi veya admin mi kontrol et
    $is_admin = isAdmin();
    $is_owner = ($exam['author_id'] == $user_id);
    
    if (!$is_owner && !$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok']);
        exit;
    }
    
    // Sınavı sil
    $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
    if ($stmt->execute([$exam_id])) {
        echo json_encode(['success' => true, 'message' => 'Sınav başarıyla silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Silme işlemi başarısız']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>

