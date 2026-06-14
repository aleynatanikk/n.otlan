<?php
require_once '../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment_id = $_POST['comment_id'] ?? 0;
    
    if (!$comment_id) {
        echo json_encode(['success' => false, 'message' => 'Yorum ID gerekli']);
        exit;
    }
    
    // Yorum sahibini kontrol et
    $stmt = $pdo->prepare("SELECT author_id FROM comments WHERE id = ?");
    $stmt->execute([$comment_id]);
    $comment = $stmt->fetch();
    
    if (!$comment) {
        echo json_encode(['success' => false, 'message' => 'Yorum bulunamadı']);
        exit;
    }
    
    // Yorum sahibi veya admin mi kontrol et
    if ($comment['author_id'] != $_SESSION['user_id'] && !isAdmin()) {
        echo json_encode(['success' => false, 'message' => 'Bu yorumu silme yetkiniz yok']);
        exit;
    }
    
    // Yorumu sil (cascade ile cevaplar da silinir)
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    if ($stmt->execute([$comment_id])) {
        echo json_encode(['success' => true, 'message' => 'Yorum silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Yorum silinirken hata oluştu']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>

