<?php
require_once 'includes/auth.php';

$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest'; // newest, popular, most_liked, most_favorited

// Engelleme kontrolü için mevcut kullanıcı ID'si
$current_user_id = $_SESSION['user_id'] ?? 0;

// Blocks tablosunun varlığını kontrol et
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

// Ratings tablosunun varlığını kontrol et
$checkRatings = $pdo->query("SHOW TABLES LIKE 'ratings'");
$hasRatings = $checkRatings->rowCount() > 0;

$sql = "SELECT p.*, u.name as author_name, u.id as author_id,
        (SELECT COUNT(*) FROM likes WHERE item_type = 'project' AND item_id = p.id) as likes_count,
        (SELECT COUNT(*) FROM favorites WHERE item_type = 'project' AND item_id = p.id) as favorites_count";
        
if ($hasRatings) {
    $sql .= ",
        (SELECT COALESCE(AVG(rating), 0) FROM ratings WHERE item_type = 'project' AND item_id = p.id) as avg_rating,
        (SELECT COUNT(*) FROM ratings WHERE item_type = 'project' AND item_id = p.id) as ratings_count";
} else {
    $sql .= ",
        0 as avg_rating,
        0 as ratings_count";
}

$sql .= " FROM projects p 
        JOIN users u ON p.author_id = u.id 
        WHERE 1=1";

// Engellenen kullanıcıların projelerini filtrele
if ($hasBlocks && $current_user_id) {
    $sql .= " AND p.author_id NOT IN (
                SELECT blocked_id FROM blocks WHERE blocker_id = ?
            )
            AND p.author_id NOT IN (
                SELECT blocker_id FROM blocks WHERE blocked_id = ?
            )";
}

$params = [];

// Engelleme parametrelerini ekle
if ($hasBlocks && $current_user_id) {
    $params[] = $current_user_id;
    $params[] = $current_user_id;
}

if ($search) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.technologies LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Sıralama
switch ($sort) {
    case 'popular':
        $sql .= " ORDER BY avg_rating DESC, ratings_count DESC, likes_count DESC, favorites_count DESC, p.created_at DESC";
        break;
    case 'most_liked':
        $sql .= " ORDER BY likes_count DESC, p.created_at DESC";
        break;
    case 'most_favorited':
        $sql .= " ORDER BY favorites_count DESC, p.created_at DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// İstatistikler
$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$totalLikes = $pdo->query("SELECT COUNT(*) FROM likes WHERE item_type = 'project'")->fetchColumn();
$totalFavorites = $pdo->query("SELECT COUNT(*) FROM favorites WHERE item_type = 'project'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projeler - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .projects-header {
            background: var(--banner-orange);
            color: white;
            padding: 2rem;
            border-radius: 1rem;
            transition: background 0.3s ease;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .projects-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .stat-item {
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 0.5rem;
            text-align: center;
        }
        .stat-item strong {
            display: block;
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
        }
        .project-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid var(--gray);
        }
        .project-card:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            transform: translateY(-2px);
        }
        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        .project-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            line-height: 1.4;
        }
        .project-content {
            color: var(--secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .project-techs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .tech-badge {
            background: var(--warning);
            color: var(--dark);
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .project-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .project-meta {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .project-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary);
            font-size: 0.9rem;
        }
        .project-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
            margin-left: auto;
        }
        .action-btn {
            padding: 0;
            min-width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            text-decoration: none;
            color: rgba(0, 0, 0, 0.5);
        }
        .action-btn:hover {
            background: rgba(0, 0, 0, 0.05);
            color: rgba(0, 0, 0, 0.7);
            transform: scale(1.1);
        }
        .action-btn.liked {
            color: var(--danger);
            background: rgba(229, 115, 115, 0.1);
        }
        .action-btn.liked:hover {
            background: rgba(229, 115, 115, 0.15);
            color: var(--danger);
        }
        .action-btn.favorited {
            color: var(--warning);
            background: rgba(255, 217, 61, 0.1);
        }
        .action-btn.favorited:hover {
            background: rgba(255, 217, 61, 0.15);
            color: var(--warning);
        }
        .action-btn .like-count,
        .action-btn .favorite-count {
            display: none;
        }
        .action-btn.delete-btn {
            color: rgba(0, 0, 0, 0.3);
            background: transparent;
        }
        .action-btn.delete-btn:hover {
            color: var(--danger);
            background: rgba(229, 115, 115, 0.1);
        }
        .action-btn.primary {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        .action-btn.dark {
            background: var(--dark);
            color: white;
            border-color: var(--dark);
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
            border-color: var(--warning);
            color: var(--warning);
        }
        .sort-tab.active {
            background: var(--warning);
            color: var(--dark);
            border-color: var(--warning);
        }
        .search-filter-box {
            background: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 1.5rem;
        }
        .search-filter-form {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        .search-filter-form input {
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray);
            border-radius: 0.5rem;
            font-size: 1rem;
        }
        .search-filter-form input:focus {
            outline: none;
            border-color: var(--warning);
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
        @media (max-width: 768px) {
            .projects-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .search-filter-form {
                grid-template-columns: 1fr;
            }
            .project-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <!-- Projects Header -->
        <div class="projects-header">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="margin: 0; font-size: 2.5rem; display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-project-diagram"></i> Projeler
                    </h1>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Yazılım projeleri ve portföy</p>
                </div>
                <?php if (isLoggedIn()): ?>
                    <button onclick="openModal('addProjectModal')" class="btn" style="background: white; color: var(--warning); font-weight: 600; padding: 0.75rem 2rem;">
                        <i class="fas fa-plus"></i> Proje Ekle
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- İstatistikler -->
            <div class="projects-stats">
                <div class="stat-item">
                    <strong><?php echo number_format($totalProjects); ?></strong>
                    <span>Toplam Proje</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalLikes); ?></strong>
                    <span>Beğeni</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalFavorites); ?></strong>
                    <span>Favori</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo count(array_unique(array_column($projects, 'author_id'))); ?></strong>
                    <span>Geliştirici</span>
                </div>
            </div>
        </div>
        
        <!-- Arama ve Filtreleme -->
        <div class="search-filter-box">
            <form method="GET" action="" class="search-filter-form">
                <div>
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-search"></i> Arama
                    </label>
                    <input type="text" name="search" placeholder="Proje, teknoloji veya açıklama ara..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="height: fit-content; padding: 0.75rem 2rem; background: var(--warning); border-color: var(--warning); color: var(--dark);">
                        <i class="fas fa-search"></i> Ara
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Sıralama -->
        <div class="sort-tabs">
            <a href="projects.php?sort=newest<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'newest' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Yeni
            </a>
            <a href="projects.php?sort=popular<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'popular' ? 'active' : ''; ?>">
                <i class="fas fa-fire"></i> Popüler
            </a>
            <a href="projects.php?sort=most_liked<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_liked' ? 'active' : ''; ?>">
                <i class="fas fa-heart"></i> Çok Beğenilen
            </a>
            <a href="projects.php?sort=most_favorited<?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_favorited' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i> Çok Favorilenen
            </a>
        </div>
        
        <!-- Projects Grid -->
        <?php if (empty($projects)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Henüz proje yok</h3>
                <p><?php echo $search ? 'Arama sonucu bulunamadı.' : 'İlk projeyi sen ekle!'; ?></p>
            </div>
        <?php else: ?>
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));">
                <?php foreach ($projects as $project): ?>
                    <div class="project-card">
                        <div class="project-header">
                            <h3 class="project-title"><?php echo htmlspecialchars($project['title']); ?></h3>
                        </div>
                        
                        <div class="project-content">
                            <?php echo nl2br(htmlspecialchars(substr($project['description'], 0, 300))); ?>
                            <?php if (strlen($project['description']) > 300) echo '...'; ?>
                        </div>
                        
                        <?php if ($project['technologies']): ?>
                            <div class="project-techs">
                                <?php 
                                $techs = explode(',', $project['technologies']);
                                foreach (array_slice($techs, 0, 5) as $tech): 
                                ?>
                                    <span class="tech-badge"><?php echo trim($tech); ?></span>
                                <?php endforeach; ?>
                                <?php if (count($techs) > 5): ?>
                                    <span class="tech-badge" style="background: var(--gray); color: var(--secondary);">+<?php echo count($techs) - 5; ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="project-footer">
                            <div class="project-meta">
                                <div class="project-meta-item">
                                    <i class="fas fa-user"></i>
                                    <span><?php echo htmlspecialchars($project['author_name']); ?></span>
                                </div>
                                <div class="project-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php 
                                        $date = new DateTime($project['created_at']);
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
                            </div>
                            
                            <!-- Yıldız Puanlama -->
                            <div id="rating-project-<?php echo $project['id']; ?>" 
                                 class="project-rating-container"
                                 data-item-type="project" 
                                 data-item-id="<?php echo $project['id']; ?>" 
                                 data-load-rating="true"
                                 data-logged-in="<?php echo isLoggedIn() ? 'true' : 'false'; ?>"
                                 onclick="event.stopPropagation();"
                                 style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--gray); width: 100%; display: flex; align-items: center; justify-content: flex-start;"></div>
                            
                            <div class="project-actions">
                                <?php if ($project['github_url']): ?>
                                    <a href="<?php echo htmlspecialchars($project['github_url']); ?>" target="_blank" class="action-btn dark" style="background: var(--dark); color: white; border: none; padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.85rem;">
                                        <i class="fab fa-github"></i> GitHub
                                    </a>
                                <?php endif; ?>
                                <?php if ($project['live_url']): ?>
                                    <a href="<?php echo htmlspecialchars($project['live_url']); ?>" target="_blank" class="action-btn primary" style="background: var(--primary); color: white; border: none; padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.85rem;">
                                        <i class="fas fa-external-link-alt"></i> Canlı
                                    </a>
                                <?php endif; ?>
                                <?php if (isLoggedIn()): ?>
                                    <button class="action-btn like-btn" 
                                            data-item-type="project" 
                                            data-item-id="<?php echo $project['id']; ?>"
                                            title="Beğen">
                                        <i class="far fa-heart"></i>
                                        <span class="like-count"><?php echo $project['likes_count']; ?></span>
                                    </button>
                                    <button class="action-btn favorite-btn" 
                                            data-item-type="project" 
                                            data-item-id="<?php echo $project['id']; ?>"
                                            title="Favorile">
                                        <i class="far fa-star"></i>
                                        <span class="favorite-count"><?php echo $project['favorites_count']; ?></span>
                                    </button>
                                    <?php if ($project['author_id'] == $_SESSION['user_id'] || isAdmin()): ?>
                                        <button class="action-btn delete-btn" 
                                                onclick="event.stopPropagation(); event.preventDefault(); if(typeof window.deleteProject === 'function') { window.deleteProject(<?php echo $project['id']; ?>); } else { console.error('deleteProject fonksiyonu bulunamadı'); } return false;"
                                                title="Sil">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Add Project Modal -->
    <?php if (isLoggedIn()): ?>
    <div id="addProjectModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Yeni Proje Ekle</h2>
                <button class="modal-close" onclick="closeModal('addProjectModal')">&times;</button>
            </div>
            <form method="POST" action="api/add_project.php" id="addProjectForm">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Proje Adı</label>
                    <input type="text" name="title" required placeholder="Proje adını yazın...">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Açıklama</label>
                    <textarea name="description" required rows="6" placeholder="Proje açıklamasını yazın..."></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-code"></i> Teknolojiler (virgülle ayırın)</label>
                    <input type="text" name="technologies" required placeholder="React, Node.js, MongoDB">
                    <small style="color: var(--secondary); display: block; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> Teknolojileri virgülle ayırarak yazın
                    </small>
                </div>
                <div class="form-group">
                    <label><i class="fab fa-github"></i> GitHub URL (Opsiyonel)</label>
                    <input type="url" name="github_url" placeholder="https://github.com/username/project">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-external-link-alt"></i> Canlı Site URL (Opsiyonel)</label>
                    <input type="url" name="live_url" placeholder="https://example.com">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Proje Ekle
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/social.js"></script>
    <script src="assets/js/rating.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize like and favorite buttons
            if (typeof initLikeButtons === 'function') {
                initLikeButtons();
            }
            if (typeof initFavoriteButtons === 'function') {
                initFavoriteButtons();
            }
        });
    </script>
</body>
</html>
