<?php
require_once '../includes/auth.php';

header('Content-Type: application/json');

$comment_id = $_GET['comment_id'] ?? 0;

if (!$comment_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz parametre']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT post_id, note_id, pdf_id, exam_id FROM comments WHERE id = ?");
    $stmt->execute([$comment_id]);
    $comment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($comment) {
        echo json_encode(['success' => true, 'parent' => $comment]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Yorum bulunamadı']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası']);
    error_log('Get comment parent error: ' . $e->getMessage());
}
?>

