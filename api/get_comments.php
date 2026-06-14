<?php
require_once '../includes/auth.php';

$post_id = $_GET['post_id'] ?? 0;
$note_id = $_GET['note_id'] ?? 0;
$pdf_id = $_GET['pdf_id'] ?? 0;
$exam_id = $_GET['exam_id'] ?? 0;

if (!($post_id || $note_id || $pdf_id || $exam_id)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz parametre']);
    exit;
}

$where = [];
$params = [];

if ($post_id) {
    $where[] = "c.post_id = ?";
    $params[] = $post_id;
}
if ($note_id) {
    $where[] = "c.note_id = ?";
    $params[] = $note_id;
}
if ($pdf_id) {
    $where[] = "c.pdf_id = ?";
    $params[] = $pdf_id;
}
if ($exam_id) {
    $where[] = "c.exam_id = ?";
    $params[] = $exam_id;
}

// Sütunların varlığını kontrol et
$checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'is_anonymous'");
$hasIsAnonymous = $checkStmt->rowCount() > 0;

$checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'parent_id'");
$hasParentId = $checkStmt->rowCount() > 0;

$checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
$hasImageUrl = $checkStmt->rowCount() > 0;

// Engelleme kontrolü için mevcut kullanıcı ID'si
$current_user_id = $_SESSION['user_id'] ?? 0;

// Blocks tablosunun varlığını kontrol et
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

// Engelleme filtresi
$blockFilter = "";
if ($hasBlocks && $current_user_id) {
    $blockFilter = " AND (c.author_id IS NULL OR (
        c.author_id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id = ?)
        AND c.author_id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id = ?)
    ))";
    $params[] = $current_user_id;
    $params[] = $current_user_id;
}

if ($hasIsAnonymous && $hasParentId) {
    $sql = "SELECT c.*, 
            CASE 
                WHEN c.is_anonymous = 1 THEN 'Anonim'
                ELSE u.name
            END as author_name,
            u.id as author_id,
            (SELECT COUNT(*) FROM likes WHERE item_type = 'comment' AND item_id = c.id) as likes_count" . 
            ($hasImageUrl ? ", c.image_url" : "") . "
            FROM comments c
            LEFT JOIN users u ON c.author_id = u.id
            WHERE " . implode(' OR ', $where) . " AND (c.parent_id IS NULL OR c.parent_id = 0)" . $blockFilter . "
            ORDER BY c.created_at DESC";
} else {
    $sql = "SELECT c.*, 
            u.name as author_name,
            u.id as author_id,
            (SELECT COUNT(*) FROM likes WHERE item_type = 'comment' AND item_id = c.id) as likes_count" . 
            ($hasImageUrl ? ", c.image_url" : "") . "
            FROM comments c
            LEFT JOIN users u ON c.author_id = u.id
            WHERE " . implode(' OR ', $where) . $blockFilter . "
            ORDER BY c.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Her yorum için cevapları al (eğer parent_id sütunu varsa)
if ($hasParentId) {
    foreach ($comments as &$comment) {
        // Engelleme filtresi için reply parametreleri
        $replyParams = [$comment['id']];
        if ($hasBlocks && $current_user_id) {
            $replyBlockFilter = " AND (c.author_id IS NULL OR (
                c.author_id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id = ?)
                AND c.author_id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id = ?)
            ))";
            $replyParams[] = $current_user_id;
            $replyParams[] = $current_user_id;
        } else {
            $replyBlockFilter = "";
        }
        
        if ($hasIsAnonymous) {
            $replySql = "SELECT c.*, 
                     CASE 
                         WHEN c.is_anonymous = 1 THEN 'Anonim'
                         ELSE u.name
                     END as author_name,
                     u.id as author_id,
                     (SELECT COUNT(*) FROM likes WHERE item_type = 'comment' AND item_id = c.id) as likes_count" . 
                     ($hasImageUrl ? ", c.image_url" : "") . "
                     FROM comments c
                     LEFT JOIN users u ON c.author_id = u.id
                     WHERE c.parent_id = ?" . $replyBlockFilter . "
                     ORDER BY c.created_at ASC";
        } else {
            $replySql = "SELECT c.*, 
                     u.name as author_name,
                     u.id as author_id,
                     (SELECT COUNT(*) FROM likes WHERE item_type = 'comment' AND item_id = c.id) as likes_count" . 
                     ($hasImageUrl ? ", c.image_url" : "") . "
                     FROM comments c
                     LEFT JOIN users u ON c.author_id = u.id
                     WHERE c.parent_id = ?" . $replyBlockFilter . "
                     ORDER BY c.created_at ASC";
        }
        $replyStmt = $pdo->prepare($replySql);
        $replyStmt->execute($replyParams);
        $comment['replies'] = $replyStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // parent_id yoksa cevap yok
    foreach ($comments as &$comment) {
        $comment['replies'] = [];
    }
}

// image_url yoksa null yap veya varsa kontrol et
if (!$hasImageUrl) {
    foreach ($comments as &$comment) {
        $comment['image_url'] = null;
        if (isset($comment['replies'])) {
            foreach ($comment['replies'] as &$reply) {
                $reply['image_url'] = null;
            }
        }
    }
} else {
    // image_url varsa ama null ise boş string yap
    foreach ($comments as &$comment) {
        if (!isset($comment['image_url']) || $comment['image_url'] === null) {
            $comment['image_url'] = '';
        }
        if (isset($comment['replies'])) {
            foreach ($comment['replies'] as &$reply) {
                if (!isset($reply['image_url']) || $reply['image_url'] === null) {
                    $reply['image_url'] = '';
                }
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode(['success' => true, 'comments' => $comments], JSON_UNESCAPED_UNICODE);
?>

