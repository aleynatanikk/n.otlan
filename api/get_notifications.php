<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$unread_only = isset($_GET['unread_only']) && $_GET['unread_only'] == '1';

$sql = "SELECT * FROM notifications WHERE user_id = ?";
if ($unread_only) {
    $sql .= " AND is_read = 0";
}
$sql .= " ORDER BY created_at DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Comment bildirimleri için parent bilgilerini ekle
foreach ($notifications as &$notif) {
    if ($notif['item_type'] === 'comment' && $notif['item_id']) {
        $stmt = $pdo->prepare("SELECT post_id, note_id, pdf_id, exam_id FROM comments WHERE id = ?");
        $stmt->execute([$notif['item_id']]);
        $comment = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($comment) {
            $notif['parent_post_id'] = $comment['post_id'];
            $notif['parent_note_id'] = $comment['note_id'];
            $notif['parent_pdf_id'] = $comment['pdf_id'];
            $notif['parent_exam_id'] = $comment['exam_id'];
        }
    }
}

// Okunmamış sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$result = $stmt->fetch();
$unread_count = (int)$result['count'];

echo json_encode([
    'success' => true,
    'notifications' => $notifications,
    'unread_count' => $unread_count
], JSON_NUMERIC_CHECK);
?>

