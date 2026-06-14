<?php
require_once 'includes/auth.php';
require_once 'config/subjects.php';

$search = $_GET['search'] ?? '';
$subject = $_GET['subject'] ?? '';
$sort = $_GET['sort'] ?? 'newest'; // newest, popular, most_liked, most_favorited

// Engelleme kontrolü için mevcut kullanıcı ID'si
$current_user_id = $_SESSION['user_id'] ?? 0;

// Blocks tablosunun varlığını kontrol et
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

// Ratings tablosunun varlığını kontrol et
$checkRatings = $pdo->query("SHOW TABLES LIKE 'ratings'");
$hasRatings = $checkRatings->rowCount() > 0;

$sql = "SELECT n.*, u.name as author_name, u.id as author_id,
        (SELECT COUNT(*) FROM likes WHERE item_type = 'note' AND item_id = n.id) as likes_count,
        (SELECT COUNT(*) FROM favorites WHERE item_type = 'note' AND item_id = n.id) as favorites_count";
        
if ($hasRatings) {
    $sql .= ",
        (SELECT COALESCE(AVG(rating), 0) FROM ratings WHERE item_type = 'note' AND item_id = n.id) as avg_rating,
        (SELECT COUNT(*) FROM ratings WHERE item_type = 'note' AND item_id = n.id) as ratings_count";
} else {
    $sql .= ",
        0 as avg_rating,
        0 as ratings_count";
}

$sql .= " FROM notes n 
        JOIN users u ON n.author_id = u.id 
        WHERE 1=1";

// Engellenen kullanıcıların notlarını filtrele
if ($hasBlocks && $current_user_id) {
    $sql .= " AND n.author_id NOT IN (
                SELECT blocked_id FROM blocks WHERE blocker_id = ?
            )
            AND n.author_id NOT IN (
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
    $sql .= " AND (n.title LIKE ? OR n.content LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($subject) {
    $sql .= " AND n.subject = ?";
    $params[] = $subject;
}

// Sıralama
switch ($sort) {
    case 'popular':
        $sql .= " ORDER BY avg_rating DESC, ratings_count DESC, likes_count DESC, favorites_count DESC, n.created_at DESC";
        break;
    case 'most_liked':
        $sql .= " ORDER BY likes_count DESC, n.created_at DESC";
        break;
    case 'most_favorited':
        $sql .= " ORDER BY favorites_count DESC, n.created_at DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY n.created_at DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notes = $stmt->fetchAll();

$subjectsList = getSubjectsList();

// İstatistikler
$totalNotes = $pdo->query("SELECT COUNT(*) FROM notes")->fetchColumn();
$totalLikes = $pdo->query("SELECT COUNT(*) FROM likes WHERE item_type = 'note'")->fetchColumn();
$totalFavorites = $pdo->query("SELECT COUNT(*) FROM favorites WHERE item_type = 'note'")->fetchColumn();
$totalSubjects = count($subjectsList);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notlar - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .notes-header {
            background: var(--banner-red);
            color: white;
            padding: 2rem;
            border-radius: 1rem;
            margin-bottom: 2rem;
            transition: background 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .notes-stats {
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
            font-size: 2rem;
            margin-bottom: 0.25rem;
            color: var(--dark);
            font-weight: 700;
        }
        .stat-item span {
            color: var(--gray-dark);
        }
        .note-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            position: relative;
        }
        .note-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }
        .note-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            position: relative;
        }
        .note-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            line-height: 1.4;
            padding-right: 80px;
        }
        .note-title a {
            color: inherit;
            text-decoration: none;
        }
        .note-title a:hover {
            color: var(--primary);
        }
        .note-subject {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--primary);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .note-image {
            width: 100%;
            max-height: 250px;
            object-fit: cover;
            border-radius: 0.5rem;
            margin: 1rem 0;
            cursor: pointer;
            border: 2px solid var(--gray);
            transition: all 0.3s;
        }
        .note-image:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .note-content {
            color: var(--secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .note-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .note-meta {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .note-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary);
            font-size: 0.9rem;
        }
        .note-actions {
            display: flex;
            gap: 0.5rem;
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
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
        }
        .sort-tab:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: rgba(229, 115, 115, 0.05);
        }
        .sort-tab.active {
            background: rgba(229, 115, 115, 0.1);
            color: var(--primary);
            border-color: var(--primary);
            font-weight: 600;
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
            grid-template-columns: 2fr 1.5fr auto;
            gap: 1rem;
            align-items: end;
        }
        .search-filter-form input,
        .search-filter-form select {
            padding: 14px 16px;
            border: 2px solid var(--gray);
            border-radius: 10px;
            font-size: 1rem;
        }
        .search-filter-form input:focus,
        .search-filter-form select:focus {
            outline: none;
            border-color: var(--primary);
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
            .notes-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .search-filter-form {
                grid-template-columns: 1fr;
            }
            .note-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div style="background: #10b981; color: white; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-check-circle"></i> Not başarıyla eklendi!
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div style="background: #ef4444; color: white; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>
            </div>
        <?php endif; ?>
        
        <!-- Notes Header -->
        <div class="notes-header">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="margin: 0; font-size: 2.5rem; display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-book"></i> Notlar
                    </h1>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Ders notları ve özetler</p>
                </div>
                <?php if (isLoggedIn()): ?>
                    <button onclick="openModal('addNoteModal')" class="btn" style="background: white; color: var(--primary); font-weight: bold; padding: 0.75rem 2rem; border: none;">
                        <i class="fas fa-plus"></i> Not Ekle
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- İstatistikler -->
            <div class="notes-stats">
                <div class="stat-item">
                    <strong><?php echo number_format($totalNotes); ?></strong>
                    <span>Toplam Not</span>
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
                    <strong><?php echo $totalSubjects; ?></strong>
                    <span>Ders</span>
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
                    <input type="text" name="search" placeholder="Not ara..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-bookmark"></i> Ders
                    </label>
                    <select name="subject">
                        <option value="">Tüm Dersler</option>
                        <?php foreach ($subjectsList as $code => $name): ?>
                            <option value="<?php echo $code; ?>" <?php echo $subject === $code ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars("$code - $name"); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="height: fit-content; padding: 0.75rem 2rem; transition: all 0.3s; background: white; color: var(--primary); border-color: var(--primary);" onmouseover="this.style.transform='scale(1.05)'; this.style.background='#f8f9fa';" onmouseout="this.style.transform='scale(1)'; this.style.background='white';">
                        <i class="fas fa-search"></i> Ara
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Sıralama -->
        <div class="sort-tabs">
            <a href="notes.php?sort=newest<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'newest' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Yeni
            </a>
            <a href="notes.php?sort=popular<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'popular' ? 'active' : ''; ?>">
                <i class="fas fa-fire"></i> Popüler
            </a>
            <a href="notes.php?sort=most_liked<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_liked' ? 'active' : ''; ?>">
                <i class="fas fa-heart"></i> Çok Beğenilen
            </a>
            <a href="notes.php?sort=most_favorited<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_favorited' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i> Çok Favorilenen
            </a>
        </div>
        
        <!-- Notes Grid -->
        <?php if (empty($notes)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Henüz not yok</h3>
                <p><?php echo $search || $subject ? 'Arama sonucu bulunamadı.' : 'İlk notu sen oluştur!'; ?></p>
                <?php if (isLoggedIn() && !$search && !$subject): ?>
                    <button onclick="openModal('addNoteModal')" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-plus"></i> Not Ekle
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));">
                <?php foreach ($notes as $note): ?>
                    <div class="note-card" onclick="window.location.href='note_detail.php?id=<?php echo $note['id']; ?>'">
                        <div class="note-header">
                            <h3 class="note-title">
                                <a href="note_detail.php?id=<?php echo $note['id']; ?>" onclick="event.stopPropagation();">
                                    <?php echo htmlspecialchars($note['title']); ?>
                                </a>
                            </h3>
                            <span class="note-subject"><?php echo htmlspecialchars(getSubjectDisplay($note['subject'])); ?></span>
                        </div>
                        
                        <?php if (!empty($note['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($note['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($note['title']); ?>" 
                                 class="note-image"
                                 onclick="event.stopPropagation(); if(typeof window.openLightbox === 'function') { window.openLightbox('<?php echo htmlspecialchars($note['image_url']); ?>'); }">
                        <?php endif; ?>
                        
                        <div class="note-content">
                            <?php echo nl2br(htmlspecialchars(substr($note['content'], 0, 200))); ?>
                            <?php if (strlen($note['content']) > 200) echo '...'; ?>
                        </div>
                        
                        <div class="note-footer">
                            <div class="note-meta">
                                <div class="note-meta-item">
                                    <i class="fas fa-user"></i>
                                    <span><?php echo htmlspecialchars($note['author_name']); ?></span>
                                </div>
                                <div class="note-meta-item">
                                    <i class="fas fa-heart"></i>
                                    <span><?php echo $note['likes_count']; ?></span>
                                </div>
                                <div class="note-meta-item">
                                    <i class="fas fa-bookmark"></i>
                                    <span><?php echo $note['favorites_count']; ?></span>
                                </div>
                                <div class="note-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php 
                                        $date = new DateTime($note['created_at']);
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
                            <div id="rating-note-<?php echo $note['id']; ?>" 
                                 class="note-rating-container"
                                 data-item-type="note" 
                                 data-item-id="<?php echo $note['id']; ?>" 
                                 data-load-rating="true"
                                 data-logged-in="<?php echo isLoggedIn() ? 'true' : 'false'; ?>"
                                 onclick="event.stopPropagation();"
                                 style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--gray); width: 100%; display: flex; align-items: center; justify-content: flex-start;"></div>
                            
                            <?php if (isLoggedIn()): ?>
                                <div class="note-actions" onclick="event.stopPropagation();">
                                    <button class="action-btn like-btn" 
                                            data-item-type="note" 
                                            data-item-id="<?php echo $note['id']; ?>"
                                            onclick="event.stopPropagation();">
                                        <i class="far fa-heart"></i>
                                        <span class="like-count"><?php echo $note['likes_count']; ?></span>
                                    </button>
                                    <button class="action-btn favorite-btn" 
                                            data-item-type="note" 
                                            data-item-id="<?php echo $note['id']; ?>"
                                            onclick="event.stopPropagation();">
                                        <i class="far fa-star"></i>
                                        <span class="favorite-count"><?php echo $note['favorites_count']; ?></span>
                                    </button>
                                    <?php if ($note['author_id'] == $_SESSION['user_id'] || isAdmin()): ?>
                                        <button class="action-btn delete-btn" 
                                                onclick="event.stopPropagation(); deleteNote(<?php echo $note['id']; ?>);"
                                                title="Sil">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Add Note Modal -->
    <?php if (isLoggedIn()): ?>
    <div id="addNoteModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Yeni Not Ekle</h2>
                <button class="modal-close" onclick="closeModal('addNoteModal')">&times;</button>
            </div>
            <form method="POST" action="api/add_note.php" enctype="multipart/form-data" id="addNoteForm">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Başlık</label>
                    <input type="text" name="title" required placeholder="Not başlığını yazın...">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-bookmark"></i> Ders</label>
                    <select name="subject" required>
                        <option value="">Ders Seçin</option>
                        <?php foreach ($subjectsList as $code => $name): ?>
                            <option value="<?php echo $code; ?>"><?php echo htmlspecialchars("$code - $name"); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> İçerik</label>
                    <textarea name="content" required rows="8" placeholder="Not içeriğinizi yazın..."></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Resim Ekle (Opsiyonel)</label>
                    <input type="file" name="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" id="noteImageInput">
                    <small style="color: var(--secondary); display: block; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> JPG, PNG, GIF veya WebP formatında, maksimum 10MB
                    </small>
                    <div id="noteImagePreview" style="display: none; margin-top: 1rem;">
                        <img id="noteImagePreviewImg" src="" alt="Önizleme" style="max-width: 100%; max-height: 200px; border-radius: 0.5rem; border: 2px solid var(--primary);">
                        <button type="button" onclick="removeNoteImage()" style="margin-top: 0.5rem; padding: 0.5rem 1rem; background: var(--danger); color: white; border: none; border-radius: 0.5rem; cursor: pointer;">
                            <i class="fas fa-times"></i> Fotoğrafı Kaldır
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Not Ekle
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
    <script src="assets/js/rating.js"></script>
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
            
            // Note image preview
            const noteImageInput = document.getElementById('noteImageInput');
            if (noteImageInput) {
                noteImageInput.addEventListener('change', function(e) {
                    if (e.target.files && e.target.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const preview = document.getElementById('noteImagePreview');
                            const previewImg = document.getElementById('noteImagePreviewImg');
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
        
        function removeNoteImage() {
            const input = document.getElementById('noteImageInput');
            const preview = document.getElementById('noteImagePreview');
            if (input) input.value = '';
            if (preview) {
                preview.innerHTML = '';
                preview.style.display = 'none';
            }
        }
        
        function removeNoteImageItem(index) {
            const input = document.getElementById('noteImageInput');
            if (input && input.files) {
                const dt = new DataTransfer();
                Array.from(input.files).forEach((file, i) => {
                    if (i !== index) {
                        dt.items.add(file);
                    }
                });
                input.files = dt.files;
                input.dispatchEvent(new Event('change'));
            }
        }
        
        function deleteNote(noteId) {
            if (!confirm('Bu notu silmek istediğinize emin misiniz?')) {
                return;
            }
            
            fetch('api/delete_note.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `note_id=${noteId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Silme işlemi başarısız');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu');
            });
        }
    </script>
</body>
</html>
