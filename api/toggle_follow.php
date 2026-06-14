<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu']);
    exit;
}

// JSON veya POST verisini kontrol et
$input = json_decode(file_get_contents('php://input'), true);
$user_id_to_follow = $input['user_id'] ?? $_POST['user_id'] ?? 0;
$current_user_id = $_SESSION['user_id'];

if (!$user_id_to_follow) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı ID']);
    exit;
}

if ($user_id_to_follow == $current_user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Kendinizi takip edemezsiniz']);
    exit;
}

try {
    // follows tablosunun varlığını kontrol et
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'follows'");
    if ($checkStmt->rowCount() == 0) {
        // Tablo yoksa oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS follows (
            id INT AUTO_INCREMENT PRIMARY KEY,
            follower_id INT NOT NULL,
            following_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_follow (follower_id, following_id),
            INDEX idx_follower (follower_id),
            INDEX idx_following (following_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    
    // Kullanıcının varlığını kontrol et
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
    $stmt->execute([$user_id_to_follow]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
        exit;
    }
    
    // Engelleme kontrolü - engellenen kullanıcı takip edilemez
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'blocks'");
    if ($checkStmt->rowCount() > 0) {
        // Mevcut kullanıcı bu kullanıcıyı engellemiş mi?
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
        $stmt->execute([$current_user_id, $user_id_to_follow]);
        $is_blocked_by_me = $stmt->fetch()['count'] > 0;
        
        // Bu kullanıcı mevcut kullanıcıyı engellemiş mi?
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
        $stmt->execute([$user_id_to_follow, $current_user_id]);
        $is_blocked_by_them = $stmt->fetch()['count'] > 0;
        
        if ($is_blocked_by_me || $is_blocked_by_them) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bu kullanıcıyı takip edemezsiniz']);
            exit;
        }
    }
    
    // Takip durumunu kontrol et
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$current_user_id, $user_id_to_follow]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $is_following = ($result && isset($result['count']) && $result['count'] > 0);
    
    if ($is_following) {
        // Takipten çık
        $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$current_user_id, $user_id_to_follow]);
        echo json_encode(['success' => true, 'is_following' => false, 'message' => 'Takipten çıkıldı']);
    } else {
        // Takip et
        try {
            $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
            $stmt->execute([$current_user_id, $user_id_to_follow]);
        } catch (PDOException $e) {
            // Duplicate entry hatası (zaten takip ediliyor)
            if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate') !== false) {
                echo json_encode(['success' => true, 'is_following' => true, 'message' => 'Zaten takip ediliyorsunuz']);
                exit;
            }
            throw $e; // Diğer hataları yukarı fırlat
        }
        
        // Bildirim oluştur (createNotification fonksiyonunu kullan)
        if (function_exists('createNotification')) {
            createNotification(
                $user_id_to_follow,
                'follow',
                'Yeni Takipçi',
                getCurrentUser()['name'] . ' sizi takip etmeye başladı',
                'user',
                $current_user_id
            );
        } else {
            // createNotification yoksa manuel ekle
            try {
                $checkStmt = $pdo->query("SHOW TABLES LIKE 'notifications'");
                if ($checkStmt->rowCount() > 0) {
                    $currentUser = getCurrentUser();
                    if ($currentUser && isset($currentUser['name'])) {
                        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $user_id_to_follow,
                            'follow',
                            'Yeni Takipçi',
                            $currentUser['name'] . ' sizi takip etmeye başladı',
                            'user',
                            $current_user_id
                        ]);
                    }
                }
            } catch (Exception $e) {
                error_log('Bildirim oluşturma hatası: ' . $e->getMessage());
            }
        }
        
        echo json_encode(['success' => true, 'is_following' => true, 'message' => 'Takip edildi']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Toggle follow error: ' . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası: ' . $e->getMessage()]);
    error_log('Toggle follow error: ' . $e->getMessage());
}
?>

