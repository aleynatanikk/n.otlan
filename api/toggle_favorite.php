<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_type = $_POST['item_type'] ?? '';
    $item_id = $_POST['item_id'] ?? 0;
    $user_id = $_SESSION['user_id'];
    
    $allowed_types = ['note', 'pdf', 'exam', 'forum_post', 'project'];
    
    if (!in_array($item_type, $allowed_types) || !$item_id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz parametreler']);
        exit;
    }
    
    // Favori var mı kontrol et
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND item_type = ? AND item_id = ?");
    $stmt->execute([$user_id, $item_type, $item_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Favoriyi kaldır
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
        $stmt->execute([$existing['id']]);
        $favorited = false;
    } else {
        // Favori ekle
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, item_type, item_id) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $item_type, $item_id]);
        $favorited = true;
        
        // Bildirim oluştur (kendi içeriğine favori eklemişse bildirim gönderme)
        $author_id = getItemAuthor($item_type, $item_id);
        if ($author_id && $author_id != $user_id) {
            $item_title = getItemTitle($item_type, $item_id);
            createNotification($author_id, 'favorite', "$item_type favorilere eklendi", "İçeriğiniz favorilere eklendi: " . $item_title, $item_type, $item_id);
        }
    }
    
    // Favori sayısını al
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM favorites WHERE item_type = ? AND item_id = ?");
    $stmt->execute([$item_type, $item_id]);
    $count = $stmt->fetch()['count'];
    
    echo json_encode(['success' => true, 'favorited' => $favorited, 'count' => (int)$count], JSON_NUMERIC_CHECK);
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}

function getItemAuthor($item_type, $item_id) {
    global $pdo;
    $tables = [
        'note' => 'notes',
        'pdf' => 'pdfs',
        'exam' => 'exams',
        'forum_post' => 'forum_posts',
        'project' => 'projects'
    ];
    
    if (!isset($tables[$item_type])) return null;
    
    $stmt = $pdo->prepare("SELECT author_id FROM {$tables[$item_type]} WHERE id = ?");
    $stmt->execute([$item_id]);
    $result = $stmt->fetch();
    return $result ? $result['author_id'] : null;
}

function getItemTitle($item_type, $item_id) {
    global $pdo;
    $tables = [
        'note' => 'notes',
        'pdf' => 'pdfs',
        'exam' => 'exams',
        'forum_post' => 'forum_posts',
        'project' => 'projects'
    ];
    
    if (!isset($tables[$item_type])) return '';
    
    $stmt = $pdo->prepare("SELECT title FROM {$tables[$item_type]} WHERE id = ?");
    $stmt->execute([$item_id]);
    $result = $stmt->fetch();
    return $result ? $result['title'] : '';
}

function createNotification($user_id, $type, $title, $message, $item_type = null, $item_id = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $type, $title, $message, $item_type, $item_id]);
}
?>

