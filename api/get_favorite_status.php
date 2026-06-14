<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$item_type = $_GET['item_type'] ?? '';
$item_id = $_GET['item_id'] ?? 0;
$user_id = $_SESSION['user_id'];

$allowed_types = ['note', 'pdf', 'exam', 'forum_post', 'project'];

if (!in_array($item_type, $allowed_types) || !$item_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz parametreler']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND item_type = ? AND item_id = ?");
$stmt->execute([$user_id, $item_type, $item_id]);
$favorited = $stmt->fetch() ? true : false;

echo json_encode(['success' => true, 'favorited' => $favorited]);
?>

