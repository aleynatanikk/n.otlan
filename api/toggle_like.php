<?php
// Hata mesajlarını kapat
error_reporting(0);
ini_set('display_errors', 0);

// Header'ı en başta ayarla
header('Content-Type: application/json');

try {
    require_once '../includes/auth.php';
    
    // Giriş kontrolü
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Giriş yapmanız gerekiyor']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
        exit;
    }
    
    $item_type = $_POST['item_type'] ?? '';
    $item_id = intval($_POST['item_id'] ?? 0);
    
    $allowed_types = ['note', 'pdf', 'exam', 'forum_post', 'project', 'comment'];
    
    if (!in_array($item_type, $allowed_types) || !$item_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Geçersiz parametreler']);
        exit;
    }
    
    // Beğeni var mı kontrol et
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND item_type = ? AND item_id = ?");
    $stmt->execute([$user_id, $item_type, $item_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing && isset($existing['id'])) {
        // Beğeniyi kaldır
        $stmt = $pdo->prepare("DELETE FROM likes WHERE id = ?");
        $stmt->execute([$existing['id']]);
        $liked = false;
    } else {
        // Beğeni ekle - duplicate entry hatası yakala
        try {
            $stmt = $pdo->prepare("INSERT INTO likes (user_id, item_type, item_id) VALUES (?, ?, ?)");
            $result = $stmt->execute([$user_id, $item_type, $item_id]);
            
            // INSERT başarılı mı kontrol et
            if ($result && $stmt->rowCount() > 0) {
                $liked = true;
            } else {
                // INSERT başarısız oldu, muhtemelen duplicate entry
                $liked = false;
                error_log("INSERT başarısız: rowCount=" . $stmt->rowCount());
            }
        } catch (PDOException $e) {
            // Eğer duplicate entry hatası varsa, beğeniyi kaldır
            if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                // Tekrar kontrol et ve sil
                $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND item_type = ? AND item_id = ?");
                $stmt->execute([$user_id, $item_type, $item_id]);
                $liked = false;
            } else {
                // Başka bir hata varsa logla ve fırlat
                error_log("PDOException in toggle_like: " . $e->getMessage() . " Code: " . $e->getCode());
                throw $e;
            }
        }
        
        // Bildirim oluştur (sadece beğeni eklendiğinde)
        if ($liked) {
            try {
                $author_id = getItemAuthor($item_type, $item_id);
                error_log("Bildirim kontrolü - item_type: $item_type, item_id: $item_id, author_id: " . ($author_id ?? 'null') . ", user_id: $user_id");
                
                if ($author_id && $author_id != $user_id) {
                    $item_title = getItemTitle($item_type, $item_id);
                    $user_name = getUserName($user_id);
                    
                    // Bildirim başlığı ve mesajını iyileştir
                    $type_names = [
                        'note' => 'Not',
                        'pdf' => 'PDF',
                        'exam' => 'Soru',
                        'forum_post' => 'Forum Gönderisi',
                        'project' => 'Proje',
                        'comment' => 'Yorum'
                    ];
                    
                    $type_name = $type_names[$item_type] ?? $item_type;
                    $title = "$type_name beğenildi";
                    
                    if ($item_type === 'comment') {
                        $message = "$user_name yorumunuzu beğendi";
                    } else {
                        $message = "$user_name içeriğinizi beğendi: " . (mb_strlen($item_title) > 50 ? mb_substr($item_title, 0, 50) . '...' : $item_title);
                    }
                    
                    createNotification($author_id, 'like', $title, $message, $item_type, $item_id);
                    error_log("Bildirim oluşturuldu - user_id: $author_id, title: $title");
                } else {
                    error_log("Bildirim oluşturulmadı - author_id: " . ($author_id ?? 'null') . ", user_id: $user_id");
                }
            } catch (Exception $e) {
                // Bildirim hatası beğeni işlemini engellemez
                error_log('Bildirim hatası: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            }
        }
    }
    
    // Beğeni sayısını al
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM likes WHERE item_type = ? AND item_id = ?");
    $stmt->execute([$item_type, $item_id]);
    $count = $stmt->fetch()['count'];
    
    echo json_encode(['success' => true, 'liked' => $liked, 'count' => (int)$count], JSON_NUMERIC_CHECK);
    exit;
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası']);
    error_log('Toggle like error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    exit;
} catch (Error $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Fatal hata']);
    error_log('Toggle like fatal error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    exit;
}

function getItemAuthor($item_type, $item_id) {
    global $pdo;
    $tables = [
        'note' => 'notes',
        'pdf' => 'pdfs',
        'exam' => 'exams',
        'forum_post' => 'forum_posts',
        'project' => 'projects',
        'comment' => 'comments'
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
        'note' => ['table' => 'notes', 'field' => 'title'],
        'pdf' => ['table' => 'pdfs', 'field' => 'title'],
        'exam' => ['table' => 'exams', 'field' => 'title'],
        'forum_post' => ['table' => 'forum_posts', 'field' => 'title'],
        'project' => ['table' => 'projects', 'field' => 'title'],
        'comment' => ['table' => 'comments', 'field' => 'content']
    ];
    
    if (!isset($tables[$item_type])) return '';
    
    $tableInfo = $tables[$item_type];
    $stmt = $pdo->prepare("SELECT {$tableInfo['field']} FROM {$tableInfo['table']} WHERE id = ?");
    $stmt->execute([$item_id]);
    $result = $stmt->fetch();
    $value = $result ? $result[$tableInfo['field']] : '';
    
    // Comment için içeriği kısalt
    if ($item_type === 'comment' && $value) {
        $value = mb_substr($value, 0, 50) . (mb_strlen($value) > 50 ? '...' : '');
    }
    
    return $value;
}

function getUserName($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result ? $result['name'] : 'Birisi';
}

function createNotification($user_id, $type, $title, $message, $item_type = null, $item_id = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $type, $title, $message, $item_type, $item_id]);
        error_log("Bildirim başarıyla oluşturuldu - ID: " . $pdo->lastInsertId());
        return true;
    } catch (PDOException $e) {
        error_log("Bildirim oluşturma hatası: " . $e->getMessage());
        return false;
    }
}
?>
