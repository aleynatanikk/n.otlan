<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = $_POST['project_id'] ?? 0;
    $user_id = $_SESSION['user_id'];
    
    if (!$project_id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz proje ID']);
        exit;
    }
    
    // Projeyi kontrol et
    $stmt = $pdo->prepare("SELECT author_id FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project) {
        echo json_encode(['success' => false, 'message' => 'Proje bulunamadı']);
        exit;
    }
    
    // Sahip mi veya admin mi kontrol et
    $is_admin = isAdmin();
    $is_owner = ($project['author_id'] == $user_id);
    
    if (!$is_owner && !$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok']);
        exit;
    }
    
    // Projeyi sil (cascade ile likes ve favorites da silinir)
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
    if ($stmt->execute([$project_id])) {
        echo json_encode(['success' => true, 'message' => 'Proje başarıyla silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Silme işlemi başarısız']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>

