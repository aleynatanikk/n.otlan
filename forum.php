<?php
require_once 'includes/auth.php';

$category_id = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'newest'; // newest, popular, most_commented
$search = $_GET['search'] ?? '';

// Check if image_url column exists
$checkStmt = $pdo->query("SHOW COLUMNS FROM forum_posts LIKE 'image_url'");
$hasImageUrl = $checkStmt->rowCount() > 0;

// Engelleme kontrolü için mevcut kullanıcı ID'si
$current_user_id = $_SESSION['user_id'] ?? 0;

// Blocks tablosunun varlığını kontrol et
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

$sql = "SELECT fp.*, u.name as author_name, u.id as author_id, fc.name as category_name,
        (SELECT COUNT(*) FROM comments WHERE post_id = fp.id) as comment_count,
        (SELECT COUNT(*) FROM likes WHERE item_type = 'post' AND item_id = fp.id) as likes_count,
        (SELECT COUNT(*) FROM favorites WHERE item_type = 'post' AND item_id = fp.id) as favorites_count,
        (SELECT created_at FROM comments WHERE post_id = fp.id ORDER BY created_at DESC LIMIT 1) as last_comment_date
        FROM forum_posts fp 
        JOIN users u ON fp.author_id = u.id 
        JOIN forum_categories fc ON fp.category_id = fc.id 
        WHERE 1=1";

// Engellenen kullanıcıların gönderilerini filtrele
if ($hasBlocks && $current_user_id) {
    $sql .= " AND fp.author_id NOT IN (
                SELECT blocked_id FROM blocks WHERE blocker_id = ?
            )
            AND fp.author_id NOT IN (
                SELECT blocker_id FROM blocks WHERE blocked_id = ?
            )";
}

$params = [];

// Engelleme parametrelerini ekle
if ($hasBlocks && $current_user_id) {
    $params[] = $current_user_id;
    $params[] = $current_user_id;
}

if ($category_id) {
    $sql .= " AND fp.category_id = ?";
    $params[] = $category_id;
}

if ($search) {
    $sql .= " AND (fp.title LIKE ? OR fp.content LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Sıralama
switch ($sort) {
    case 'popular':
        $sql .= " ORDER BY likes_count DESC, comment_count DESC, fp.created_at DESC";
        break;
    case 'most_commented':
        $sql .= " ORDER BY comment_count DESC, fp.created_at DESC";
        break;
    case 'trending':
        // Son 7 gün içindeki gönderiler, beğeni + yorum sayısına göre
        $sql .= " AND fp.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
                  ORDER BY (likes_count * 2 + comment_count) DESC, fp.created_at DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY fp.created_at DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

$stmt = $pdo->query("SELECT fc.*, COUNT(fp.id) as post_count 
                     FROM forum_categories fc 
                     LEFT JOIN forum_posts fp ON fc.id = fp.category_id 
                     GROUP BY fc.id 
                     ORDER BY fc.name");
$categories = $stmt->fetchAll();

// İstatistikler
$totalPosts = $pdo->query("SELECT COUNT(*) FROM forum_posts")->fetchColumn();
$totalComments = $pdo->query("SELECT COUNT(*) FROM comments WHERE post_id IS NOT NULL")->fetchColumn();
$totalLikes = $pdo->query("SELECT COUNT(*) FROM likes WHERE item_type = 'post'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .forum-header {
            background: var(--banner-purple);
            color: white;
            padding: 2rem;
            border-radius: 1rem;
            transition: background 0.3s ease;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .forum-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .stat-item {
            background: rgba(255,255,255,0.9);
            padding: 1rem;
            border-radius: 15px;
            text-align: center;
            backdrop-filter: blur(10px);
            color: var(--dark);
        }
        .stat-item strong {
            display: block;
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }
        .stat-item span {
            color: var(--gray-dark);
        }
        .post-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid var(--gray);
            cursor: pointer;
        }
        .post-card:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            transform: translateY(-2px);
        }
        .post-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        .post-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
            line-height: 1.4;
        }
        .post-title a {
            color: inherit;
            text-decoration: none;
        }
        .post-title a:hover {
            color: #6b21a8;
        }
        .post-category {
            background: var(--warning);
            color: var(--dark);
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 400;
            white-space: nowrap;
        }
        .post-content {
            color: var(--secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .post-image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 0.5rem;
            margin: 1rem 0;
            cursor: pointer;
            object-fit: cover;
        }
        .post-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray);
        }
        .post-meta {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
            opacity: 0.7;
        }
        .post-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary);
            font-size: 0.9rem;
        }
        .post-actions {
            display: flex;
            gap: 0.5rem;
        }
        .action-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray);
            background: white;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        .action-btn:hover {
            background: var(--light);
            border-color: #6b21a8;
        }
        .action-btn.liked {
            color: var(--danger);
            border-color: var(--danger);
        }
        .action-btn.favorited {
            color: var(--warning);
            border-color: var(--warning);
        }
        .sort-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .sort-tab {
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--gray);
            background: white;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
        }
        .sort-tab:hover {
            border-color: #6b21a8;
            color: #6b21a8;
        }
        .sort-tab.active {
            background: #6b21a8;
            color: white;
            border-color: #6b21a8;
        }
        .search-box {
            margin-bottom: 1.5rem;
        }
        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray);
            border-radius: 0.5rem;
            font-size: 1rem;
        }
        .search-box input:focus {
            outline: none;
            border-color: #6b21a8;
        }
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary);
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }
        .category-sidebar {
            position: sticky;
            top: 2rem;
        }
        .category-sidebar .card {
            border: none !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
        }
        .category-sidebar .card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12) !important;
        }
        .category-sidebar .btn-sm {
            display: flex;
            width: 100%;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            text-align: left;
            justify-content: space-between;
            align-items: center;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s;
            font-weight: 600;
            border: 2px solid;
            cursor: pointer;
            position: relative;
            z-index: 1;
            pointer-events: auto;
        }
        .category-sidebar .btn-sm.btn-primary {
            background: rgba(186, 104, 200, 0.3);
            color: white;
            border-color: transparent;
        }
        .category-sidebar .btn-sm.btn-primary:hover {
            background: rgba(186, 104, 200, 0.35);
            transform: none;
        }
        .category-sidebar .btn-sm.btn-outline {
            background: transparent;
            color: var(--dark);
            border-color: transparent;
        }
        .category-sidebar .btn-sm.btn-outline:hover {
            background: rgba(186, 104, 200, 0.05);
            color: var(--dark);
            border-color: transparent;
            transform: none;
        }
        .category-sidebar .btn-sm span:last-child {
            background: rgba(186, 104, 200, 0.1) !important;
            color: #ba68c8;
            padding: 0.2rem 0.5rem;
            border-radius: 50px;
            font-size: 0.7rem;
            min-width: 24px;
            text-align: center;
            margin-left: auto;
            font-weight: 600;
        }
        .category-sidebar .btn-sm.btn-primary span:last-child {
            background: rgba(255, 255, 255, 0.2) !important;
            color: white;
        }
        @media (max-width: 768px) {
            .forum-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .post-footer {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <!-- Forum Header -->
        <div class="forum-header">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="margin: 0; font-size: 2.5rem; display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-comments"></i> Forum
                    </h1>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Topluluk tartışmaları ve soru-cevap</p>
                </div>
                <?php if (isLoggedIn()): ?>
                    <button onclick="openModal('addPostModal')" class="btn" style="background: white; color: #6b21a8; font-weight: 600; padding: 0.75rem 2rem;">
                        <i class="fas fa-plus"></i> Gönderi Oluştur
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- İstatistikler -->
            <div class="forum-stats">
                <div class="stat-item">
                    <strong><?php echo number_format($totalPosts); ?></strong>
                    <span>Gönderi</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalComments); ?></strong>
                    <span>Yorum</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalLikes); ?></strong>
                    <span>Beğeni</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo count($categories); ?></strong>
                    <span>Kategori</span>
                </div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 280px 1fr; gap: 2rem;">
            <!-- Categories Sidebar -->
            <div class="category-sidebar">
                <div class="card">
                    <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-folder"></i> Kategoriler
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <a href="forum.php<?php echo $search ? '?search=' . urlencode($search) : ''; ?>" 
                           class="btn btn-sm <?php echo !$category_id ? 'btn-primary' : 'btn-outline'; ?>">
                            <span>Tümü</span>
                            <span><?php echo $totalPosts; ?></span>
                        </a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="forum.php?category=<?php echo $cat['id']; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                               class="btn btn-sm <?php echo $category_id == $cat['id'] ? 'btn-primary' : 'btn-outline'; ?>">
                                <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                <span><?php echo $cat['post_count']; ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div>
                <!-- Arama ve Sıralama -->
                <div style="margin-bottom: 1.5rem;">
                    <form method="GET" action="forum.php" style="margin-bottom: 1rem;">
                        <div class="search-box">
                            <input type="text" name="search" placeholder="🔍 Gönderilerde ara..." value="<?php echo htmlspecialchars($search); ?>">
                            <?php if ($category_id): ?>
                                <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                            <?php endif; ?>
                        </div>
                    </form>
                    
                    <div class="sort-tabs">
                        <a href="forum.php?sort=newest<?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                           class="sort-tab <?php echo $sort === 'newest' ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i> Yeni
                        </a>
                        <a href="forum.php?sort=trending<?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                           class="sort-tab <?php echo $sort === 'trending' ? 'active' : ''; ?>">
                            <i class="fas fa-fire"></i> Trend
                        </a>
                        <a href="forum.php?sort=popular<?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                           class="sort-tab <?php echo $sort === 'popular' ? 'active' : ''; ?>">
                            <i class="fas fa-heart"></i> Popüler
                        </a>
                        <a href="forum.php?sort=most_commented<?php echo $category_id ? '&category=' . $category_id : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                           class="sort-tab <?php echo $sort === 'most_commented' ? 'active' : ''; ?>">
                            <i class="fas fa-comments"></i> Çok Yorumlu
                        </a>
                    </div>
                </div>
                
                <!-- Posts -->
                <?php if (empty($posts)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Henüz gönderi yok</h3>
                        <p><?php echo $search ? 'Arama sonucu bulunamadı.' : 'İlk gönderiyi sen oluştur!'; ?></p>
                    </div>
                <?php else: ?>
                    <div id="posts-container">
                        <?php foreach ($posts as $post): ?>
                            <div class="post-card" onclick="window.location.href='forum_post.php?id=<?php echo $post['id']; ?>'">
                                <div class="post-header">
                                    <h3 class="post-title">
                                        <a href="forum_post.php?id=<?php echo $post['id']; ?>" onclick="event.stopPropagation();">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                    </h3>
                                    <span class="post-category"><?php echo htmlspecialchars($post['category_name']); ?></span>
                                </div>
                                
                                <?php if ($hasImageUrl && !empty($post['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($post['title']); ?>" 
                                         class="post-image-preview"
                                         onclick="event.stopPropagation(); if(typeof window.openLightbox === 'function') { window.openLightbox('<?php echo htmlspecialchars($post['image_url']); ?>'); }">
                                <?php endif; ?>
                                
                                <div class="post-content">
                                    <?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 300))); ?>
                                    <?php if (strlen($post['content']) > 300) echo '...'; ?>
                                </div>
                                
                                <div class="post-footer">
                                    <div class="post-meta">
                                        <div class="post-meta-item">
                                            <i class="fas fa-user"></i>
                                            <span><?php echo htmlspecialchars($post['author_name']); ?></span>
                                        </div>
                                        <div class="post-meta-item">
                                            <i class="fas fa-comments"></i>
                                            <span><?php echo $post['comment_count']; ?></span>
                                        </div>
                                        <div class="post-meta-item">
                                            <i class="fas fa-heart"></i>
                                            <span><?php echo $post['likes_count']; ?></span>
                                        </div>
                                        <div class="post-meta-item">
                                            <i class="fas fa-star"></i>
                                            <span><?php echo $post['favorites_count']; ?></span>
                                        </div>
                                        <div class="post-meta-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?php 
                                                $date = new DateTime($post['created_at']);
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
                                                    echo $date->format('d M Y');
                                                }
                                            ?></span>
                                        </div>
                                        <?php if ($post['last_comment_date']): ?>
                                            <div class="post-meta-item" style="color: #6b21a8;">
                                                <i class="fas fa-reply"></i>
                                                <span>Son yorum: <?php 
                                                    $lastComment = new DateTime($post['last_comment_date']);
                                                    $diff = $now->diff($lastComment);
                                                    if ($diff->days == 0 && $diff->h < 1) {
                                                        echo $diff->i . ' dk önce';
                                                    } else if ($diff->days == 0) {
                                                        echo $diff->h . ' sa önce';
                                                    } else {
                                                        echo $lastComment->format('d M');
                                                    }
                                                ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (isLoggedIn()): ?>
                                        <div class="post-actions" onclick="event.stopPropagation();">
                                            <button class="action-btn like-btn" 
                                                    data-item-type="forum_post" 
                                                    data-item-id="<?php echo $post['id']; ?>"
                                                    onclick="event.stopPropagation();">
                                                <i class="far fa-heart"></i>
                                                <span class="like-count"><?php echo $post['likes_count']; ?></span>
                                            </button>
                                            <button class="action-btn favorite-btn" 
                                                    data-item-type="forum_post" 
                                                    data-item-id="<?php echo $post['id']; ?>"
                                                    onclick="event.stopPropagation();">
                                                <i class="far fa-star"></i>
                                                <span class="favorite-count"><?php echo $post['favorites_count']; ?></span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Add Post Modal -->
    <?php if (isLoggedIn()): ?>
    <div id="addPostModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Yeni Gönderi</h2>
                <button class="modal-close" onclick="closeModal('addPostModal')">&times;</button>
            </div>
            <form method="POST" action="api/add_post.php" enctype="multipart/form-data" id="addPostForm">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Başlık</label>
                    <input type="text" name="title" required placeholder="Gönderi başlığını yazın...">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Kategori</label>
                    <select name="category_id" required>
                        <option value="">Kategori Seçin</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> İçerik</label>
                    <textarea name="content" required rows="6" placeholder="Gönderi içeriğinizi yazın..."></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Fotoğraf (Opsiyonel)</label>
                    <input type="file" name="post_image" accept="image/*" id="postImageInput">
                    <div id="postImagePreview" style="display: none; margin-top: 1rem;">
                        <img id="postImagePreviewImg" src="" alt="Önizleme" style="max-width: 100%; max-height: 200px; border-radius: 0.5rem; border: 2px solid #6b21a8;">
                        <button type="button" onclick="removePostImage()" style="margin-top: 0.5rem; padding: 0.5rem 1rem; background: var(--danger); color: white; border: none; border-radius: 0.5rem; cursor: pointer;">
                            <i class="fas fa-times"></i> Fotoğrafı Kaldır
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Gönderi Oluştur
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Lightbox -->
    <div id="lightbox" class="lightbox" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.9); cursor: pointer;">
        <span class="lightbox-close" id="lightbox-close" style="position: absolute; top: 20px; right: 30px; color: white; font-size: 40px; font-weight: bold; cursor: pointer; z-index: 10000;">&times;</span>
        <div class="lightbox-content" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: 90%; max-height: 90%;">
            <img id="lightbox-img" src="" alt="Lightbox" style="max-width: 100%; max-height: 90vh; object-fit: contain;">
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
    <script src="assets/js/social.js"></script>
    <script>
        // Lightbox
        window.openLightbox = function(imageUrl) {
            const lightbox = document.getElementById('lightbox');
            const lightboxImg = document.getElementById('lightbox-img');
            if (lightbox && lightboxImg) {
                lightboxImg.src = imageUrl;
                lightbox.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        };
        
        window.closeLightbox = function() {
            const lightbox = document.getElementById('lightbox');
            if (lightbox) {
                lightbox.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        };
        
        document.addEventListener('DOMContentLoaded', function() {
            // Lightbox event listeners
            const lightbox = document.getElementById('lightbox');
            const lightboxClose = document.getElementById('lightbox-close');
            
            if (lightbox) {
                lightbox.addEventListener('click', function(e) {
                    if (e.target === lightbox) {
                        window.closeLightbox();
                    }
                });
            }
            
            if (lightboxClose) {
                lightboxClose.addEventListener('click', function(e) {
                    e.stopPropagation();
                    window.closeLightbox();
                });
            }
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.closeLightbox();
                }
            });
            
            // Initialize like and favorite buttons
            if (typeof initLikeButtons === 'function') {
                initLikeButtons();
            }
            if (typeof initFavoriteButtons === 'function') {
                initFavoriteButtons();
            }
            
            // Post image preview
            const postImageInput = document.getElementById('postImageInput');
            if (postImageInput) {
                postImageInput.addEventListener('change', function(e) {
                    if (e.target.files && e.target.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const preview = document.getElementById('postImagePreview');
                            const previewImg = document.getElementById('postImagePreviewImg');
                            if (preview && previewImg) {
                                previewImg.src = e.target.result;
                                preview.style.display = 'block';
                            }
                        };
                        reader.readAsDataURL(e.target.files[0]);
                    }
                });
            }
        });
        
        function removePostImage() {
            const input = document.getElementById('postImageInput');
            const preview = document.getElementById('postImagePreview');
            if (input) input.value = '';
            if (preview) preview.style.display = 'none';
        }
    </script>
</body>
</html>
