<?php
require_once '../includes/auth.php';

header('Content-Type: application/json');

$item_type = $_GET['item_type'] ?? '';
$item_id = $_GET['item_id'] ?? 0;

$allowed_types = ['note', 'pdf', 'exam', 'forum_post', 'project'];

if (!in_array($item_type, $allowed_types) || !$item_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz parametreler']);
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM favorites WHERE item_type = ? AND item_id = ?");
$stmt->execute([$item_type, $item_id]);
$count = $stmt->fetch()['count'];

echo json_encode(['success' => true, 'count' => (int)$count], JSON_NUMERIC_CHECK);
?>

