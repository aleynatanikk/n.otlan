<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'includes/auth.php';
requireLogin();

$user_id = $_GET['id'] ?? $_SESSION['user_id'];
$current_user_id = $_SESSION['user_id'];
$is_own_profile = ($user_id == $current_user_id);
$show_notifications = isset($_GET['notifications']) && $is_own_profile;
$tab = $_GET['tab'] ?? 'notes'; // notes, pdfs, exams, forum, projects, activity

// Kullanıcı bilgileri - Sütunların varlığını kontrol et
try {
    // Önce sütunların varlığını kontrol et
    $checkStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'university'");
    $hasUniversity = $checkStmt->rowCount() > 0;
    
    if ($hasUniversity) {
        $stmt = $pdo->prepare("SELECT id, name, email, created_at, is_admin, university, department, grade, age FROM users WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, created_at, is_admin FROM users WHERE id = ?");
    }
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user && !$hasUniversity) {
        $user['university'] = '';
        $user['department'] = '';
        $user['grade'] = null;
        $user['age'] = null;
    }
} catch (PDOException $e) {
    // Hata durumunda sadece temel bilgileri al
    $stmt = $pdo->prepare("SELECT id, name, email, created_at, is_admin FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if ($user) {
        $user['university'] = '';
        $user['department'] = '';
        $user['grade'] = null;
        $user['age'] = null;
    }
}

if (!$user) {
    header('Location: index.php');
    exit;
}

// Engelleme kontrolü - eğer bu kullanıcı mevcut kullanıcıyı engellemişse veya mevcut kullanıcı bu kullanıcıyı engellemişse
$is_blocked_by_user = false;
$is_blocked_by_me = false;
try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'blocks'");
    if ($checkStmt->rowCount() > 0) {
        // Bu kullanıcı mevcut kullanıcıyı engellemiş mi?
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
        $stmt->execute([$user_id, $current_user_id]);
        $is_blocked_by_user = $stmt->fetch()['count'] > 0;
        
        // Mevcut kullanıcı bu kullanıcıyı engellemiş mi?
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
        $stmt->execute([$current_user_id, $user_id]);
        $is_blocked_by_me = $stmt->fetch()['count'] > 0;
        
        // Eğer engellenmişse, profil sayfasını sınırlı göster
        if ($is_blocked_by_user || $is_blocked_by_me) {
            // Engellenen kullanıcının içeriklerini gösterme
            $user_notes_all = [];
            $user_notes = [];
            $user_pdfs_all = [];
            $user_pdfs = [];
            $user_exams_all = [];
            $user_exams = [];
            $user_forum_posts_all = [];
            $user_projects_all = [];
            $followers_list = [];
            $following_list = [];
            $is_following = false;
            $followers_count = 0;
            $following_count = 0;
        }
    }
} catch (PDOException $e) {
    // Tablo yoksa hata verme
}

// Kullanıcının notları (tümü) - sadece engellenmemişse
if (!isset($user_notes_all)) {
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE author_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $user_notes_all = $stmt->fetchAll();
    $user_notes = array_slice($user_notes_all, 0, 10);
}

// Kullanıcının PDF'leri (tümü) - sadece engellenmemişse
if (!isset($user_pdfs_all)) {
    $stmt = $pdo->prepare("SELECT * FROM pdfs WHERE author_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $user_pdfs_all = $stmt->fetchAll();
    $user_pdfs = array_slice($user_pdfs_all, 0, 10);
}

// Kullanıcının soruları (tümü) - sadece engellenmemişse
if (!isset($user_exams_all)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM exams WHERE author_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user_id]);
        $user_exams_all = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $user_exams = array_slice($user_exams_all, 0, 10);
    } catch (PDOException $e) {
        error_log('Get user exams error: ' . $e->getMessage());
        $user_exams_all = [];
        $user_exams = [];
    }
}

// Kullanıcının forum gönderileri (tümü)
$user_forum_posts_all = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM forum_posts WHERE author_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $user_forum_posts_all = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Get user forum posts error: ' . $e->getMessage());
    $user_forum_posts_all = [];
}

// Kullanıcının projeleri (tümü) - sadece engellenmemişse
if (!isset($user_projects_all)) {
    $user_projects_all = [];
    try {
        // Önce file_url sütununun varlığını kontrol et
        $checkStmt = $pdo->query("SHOW COLUMNS FROM projects LIKE 'file_url'");
        $hasFileUrl = $checkStmt->rowCount() > 0;
        
        if ($hasFileUrl) {
            $stmt = $pdo->prepare("SELECT * FROM projects WHERE author_id = ? ORDER BY created_at DESC");
        } else {
            // file_url sütunu yoksa, sadece mevcut sütunları seç
            $stmt = $pdo->prepare("SELECT id, title, description, github_url, live_url, technologies, author_id, created_at FROM projects WHERE author_id = ? ORDER BY created_at DESC");
        }
        $stmt->execute([$user_id]);
        $user_projects_all = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // file_url sütunu yoksa, her projeye null ekle
        if (!$hasFileUrl) {
            foreach ($user_projects_all as &$project) {
                $project['file_url'] = null;
            }
        }
    } catch (PDOException $e) {
        error_log('Get user projects error: ' . $e->getMessage());
        $user_projects_all = [];
    }
}

// Kullanıcının favorileri (sadece kendi profiliyse)
$user_favorites = [];
if ($is_own_profile) {
    try {
        // Önce sütunların varlığını kontrol et
        $checkNotes = $pdo->query("SHOW COLUMNS FROM notes LIKE 'image_url'")->rowCount() > 0;
        $checkExams = $pdo->query("SHOW COLUMNS FROM exams LIKE 'image_url'")->rowCount() > 0;
        $checkForumPosts = $pdo->query("SHOW COLUMNS FROM forum_posts LIKE 'image_url'")->rowCount() > 0;
        
        $imageUrlCase = "CASE ";
        if ($checkNotes) {
            $imageUrlCase .= "WHEN f.item_type = 'note' THEN (SELECT image_url FROM notes WHERE id = f.item_id) ";
        }
        if ($checkExams) {
            $imageUrlCase .= "WHEN f.item_type = 'exam' THEN (SELECT image_url FROM exams WHERE id = f.item_id) ";
        }
        if ($checkForumPosts) {
            $imageUrlCase .= "WHEN f.item_type = 'forum_post' THEN (SELECT image_url FROM forum_posts WHERE id = f.item_id) ";
        }
        $imageUrlCase .= "ELSE NULL END as item_image";
        
        $stmt = $pdo->prepare("SELECT f.*, 
            CASE 
                WHEN f.item_type = 'note' THEN (SELECT title FROM notes WHERE id = f.item_id)
                WHEN f.item_type = 'pdf' THEN (SELECT title FROM pdfs WHERE id = f.item_id)
                WHEN f.item_type = 'exam' THEN (SELECT title FROM exams WHERE id = f.item_id)
                WHEN f.item_type = 'forum_post' THEN (SELECT title FROM forum_posts WHERE id = f.item_id)
                WHEN f.item_type = 'project' THEN (SELECT title FROM projects WHERE id = f.item_id)
            END as item_title,
            $imageUrlCase
            FROM favorites f 
            WHERE f.user_id = ? 
            AND (
                (f.item_type = 'note' AND EXISTS (SELECT 1 FROM notes WHERE id = f.item_id))
                OR (f.item_type = 'pdf' AND EXISTS (SELECT 1 FROM pdfs WHERE id = f.item_id))
                OR (f.item_type = 'exam' AND EXISTS (SELECT 1 FROM exams WHERE id = f.item_id))
                OR (f.item_type = 'forum_post' AND EXISTS (SELECT 1 FROM forum_posts WHERE id = f.item_id))
                OR (f.item_type = 'project' AND EXISTS (SELECT 1 FROM projects WHERE id = f.item_id))
            )
            ORDER BY f.created_at DESC 
            LIMIT 50");
        $stmt->execute([$user_id]);
        $user_favorites = $stmt->fetchAll();
        
        // Silinen içerikleri filtrele (item_title NULL ise silinmiş demektir)
        $user_favorites = array_filter($user_favorites, function($fav) {
            return !empty($fav['item_title']);
        });
    } catch (PDOException $e) {
        error_log('Favorites query error: ' . $e->getMessage());
        $user_favorites = [];
    }
}

// Kullanıcının beğenileri (sadece kendi profiliyse)
$user_likes = [];
if ($is_own_profile) {
    try {
        // Önce sütunların varlığını kontrol et
        $checkNotes = $pdo->query("SHOW COLUMNS FROM notes LIKE 'image_url'")->rowCount() > 0;
        $checkExams = $pdo->query("SHOW COLUMNS FROM exams LIKE 'image_url'")->rowCount() > 0;
        $checkForumPosts = $pdo->query("SHOW COLUMNS FROM forum_posts LIKE 'image_url'")->rowCount() > 0;
        
        $imageUrlCase = "CASE ";
        if ($checkNotes) {
            $imageUrlCase .= "WHEN l.item_type = 'note' THEN (SELECT image_url FROM notes WHERE id = l.item_id) ";
        }
        if ($checkExams) {
            $imageUrlCase .= "WHEN l.item_type = 'exam' THEN (SELECT image_url FROM exams WHERE id = l.item_id) ";
        }
        if ($checkForumPosts) {
            $imageUrlCase .= "WHEN l.item_type = 'forum_post' THEN (SELECT image_url FROM forum_posts WHERE id = l.item_id) ";
        }
        $imageUrlCase .= "ELSE NULL END as item_image";
        
        $stmt = $pdo->prepare("SELECT l.*, 
            CASE 
                WHEN l.item_type = 'note' THEN (SELECT title FROM notes WHERE id = l.item_id)
                WHEN l.item_type = 'pdf' THEN (SELECT title FROM pdfs WHERE id = l.item_id)
                WHEN l.item_type = 'exam' THEN (SELECT title FROM exams WHERE id = l.item_id)
                WHEN l.item_type = 'forum_post' THEN (SELECT title FROM forum_posts WHERE id = l.item_id)
                WHEN l.item_type = 'project' THEN (SELECT title FROM projects WHERE id = l.item_id)
                WHEN l.item_type = 'comment' THEN (SELECT LEFT(content, 50) FROM comments WHERE id = l.item_id)
            END as item_title,
            $imageUrlCase
            FROM likes l 
            WHERE l.user_id = ? 
            ORDER BY l.created_at DESC 
            LIMIT 50");
        $stmt->execute([$user_id]);
        $user_likes = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Likes query error: ' . $e->getMessage());
        $user_likes = [];
    }
}

// Bildirimler (sadece kendi profiliyse)
$notifications = [];
$has_unread = false;
if ($show_notifications) {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
    
    // item_type ve item_id kontrolü
    $checkStmt = $pdo->query("SHOW COLUMNS FROM notifications LIKE 'item_type'");
    $hasItemType = $checkStmt->rowCount() > 0;
    if (!$hasItemType) {
        foreach ($notifications as &$notif) {
            $notif['item_type'] = null;
            $notif['item_id'] = null;
        }
    }
    
    // Okunmamış bildirim var mı kontrol et
    foreach ($notifications as $notif) {
        if (!$notif['is_read']) {
            $has_unread = true;
            break;
        }
    }
}

// İstatistikler
$stats = [
    'notes_count' => 0,
    'pdfs_count' => 0,
    'exams_count' => 0,
    'forum_posts_count' => 0,
    'projects_count' => 0
];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notes WHERE author_id = ?");
$stmt->execute([$user_id]);
$stats['notes_count'] = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pdfs WHERE author_id = ?");
$stmt->execute([$user_id]);
$stats['pdfs_count'] = $stmt->fetch()['count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM exams WHERE author_id = ?");
$stmt->execute([$user_id]);
$stats['exams_count'] = $stmt->fetch()['count'];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM forum_posts WHERE author_id = ?");
    $stmt->execute([$user_id]);
    $stats['forum_posts_count'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['forum_posts_count'] = 0;
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM projects WHERE author_id = ?");
    $stmt->execute([$user_id]);
    $stats['projects_count'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['projects_count'] = 0;
}

// Takipçiler ve takip edilenler listesi
$followers_list = [];
$following_list = [];
try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'follows'");
    if ($checkStmt->rowCount() > 0) {
        // Takipçiler (bu kullanıcıyı takip edenler) - engellenenleri hariç tut
        $checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
        if ($checkBlocks->rowCount() > 0) {
            // Engellenen kullanıcıları çıkar:
            // 1. Bu kullanıcının engellediği kişiler (blocker_id = user_id)
            // 2. Bu kullanıcıyı engelleyen kişiler (blocked_id = user_id)
            $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.name, u.email, u.university, u.department, u.is_admin, f.created_at 
                                  FROM follows f 
                                  INNER JOIN users u ON f.follower_id = u.id 
                                  WHERE f.following_id = ? 
                                  AND u.id IS NOT NULL
                                  AND f.follower_id NOT IN (
                                      SELECT blocked_id FROM blocks WHERE blocker_id = ?
                                  )
                                  AND f.follower_id NOT IN (
                                      SELECT blocker_id FROM blocks WHERE blocked_id = ?
                                  )
                                  GROUP BY u.id
                                  ORDER BY f.created_at DESC");
            $stmt->execute([$user_id, $user_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.name, u.email, u.university, u.department, u.is_admin, f.created_at 
                                  FROM follows f 
                                  INNER JOIN users u ON f.follower_id = u.id 
                                  WHERE f.following_id = ? 
                                  AND u.id IS NOT NULL
                                  GROUP BY u.id
                                  ORDER BY f.created_at DESC");
            $stmt->execute([$user_id]);
        }
        $followers_list = $stmt->fetchAll();
        
        // Silinmiş kullanıcıları filtrele (ekstra güvenlik için)
        $followers_list = array_filter($followers_list, function($user) {
            return isset($user['id']) && !empty($user['id']) && isset($user['name']) && !empty($user['name']);
        });
        
        // Takip edilenler (bu kullanıcının takip ettikleri) - engellenenleri ve silinmiş kullanıcıları hariç tut
        $checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
        if ($checkBlocks->rowCount() > 0) {
            // Engellenen kullanıcıları çıkar:
            // 1. Bu kullanıcının engellediği kişiler (blocker_id = user_id)
            // 2. Bu kullanıcıyı engelleyen kişiler (blocked_id = user_id)
            // 3. Silinmiş kullanıcıları çıkar (u.id IS NOT NULL)
            // 4. Duplicate kayıtları önle (DISTINCT veya GROUP BY)
            $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.name, u.email, u.university, u.department, u.is_admin, f.created_at 
                              FROM follows f 
                              INNER JOIN users u ON f.following_id = u.id 
                              WHERE f.follower_id = ? 
                              AND u.id IS NOT NULL
                              AND f.following_id NOT IN (
                                  SELECT blocked_id FROM blocks WHERE blocker_id = ?
                              )
                              AND f.following_id NOT IN (
                                  SELECT blocker_id FROM blocks WHERE blocked_id = ?
                              )
                              GROUP BY u.id
                              ORDER BY f.created_at DESC");
            $stmt->execute([$user_id, $user_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.name, u.email, u.university, u.department, u.is_admin, f.created_at 
                              FROM follows f 
                              INNER JOIN users u ON f.following_id = u.id 
                              WHERE f.follower_id = ? 
                              AND u.id IS NOT NULL
                              GROUP BY u.id
                              ORDER BY f.created_at DESC");
            $stmt->execute([$user_id]);
        }
        $following_list = $stmt->fetchAll();
        
        // Silinmiş kullanıcıları filtrele (ekstra güvenlik için)
        $following_list = array_filter($following_list, function($user) {
            return isset($user['id']) && !empty($user['id']) && isset($user['name']) && !empty($user['name']);
        });
        
        // Mevcut kullanıcının takip durumlarını kontrol et (sadece kendi profiliyse)
        if (isLoggedIn() && $is_own_profile) {
            foreach ($followers_list as &$follower) {
                if ($follower['id'] != $current_user_id) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ? AND following_id = ?");
                    $stmt->execute([$current_user_id, $follower['id']]);
                    $follower['is_following'] = $stmt->fetch()['count'] > 0;
                } else {
                    $follower['is_following'] = false;
                }
            }
            foreach ($following_list as &$following) {
                // Takip edilenler zaten takip ediliyor, bu yüzden her zaman true
                $following['is_following'] = true;
            }
        }
    }
} catch (PDOException $e) {
    // Tablo yoksa hata verme
}

// Takip durumu kontrolü
$is_following = false;
$followers_count = 0;
$following_count = 0;
$is_blocked = false;
$is_blocked_by = false;
$unread_messages_count = 0;

try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'follows'");
    if ($checkStmt->rowCount() > 0) {
        if (!$is_own_profile) {
            // Mevcut kullanıcı bu kullanıcıyı takip ediyor mu?
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ? AND following_id = ?");
            $stmt->execute([$current_user_id, $user_id]);
            $is_following = $stmt->fetch()['count'] > 0;
        }
        
        // Takipçi sayısı - engellenenleri hariç tut
        $checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
        if ($checkBlocks->rowCount() > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count 
                                  FROM follows 
                                  WHERE following_id = ? 
                                  AND follower_id NOT IN (
                                      SELECT blocked_id FROM blocks WHERE blocker_id = ?
                                  )
                                  AND follower_id NOT IN (
                                      SELECT blocker_id FROM blocks WHERE blocked_id = ?
                                  )");
            $stmt->execute([$user_id, $user_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE following_id = ?");
            $stmt->execute([$user_id]);
        }
        $followers_count = $stmt->fetch()['count'];
        
        // Takip edilen sayısı - engellenenleri hariç tut
        $checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
        if ($checkBlocks->rowCount() > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count 
                                  FROM follows 
                                  WHERE follower_id = ? 
                                  AND following_id NOT IN (
                                      SELECT blocked_id FROM blocks WHERE blocker_id = ?
                                  )
                                  AND following_id NOT IN (
                                      SELECT blocker_id FROM blocks WHERE blocked_id = ?
                                  )");
            $stmt->execute([$user_id, $user_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ?");
            $stmt->execute([$user_id]);
        }
        $following_count = $stmt->fetch()['count'];
    }
} catch (PDOException $e) {
    // Tablo yoksa hata verme
}

// Okunmamış mesaj sayısı (sadece kendi profiliyse)
if ($is_own_profile) {
    try {
        $checkStmt = $pdo->query("SHOW TABLES LIKE 'messages'");
        if ($checkStmt->rowCount() > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
            $stmt->execute([$user_id]);
            $unread_messages_count = $stmt->fetch()['count'];
        }
    } catch (PDOException $e) {
        // Tablo yoksa hata verme
    }
}

if (!$is_own_profile) {
    
    // Engelleme durumu kontrolü
    try {
        $checkStmt = $pdo->query("SHOW TABLES LIKE 'blocks'");
        if ($checkStmt->rowCount() > 0) {
            // Mevcut kullanıcı bu kullanıcıyı engellemiş mi?
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
            $stmt->execute([$current_user_id, $user_id]);
            $is_blocked = $stmt->fetch()['count'] > 0;
            
            // Bu kullanıcı mevcut kullanıcıyı engellemiş mi?
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
            $stmt->execute([$user_id, $current_user_id]);
            $is_blocked_by = $stmt->fetch()['count'] > 0;
        }
    } catch (PDOException $e) {
        // Tablo yoksa hata verme
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['name']); ?> - Profil</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        // Bildirim kartı tıklama fonksiyonu (global)
        function handleNotificationClick(event, url) {
            console.log('handleNotificationClick çağrıldı, event:', event, 'url:', url);
            
            // Eğer tıklama buton üzerindeyse, kart tıklamasını engelle
            const clickedButton = event.target.closest('button');
            if (clickedButton) {
                console.log('Buton tıklaması algılandı, kart tıklaması engellendi');
                return false; // Buton tıklamasına izin ver, kart tıklamasını engelle
            }
            
            // Buton dışında herhangi bir yere tıklanırsa kart tıklaması çalışsın
            if (url && url !== '#') {
                console.log('Bildirim kartına tıklandı, yönlendiriliyor:', url);
                event.preventDefault();
                event.stopPropagation();
                window.location.href = url;
                return false;
            } else {
                console.log('Geçersiz URL veya URL yok');
            }
        }
        
        // Takip fonksiyonu (global)
        window.toggleFollow = async function(userId, buttonElement) {
            console.log('toggleFollow çağrıldı, userId:', userId, 'buttonElement:', buttonElement);
            
            if (!userId) {
                console.error('toggleFollow: userId gerekli');
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu: Kullanıcı ID bulunamadı', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu: Kullanıcı ID bulunamadı');
                }
                return;
            }
            
            // buttonElement yoksa, id ile bul
            if (!buttonElement) {
                buttonElement = document.getElementById('follow-btn');
                if (!buttonElement) {
                    console.error('toggleFollow: Buton elementi bulunamadı');
                    if (window.showAlert) {
                        await window.showAlert('Bir hata oluştu: Buton bulunamadı', 'Hata', 'error');
                    } else {
                        alert('Bir hata oluştu: Buton bulunamadı');
                    }
                    return;
                }
            }
            
            const isFollowing = buttonElement.classList.contains('btn-outline') || buttonElement.classList.contains('following');
            const originalText = buttonElement.innerHTML;
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            
            try {
                console.log('toggleFollow: İstek gönderiliyor, userId:', userId);
                const response = await fetch('api/toggle_follow.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ user_id: userId })
                });
                
                console.log('toggleFollow: Response alındı, status:', response.status, response.statusText);
                
                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('toggleFollow: HTTP hatası:', response.status, errorText);
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('toggleFollow: Non-JSON response:', text);
                    throw new Error('Sunucudan geçersiz yanıt alındı');
                }
                
                const data = await response.json();
                console.log('toggleFollow: Response data:', data);
                
                if (data.success) {
                    if (data.is_following) {
                        buttonElement.classList.remove('btn-primary', 'following');
                        buttonElement.classList.add('btn-outline');
                        buttonElement.style.background = 'rgba(255,255,255,0.2)';
                        buttonElement.style.color = 'white';
                        buttonElement.innerHTML = '<i class="fas fa-user-check"></i> <span id="follow-text">Takipten Çık</span>';
                    } else {
                        // Eğer takipten çıkıldıysa ve "Takip Ettiklerim" sekmesindeysek, kullanıcıyı listeden kaldır
                        const urlParams = new URLSearchParams(window.location.search);
                        if (urlParams.get('tab') === 'following') {
                            // Kullanıcı kartını bul ve kaldır
                            let userCard = buttonElement.closest('.following-user-card');
                            if (!userCard) {
                                userCard = buttonElement.closest('.card');
                            }
                            if (userCard) {
                                // Animasyon için stil ekle
                                userCard.style.transition = 'opacity 0.4s ease-out, transform 0.4s ease-out, max-height 0.4s ease-out, margin 0.4s ease-out, padding 0.4s ease-out';
                                userCard.style.opacity = '0';
                                userCard.style.transform = 'translateX(-30px) scale(0.95)';
                                userCard.style.maxHeight = userCard.offsetHeight + 'px';
                                
                                setTimeout(() => {
                                    userCard.style.maxHeight = '0';
                                    userCard.style.margin = '0';
                                    userCard.style.padding = '0';
                                    userCard.style.overflow = 'hidden';
                                }, 100);
                                
                                setTimeout(() => {
                                    userCard.remove();
                                    // Eğer liste boşaldıysa, boş mesaj göster
                                    const followingList = document.querySelector('.card h2')?.parentElement;
                                    if (followingList) {
                                        const remainingCards = followingList.querySelectorAll('.following-user-card, .card');
                                        const userCards = Array.from(remainingCards).filter(card => card.querySelector('.unfollow-btn'));
                                        if (userCards.length === 0) {
                                            location.reload(); // Sayfayı yenile
                                        }
                                    }
                                }, 500);
                            } else {
                                // Kart bulunamazsa sayfayı yenile
                                location.reload();
                            }
                        } else {
                            // Diğer sayfalarda normal güncelleme
                            buttonElement.classList.remove('btn-outline', 'following');
                            buttonElement.classList.add('btn-primary');
                            buttonElement.style.background = 'rgba(255,255,255,0.9)';
                            buttonElement.style.color = '#667eea';
                            buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> <span id="follow-text">Takip Et</span>';
                        }
                    }
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Bir hata oluştu.', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Bir hata oluştu.');
                    }
                    buttonElement.innerHTML = originalText;
                }
            } catch (error) {
                console.error('Toggle follow error:', error);
                const errorMessage = error.message || 'Bir hata oluştu.';
                if (window.showAlert) {
                    await window.showAlert(errorMessage, 'Hata', 'error');
                } else {
                    alert(errorMessage);
                }
                buttonElement.innerHTML = originalText;
            } finally {
                buttonElement.disabled = false;
            }
        };
        
        // Engelleme fonksiyonu (global)
        window.toggleBlock = async function(userId) {
            if (!userId) return;
            
            // Mevcut engelleme durumunu kontrol et
            const blockBtn = document.getElementById('block-btn');
            const blockText = document.getElementById('block-text');
            const isBlocked = blockText && blockText.textContent.includes('Engeli Kaldır');
            
            let confirmed = false;
            if (window.showConfirm) {
                if (isBlocked) {
                    confirmed = await window.showConfirm('Bu kullanıcının engelini kaldırmak istediğinize emin misiniz?', 'Engeli Kaldır');
                } else {
                    confirmed = await window.showConfirm('Bu kullanıcıyı engellemek istediğinizden emin misiniz? Engellediğiniz kullanıcı sizin içeriklerinizi göremez ve size mesaj gönderemez.', 'Kullanıcıyı Engelle');
                }
            } else {
                if (isBlocked) {
                    confirmed = confirm('Bu kullanıcının engelini kaldırmak istediğinize emin misiniz?');
                } else {
                    confirmed = confirm('Bu kullanıcıyı engellemek istediğinizden emin misiniz? Engellediğiniz kullanıcı sizin içeriklerinizi göremez ve size mesaj gönderemez.');
                }
            }
            
            if (!confirmed) {
                return; // İptal edildi, hiçbir şey yapma
            }
            
            // Butonu devre dışı bırak
            if (blockBtn) {
                blockBtn.disabled = true;
                const originalText = blockBtn.innerHTML;
                blockBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
                
                fetch('api/toggle_block.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        if (window.showAlert) {
                            window.showAlert(data.message || 'Bir hata oluştu', 'Hata', 'error');
                        } else {
                            alert(data.message || 'Bir hata oluştu');
                        }
                        blockBtn.innerHTML = originalText;
                        blockBtn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (window.showAlert) {
                        window.showAlert('Bir hata oluştu', 'Hata', 'error');
                    } else {
                        alert('Bir hata oluştu');
                    }
                    if (blockBtn) {
                        blockBtn.disabled = false;
                    }
                });
            } else {
                // Buton bulunamadıysa normal fetch
                fetch('api/toggle_block.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        if (window.showAlert) {
                            window.showAlert(data.message || 'Bir hata oluştu', 'Hata', 'error');
                        } else {
                            alert(data.message || 'Bir hata oluştu');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    if (window.showAlert) {
                        window.showAlert('Bir hata oluştu', 'Hata', 'error');
                    } else {
                        alert('Bir hata oluştu');
                    }
                });
            }
        };
        
        // Mesaj modal açma fonksiyonu (global)
        window.openMessageModal = function(userId, userName) {
            // Mesajlaşma sayfasına yönlendir veya modal aç
            window.location.href = 'messages.php?user_id=' + userId;
        };
        
        // Rapor modal açma fonksiyonu (global)
        window.openReportModal = function(userId, userName) {
            const modal = document.getElementById('reportModal');
            const userIdInput = document.getElementById('reportUserId');
            const userNameSpan = document.getElementById('reportUserName');
            
            if (modal && userIdInput && userNameSpan) {
                userIdInput.value = userId;
                userNameSpan.textContent = userName;
                modal.classList.add('active');
            } else {
                console.error('Rapor modal elementi bulunamadı');
                alert('Rapor modal açılamadı. Sayfayı yenileyin.');
            }
        };
        
        // Rapor modal kapatma fonksiyonu (global)
        window.closeReportModal = function() {
            const modal = document.getElementById('reportModal');
            const form = document.getElementById('reportForm');
            if (modal) {
                modal.classList.remove('active');
            }
            if (form) {
                form.reset();
            }
        };
        
        // Rapor gönderme fonksiyonu (global)
        window.submitReport = function() {
            const userIdInput = document.getElementById('reportUserId');
            const reasonSelect = document.getElementById('reportReason');
            const descriptionTextarea = document.getElementById('reportDescription');
            
            if (!userIdInput || !reasonSelect || !descriptionTextarea) {
                alert('Form elemanları bulunamadı');
                return;
            }
            
            const userId = userIdInput.value;
            const reason = reasonSelect.value;
            const description = descriptionTextarea.value.trim();
            
            if (!reason) {
                alert('Lütfen bir rapor nedeni seçin');
                return;
            }
            
            if (!description) {
                alert('Lütfen rapor açıklaması girin');
                return;
            }
            
            fetch('api/report_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'user_id=' + userId + '&reason=' + encodeURIComponent(reason) + '&description=' + encodeURIComponent(description)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Rapor başarıyla gönderildi. Admin tarafından incelenecektir.');
                    window.closeReportModal();
                } else {
                    alert(data.message || 'Bir hata oluştu');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu');
            });
        };
    </script>
    <script>
        // Bildirimler sayfası fonksiyonları - EN BAŞTA TANIMLA
        window.filterNotifications = function(filter) {
            console.log('Filter çalışıyor:', filter);
            const items = document.querySelectorAll('.notification-item');
            const filterAllBtn = document.getElementById('filter-all');
            const filterUnreadBtn = document.getElementById('filter-unread');
            
            if (!items || items.length === 0) {
                console.error('Bildirim öğeleri bulunamadı');
                return;
            }
            
            items.forEach(item => {
                const isRead = item.dataset.read === '1' || item.getAttribute('data-read') === '1';
                console.log('Bildirim öğesi:', {isRead, dataRead: item.dataset.read, filter});
                
                if (filter === 'all') {
                    item.style.display = '';
                } else if (filter === 'unread') {
                    // Okunmamış bildirimleri göster (isRead === false veya '0')
                    if (isRead) {
                        item.style.display = 'none';
                    } else {
                        item.style.display = '';
                    }
                }
            });
            
            // Buton stillerini güncelle
            if (filterAllBtn && filterUnreadBtn) {
                if (filter === 'all') {
                    filterAllBtn.style.background = 'rgba(255,255,255,0.3)';
                    filterUnreadBtn.style.background = 'rgba(255,255,255,0.2)';
                } else {
                    filterAllBtn.style.background = 'rgba(255,255,255,0.2)';
                    filterUnreadBtn.style.background = 'rgba(255,255,255,0.3)';
                }
            }
        };
        
        window.markReadNotification = function(id, buttonElement) {
            if (!id) {
                alert('Bildirim ID bulunamadı');
                return false;
            }
            
            if (!buttonElement) {
                buttonElement = event ? event.target : null;
            }
            
            const originalText = buttonElement ? buttonElement.innerHTML : '';
            
            // Butonu devre dışı bırak
            if (buttonElement) {
                buttonElement.disabled = true;
                buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            }
            
            fetch('api/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + id
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data && data.success) {
                    // Butonu gizle ve arka planı güncelle
                    if (buttonElement) {
                        let notificationItem = buttonElement.closest('.notification-item');
                        if (!notificationItem) {
                            notificationItem = buttonElement.closest('div[style*="padding"]');
                        }
                        if (!notificationItem) {
                            notificationItem = buttonElement.parentElement.parentElement;
                        }
                        if (notificationItem) {
                            notificationItem.style.background = 'var(--light)';
                            notificationItem.style.borderLeftColor = 'var(--gray)';
                            notificationItem.dataset.read = '1';
                            // Okunmamış noktayı kaldır
                            const dot = notificationItem.querySelector('div[style*="position: absolute"]');
                            if (dot) dot.remove();
                        }
                        buttonElement.remove();
                    }
                    // Bildirim sayısını güncelle
                    if (typeof loadNotificationDropdown === 'function') {
                        loadNotificationDropdown();
                    }
                    // Sayfayı yenile
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    if (buttonElement) {
                        buttonElement.disabled = false;
                        buttonElement.innerHTML = originalText;
                    }
                    alert(data.message || 'Bir hata oluştu');
                }
            })
            .catch(error => {
                console.error('markReadNotification Error:', error);
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalText;
                }
                alert('Bir hata oluştu: ' + error.message);
            });
            
            return false;
        };
        
        window.markAllRead = function(buttonElement) {
            if (!buttonElement) {
                buttonElement = document.getElementById('markAllReadBtn');
            }
            
            if (!buttonElement) {
                alert('Buton bulunamadı');
                return;
            }
            
            // Butonu devre dışı bırak
            const originalText = buttonElement.innerHTML;
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            
            fetch('api/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'mark_all=1'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Tüm "Okundu" butonlarını kaldır
                    document.querySelectorAll('.mark-read-btn').forEach(btn => {
                        btn.remove();
                    });
                    
                    // Tüm bildirim kartlarının arka planını güncelle
                    document.querySelectorAll('.notification-item').forEach(div => {
                        div.style.background = 'var(--light)';
                        div.dataset.read = '1';
                    });
                    
                    // "Tümünü Okundu İşaretle" butonunu kaldır
                    if (buttonElement) {
                        buttonElement.remove();
                    }
                    
                    // Bildirim sayısını güncelle
                    if (typeof loadNotificationDropdown === 'function') {
                        loadNotificationDropdown();
                    }
                    
                    // Sayfayı yenile
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    if (buttonElement) {
                        buttonElement.disabled = false;
                        buttonElement.innerHTML = originalText;
                    }
                    alert(data.message || 'Bir hata oluştu');
                }
            })
            .catch(error => {
                console.error('markAllRead Error:', error);
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalText;
                }
                alert('Bir hata oluştu: ' + error.message);
            });
        };
    </script>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <!-- Modern Profil Header -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1rem; padding: 3rem 2rem; margin: 2rem 0; color: white; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div style="display: flex; align-items: center; gap: 2rem; flex-wrap: wrap;">
                <div style="width: 120px; height: 120px; border-radius: 50%; background: white; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: #667eea; box-shadow: 0 5px 15px rgba(0,0,0,0.3); flex-shrink: 0; border: 3px solid white; overflow: hidden;">
                    <i class="fas fa-user"></i>
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <h1 style="margin: 0 0 0.5rem 0; font-size: 2.5rem; display: flex; align-items: center; gap: 1rem;">
                        <?php echo htmlspecialchars($user['name']); ?>
                        <?php if ($user['is_admin']): ?>
                            <span style="background: rgba(255,255,255,0.3); padding: 0.25rem 0.75rem; border-radius: 1rem; font-size: 0.875rem; font-weight: normal;">
                                <i class="fas fa-shield-alt"></i> Admin
                            </span>
                        <?php endif; ?>
                    </h1>
                    <div style="display: flex; flex-wrap: wrap; gap: 1.5rem; margin-top: 1rem; opacity: 0.9;">
                        <?php if (!empty($user['university'])): ?>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-university"></i>
                                <span><?php echo htmlspecialchars($user['university']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($user['department'])): ?>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-graduation-cap"></i>
                                <span><?php echo htmlspecialchars($user['department']); ?></span>
                            </div>
                        <?php endif; ?>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-calendar"></i>
                            <span>Üyelik: <?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                <?php if ($is_own_profile): ?>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; margin-top: 1rem;">
                    <div style="display: flex; gap: 1rem; margin-right: 1rem; flex-wrap: wrap;">
                        <a href="messages.php" style="color: white; text-decoration: none; display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; background: rgba(255,255,255,0.1); border-radius: 0.5rem; transition: all 0.3s; position: relative;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                            <i class="fas fa-envelope"></i>
                            <span>Mesajlar</span>
                            <?php if ($unread_messages_count > 0): ?>
                                <span style="position: absolute; top: -5px; right: -5px; background: #ff4444; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: bold;">
                                    <?php echo $unread_messages_count > 99 ? '99+' : $unread_messages_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <a href="profile.php?id=<?php echo $user_id; ?>&notifications=1" class="btn" style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; backdrop-filter: blur(10px);">
                        <i class="fas fa-bell"></i> Bildirimler
                    </a>
                    <a href="settings.php" class="btn" style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; backdrop-filter: blur(10px);">
                        <i class="fas fa-cog"></i> Ayarlar
                    </a>
                </div>
                <?php else: ?>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <?php if (!$is_blocked_by_user && !$is_blocked_by_me): ?>
                    <button type="button" 
                            id="follow-btn" 
                            onclick="if(typeof window.toggleFollow === 'function') { window.toggleFollow(<?php echo $user_id; ?>, this); } else { console.error('toggleFollow fonksiyonu bulunamadı'); }" 
                            class="btn <?php echo $is_following ? 'btn-outline follow-secondary' : 'btn-primary'; ?>" 
                            style="background: <?php echo $is_following ? 'rgba(255,255,255,0.1)' : 'rgba(255,255,255,0.9)'; ?>; border: 1px solid rgba(255,255,255,0.2); color: <?php echo $is_following ? 'rgba(255,255,255,0.6)' : '#667eea'; ?>; backdrop-filter: blur(10px); font-weight: <?php echo $is_following ? '400' : 'bold'; ?>; min-width: 140px; transition: all 0.3s ease;">
                        <i class="fas <?php echo $is_following ? 'fa-user-check' : 'fa-user-plus'; ?>"></i> 
                        <span id="follow-text"><?php echo $is_following ? 'Takipten Çık' : 'Takip Et'; ?></span>
                    </button>
                    <?php endif; ?>
                    <?php if (!$is_blocked_by_user && !$is_blocked_by_me): ?>
                    <button type="button" onclick="openMessageModal(<?php echo $user_id; ?>, '<?php echo htmlspecialchars($user['name'], ENT_QUOTES); ?>')" class="btn" style="background: rgba(255,255,255,0.9); border: 1px solid rgba(255,255,255,0.3); color: #667eea; backdrop-filter: blur(10px); font-weight: bold;">
                        <i class="fas fa-envelope"></i> Mesaj Gönder
                    </button>
                    <?php endif; ?>
                    <button type="button" onclick="toggleBlock(<?php echo $user_id; ?>)" id="block-btn" class="btn" style="background: <?php echo $is_blocked ? 'rgba(220,53,69,0.9)' : 'rgba(255,255,255,0.2)'; ?>; border: 1px solid rgba(255,255,255,0.3); color: <?php echo $is_blocked ? 'white' : 'white'; ?>; backdrop-filter: blur(10px); font-weight: bold;">
                        <i class="fas <?php echo $is_blocked ? 'fa-unlock' : 'fa-ban'; ?>"></i> 
                        <span id="block-text"><?php echo $is_blocked ? 'Engeli Kaldır' : 'Engelle'; ?></span>
                    </button>
                    <button type="button" onclick="openReportModal(<?php echo $user_id; ?>, '<?php echo htmlspecialchars($user['name'], ENT_QUOTES); ?>')" class="btn" style="background: rgba(255,193,7,0.9); border: 1px solid rgba(255,255,255,0.3); color: #333; backdrop-filter: blur(10px); font-weight: bold;">
                        <i class="fas fa-flag"></i> Rapor Et
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modern İstatistik Kartları -->
        <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; margin: 2rem 0;">
            <div class="card stat-card" style="background: linear-gradient(135deg, var(--primary) 0%, #8B0000 100%); color: white; border: none; transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; min-height: 180px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;" onclick="window.location.href='profile.php?id=<?php echo $user_id; ?>&tab=notes';" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(139,0,0,0.4)'" onmouseout="this.style.transform=''; this.style.boxShadow=''">
                <div style="text-align: center; padding: 2rem; width: 100%; position: relative; z-index: 2;">
                    <div style="font-size: 3.5rem; margin-bottom: 1rem; opacity: 0.95; display: flex; justify-content: center;">
                        <i class="fas fa-book"></i>
                    </div>
                    <h2 style="margin: 0.5rem 0; font-size: 24px; font-weight: bold; line-height: 1.2;"><?php echo $stats['notes_count']; ?></h2>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">Not</p>
                </div>
                <div style="position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); pointer-events: none; z-index: 1;"></div>
            </div>
            <div class="card stat-card" style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); color: white; border: none; transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; min-height: 180px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;" onclick="window.location.href='profile.php?id=<?php echo $user_id; ?>&tab=pdfs';" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(37,99,235,0.4)'" onmouseout="this.style.transform=''; this.style.boxShadow=''">
                <div style="text-align: center; padding: 2rem; width: 100%; position: relative; z-index: 2;">
                    <div style="font-size: 3.5rem; margin-bottom: 1rem; opacity: 0.95; display: flex; justify-content: center;">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <h2 style="margin: 0.5rem 0; font-size: 24px; font-weight: bold; line-height: 1.2;"><?php echo $stats['pdfs_count']; ?></h2>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">PDF</p>
                </div>
                <div style="position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); pointer-events: none; z-index: 1;"></div>
            </div>
            <div class="card stat-card" style="background: linear-gradient(135deg, var(--success) 0%, #006400 100%); color: white; border: none; transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; min-height: 180px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;" onclick="window.location.href='profile.php?id=<?php echo $user_id; ?>&tab=exams';" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(0,100,0,0.4)'" onmouseout="this.style.transform=''; this.style.boxShadow=''">
                <div style="text-align: center; padding: 2rem; width: 100%; position: relative; z-index: 2;">
                    <div style="font-size: 3.5rem; margin-bottom: 1rem; opacity: 0.95; display: flex; justify-content: center;">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <h2 style="margin: 0.5rem 0; font-size: 24px; font-weight: bold; line-height: 1.2;"><?php echo $stats['exams_count']; ?></h2>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">Soru</p>
                </div>
                <div style="position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); pointer-events: none; z-index: 1;"></div>
            </div>
            <div class="card stat-card" style="background: linear-gradient(135deg, #6b21a8 0%, #4c1d95 100%); color: white; border: none; transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; min-height: 180px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;" onclick="window.location.href='profile.php?id=<?php echo $user_id; ?>&tab=forum';" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(107,33,168,0.4)'" onmouseout="this.style.transform=''; this.style.boxShadow=''">
                <div style="text-align: center; padding: 2rem; width: 100%; position: relative; z-index: 2;">
                    <div style="font-size: 3.5rem; margin-bottom: 1rem; opacity: 0.95; display: flex; justify-content: center;">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h2 style="margin: 0.5rem 0; font-size: 24px; font-weight: bold; line-height: 1.2;"><?php echo $stats['forum_posts_count']; ?></h2>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">Forum</p>
                </div>
                <div style="position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); pointer-events: none; z-index: 1;"></div>
            </div>
            <div class="card stat-card" style="background: linear-gradient(135deg, var(--warning) 0%, #FF8C00 100%); color: white; border: none; transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; min-height: 180px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;" onclick="window.location.href='profile.php?id=<?php echo $user_id; ?>&tab=projects';" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(255,140,0,0.4)'" onmouseout="this.style.transform=''; this.style.boxShadow=''">
                <div style="text-align: center; padding: 2rem; width: 100%; position: relative; z-index: 2;">
                    <div style="font-size: 3.5rem; margin-bottom: 1rem; opacity: 0.95; display: flex; justify-content: center;">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <h2 style="margin: 0.5rem 0; font-size: 24px; font-weight: bold; line-height: 1.2;"><?php echo $stats['projects_count']; ?></h2>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">Proje</p>
                </div>
                <div style="position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); pointer-events: none; z-index: 1;"></div>
            </div>
        </div>

        <?php if ($is_own_profile && isset($followers_list) && isset($following_list)): ?>
        <!-- Takipçiler ve Takip Edilenler Bölümü -->
        <div style="display: flex; gap: 1.5rem; margin: 2rem 0; justify-content: center; flex-wrap: wrap;">
            <!-- Takipçiler -->
            <div class="card" style="border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.1); max-width: 500px; flex: 1; min-width: 300px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 1.5rem; border-radius: 1rem 1rem 0 0; color: white; margin: -1.5rem -1.5rem 1.5rem -1.5rem;">
                    <h3 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-users"></i> Takipçiler
                    </h3>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">
                        <?php echo $followers_count; ?> takipçi
                    </p>
                </div>
                <div style="max-height: 500px; min-height: 200px; overflow-y: auto; overflow-x: hidden; scroll-behavior: smooth; position: relative;" id="followers-slide">
                    <?php if (empty($followers_list)): ?>
                        <div style="text-align: center; padding: 3rem 2rem; color: var(--secondary);">
                            <i class="fas fa-user-slash" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                            <p style="margin: 0;">Henüz takipçiniz yok</p>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 1rem; padding: 0.5rem;">
                            <?php foreach ($followers_list as $follower): ?>
                                <div style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border-radius: 0.5rem; transition: background 0.3s; position: relative;" onmouseover="this.style.background='var(--light)'" onmouseout="this.style.background='transparent'">
                                    <a href="profile.php?id=<?php echo $follower['id']; ?>" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 1; cursor: pointer;" onclick="window.location.href='profile.php?id=<?php echo $follower['id']; ?>'; return true;"></a>
                                    <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0; position: relative; z-index: 2; pointer-events: none;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div style="flex: 1; min-width: 0; position: relative; z-index: 2; pointer-events: none;">
                                        <a href="profile.php?id=<?php echo $follower['id']; ?>" style="color: var(--dark); text-decoration: none; font-weight: 600; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; pointer-events: auto !important; position: relative; z-index: 3; margin-bottom: 0.25rem;" onclick="window.location.href='profile.php?id=<?php echo $follower['id']; ?>'; return true;">
                                            <?php echo htmlspecialchars($follower['name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                        <?php if (!empty($follower['university']) || !empty($follower['department'])): ?>
                                            <div style="color: #9e9e9e; font-size: 0.8rem; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?php if (!empty($follower['university'])): ?>
                                                    <i class="fas fa-university" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($follower['university'], ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                                <?php if (!empty($follower['department'])): ?>
                                                    <?php if (!empty($follower['university'])): ?> • <?php endif; ?>
                                                    <i class="fas fa-graduation-cap" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($follower['department'], ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (isset($follower['is_following']) && $follower['is_following'] && $follower['id'] != $current_user_id): ?>
                                        <button type="button" 
                                                id="followBtn_<?php echo $follower['id']; ?>"
                                                class="unfollow-icon-btn"
                                                onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.toggleFollow === 'function') { window.toggleFollow(<?php echo $follower['id']; ?>, this); } else { console.error('toggleFollow fonksiyonu bulunamadı'); } return false;"
                                                style="width: 32px; height: 32px; padding: 0; border: none; background: rgba(0,0,0,0.05); border-radius: 50%; cursor: pointer; z-index: 1000; position: relative; pointer-events: auto !important; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; color: rgba(0,0,0,0.4);"
                                                title="Takipten Çık"
                                                onmouseover="this.style.background='rgba(229, 115, 115, 0.1)'; this.style.color='rgba(229, 115, 115, 0.8)';"
                                                onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.color='rgba(0,0,0,0.4)';">
                                            <i class="fas fa-user-check" style="font-size: 0.75rem;"></i>
                                        </button>
                                    <?php elseif (!$follower['is_following'] && $follower['id'] != $current_user_id): ?>
                                        <button type="button" 
                                                id="followBtn_<?php echo $follower['id']; ?>"
                                                class="follow-icon-btn"
                                                onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.toggleFollow === 'function') { window.toggleFollow(<?php echo $follower['id']; ?>, this); } else { console.error('toggleFollow fonksiyonu bulunamadı'); } return false;"
                                                style="width: 32px; height: 32px; padding: 0; border: none; background: rgba(0,0,0,0.05); border-radius: 50%; cursor: pointer; z-index: 1000; position: relative; pointer-events: auto !important; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; color: rgba(0,0,0,0.4);"
                                                title="Takip Et"
                                                onmouseover="this.style.background='rgba(102, 126, 234, 0.1)'; this.style.color='rgba(102, 126, 234, 0.8)';"
                                                onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.color='rgba(0,0,0,0.4)';">
                                            <i class="fas fa-user-plus" style="font-size: 0.75rem;"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Takip Edilenler -->
            <div class="card" style="border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.1); max-width: 500px; flex: 1; min-width: 300px;">
                <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 1.5rem; border-radius: 1rem 1rem 0 0; color: white; margin: -1.5rem -1.5rem 1.5rem -1.5rem;">
                    <h3 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-user-plus"></i> Takip Ettiklerim
                    </h3>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9; font-size: 1.1rem;">
                        <?php echo $following_count; ?> kişi takip ediliyor
                    </p>
                </div>
                <div style="max-height: 500px; min-height: 200px; overflow-y: auto; overflow-x: hidden; scroll-behavior: smooth; position: relative;" id="following-slide">
                    <?php if (empty($following_list)): ?>
                        <div style="text-align: center; padding: 3rem 2rem; color: var(--secondary);">
                            <i class="fas fa-user-plus" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                            <p style="margin: 0;">Henüz kimseyi takip etmiyorsunuz</p>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 1rem; padding: 0.5rem;">
                            <?php foreach ($following_list as $following): ?>
                                <div style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border-radius: 0.5rem; transition: background 0.3s; position: relative;" onmouseover="this.style.background='var(--light)'" onmouseout="this.style.background='transparent'">
                                    <a href="profile.php?id=<?php echo $following['id']; ?>" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 1; cursor: pointer;" onclick="window.location.href='profile.php?id=<?php echo $following['id']; ?>'; return true;"></a>
                                    <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0; position: relative; z-index: 2; pointer-events: none;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div style="flex: 1; min-width: 0; position: relative; z-index: 2; pointer-events: none;">
                                        <a href="profile.php?id=<?php echo $following['id']; ?>" style="color: var(--dark); text-decoration: none; font-weight: 600; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; pointer-events: auto !important; position: relative; z-index: 3; margin-bottom: 0.25rem;" onclick="window.location.href='profile.php?id=<?php echo $following['id']; ?>'; return true;">
                                            <?php echo htmlspecialchars($following['name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                        <?php if (!empty($following['university']) || !empty($following['department'])): ?>
                                            <div style="color: #9e9e9e; font-size: 0.8rem; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?php if (!empty($following['university'])): ?>
                                                    <i class="fas fa-university" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($following['university'], ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                                <?php if (!empty($following['department'])): ?>
                                                    <?php if (!empty($following['university'])): ?> • <?php endif; ?>
                                                    <i class="fas fa-graduation-cap" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($following['department'], ENT_QUOTES, 'UTF-8'); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($following['id'] != $current_user_id): ?>
                                        <button type="button" 
                                                id="unfollowBtn_<?php echo $following['id']; ?>"
                                                class="unfollow-icon-btn"
                                                data-user-id="<?php echo $following['id']; ?>"
                                                onclick="(function(e){e.stopPropagation();e.preventDefault();e.stopImmediatePropagation();if(typeof window.toggleFollow==='function'){window.toggleFollow(<?php echo $following['id']; ?>,this);}else{console.error('toggleFollow fonksiyonu bulunamadı');}return false;})(event);"
                                                style="width: 32px; height: 32px; padding: 0; border: none; background: rgba(0,0,0,0.05); border-radius: 50%; cursor: pointer; z-index: 10000; position: relative; pointer-events: auto !important; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; color: rgba(0,0,0,0.4);"
                                                title="Takipten Çık"
                                                onmouseover="this.style.background='rgba(229, 115, 115, 0.1)'; this.style.color='rgba(229, 115, 115, 0.8)';"
                                                onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.color='rgba(0,0,0,0.4)';">
                                            <i class="fas fa-user-check" style="font-size: 0.75rem;"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_notifications): ?>
        <div class="card" style="margin: 2rem 0; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 2rem; border-radius: 1rem 1rem 0 0; color: white; margin: -1.5rem -1.5rem 2rem -1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <h2 style="margin: 0; display: flex; align-items: center; gap: 0.75rem; font-size: 1.75rem;">
                        <i class="fas fa-bell"></i> Bildirimler
                        <?php if ($has_unread): ?>
                            <span style="background: rgba(255,255,255,0.3); padding: 0.25rem 0.75rem; border-radius: 1rem; font-size: 0.875rem; font-weight: normal;">
                                <?php echo count(array_filter($notifications, function($n) { return !$n['is_read']; })); ?> Okunmamış
                            </span>
                        <?php endif; ?>
                    </h2>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <button type="button" onclick="console.log('TÜMÜ BUTONUNA TIKLANDI'); event.stopPropagation(); event.stopImmediatePropagation(); event.preventDefault(); filterNotifications('all'); return false;" class="btn filter-btn" data-filter="all" style="background: rgba(255,255,255,0.3); border: 1px solid rgba(255,255,255,0.3); color: white; backdrop-filter: blur(10px); cursor: pointer; z-index: 10000; position: relative; pointer-events: auto !important;" id="filter-all">
                            <i class="fas fa-list"></i> Tümü
                        </button>
                        <button type="button" onclick="console.log('OKUNMAMIŞ BUTONUNA TIKLANDI'); event.stopPropagation(); event.stopImmediatePropagation(); event.preventDefault(); filterNotifications('unread'); return false;" class="btn filter-btn" data-filter="unread" style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; backdrop-filter: blur(10px); cursor: pointer; z-index: 10000; position: relative; pointer-events: auto !important;" id="filter-unread">
                            <i class="fas fa-envelope"></i> Okunmamış
                        </button>
                        <?php if ($has_unread): ?>
                            <button type="button" onclick="console.log('TÜMÜNÜ OKUNDU İŞARETLE BUTONUNA TIKLANDI'); event.stopPropagation(); event.stopImmediatePropagation(); event.preventDefault(); markAllRead(this); return false;" id="markAllReadBtn" class="btn" style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; backdrop-filter: blur(10px); cursor: pointer; z-index: 10000; position: relative; pointer-events: auto !important;">
                                <i class="fas fa-check-double"></i> Tümünü Okundu İşaretle
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (empty($notifications)): ?>
                <div style="text-align: center; padding: 4rem 2rem; color: var(--secondary);">
                    <i class="fas fa-bell-slash" style="font-size: 4rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                    <h3 style="margin: 0.5rem 0;">Bildiriminiz yok</h3>
                    <p style="margin: 0;">Yeni bildirimler burada görünecek</p>
                </div>
            <?php else: ?>
                <div id="notifications-list" style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($notifications as $notif): 
                        // Bildirim linkini belirle
                        $notificationUrl = '#';
                        
                        // Bildirim tipine göre URL belirle
                        if (!empty($notif['type'])) {
                            switch ($notif['type']) {
                                case 'message':
                                    // Mesaj bildirimi - mesajlar sayfasına yönlendir
                                    if (!empty($notif['item_id'])) {
                                        $notificationUrl = 'messages.php?user_id=' . $notif['item_id'];
                                    } else {
                                        $notificationUrl = 'messages.php';
                                    }
                                    break;
                                case 'follow':
                                    // Takip bildirimi - takip eden kullanıcının profiline yönlendir
                                    if (!empty($notif['item_id'])) {
                                        $notificationUrl = 'profile.php?id=' . $notif['item_id'];
                                    } else {
                                        $notificationUrl = '#';
                                    }
                                    break;
                                default:
                                    // Diğer bildirim tipleri için item_type ve item_id kullan
                                    if (!empty($notif['item_type']) && !empty($notif['item_id'])) {
                                        switch ($notif['item_type']) {
                                            case 'note':
                                                $notificationUrl = 'note_detail.php?id=' . $notif['item_id'];
                                                break;
                                            case 'pdf':
                                                $notificationUrl = 'pdfs.php';
                                                break;
                                            case 'exam':
                                                $notificationUrl = 'exam_detail.php?id=' . $notif['item_id'];
                                                break;
                                            case 'forum_post':
                                                $notificationUrl = 'forum_post.php?id=' . $notif['item_id'];
                                                break;
                                            case 'project':
                                                $notificationUrl = 'projects.php';
                                                break;
                                            case 'comment':
                                                // Comment için parent item'a yönlendir
                                                $comment_id = $notif['item_id'];
                                                $stmt = $pdo->prepare("SELECT post_id, note_id, pdf_id, exam_id FROM comments WHERE id = ?");
                                                $stmt->execute([$comment_id]);
                                                $comment = $stmt->fetch();
                                                if ($comment) {
                                                    if ($comment['post_id']) {
                                                        $notificationUrl = 'forum_post.php?id=' . $comment['post_id'] . '#comment-' . $comment_id;
                                                    } elseif ($comment['note_id']) {
                                                        $notificationUrl = 'note_detail.php?id=' . $comment['note_id'] . '#comment-' . $comment_id;
                                                    } elseif ($comment['exam_id']) {
                                                        $notificationUrl = 'exam_detail.php?id=' . $comment['exam_id'] . '#comment-' . $comment_id;
                                                    } elseif ($comment['pdf_id']) {
                                                        $notificationUrl = 'pdfs.php#comment-' . $comment_id;
                                                    } else {
                                                        $notificationUrl = '#';
                                                    }
                                                } else {
                                                    $notificationUrl = '#';
                                                }
                                                break;
                                            case 'user':
                                                // User tipi bildirimler (takip, mesaj vb.) için profil sayfasına yönlendir
                                                $notificationUrl = 'profile.php?id=' . $notif['item_id'];
                                                break;
                                        }
                                    }
                                    break;
                            }
                        }
                    ?>
                        <div class="card notification-item" 
                             data-notif-id="<?php echo $notif['id']; ?>" 
                             data-url="<?php echo $notificationUrl; ?>" 
                             data-read="<?php echo $notif['is_read'] ? '1' : '0'; ?>"
                             onclick="handleNotificationClick(event, '<?php echo htmlspecialchars($notificationUrl, ENT_QUOTES); ?>')"
                             style="padding: 1.5rem; background: white; <?php if (!$notif['is_read']): ?>
                                border-left: 6px solid <?php 
                                    $colors = [
                                        'like' => '#fa709a',
                                        'comment' => '#4facfe',
                                        'favorite' => '#fee140',
                                        'reply' => '#30cfd0',
                                        'admin' => '#667eea'
                                    ];
                                    echo $colors[$notif['type']] ?? 'var(--primary)';
                                ?>;
                             <?php else: ?>
                                border-left: 1px solid #e0e0e0;
                             <?php endif; ?> border-radius: 12px; position: relative; transition: all 0.3s; box-shadow: 0 5px 15px rgba(0,0,0,0.05); cursor: pointer; transform: scale(1); pointer-events: auto !important; z-index: 1;"
                             onmouseover="this.style.transform='scale(1.02)'; this.style.boxShadow='0 8px 25px rgba(0,0,0,0.08)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.05)';">
                            <?php if (!$notif['is_read']): ?>
                                <div style="position: absolute; top: 1rem; right: 1rem; width: 10px; height: 10px; background: var(--primary); border-radius: 50%; animation: pulse 2s infinite;"></div>
                            <?php endif; ?>
                            <div style="display: flex; justify-content: space-between; align-items: start; gap: 1rem;">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem;">
                                        <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; flex-shrink: 0;">
                                            <?php
                                            $icon = 'fa-bell';
                                            if (!empty($notif['type'])) {
                                                switch ($notif['type']) {
                                                    case 'like': $icon = 'fa-heart'; break;
                                                    case 'comment': $icon = 'fa-comment'; break;
                                                    case 'favorite': $icon = 'fa-star'; break;
                                                    case 'reply': $icon = 'fa-reply'; break;
                                                    default: $icon = 'fa-bell';
                                                }
                                            }
                                            ?>
                                            <i class="fas <?php echo $icon; ?>"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <strong style="display: block; color: var(--dark); font-size: 1.05rem; margin-bottom: 0.25rem;"><?php 
                                                $title = htmlspecialchars($notif['title']);
                                                // "note" kelimesini "Not" ile değiştir
                                                $title = str_replace('note beğenildi', 'Not beğenildi', $title);
                                                $title = str_replace('note', 'Not', $title);
                                                echo $title;
                                            ?></strong>
                                            <small style="color: var(--secondary); display: flex; align-items: center; gap: 0.5rem;">
                                                <i class="fas fa-clock"></i>
                                                <?php 
                                                $date = new DateTime($notif['created_at']);
                                                $now = new DateTime();
                                                $diff = $now->diff($date);
                                                if ($diff->days == 0) {
                                                    if ($diff->h == 0) {
                                                        echo $diff->i . ' dk önce';
                                                    } else {
                                                        echo $diff->h . ' sa önce';
                                                    }
                                                } else if ($diff->days < 7) {
                                                    echo $diff->days . ' gün önce';
                                                } else {
                                                    echo $date->format('d M Y H:i');
                                                }
                                                ?>
                                            </small>
                                        </div>
                                    </div>
                                    <p style="margin: 0.75rem 0 0 0; color: var(--secondary); line-height: 1.6; padding-left: 3.25rem;"><?php echo htmlspecialchars($notif['message']); ?></p>
                                </div>
                                <?php if (!$notif['is_read']): ?>
                                    <button type="button" onclick="console.log('OKUNDU BUTONUNA TIKLANDI, ID: <?php echo $notif['id']; ?>'); event.stopPropagation(); event.stopImmediatePropagation(); event.preventDefault(); markReadNotification(<?php echo $notif['id']; ?>, this); return false;" id="mark-read-btn-<?php echo $notif['id']; ?>" class="mark-read-btn" style="width: 32px; height: 32px; padding: 0; border: none; background: rgba(0,0,0,0.05); border-radius: 50%; cursor: pointer; z-index: 10000; position: relative; flex-shrink: 0; pointer-events: auto !important; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; color: rgba(0,0,0,0.4);" data-notif-id="<?php echo $notif['id']; ?>" title="Okundu işaretle" onmouseover="this.style.background='rgba(0,0,0,0.1)'; this.style.color='rgba(0,0,0,0.6)';" onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.color='rgba(0,0,0,0.4)';">
                                        <i class="fas fa-check" style="font-size: 0.75rem;"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Tab Menüsü -->
        <div style="display: flex; gap: 0.5rem; margin: 2rem 0; border-bottom: 2px solid var(--gray); flex-wrap: wrap; align-items: center;">
            <a href="profile.php?id=<?php echo $user_id; ?>&tab=notes" 
               class="btn <?php echo $tab == 'notes' ? 'btn-primary' : 'btn-outline'; ?>" 
               style="border-radius: 0.5rem 0.5rem 0 0; white-space: nowrap;">
                Notlar (<?php echo count($user_notes_all); ?>)
            </a>
            <a href="profile.php?id=<?php echo $user_id; ?>&tab=pdfs" 
               class="btn <?php echo $tab == 'pdfs' ? 'btn-primary' : 'btn-outline'; ?>" 
               style="border-radius: 0.5rem 0.5rem 0 0; white-space: nowrap;">
                PDF'ler (<?php echo count($user_pdfs_all); ?>)
            </a>
            <a href="profile.php?id=<?php echo $user_id; ?>&tab=exams" 
               class="btn <?php echo $tab == 'exams' ? 'btn-primary' : 'btn-outline'; ?>" 
               style="border-radius: 0.5rem 0.5rem 0 0; white-space: nowrap;">
                Sorular (<?php echo count($user_exams_all); ?>)
            </a>
            <a href="profile.php?id=<?php echo $user_id; ?>&tab=forum" 
               class="btn <?php echo $tab == 'forum' ? 'btn-primary' : 'btn-outline'; ?>" 
               style="border-radius: 0.5rem 0.5rem 0 0; white-space: nowrap;">
                Forum (<?php echo count($user_forum_posts_all); ?>)
            </a>
            <a href="profile.php?id=<?php echo $user_id; ?>&tab=projects" 
               class="btn <?php echo $tab == 'projects' ? 'btn-primary' : 'btn-outline'; ?>" 
               style="border-radius: 0.5rem 0.5rem 0 0; white-space: nowrap;">
                Projeler (<?php echo count($user_projects_all); ?>)
            </a>
            <?php if ($is_own_profile): ?>
            <a href="profile.php?id=<?php echo $user_id; ?>&tab=activity" 
               class="btn <?php echo $tab == 'activity' ? 'btn-primary' : 'btn-outline'; ?>" 
               style="border-radius: 0.5rem 0.5rem 0 0; white-space: nowrap;">
                <i class="fas fa-star"></i> Hareketlerim
            </a>
            <?php endif; ?>
        </div>

        <?php if ($is_blocked_by_user || $is_blocked_by_me): ?>
        <div class="card" style="margin: 2rem 0; background: #fff3cd; border: 2px solid #ffc107; padding: 2rem; text-align: center;">
            <i class="fas fa-ban" style="font-size: 3rem; color: #856404; margin-bottom: 1rem;"></i>
            <h2 style="color: #856404; margin-bottom: 1rem;">Bu Profil Erişilemez</h2>
            <p style="color: #856404; font-size: 1.1rem;">
                <?php if ($is_blocked_by_user): ?>
                    Bu kullanıcı sizi engellemiş. Profil içeriklerini göremezsiniz.
                <?php else: ?>
                    Bu kullanıcıyı engellediniz. Profil içeriklerini göremezsiniz.
                <?php endif; ?>
            </p>
        </div>
        <?php endif; ?>

        <?php if ($tab == 'notes'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-book"></i> Tüm Notlarım (<?php echo count($user_notes_all); ?>)</h2>
            <div class="cards-grid" style="margin-top: 1rem;">
                <?php foreach ($user_notes_all as $note): ?>
                    <div class="card note-card" style="cursor: pointer; position: relative; z-index: 1;" onclick="if(!event.target.closest('button') && !event.target.closest('a')) { window.location.href='note_detail.php?id=<?php echo $note['id']; ?>'; }">
                        <h3 style="cursor: pointer;"><?php echo htmlspecialchars($note['title']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($note['content'], 0, 100)); ?>...</p>
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem; position: relative; z-index: 100; pointer-events: auto;">
                            <a href="note_detail.php?id=<?php echo $note['id']; ?>" class="btn btn-sm btn-outline" style="flex: 1; text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.location.href='note_detail.php?id=<?php echo $note['id']; ?>'; return false;">Görüntüle</a>
                            <?php if ($is_own_profile || isAdmin()): ?>
                                <button class="btn btn-sm btn-danger" style="z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.deleteNote === 'function') { window.deleteNote(<?php echo $note['id']; ?>); } else { console.error('deleteNote fonksiyonu bulunamadı'); } return false;" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($user_notes_all)): ?>
                    <p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz not paylaşılmamış.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'pdfs'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-file-pdf"></i> Tüm PDF'lerim (<?php echo count($user_pdfs_all); ?>)</h2>
            <div class="cards-grid" style="margin-top: 1rem;">
                <?php foreach ($user_pdfs_all as $pdf): ?>
                    <div class="card" style="cursor: pointer; position: relative; z-index: 1;" onclick="if(!event.target.closest('button') && !event.target.closest('a')) { const url = '<?php echo !empty($pdf['file_url']) ? htmlspecialchars($pdf['file_url'], ENT_QUOTES) : ''; ?>'; if(url) { window.open(url, '_blank'); } }">
                        <h3 style="cursor: pointer;"><?php echo htmlspecialchars($pdf['title']); ?></h3>
                        <?php if ($pdf['description']): ?>
                            <p><?php echo htmlspecialchars(substr($pdf['description'], 0, 100)); ?>...</p>
                        <?php endif; ?>
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem; position: relative; z-index: 100; pointer-events: auto;">
                            <?php 
                            $pdf_url = $pdf['file_url'] ?? '';
                            // Eğer göreli yol ise, başına / ekle
                            if (!empty($pdf_url) && !filter_var($pdf_url, FILTER_VALIDATE_URL) && strpos($pdf_url, 'http') !== 0) {
                                // Göreli yol ise, başına / ekle
                                if (strpos($pdf_url, '/') !== 0) {
                                    $pdf_url = '/' . $pdf_url;
                                }
                            }
                            ?>
                            <?php if (!empty($pdf_url)): ?>
                                <a href="<?php echo htmlspecialchars($pdf_url); ?>" target="_blank" class="btn btn-sm btn-primary" style="flex: 1; text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.open('<?php echo htmlspecialchars($pdf_url, ENT_QUOTES); ?>', '_blank'); return false;">
                                    <i class="fas fa-download"></i> İndir
                                </a>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline" style="flex: 1; z-index: 101; position: relative; pointer-events: auto;" disabled title="PDF URL bulunamadı" onclick="event.stopPropagation(); event.preventDefault();">
                                    <i class="fas fa-exclamation-triangle"></i> URL Yok
                                </button>
                            <?php endif; ?>
                            <?php if ($is_own_profile || isAdmin()): ?>
                                <button class="btn btn-sm btn-danger" style="z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.deletePdf === 'function') { window.deletePdf(<?php echo $pdf['id']; ?>); } else { console.error('deletePdf fonksiyonu bulunamadı'); } return false;" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($user_pdfs_all)): ?>
                    <p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz PDF paylaşılmamış.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'exams'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-question-circle"></i> Tüm Sorularım (<?php echo count($user_exams_all); ?>)</h2>
            <div class="cards-grid" style="margin-top: 1rem;">
                <?php foreach ($user_exams_all as $exam): ?>
                    <div class="card" style="cursor: pointer; position: relative; z-index: 1;" onclick="if(!event.target.closest('button') && !event.target.closest('a')) { window.location.href='exam_detail.php?id=<?php echo $exam['id']; ?>'; }">
                        <h3 style="cursor: pointer;"><?php echo htmlspecialchars($exam['title']); ?></h3>
                        <?php if ($exam['description']): ?>
                            <p><?php echo htmlspecialchars(substr($exam['description'], 0, 100)); ?>...</p>
                        <?php endif; ?>
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem; position: relative; z-index: 100; pointer-events: auto;">
                            <a href="exam_detail.php?id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-outline" style="flex: 1; text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.location.href='exam_detail.php?id=<?php echo $exam['id']; ?>'; return false;">Görüntüle</a>
                            <?php if ($is_own_profile || isAdmin()): ?>
                                <button class="btn btn-sm btn-danger" style="z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.deleteExam(<?php echo $exam['id']; ?>);" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($user_exams_all)): ?>
                    <p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz soru paylaşılmamış.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'forum'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-comments"></i> Tüm Forum Gönderilerim (<?php echo count($user_forum_posts_all); ?>)</h2>
            <div class="cards-grid" style="margin-top: 1rem;">
                <?php foreach ($user_forum_posts_all as $post): ?>
                    <div class="card" style="cursor: pointer; position: relative; z-index: 1;" onclick="if(!event.target.closest('button') && !event.target.closest('a')) { window.location.href='forum_post.php?id=<?php echo $post['id']; ?>'; }">
                        <h3 style="cursor: pointer;"><?php echo htmlspecialchars($post['title']); ?></h3>
                        <?php if ($post['content']): ?>
                            <p><?php echo htmlspecialchars(substr($post['content'], 0, 100)); ?>...</p>
                        <?php endif; ?>
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem; position: relative; z-index: 100; pointer-events: auto;">
                            <a href="forum_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline" style="flex: 1; text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.location.href='forum_post.php?id=<?php echo $post['id']; ?>'; return false;">Görüntüle</a>
                            <?php if ($is_own_profile || isAdmin()): ?>
                                <button class="btn btn-sm btn-danger" style="z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.deletePost === 'function') { window.deletePost(<?php echo $post['id']; ?>); } else { console.error('deletePost fonksiyonu bulunamadı'); } return false;" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($user_forum_posts_all)): ?>
                    <p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz forum gönderisi paylaşılmamış.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'projects'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-project-diagram"></i> Tüm Projelerim (<?php echo count($user_projects_all); ?>)</h2>
            <div class="cards-grid" style="margin-top: 1rem;">
                <?php foreach ($user_projects_all as $project): ?>
                    <div class="card" style="cursor: pointer; position: relative; z-index: 1;">
                        <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                        <?php if ($project['description']): ?>
                            <p><?php echo htmlspecialchars(substr($project['description'], 0, 100)); ?>...</p>
                        <?php endif; ?>
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem; position: relative; z-index: 100; pointer-events: auto; flex-wrap: wrap;">
                            <?php 
                            $project_file_url = $project['file_url'] ?? null;
                            // Eğer göreli yol ise, başına / ekle
                            if (!empty($project_file_url) && !filter_var($project_file_url, FILTER_VALIDATE_URL) && strpos($project_file_url, 'http') !== 0) {
                                // Göreli yol ise, başına / ekle
                                if (strpos($project_file_url, '/') !== 0) {
                                    $project_file_url = '/' . $project_file_url;
                                }
                            }
                            ?>
                            <?php if (!empty($project_file_url)): ?>
                                <a href="<?php echo htmlspecialchars($project_file_url); ?>" target="_blank" class="btn btn-sm btn-primary" style="text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.open('<?php echo htmlspecialchars($project_file_url, ENT_QUOTES); ?>', '_blank'); return false;">
                                    <i class="fas fa-download"></i> İndir
                                </a>
                            <?php endif; ?>
                            <?php if ($project['github_url']): ?>
                                <a href="<?php echo htmlspecialchars($project['github_url']); ?>" target="_blank" class="btn btn-sm btn-outline" style="text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.open('<?php echo htmlspecialchars($project['github_url'], ENT_QUOTES); ?>', '_blank'); return false;">
                                    <i class="fab fa-github"></i> GitHub
                                </a>
                            <?php endif; ?>
                            <?php if ($project['live_url']): ?>
                                <a href="<?php echo htmlspecialchars($project['live_url']); ?>" target="_blank" class="btn btn-sm btn-primary" style="text-decoration: none; z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); window.open('<?php echo htmlspecialchars($project['live_url'], ENT_QUOTES); ?>', '_blank'); return false;">
                                    <i class="fas fa-external-link-alt"></i> Canlı
                                </a>
                            <?php endif; ?>
                            <?php if ($is_own_profile || isAdmin()): ?>
                                <button class="btn btn-sm btn-danger" style="z-index: 101; position: relative; pointer-events: auto;" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.deleteProject === 'function') { window.deleteProject(<?php echo $project['id']; ?>); } else { console.error('deleteProject fonksiyonu bulunamadı'); } return false;" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($user_projects_all)): ?>
                    <p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz proje paylaşılmamış.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'activity' && $is_own_profile): ?>
        <!-- Instagram benzeri Hareketlerim bölümü -->
        <div style="margin: 2rem 0;">
            <!-- Sadece Favoriler -->
            <div style="margin-bottom: 2rem;">
                <h2 style="margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.75rem;">
                    <i class="fas fa-star" style="color: #ffd700;"></i> 
                    <span>Favorilerim (<?php echo count($user_favorites); ?>)</span>
                </h2>
            </div>
            
            <!-- Favoriler Grid -->
            <div id="activityGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
                <?php 
                // Sadece favorileri kullan (beğenileri kaldır)
                $all_activities = [];
                
                // Favorileri ekle (sadece silinmemiş olanlar)
                foreach ($user_favorites as $fav) {
                    if (!empty($fav['item_title'])) { // Silinmemiş içerikler
                        $all_activities[] = [
                            'type' => 'favorite',
                            'item_type' => $fav['item_type'],
                            'item_id' => $fav['item_id'],
                            'item_title' => $fav['item_title'],
                            'item_image' => $fav['item_image'] ?? null,
                            'created_at' => $fav['created_at']
                        ];
                    }
                }
                
                // Tarihe göre sırala (en yeni önce)
                usort($all_activities, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                
                foreach ($all_activities as $activity): 
                    // URL belirleme
                    $item_url = '';
                    switch ($activity['item_type']) {
                        case 'note':
                            $item_url = 'note_detail.php?id=' . $activity['item_id'];
                            break;
                        case 'pdf':
                            $item_url = 'pdfs.php#pdf-' . $activity['item_id'];
                            break;
                        case 'exam':
                            $item_url = 'exam_detail.php?id=' . $activity['item_id'];
                            break;
                        case 'forum_post':
                            $item_url = 'forum_post.php?id=' . $activity['item_id'];
                            break;
                        case 'project':
                            $item_url = 'projects.php#project-' . $activity['item_id'];
                            break;
                        case 'comment':
                            // Yorum için parent içeriğe git
                            try {
                                $commentStmt = $pdo->prepare("SELECT note_id, pdf_id, exam_id, post_id FROM comments WHERE id = ?");
                                $commentStmt->execute([$activity['item_id']]);
                                $comment = $commentStmt->fetch();
                                if ($comment) {
                                    if ($comment['note_id']) {
                                        $item_url = 'note_detail.php?id=' . $comment['note_id'] . '#comment-' . $activity['item_id'];
                                    } elseif ($comment['exam_id']) {
                                        $item_url = 'exam_detail.php?id=' . $comment['exam_id'] . '#comment-' . $activity['item_id'];
                                    } elseif ($comment['post_id']) {
                                        $item_url = 'forum_post.php?id=' . $comment['post_id'] . '#comment-' . $activity['item_id'];
                                    }
                                }
                            } catch (PDOException $e) {
                                error_log('Comment URL error: ' . $e->getMessage());
                            }
                            break;
                    }
                    
                    // Resim URL'i parse et (JSON array olabilir)
                    $image_url = null;
                    if (!empty($activity['item_image'])) {
                        $img_data = json_decode($activity['item_image'], true);
                        if (is_array($img_data) && !empty($img_data[0])) {
                            $image_url = $img_data[0];
                        } else {
                            $image_url = $activity['item_image'];
                        }
                    }
                ?>
                    <div class="card activity-item" 
                         data-activity-type="<?php echo $activity['type']; ?>"
                         style="position: relative; aspect-ratio: 1; border-radius: 12px; overflow: hidden; cursor: pointer; background: white; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.3s ease, box-shadow 0.3s ease; display: flex; flex-direction: column; align-items: center; justify-content: center;"
                         onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 8px 25px rgba(0,0,0,0.08)';"
                         onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.05)';"
                         onclick="window.location.href='<?php echo htmlspecialchars($item_url); ?>';">
                        <?php if ($image_url): ?>
                            <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                 alt="<?php echo htmlspecialchars($activity['item_title']); ?>"
                                 style="width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; z-index: 1;">
                            <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1rem; text-align: center; color: white; z-index: 2; background: rgba(0,0,0,0.3);">
                                <?php if ($activity['item_type'] == 'note'): ?>
                                    <i class="fas fa-book" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <?php elseif ($activity['item_type'] == 'pdf'): ?>
                                    <i class="fas fa-file-pdf" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <?php elseif ($activity['item_type'] == 'exam'): ?>
                                    <i class="fas fa-question-circle" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <?php elseif ($activity['item_type'] == 'forum_post'): ?>
                                    <i class="fas fa-comments" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <?php elseif ($activity['item_type'] == 'project'): ?>
                                    <i class="fas fa-project-diagram" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <?php elseif ($activity['item_type'] == 'comment'): ?>
                                    <i class="fas fa-comment" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <?php endif; ?>
                                <span style="font-size: 0.875rem; font-weight: 600; text-shadow: 0 2px 4px rgba(0,0,0,0.5);"><?php echo htmlspecialchars(substr($activity['item_title'], 0, 30)); ?><?php echo strlen($activity['item_title']) > 30 ? '...' : ''; ?></span>
                            </div>
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1rem; text-align: center; color: var(--secondary);">
                                <?php if ($activity['item_type'] == 'note'): ?>
                                    <i class="fas fa-book" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--primary);"></i>
                                <?php elseif ($activity['item_type'] == 'pdf'): ?>
                                    <i class="fas fa-file-pdf" style="font-size: 2rem; margin-bottom: 0.5rem; color: #dc3545;"></i>
                                <?php elseif ($activity['item_type'] == 'exam'): ?>
                                    <i class="fas fa-question-circle" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--success);"></i>
                                <?php elseif ($activity['item_type'] == 'forum_post'): ?>
                                    <i class="fas fa-comments" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--warning);"></i>
                                <?php elseif ($activity['item_type'] == 'project'): ?>
                                    <i class="fas fa-project-diagram" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--info);"></i>
                                <?php elseif ($activity['item_type'] == 'comment'): ?>
                                    <i class="fas fa-comment" style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--secondary);"></i>
                                <?php endif; ?>
                                <span style="font-size: 0.875rem; font-weight: 600;"><?php echo htmlspecialchars(substr($activity['item_title'], 0, 30)); ?><?php echo strlen($activity['item_title']) > 30 ? '...' : ''; ?></span>
                            </div>
                        <?php endif; ?>
                        <!-- Favori badge -->
                        <div style="position: absolute; top: 0.5rem; right: 0.5rem; background: rgba(0,0,0,0.7); color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; display: flex; align-items: center; gap: 0.25rem;">
                            <i class="fas fa-star" style="color: #ffd700;"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($all_activities)): ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 4rem 2rem; color: var(--secondary);">
                        <i class="fas fa-star" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5; color: #ffd700;"></i>
                        <h3>Henüz favori yok</h3>
                        <p>Favorilediğiniz içerikler burada görünecek.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'followers'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-users"></i> <?php echo $is_own_profile ? 'Takipçilerim' : (isset($user['name']) ? htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') : 'Kullanıcı') . '\'in Takipçileri'; ?> (<?php echo isset($followers_list) && is_array($followers_list) ? count($followers_list) : 0; ?>)</h2>
            <div style="display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem;">
                <?php if (!isset($followers_list) || !is_array($followers_list) || empty($followers_list)): ?>
                    <div style="text-align: center; padding: 3rem; color: var(--secondary);">
                        <i class="fas fa-user-slash" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <p><?php echo $is_own_profile ? 'Henüz takipçiniz yok.' : 'Henüz takipçisi yok.'; ?></p>
                    </div>
                <?php else: ?>
                    <?php if (isset($followers_list) && is_array($followers_list)): ?>
                        <?php foreach ($followers_list as $follower): ?>
                            <?php if (!isset($follower) || !is_array($follower)) continue; ?>
                            <div class="card" style="display: flex; align-items: center; gap: 1rem; padding: 1.5rem; position: relative;">
                                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div style="flex: 1;">
                                    <h3 style="margin: 0 0 0.25rem 0;">
                                        <a href="profile.php?id=<?php echo isset($follower['id']) ? $follower['id'] : ''; ?>" style="color: var(--dark); text-decoration: none;">
                                            <?php echo isset($follower['name']) ? htmlspecialchars($follower['name'], ENT_QUOTES, 'UTF-8') : 'İsimsiz'; ?>
                                        </a>
                                    </h3>
                                    <?php if (!empty($follower['university']) || !empty($follower['department'])): ?>
                                        <div style="color: #9e9e9e; font-size: 0.8rem; line-height: 1.3; margin-bottom: 0.25rem;">
                                            <?php if (!empty($follower['university'])): ?>
                                                <i class="fas fa-university" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($follower['university'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($follower['department'])): ?>
                                                <?php if (!empty($follower['university'])): ?> • <?php endif; ?>
                                                <i class="fas fa-graduation-cap" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($follower['department'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <small style="color: var(--secondary);">
                                        <i class="fas fa-calendar"></i> <?php echo isset($follower['created_at']) ? date('d M Y', strtotime($follower['created_at'])) : ''; ?> tarihinde takip etmeye başladı
                                    </small>
                                </div>
                                <?php if (isLoggedIn() && isset($follower['is_following']) && isset($follower['id']) && $follower['id'] != $current_user_id): ?>
                                    <button type="button" 
                                            id="followBtn_<?php echo $follower['id']; ?>"
                                            class="unfollow-icon-btn"
                                            data-user-id="<?php echo $follower['id']; ?>"
                                            onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.toggleFollow === 'function') { window.toggleFollow(<?php echo $follower['id']; ?>, this); } else { console.error('toggleFollow fonksiyonu bulunamadı'); } return false;"
                                            style="width: 32px; height: 32px; padding: 0; border: none; background: rgba(0,0,0,0.05); border-radius: 50%; cursor: pointer; z-index: 1000; position: relative; pointer-events: auto !important; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; color: rgba(0,0,0,0.4);"
                                            title="<?php echo $follower['is_following'] ? 'Takipten Çık' : 'Takip Et'; ?>"
                                            onmouseover="this.style.background='rgba(229, 115, 115, 0.1)'; this.style.color='rgba(229, 115, 115, 0.8)';"
                                            onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.color='rgba(0,0,0,0.4)';">
                                        <i class="fas <?php echo $follower['is_following'] ? 'fa-user-check' : 'fa-user-plus'; ?>" style="font-size: 0.75rem;"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($tab == 'following'): ?>
        <div class="card" style="margin: 2rem 0;">
            <h2><i class="fas fa-user-plus"></i> <?php echo $is_own_profile ? 'Takip Ettiklerim' : (isset($user['name']) ? htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') : 'Kullanıcı') . '\'in Takip Ettikleri'; ?> (<?php echo isset($following_list) && is_array($following_list) ? count($following_list) : 0; ?>)</h2>
            <div style="display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem;">
                <?php if (!isset($following_list) || !is_array($following_list) || empty($following_list)): ?>
                    <div style="text-align: center; padding: 3rem; color: var(--secondary);">
                        <i class="fas fa-user-plus" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <p><?php echo $is_own_profile ? 'Henüz kimseyi takip etmiyorsunuz.' : 'Henüz kimseyi takip etmiyor.'; ?></p>
                    </div>
                <?php else: ?>
                    <?php if (isset($following_list) && is_array($following_list)): ?>
                        <?php foreach ($following_list as $following): ?>
                            <?php if (!isset($following) || !is_array($following)) continue; ?>
                            <div class="card following-user-card" data-user-id="<?php echo isset($following['id']) ? $following['id'] : ''; ?>" style="display: flex; align-items: center; gap: 1rem; padding: 1.5rem; position: relative;">
                                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; flex-shrink: 0;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div style="flex: 1;">
                                    <h3 style="margin: 0 0 0.25rem 0;">
                                        <a href="profile.php?id=<?php echo isset($following['id']) ? $following['id'] : ''; ?>" style="color: var(--dark); text-decoration: none;">
                                            <?php echo isset($following['name']) ? htmlspecialchars($following['name'], ENT_QUOTES, 'UTF-8') : 'İsimsiz'; ?>
                                        </a>
                                    </h3>
                                    <?php if (!empty($following['university']) || !empty($following['department'])): ?>
                                        <div style="color: #9e9e9e; font-size: 0.8rem; line-height: 1.3; margin-bottom: 0.25rem;">
                                            <?php if (!empty($following['university'])): ?>
                                                <i class="fas fa-university" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($following['university'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($following['department'])): ?>
                                                <?php if (!empty($following['university'])): ?> • <?php endif; ?>
                                                <i class="fas fa-graduation-cap" style="font-size: 0.7rem;"></i> <?php echo htmlspecialchars($following['department'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <small style="color: var(--secondary);">
                                        <i class="fas fa-calendar"></i> <?php echo isset($following['created_at']) ? date('d M Y', strtotime($following['created_at'])) : ''; ?> tarihinde takip etmeye başladınız
                                    </small>
                                </div>
                                <?php if (isLoggedIn() && isset($following['id']) && $following['id'] != $current_user_id): ?>
                                    <button type="button" 
                                            id="unfollowBtn_<?php echo $following['id']; ?>"
                                            onclick="(function(e){e.stopPropagation();e.preventDefault();e.stopImmediatePropagation();if(typeof window.toggleFollow==='function'){window.toggleFollow(<?php echo $following['id']; ?>,this);}else{console.error('toggleFollow fonksiyonu bulunamadı');}return false;})(event);" 
                                            class="unfollow-icon-btn"
                                            data-user-id="<?php echo $following['id']; ?>"
                                            style="width: 32px; height: 32px; padding: 0; border: none; background: rgba(0,0,0,0.05); border-radius: 50%; cursor: pointer; z-index: 10000; position: relative; pointer-events: auto !important; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; color: rgba(0,0,0,0.4);"
                                            title="Takipten Çık"
                                            onmouseover="this.style.background='rgba(229, 115, 115, 0.1)'; this.style.color='rgba(229, 115, 115, 0.8)';"
                                            onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.color='rgba(0,0,0,0.4)';">
                                        <i class="fas fa-user-check" style="font-size: 0.75rem;"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Fonksiyonların tanımlı olduğundan emin ol
        console.log('Bildirimler script yükleniyor...');
        
        // Takipçilerim ve Takip Ettiklerim bölümündeki butonları başlat
        function initializeFollowButtons() {
            // Takipçilerim bölümündeki butonlar için direkt onclick kontrolü
            document.querySelectorAll('[id^="followBtn_"]').forEach(btn => {
                const userId = btn.getAttribute('data-user-id');
                if (userId) {
                    // Eğer onclick yoksa veya çalışmıyorsa, yeni bir onclick ekle
                    const currentOnclick = btn.getAttribute('onclick');
                    if (!currentOnclick || !currentOnclick.includes('toggleFollow')) {
                        btn.setAttribute('onclick', `event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.toggleFollow === 'function') { window.toggleFollow(${userId}, this); } else { console.error('toggleFollow fonksiyonu bulunamadı'); } return false;`);
                    }
                }
            });
            
            // Takip Ettiklerim bölümündeki butonlar için kontrol et
            document.querySelectorAll('.unfollow-btn, button[data-user-id]').forEach(btn => {
                const userId = btn.getAttribute('data-user-id');
                if (!userId) return;
                
                // Butonun onclick'ini kontrol et ve güncelle
                const currentOnclick = btn.getAttribute('onclick');
                if (!currentOnclick || !currentOnclick.includes('toggleFollow')) {
                    // Onclick yoksa veya çalışmıyorsa ekle
                    btn.setAttribute('onclick', `(function(e){e.stopPropagation();e.preventDefault();e.stopImmediatePropagation();if(typeof window.toggleFollow==='function'){window.toggleFollow(${userId},this);}else{console.error('toggleFollow fonksiyonu bulunamadı');}return false;})(event);`);
                }
                
                // Event listener da ekle (güvenlik için) - mevcut listener'ları temizle
                const newBtn = btn.cloneNode(true);
                btn.parentNode.replaceChild(newBtn, btn);
                
                newBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    if (typeof window.toggleFollow === 'function') {
                        window.toggleFollow(parseInt(userId), this);
                    } else {
                        console.error('toggleFollow fonksiyonu bulunamadı');
                    }
                    return false;
                }, true);
            });
        }
        
        // Slide kaydırma fonksiyonu
        function scrollToBottom(slideId) {
            const slide = document.getElementById(slideId);
            if (slide) {
                setTimeout(() => {
                    slide.scrollTo({
                        top: slide.scrollHeight,
                        behavior: 'smooth'
                    });
                }, 100);
            }
        }
        
        // Takipçiler ve takip edilenler slide'larını en alta kaydır
        function initializeSlides() {
            const followersSlide = document.getElementById('followers-slide');
            const followingSlide = document.getElementById('following-slide');
            
            if (followersSlide) {
                // Yeni içerik eklendiğinde kaydır
                const followersObserver = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.addedNodes.length > 0) {
                            scrollToBottom('followers-slide');
                        }
                    });
                });
                
                followersObserver.observe(followersSlide, {
                    childList: true,
                    subtree: true
                });
                
                // Sayfa yüklendiğinde en alta kaydır
                setTimeout(() => {
                    scrollToBottom('followers-slide');
                }, 500);
            }
            
            if (followingSlide) {
                // Yeni içerik eklendiğinde kaydır
                const followingObserver = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.addedNodes.length > 0) {
                            scrollToBottom('following-slide');
                        }
                    });
                });
                
                followingObserver.observe(followingSlide, {
                    childList: true,
                    subtree: true
                });
                
                // Sayfa yüklendiğinde en alta kaydır
                setTimeout(() => {
                    scrollToBottom('following-slide');
                }, 500);
            }
        }
        
        // Sayfa yüklendiğinde başlat
        document.addEventListener('DOMContentLoaded', function() {
            initializeFollowButtons();
            initializeSlides();
        });
        
        // Eğer DOM zaten yüklendiyse hemen başlat
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(initializeFollowButtons, 100);
            setTimeout(initializeSlides, 200);
        }
        
        // Tab değiştiğinde de başlat
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('tab') === 'followers' || urlParams.get('tab') === 'following') {
            setTimeout(initializeFollowButtons, 300);
            // MutationObserver ile dinamik içerik için de kontrol et
            const observer = new MutationObserver(function(mutations) {
                initializeFollowButtons();
            });
            const tabContent = document.querySelector('.tab-content') || document.body;
            if (tabContent) {
                observer.observe(tabContent, { childList: true, subtree: true });
            }
        }
        
        // Filter fonksiyonu (global) - EN BAŞTA TANIMLA - Bu fonksiyon zaten yukarıda tanımlı, tekrar tanımlamaya gerek yok
        
        // Okundu işaretle fonksiyonu (global)
        window.markReadNotification = function(id, buttonElement) {
            if (!id) {
                alert('Bildirim ID bulunamadı');
                return false;
            }
            
            if (!buttonElement) {
                buttonElement = event ? event.target : null;
            }
            
            const originalText = buttonElement ? buttonElement.innerHTML : '';
            
            // Butonu devre dışı bırak
            if (buttonElement) {
                buttonElement.disabled = true;
                buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            }
            
            fetch('api/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `notification_id=${id}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data && data.success) {
                    // Butonu gizle ve arka planı güncelle
                    if (buttonElement) {
                        let notificationItem = buttonElement.closest('.notification-item');
                        if (!notificationItem) {
                            notificationItem = buttonElement.closest('div[style*="padding"]');
                        }
                        if (!notificationItem) {
                            notificationItem = buttonElement.parentElement.parentElement;
                        }
                        if (notificationItem) {
                            notificationItem.style.background = 'var(--light)';
                            notificationItem.style.borderLeftColor = 'var(--gray)';
                            // Okunmamış noktayı kaldır
                            const dot = notificationItem.querySelector('div[style*="position: absolute"]');
                            if (dot) dot.remove();
                        }
                        buttonElement.remove();
                    }
                    // Bildirim sayısını güncelle
                    if (typeof loadNotificationDropdown === 'function') {
                        loadNotificationDropdown();
                    }
                    // Sayfayı yenile (bildirim listesini güncellemek için)
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    if (buttonElement) {
                        buttonElement.disabled = false;
                        buttonElement.innerHTML = originalText;
                    }
                    alert(data.message || 'Bir hata oluştu');
                }
            })
            .catch(error => {
                console.error('markReadNotification Error:', error);
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalText;
                }
                alert('Bir hata oluştu: ' + error.message);
            });
            
            return false;
        };
    </script>
    
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/social.js"></script>
    <script>
        // Sayfa yüklendiğinde butonları başlat
        document.addEventListener('DOMContentLoaded', function() {
            // Social.js yüklendikten sonra butonları başlat
            setTimeout(function() {
                if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                }
                if (typeof window.initFavoriteButtons === 'function') {
                    window.initFavoriteButtons();
                }
            }, 100);
        });
        
        // Eğer DOM zaten yüklendiyse hemen başlat
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(function() {
                if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                }
                if (typeof window.initFavoriteButtons === 'function') {
                    window.initFavoriteButtons();
                }
            }, 100);
        }
        
        // Sayfa yüklendiğinde veya tab değiştiğinde butonları başlat
        function initializeNoteButtons() {
            console.log('initializeNoteButtons çağrıldı');
            // Social.js'in butonları başlatmasını bekle
            setTimeout(function() {
                // initLikeButtons ve initFavoriteButtons'ı çağır - social.js bunları otomatik başlatacak
                if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                }
                if (typeof window.initFavoriteButtons === 'function') {
                    window.initFavoriteButtons();
                }
            }, 300);
        }
        
        // Sayfa yüklendiğinde başlat
        document.addEventListener('DOMContentLoaded', function() {
            initializeNoteButtons();
        });
        
        // Eğer DOM zaten yüklendiyse hemen başlat
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            initializeNoteButtons();
        }
        
        // URL'deki tab parametresine göre de başlat
        if (window.location.search.includes('tab=notes')) {
            initializeNoteButtons();
        }
        
        // Tab değiştiğinde de başlat (URL değişikliği için)
        let lastUrl = location.href;
        new MutationObserver(() => {
            const url = location.href;
            if (url !== lastUrl) {
                lastUrl = url;
                if (url.includes('tab=notes')) {
                    setTimeout(initializeNoteButtons, 200);
                }
            }
        }).observe(document, {subtree: true, childList: true});
        
        // Sayfa yüklendiğinde veya tab değiştiğinde butonları başlat
        window.addEventListener('load', function() {
            if (window.location.search.includes('tab=notes')) {
                setTimeout(initializeNoteButtons, 500);
            }
        });
        
        // Tab değiştiğinde butonları yeniden başlat
        const tabLinks = document.querySelectorAll('a[href*="tab="]');
        tabLinks.forEach(link => {
            link.addEventListener('click', function() {
                setTimeout(function() {
                    initializeNoteButtons();
                }, 500);
            });
        });
    </script>
    <script>
        // Not kartlarına tıklama
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOMContentLoaded - Bildirimler sayfası yüklendi');
            
            // Bildirim kartı tıklaması artık inline onclick ile yönetiliyor
            
            // Beğeni ve favori butonlarını başlat
            if (typeof window.initLikeButtons === 'function') {
                window.initLikeButtons();
            }
            if (typeof window.initFavoriteButtons === 'function') {
                window.initFavoriteButtons();
            }
            
            document.querySelectorAll('.note-card').forEach(card => {
                const noteId = card.dataset.noteId;
                if (noteId) {
                    card.addEventListener('click', function(e) {
                        // Eğer tıklama buton veya buton içindeki bir element üzerindeyse, kart tıklamasını engelle
                        if (e.target.closest('button') || e.target.closest('.note-actions')) {
                            return;
                        }
                        window.location.href = 'note_detail.php?id=' + noteId;
                    });
                }
            });
        });
        
        window.markRead = function(id, buttonElement) {
            if (!id) {
                alert('Bildirim ID bulunamadı');
                return false;
            }
            
            if (!buttonElement && window.event) {
                buttonElement = window.event.target;
            }
            
            // Butonu devre dışı bırak
            if (buttonElement) {
                buttonElement.disabled = true;
                buttonElement.textContent = 'İşleniyor...';
            }
            
            fetch('api/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `notification_id=${id}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data && data.success) {
                    // Butonu gizle ve arka planı güncelle
                    if (buttonElement) {
                        // Bildirim kartını bul
                        let notificationDiv = buttonElement.closest('div[style*="padding"]');
                        if (!notificationDiv) {
                            notificationDiv = buttonElement.closest('div[style*="background"]');
                        }
                        if (!notificationDiv) {
                            notificationDiv = buttonElement.parentElement.parentElement;
                        }
                        if (notificationDiv) {
                            notificationDiv.style.background = 'var(--light)';
                        }
                        buttonElement.remove();
                    }
                    // Bildirim sayısını güncelle
                    if (typeof loadNotifications === 'function') {
                        loadNotifications();
                    }
                } else {
                    if (buttonElement) {
                        buttonElement.disabled = false;
                        buttonElement.textContent = 'Okundu';
                    }
                    alert(data.message || 'Bir hata oluştu');
                }
            })
            .catch(error => {
                console.error('markRead Error:', error);
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.textContent = 'Okundu';
                }
                alert('Bir hata oluştu: ' + error.message);
            });
            
            return false;
        };
        
        window.markAllRead = function(buttonElement) {
            if (!buttonElement) {
                buttonElement = document.getElementById('markAllReadBtn');
            }
            
            if (!buttonElement) {
                alert('Buton bulunamadı');
                return;
            }
            
            // Butonu devre dışı bırak
            const originalText = buttonElement.innerHTML;
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            
            fetch('api/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'mark_all=1'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Tüm "Okundu" butonlarını kaldır
                    document.querySelectorAll('.mark-read-btn').forEach(btn => {
                        btn.remove();
                    });
                    
                    // Tüm bildirim kartlarının arka planını güncelle
                    document.querySelectorAll('.notification-item').forEach(div => {
                        div.style.background = 'var(--light)';
                    });
                    
                    // "Tümünü Okundu İşaretle" butonunu kaldır
                    const container = document.getElementById('markAllReadContainer');
                    if (container) {
                        container.remove();
                    } else if (buttonElement) {
                        buttonElement.remove();
                    }
                    
                    // Bildirim sayısını güncelle
                    if (typeof loadNotifications === 'function') {
                        loadNotifications();
                    }
                } else {
                    buttonElement.disabled = false;
                    buttonElement.textContent = originalText;
                    alert('Bir hata oluştu: ' + (data.message || 'Bilinmeyen hata'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                buttonElement.disabled = false;
                buttonElement.textContent = originalText;
                alert('Bir hata oluştu: ' + error.message);
            });
        }
        
        // Bildirim filtreleme - Bu fonksiyon kaldırıldı, window.filterNotifications kullanılıyor
    </script>
    
    <!-- Rapor Modal -->
    <div id="reportModal" class="modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
        <div class="modal-content" style="background: white; border-radius: 1rem; padding: 2rem; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3); position: relative;">
            <button onclick="closeReportModal()" style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--secondary);" title="Kapat">
                &times;
            </button>
            <h2 style="margin: 0 0 1.5rem 0; color: var(--dark); display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-flag" style="color: #ffc107;"></i> Kullanıcıyı Rapor Et
            </h2>
            <form id="reportForm" onsubmit="event.preventDefault(); submitReport(); return false;">
                <input type="hidden" id="reportUserId" value="">
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 600;">
                        Rapor Edilen Kullanıcı:
                    </label>
                    <p id="reportUserName" style="margin: 0; padding: 0.75rem; background: var(--light); border-radius: 0.5rem; color: var(--dark); font-weight: 600;"></p>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label for="reportReason" style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 600;">
                        Rapor Nedeni: <span style="color: var(--danger);">*</span>
                    </label>
                    <select id="reportReason" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--gray); border-radius: 0.5rem; font-size: 1rem; outline: none; transition: border-color 0.3s;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--gray)'">
                        <option value="">Seçiniz...</option>
                        <option value="Spam">Spam</option>
                        <option value="Uygunsuz İçerik">Uygunsuz İçerik</option>
                        <option value="Taciz">Taciz</option>
                        <option value="Sahte Hesap">Sahte Hesap</option>
                        <option value="Yanıltıcı Bilgi">Yanıltıcı Bilgi</option>
                        <option value="Diğer">Diğer</option>
                    </select>
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <label for="reportDescription" style="display: block; margin-bottom: 0.5rem; color: var(--dark); font-weight: 600;">
                        Açıklama: <span style="color: var(--danger);">*</span>
                    </label>
                    <textarea id="reportDescription" required rows="5" placeholder="Lütfen rapor nedeninizi detaylı olarak açıklayın..." style="width: 100%; padding: 0.75rem; border: 1px solid var(--gray); border-radius: 0.5rem; font-size: 1rem; font-family: inherit; resize: vertical; outline: none; transition: border-color 0.3s;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--gray)'"></textarea>
                </div>
                <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                    <button type="button" onclick="closeReportModal()" class="btn btn-outline" style="padding: 0.75rem 1.5rem;">
                        İptal
                    </button>
                    <button type="submit" class="btn" style="background: #ffc107; color: #333; padding: 0.75rem 1.5rem; font-weight: 600;">
                        <i class="fas fa-flag"></i> Rapor Gönder
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        .modal.active {
            display: flex !important;
        }
        .modal-content {
            animation: modalSlideIn 0.3s ease-out;
        }
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</body>
</html>


