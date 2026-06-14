<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = $_POST['post_id'] ?? 0;
    $user_id = $_SESSION['user_id'];
    
    if (!$post_id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz gönderi ID']);
        exit;
    }
    
    // Gönderiyi kontrol et
    $stmt = $pdo->prepare("SELECT author_id FROM forum_posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Gönderi bulunamadı']);
        exit;
    }
    
    // Sahip mi veya admin mi kontrol et
    $is_admin = isAdmin();
    $is_owner = ($post['author_id'] == $user_id);
    
    if (!$is_owner && !$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok']);
        exit;
    }
    
    // Gönderiyi sil (cascade ile yorumlar da silinir)
    $stmt = $pdo->prepare("DELETE FROM forum_posts WHERE id = ?");
    if ($stmt->execute([$post_id])) {
        echo json_encode(['success' => true, 'message' => 'Gönderi başarıyla silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Silme işlemi başarısız']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>

