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

$sql = "SELECT p.*, u.name as author_name, u.id as author_id,
        (SELECT COUNT(*) FROM likes WHERE item_type = 'pdf' AND item_id = p.id) as likes_count,
        (SELECT COUNT(*) FROM favorites WHERE item_type = 'pdf' AND item_id = p.id) as favorites_count";
        
if ($hasRatings) {
    $sql .= ",
        (SELECT COALESCE(AVG(rating), 0) FROM ratings WHERE item_type = 'pdf' AND item_id = p.id) as avg_rating,
        (SELECT COUNT(*) FROM ratings WHERE item_type = 'pdf' AND item_id = p.id) as ratings_count";
} else {
    $sql .= ",
        0 as avg_rating,
        0 as ratings_count";
}

$sql .= " FROM pdfs p 
        JOIN users u ON p.author_id = u.id 
        WHERE 1=1";

// Engellenen kullanıcıların PDF'lerini filtrele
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
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($subject) {
    $sql .= " AND p.subject = ?";
    $params[] = $subject;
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
$pdfs = $stmt->fetchAll();

$subjectsList = getSubjectsList();

// İstatistikler
$totalPdfs = $pdo->query("SELECT COUNT(*) FROM pdfs")->fetchColumn();
$totalLikes = $pdo->query("SELECT COUNT(*) FROM likes WHERE item_type = 'pdf'")->fetchColumn();
$totalFavorites = $pdo->query("SELECT COUNT(*) FROM favorites WHERE item_type = 'pdf'")->fetchColumn();
$totalSubjects = count($subjectsList);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF'ler - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .pdfs-header {
            background: var(--banner-blue);
            color: white;
            padding: 2rem;
            border-radius: 1rem;
            transition: background 0.3s ease;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .pdfs-stats {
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
        .pdf-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: none;
            position: relative;
        }
        .pdf-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }
        .pdf-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            position: relative;
        }
        .pdf-follow-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 1px solid rgba(0, 0, 0, 0.1);
            background: white;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            color: rgba(0, 0, 0, 0.6);
            z-index: 10;
        }
        .pdf-follow-btn:hover {
            background: rgba(0, 0, 0, 0.05);
            border-color: rgba(0, 0, 0, 0.15);
            transform: scale(1.1);
        }
        .pdf-follow-btn.following {
            color: rgba(0, 0, 0, 0.3);
            border-color: rgba(0, 0, 0, 0.1);
            background: transparent;
        }
        .pdf-follow-btn.following:hover {
            color: rgba(229, 115, 115, 0.8);
            border-color: rgba(229, 115, 115, 0.3);
            background: rgba(229, 115, 115, 0.1);
        }
        .action-btn.delete-btn {
            color: rgba(0, 0, 0, 0.3);
            background: transparent;
        }
        .action-btn.delete-btn:hover {
            color: var(--danger);
            background: rgba(229, 115, 115, 0.1);
        }
        .pdf-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            line-height: 1.4;
            padding-right: 80px;
        }
        .pdf-subject {
            position: absolute;
            top: 0;
            right: 0;
            background: #2563eb;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .pdf-content {
            color: var(--secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .pdf-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .pdf-meta {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .pdf-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary);
            font-size: 0.9rem;
        }
        .pdf-actions {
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
            text-decoration: none;
            color: rgba(0, 0, 0, 0.5);
        }
        .action-btn:hover {
            background: rgba(0, 0, 0, 0.05);
            color: rgba(0, 0, 0, 0.7);
            transform: scale(1.1);
        }
        .action-btn.liked {
            color: rgba(229, 115, 115, 0.8);
            background: rgba(229, 115, 115, 0.1);
        }
        .action-btn.liked:hover {
            background: rgba(229, 115, 115, 0.15);
            color: rgba(229, 115, 115, 1);
        }
        .action-btn.favorited {
            color: rgba(255, 193, 7, 0.8);
            background: rgba(255, 193, 7, 0.1);
        }
        .action-btn.favorited:hover {
            background: rgba(255, 193, 7, 0.15);
            color: rgba(255, 193, 7, 1);
        }
        .action-btn i {
            font-size: 0.85rem;
        }
        .action-btn .like-count,
        .action-btn .favorite-count {
            display: none;
        }
        .action-btn.primary {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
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
            border-color: #2563eb;
            color: #2563eb;
        }
        .sort-tab.active {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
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
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray);
            border-radius: 0.5rem;
            font-size: 1rem;
        }
        .search-filter-form input:focus,
        .search-filter-form select:focus {
            outline: none;
            border-color: #2563eb;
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
            .pdfs-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .search-filter-form {
                grid-template-columns: 1fr;
            }
            .pdf-footer {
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
                <i class="fas fa-check-circle"></i> PDF başarıyla eklendi!
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div style="background: #ef4444; color: white; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>
            </div>
        <?php endif; ?>
        
        <!-- PDFs Header -->
        <div class="pdfs-header">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="margin: 0; font-size: 2.5rem; display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-file-pdf"></i> PDF'ler
                    </h1>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Ders materyalleri ve dokümanlar</p>
                </div>
                <?php if (isLoggedIn()): ?>
                    <button onclick="openModal('addPdfModal')" class="btn" style="background: white; color: #2563eb; font-weight: 600; padding: 0.75rem 2rem;">
                        <i class="fas fa-plus"></i> PDF Ekle
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- İstatistikler -->
            <div class="pdfs-stats">
                <div class="stat-item">
                    <strong><?php echo number_format($totalPdfs); ?></strong>
                    <span>Toplam PDF</span>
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
                    <input type="text" name="search" placeholder="PDF ara..." value="<?php echo htmlspecialchars($search); ?>">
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
                    <button type="submit" class="btn btn-primary" style="height: fit-content; padding: 0.75rem 2rem; background: white; color: #2563eb; border-color: #2563eb;" onmouseover="this.style.background='#f8f9fa';" onmouseout="this.style.background='white';">
                        <i class="fas fa-search"></i> Ara
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Sıralama -->
        <div class="sort-tabs">
            <a href="pdfs.php?sort=newest<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'newest' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Yeni
            </a>
            <a href="pdfs.php?sort=popular<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'popular' ? 'active' : ''; ?>">
                <i class="fas fa-fire"></i> Popüler
            </a>
            <a href="pdfs.php?sort=most_liked<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_liked' ? 'active' : ''; ?>">
                <i class="fas fa-heart"></i> Çok Beğenilen
            </a>
            <a href="pdfs.php?sort=most_favorited<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_favorited' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i> Çok Favorilenen
            </a>
        </div>
        
        <!-- PDFs Grid -->
        <?php if (empty($pdfs)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Henüz PDF yok</h3>
                <p><?php echo $search || $subject ? 'Arama sonucu bulunamadı.' : 'İlk PDF\'i sen ekle!'; ?></p>
                <?php if (isLoggedIn() && !$search && !$subject): ?>
                    <button onclick="openModal('addPdfModal')" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-plus"></i> PDF Ekle
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));">
                <?php foreach ($pdfs as $pdf): ?>
                    <div class="pdf-card">
                        <?php if (isLoggedIn() && $pdf['author_id'] != $_SESSION['user_id']): 
                            // Takip durumunu kontrol et
                            $is_following_author = false;
                            try {
                                $checkStmt = $pdo->query("SHOW TABLES LIKE 'follows'");
                                if ($checkStmt->rowCount() > 0) {
                                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ? AND following_id = ?");
                                    $stmt->execute([$_SESSION['user_id'], $pdf['author_id']]);
                                    $is_following_author = $stmt->fetch()['count'] > 0;
                                }
                            } catch (PDOException $e) {}
                        ?>
                            <button type="button" 
                                    onclick="event.stopPropagation(); toggleFollow(<?php echo $pdf['author_id']; ?>, this);" 
                                    class="pdf-follow-btn <?php echo $is_following_author ? 'following' : ''; ?>"
                                    data-user-id="<?php echo $pdf['author_id']; ?>"
                                    title="<?php echo $is_following_author ? 'Takipten Çık' : 'Takip Et'; ?>">
                                <i class="fas <?php echo $is_following_author ? 'fa-user-check' : 'fa-user-plus'; ?>"></i>
                            </button>
                        <?php endif; ?>
                        
                        <div class="pdf-header">
                            <h3 class="pdf-title"><?php echo htmlspecialchars($pdf['title']); ?></h3>
                            <span class="pdf-subject"><?php echo htmlspecialchars(getSubjectDisplay($pdf['subject'])); ?></span>
                        </div>
                        
                        <?php if ($pdf['description']): ?>
                            <div class="pdf-content">
                                <?php echo nl2br(htmlspecialchars(substr($pdf['description'], 0, 200))); ?>
                                <?php if (strlen($pdf['description']) > 200) echo '...'; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="pdf-footer">
                            <div class="pdf-meta">
                                <div class="pdf-meta-item" style="display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-user"></i>
                                    <span><?php echo htmlspecialchars($pdf['author_name']); ?></span>
                                </div>
                                <div class="pdf-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php 
                                        $date = new DateTime($pdf['created_at']);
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
                            <div id="rating-pdf-<?php echo $pdf['id']; ?>" 
                                 class="pdf-rating-container"
                                 data-item-type="pdf" 
                                 data-item-id="<?php echo $pdf['id']; ?>" 
                                 data-load-rating="true"
                                 data-logged-in="<?php echo isLoggedIn() ? 'true' : 'false'; ?>"
                                 onclick="event.stopPropagation();"
                                 style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--gray); width: 100%; display: flex; align-items: center; justify-content: flex-start;"></div>
                            
                            <div class="pdf-actions">
                                <a href="<?php echo htmlspecialchars($pdf['file_url']); ?>" target="_blank" class="action-btn primary" style="background: #2563eb; color: white; border: none; padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.85rem;">
                                    <i class="fas fa-download"></i> İndir
                                </a>
                                <?php if (isLoggedIn()): ?>
                                    <button class="action-btn like-btn" 
                                            data-item-type="pdf" 
                                            data-item-id="<?php echo $pdf['id']; ?>"
                                            title="Beğen">
                                        <i class="far fa-heart"></i>
                                        <span class="like-count"><?php echo $pdf['likes_count']; ?></span>
                                    </button>
                                    <button class="action-btn favorite-btn" 
                                            data-item-type="pdf" 
                                            data-item-id="<?php echo $pdf['id']; ?>"
                                            title="Favorile">
                                        <i class="far fa-star"></i>
                                        <span class="favorite-count"><?php echo $pdf['favorites_count']; ?></span>
                                    </button>
                                    <?php if ($pdf['author_id'] == $_SESSION['user_id'] || isAdmin()): ?>
                                        <button class="action-btn delete-btn" 
                                                onclick="deletePdf(<?php echo $pdf['id']; ?>);"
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
    
    <!-- Add PDF Modal -->
    <?php if (isLoggedIn()): ?>
    <div id="addPdfModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Yeni PDF Ekle</h2>
                <button class="modal-close" onclick="closeModal('addPdfModal')">&times;</button>
            </div>
            <form method="POST" action="api/add_pdf.php" enctype="multipart/form-data" id="addPdfForm">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Başlık</label>
                    <input type="text" name="title" required placeholder="PDF başlığını yazın...">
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
                    <label><i class="fas fa-align-left"></i> Açıklama (Opsiyonel)</label>
                    <textarea name="description" rows="4" placeholder="PDF açıklaması..."></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-file-pdf"></i> PDF Dosyası Yükle</label>
                    <input type="file" name="pdf_file" accept="application/pdf">
                    <small style="color: var(--secondary); display: block; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> PDF dosyası yükleyin (maksimum 10MB)
                    </small>
                </div>
                <div style="text-align: center; margin: 1rem 0; color: var(--secondary);">
                    <strong>VEYA</strong>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-link"></i> Dosya URL'i (Alternatif)</label>
                    <input type="url" name="file_url" placeholder="https://example.com/file.pdf" id="fileUrlInput">
                    <small style="color: var(--secondary); display: block; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> PDF dosyanızı Google Drive, Dropbox veya başka bir servise yükleyip linkini buraya yapıştırın
                    </small>
                </div>
                <div class="form-group" id="file_name_group" style="display: none;">
                    <label><i class="fas fa-file"></i> Dosya Adı (URL kullanıyorsanız)</label>
                    <input type="text" name="file_name" placeholder="ornek.pdf">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> PDF Ekle
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="assets/js/main.js"></script>
    <script src="assets/js/social.js"></script>
    <script src="assets/js/rating.js"></script>
    <script>
        // Takip Et/Takipten Çık Fonksiyonu
        window.toggleFollow = async function(userId, buttonElement) {
            if (!userId || !buttonElement) {
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu.');
                }
                return;
            }
            
            const isFollowing = buttonElement.classList.contains('btn-outline');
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
                        buttonElement.classList.add('following');
                        buttonElement.innerHTML = '<i class="fas fa-user-check"></i>';
                        buttonElement.title = 'Takipten Çık';
                    } else {
                        buttonElement.classList.remove('following');
                        buttonElement.innerHTML = '<i class="fas fa-user-plus"></i>';
                        buttonElement.title = 'Takip Et';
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
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize like and favorite buttons
            if (typeof initLikeButtons === 'function') {
                initLikeButtons();
            }
            if (typeof initFavoriteButtons === 'function') {
                initFavoriteButtons();
            }
            
            // URL input'una yazıldığında dosya adı alanını göster
            const fileUrlInput = document.getElementById('fileUrlInput');
            if (fileUrlInput) {
                fileUrlInput.addEventListener('input', function() {
                    const fileNameGroup = document.getElementById('file_name_group');
                    if (this.value.trim() !== '') {
                        fileNameGroup.style.display = 'block';
                        // URL'den dosya adını otomatik çıkar
                        const urlParts = this.value.split('/');
                        const fileName = urlParts[urlParts.length - 1];
                        if (fileName && fileName.includes('.')) {
                            document.querySelector('input[name="file_name"]').value = fileName;
                        }
                    } else {
                        fileNameGroup.style.display = 'none';
                    }
                });
            }
        });
        
        function deletePdf(pdfId) {
            if (!confirm('Bu PDF\'i silmek istediğinize emin misiniz?')) {
                return;
            }
            
            fetch('api/delete_pdf.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `pdf_id=${pdfId}`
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
