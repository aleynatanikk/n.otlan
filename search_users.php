<?php
require_once 'includes/auth.php';
requireLogin();

$search = $_GET['search'] ?? '';
$current_user_id = $_SESSION['user_id'];

// Kullanıcıları ara
$users = [];
if ($search) {
    // Engellenen kullanıcıları kontrol et
    $checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
    $hasBlocks = $checkBlocks->rowCount() > 0;
    
    if ($hasBlocks) {
        // Engellenen kullanıcıları hariç tut:
        // 1. Mevcut kullanıcının engellediği kişiler
        // 2. Mevcut kullanıcıyı engelleyen kişiler
        $sql = "SELECT id, name, email, created_at, is_admin, university, department 
                FROM users 
                WHERE (name LIKE ? OR email LIKE ?)
                AND id != ?
                AND id NOT IN (
                    SELECT blocked_id FROM blocks WHERE blocker_id = ?
                )
                AND id NOT IN (
                    SELECT blocker_id FROM blocks WHERE blocked_id = ?
                )
                ORDER BY name ASC
                LIMIT 50";
        $searchParam = "%$search%";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchParam, $searchParam, $current_user_id, $current_user_id, $current_user_id]);
    } else {
        $sql = "SELECT id, name, email, created_at, is_admin, university, department 
                FROM users 
                WHERE (name LIKE ? OR email LIKE ?)
                AND id != ?
                ORDER BY name ASC
                LIMIT 50";
        $searchParam = "%$search%";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchParam, $searchParam, $current_user_id]);
    }
    $users = $stmt->fetchAll();
    
    // Takip durumlarını kontrol et
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'follows'");
    $hasFollows = $checkStmt->rowCount() > 0;
    
    if ($hasFollows) {
        foreach ($users as &$user) {
            if ($user['id'] != $current_user_id) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ? AND following_id = ?");
                $stmt->execute([$current_user_id, $user['id']]);
                $user['is_following'] = $stmt->fetch()['count'] > 0;
            } else {
                $user['is_following'] = false;
            }
        }
    } else {
        foreach ($users as &$user) {
            $user['is_following'] = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Ara - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .search-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 1rem;
            padding: 3rem 2rem;
            margin: 2rem 0;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .search-box {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .search-box input {
            flex: 1;
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 0.75rem;
            font-size: 1.1rem;
            outline: none;
        }
        .search-box button {
            padding: 1rem 2rem;
            background: rgba(255,255,255,0.9);
            color: #667eea;
            border: none;
            border-radius: 0.75rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        .search-box button:hover {
            background: white;
            transform: translateY(-2px);
        }
        .user-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: all 0.3s;
        }
        .user-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        .user-info {
            flex: 1;
        }
        .user-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }
        .user-details {
            color: var(--secondary);
            font-size: 0.9rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .follow-btn {
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .follow-btn.follow {
            background: #667eea;
            color: white;
        }
        .follow-btn.following {
            background: var(--light);
            color: var(--dark);
        }
        .follow-btn:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="search-header">
            <h1 style="margin: 0 0 0.5rem 0; font-size: 2.5rem;">
                <i class="fas fa-search"></i> Kullanıcı Ara
            </h1>
            <p style="margin: 0; opacity: 0.9;">Kullanıcı adı veya e-posta ile arama yapın</p>
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Kullanıcı adı veya e-posta..." value="<?php echo htmlspecialchars($search); ?>" autofocus>
                <button type="submit">
                    <i class="fas fa-search"></i> Ara
                </button>
            </form>
        </div>
        
        <?php if ($search): ?>
            <?php if (empty($users)): ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <i class="fas fa-user-slash" style="font-size: 4rem; color: var(--secondary); margin-bottom: 1rem;"></i>
                    <h2 style="color: var(--dark); margin-bottom: 0.5rem;">Kullanıcı bulunamadı</h2>
                    <p style="color: var(--secondary);">Arama kriterinize uygun kullanıcı bulunamadı.</p>
                </div>
            <?php else: ?>
                <div style="margin-top: 2rem;">
                    <h2 style="margin-bottom: 1rem; color: var(--dark);">
                        <i class="fas fa-users"></i> Sonuçlar (<?php echo count($users); ?>)
                    </h2>
                    <?php foreach ($users as $user): ?>
                        <div class="user-card">
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="user-info">
                                <div class="user-name">
                                    <a href="profile.php?id=<?php echo $user['id']; ?>" style="color: inherit; text-decoration: none;">
                                        <?php echo htmlspecialchars($user['name']); ?>
                                    </a>
                                    <?php if ($user['is_admin']): ?>
                                        <span style="background: rgba(255,193,7,0.2); color: #ffc107; padding: 0.25rem 0.5rem; border-radius: 0.5rem; font-size: 0.75rem; margin-left: 0.5rem;">
                                            <i class="fas fa-shield-alt"></i> Admin
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="user-details">
                                    <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                                    <?php if (!empty($user['university'])): ?>
                                        <span><i class="fas fa-university"></i> <?php echo htmlspecialchars($user['university']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($user['department'])): ?>
                                        <span><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($user['department']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($user['id'] != $current_user_id): ?>
                                <button type="button" 
                                        onclick="toggleFollow(<?php echo $user['id']; ?>, this)" 
                                        class="follow-btn <?php echo ($user['is_following'] ?? false) ? 'following' : 'follow'; ?>"
                                        data-user-id="<?php echo $user['id']; ?>">
                                    <i class="fas <?php echo ($user['is_following'] ?? false) ? 'fa-user-check' : 'fa-user-plus'; ?>"></i>
                                    <?php echo ($user['is_following'] ?? false) ? 'Takipten Çık' : 'Takip Et'; ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 3rem; background: white; border-radius: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <i class="fas fa-search" style="font-size: 4rem; color: var(--secondary); margin-bottom: 1rem;"></i>
                <h2 style="color: var(--dark); margin-bottom: 0.5rem;">Kullanıcı Ara</h2>
                <p style="color: var(--secondary);">Yukarıdaki arama kutusuna kullanıcı adı veya e-posta girin.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        window.toggleFollow = async function(userId, buttonElement) {
            if (!userId || !buttonElement) {
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu.');
                }
                return;
            }
            
            const isFollowing = buttonElement.classList.contains('following');
            const originalText = buttonElement.innerHTML;
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            
            try {
                const response = await fetch('api/toggle_follow.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ user_id: userId })
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Non-JSON response:', text);
                    throw new Error('Sunucudan geçersiz yanıt alındı');
                }
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.is_following) {
                        buttonElement.classList.remove('follow');
                        buttonElement.classList.add('following');
                        buttonElement.innerHTML = '<i class="fas fa-user-check"></i> Takipten Çık';
                    } else {
                        buttonElement.classList.remove('following');
                        buttonElement.classList.add('follow');
                        buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Takip Et';
                    }
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Bir hata oluştu', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Bir hata oluştu');
                    }
                    buttonElement.innerHTML = originalText;
                }
            } catch (error) {
                console.error('Error:', error);
                const errorMessage = error.message || 'Bir hata oluştu';
                if (window.showAlert) {
                    await window.showAlert(errorMessage, 'Hata', 'error');
                } else {
                    alert(errorMessage);
                }
                buttonElement.innerHTML = originalText;
            } finally {
                buttonElement.disabled = false;
            }
        }
    </script>
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>

