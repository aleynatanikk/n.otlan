<?php
// Hata mesajlarını yakala
error_reporting(E_ALL);
ini_set('display_errors', 0);
ob_start();

try {
    require_once '../includes/auth.php';
    
    // Önceki output'u temizle
    ob_clean();
    header('Content-Type: application/json');
    
    $item_type = $_GET['item_type'] ?? '';
    $item_id = $_GET['item_id'] ?? 0;
    $user_id = isLoggedIn() ? $_SESSION['user_id'] : 0;
    
    $allowed_types = ['note', 'pdf', 'exam', 'forum_post', 'project', 'comment'];
    
    if (!in_array($item_type, $allowed_types) || !$item_id) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Geçersiz parametreler']);
        exit;
    }
    
    // Beğeni sayısı
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM likes WHERE item_type = ? AND item_id = ?");
    $stmt->execute([$item_type, $item_id]);
    $count = $stmt->fetch()['count'];
    
    // Kullanıcı beğenmiş mi?
    $liked = false;
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND item_type = ? AND item_id = ?");
        $stmt->execute([$user_id, $item_type, $item_id]);
        $liked = $stmt->fetch() ? true : false;
    }
    
    ob_clean();
    echo json_encode(['success' => true, 'count' => (int)$count, 'liked' => $liked], JSON_NUMERIC_CHECK);
    exit;
} catch (Exception $e) {
    ob_clean();
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası: ' . $e->getMessage()]);
    exit;
}
?>

