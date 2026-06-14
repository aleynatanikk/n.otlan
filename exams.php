<?php
require_once 'includes/auth.php';
require_once 'config/subjects.php';

$search = $_GET['search'] ?? '';
$subject = $_GET['subject'] ?? '';
$year = $_GET['year'] ?? '';
$semester = $_GET['semester'] ?? '';
$sort = $_GET['sort'] ?? 'newest'; // newest, popular, most_liked, most_favorited

// Check if image_url column exists
$checkStmt = $pdo->query("SHOW COLUMNS FROM exams LIKE 'image_url'");
$hasImageUrl = $checkStmt->rowCount() > 0;

// Tabloların varlığını kontrol et
$tablesExist = true;
try {
    $pdo->query("SELECT 1 FROM exams LIMIT 1");
    $pdo->query("SELECT 1 FROM users LIMIT 1");
} catch (PDOException $e) {
    $tablesExist = false;
    error_log('Tables check error: ' . $e->getMessage());
}

// Engelleme kontrolü için mevcut kullanıcı ID'si
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Blocks tablosunun varlığını kontrol et
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

// Ratings tablosunun varlığını kontrol et
$checkRatings = $pdo->query("SHOW TABLES LIKE 'ratings'");
$hasRatings = $checkRatings->rowCount() > 0;

$sql = "SELECT e.*, u.name as author_name, u.id as author_id,
        COALESCE((SELECT COUNT(*) FROM likes WHERE item_type = 'exam' AND item_id = e.id), 0) as likes_count,
        COALESCE((SELECT COUNT(*) FROM favorites WHERE item_type = 'exam' AND item_id = e.id), 0) as favorites_count,
        COALESCE((SELECT COUNT(*) FROM comments WHERE exam_id = e.id), 0) as comment_count";
        
if ($hasRatings) {
    $sql .= ",
        COALESCE((SELECT AVG(rating) FROM ratings WHERE item_type = 'exam' AND item_id = e.id), 0) as avg_rating,
        COALESCE((SELECT COUNT(*) FROM ratings WHERE item_type = 'exam' AND item_id = e.id), 0) as ratings_count";
} else {
    $sql .= ",
        0 as avg_rating,
        0 as ratings_count";
}

$sql .= " FROM exams e 
        LEFT JOIN users u ON e.author_id = u.id 
        WHERE 1=1";

$params = [];

// Engellenen kullanıcıların sorularını filtrele
if ($hasBlocks && $current_user_id > 0) {
    // Mevcut kullanıcının engellediği kişilerin sorularını gösterme
    // Mevcut kullanıcıyı engelleyen kişilerin sorularını gösterme
    // Kendi sorularını göster
    $sql .= " AND (e.author_id IS NULL OR e.author_id = 0 OR e.author_id = ? OR (
                NOT EXISTS (SELECT 1 FROM blocks WHERE blocker_id = ? AND blocked_id = e.author_id)
                AND NOT EXISTS (SELECT 1 FROM blocks WHERE blocker_id = e.author_id AND blocked_id = ?)
            ))";
    $params[] = $current_user_id; // Kendi sorularını göster
    $params[] = $current_user_id; // Engellediği kişiler
    $params[] = $current_user_id; // Kendisini engelleyen kişiler
}

if ($search) {
    $sql .= " AND (e.title LIKE ? OR e.description LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($subject) {
    $sql .= " AND e.subject = ?";
    $params[] = $subject;
}

if ($year) {
    $sql .= " AND e.year = ?";
    $params[] = $year;
}

if ($semester) {
    $sql .= " AND e.semester = ?";
    $params[] = $semester;
}

// Sıralama
switch ($sort) {
    case 'popular':
        $sql .= " ORDER BY avg_rating DESC, ratings_count DESC, likes_count DESC, comment_count DESC, e.created_at DESC";
        break;
    case 'most_liked':
        $sql .= " ORDER BY likes_count DESC, e.created_at DESC";
        break;
    case 'most_favorited':
        $sql .= " ORDER BY favorites_count DESC, e.created_at DESC";
        break;
    case 'most_commented':
        $sql .= " ORDER BY comment_count DESC, e.created_at DESC";
        break;
    case 'newest':
    default:
$sql .= " ORDER BY e.created_at DESC";
        break;
}

try {
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Eğer boşsa log'a yaz ve basit sorgu dene
    if (empty($exams)) {
        error_log('Exams query returned empty. SQL: ' . $sql . ' Params: ' . print_r($params, true));
        // Basit sorgu ile kontrol et
        try {
            $simpleStmt = $pdo->query("SELECT COUNT(*) as count FROM exams");
            $count = $simpleStmt->fetch()['count'];
            error_log('Total exams in database: ' . $count);
            if ($count > 0) {
                // Basit sorgu ile tüm soruları getir (filtreleri yok say)
                $simpleStmt = $pdo->query("SELECT e.*, u.name as author_name, u.id as author_id,
                    COALESCE((SELECT COUNT(*) FROM likes WHERE item_type = 'exam' AND item_id = e.id), 0) as likes_count,
                    COALESCE((SELECT COUNT(*) FROM favorites WHERE item_type = 'exam' AND item_id = e.id), 0) as favorites_count,
                    COALESCE((SELECT COUNT(*) FROM comments WHERE exam_id = e.id), 0) as comment_count
                    FROM exams e 
                    LEFT JOIN users u ON e.author_id = u.id 
                    ORDER BY e.created_at DESC LIMIT 50");
                $exams = $simpleStmt->fetchAll(PDO::FETCH_ASSOC);
                error_log('Simple query returned ' . count($exams) . ' exams');
            }
        } catch (PDOException $e2) {
            error_log('Simple query error: ' . $e2->getMessage());
        }
    } else {
        // Başarılı sorgu - debug log
        error_log('Exams query successful. Returned ' . count($exams) . ' exams');
    }
} catch (PDOException $e) {
    error_log('Exams query error: ' . $e->getMessage());
    error_log('SQL: ' . $sql);
    error_log('Params: ' . print_r($params, true));
    $exams = [];
    
    // Hata durumunda basit sorgu dene
    try {
        $simpleStmt = $pdo->query("SELECT e.*, u.name as author_name, u.id as author_id,
            COALESCE((SELECT COUNT(*) FROM likes WHERE item_type = 'exam' AND item_id = e.id), 0) as likes_count,
            COALESCE((SELECT COUNT(*) FROM favorites WHERE item_type = 'exam' AND item_id = e.id), 0) as favorites_count,
            COALESCE((SELECT COUNT(*) FROM comments WHERE exam_id = e.id), 0) as comment_count
            FROM exams e 
            LEFT JOIN users u ON e.author_id = u.id 
            ORDER BY e.created_at DESC LIMIT 50");
        $exams = $simpleStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        error_log('Fallback query error: ' . $e2->getMessage());
    }
}

// Mevcut yılları ve dönemleri veritabanından çek
try {
    $yearsStmt = $pdo->query("SELECT DISTINCT year FROM exams WHERE year IS NOT NULL ORDER BY year DESC");
    $availableYears = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $availableYears = [];
}

try {
    $semestersStmt = $pdo->query("SELECT DISTINCT semester FROM exams WHERE semester IS NOT NULL ORDER BY semester");
    $availableSemesters = $semestersStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $availableSemesters = [];
}

$subjectsList = getSubjectsList();

// İstatistikler
try {
    $totalExams = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $totalExams = 0;
}

try {
    $totalLikes = $pdo->query("SELECT COUNT(*) FROM likes WHERE item_type = 'exam'")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $totalLikes = 0;
}

try {
    $totalFavorites = $pdo->query("SELECT COUNT(*) FROM favorites WHERE item_type = 'exam'")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $totalFavorites = 0;
}

try {
    $totalComments = $pdo->query("SELECT COUNT(*) FROM comments WHERE exam_id IS NOT NULL")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $totalComments = 0;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sorular - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .exams-header {
            background: var(--banner-green);
            color: white;
            padding: 2rem;
            border-radius: 1rem;
            transition: background 0.3s ease;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .exams-stats {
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
        .exam-card {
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
        .exam-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }
        .exam-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            position: relative;
            gap: 0.75rem;
        }
        .exam-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            line-height: 1.4;
            flex: 1;
            min-width: 0;
            padding-right: 0.5rem;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .exam-title a {
            color: inherit;
            text-decoration: none;
            display: block;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .exam-title a:hover {
            color: var(--success);
        }
        .exam-subject {
            flex-shrink: 0;
            background: var(--success);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            align-self: flex-start;
        }
        .exam-image {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 0.5rem;
            margin: 1rem 0;
            cursor: pointer;
            border: 2px solid var(--gray);
            transition: all 0.3s;
        }
        .exam-image:hover {
            border-color: var(--success);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .exam-content {
            color: var(--secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .exam-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .exam-meta {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .exam-meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary);
            font-size: 0.9rem;
        }
        .exam-actions {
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
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
        }
        .sort-tab:hover {
            border-color: var(--success);
            color: var(--success);
        }
        .sort-tab.active {
            background: var(--success);
            color: white;
            border-color: var(--success);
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
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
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
            border-color: var(--success);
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
            .exams-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .search-filter-form {
                grid-template-columns: 1fr;
            }
            .exam-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
            <div class="alert alert-success" style="margin: 1rem 0; padding: 1rem; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-check-circle"></i>
                <span>Soru başarıyla eklendi!</span>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" style="margin: 1rem 0; padding: 1rem; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($_GET['error']); ?></span>
            </div>
        <?php endif; ?>
        <!-- Exams Header -->
        <div class="exams-header">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="margin: 0; font-size: 2.5rem; display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-question-circle"></i> Sorular
                    </h1>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Sınav soruları ve çözümleri</p>
                </div>
            <?php if (isLoggedIn()): ?>
                    <button onclick="openModal('addExamModal')" class="btn" style="background: white; color: var(--success); font-weight: 600; padding: 0.75rem 2rem;">
                        <i class="fas fa-plus"></i> Soru Ekle
                </button>
            <?php endif; ?>
        </div>
        
            <!-- İstatistikler -->
            <div class="exams-stats">
                <div class="stat-item">
                    <strong><?php echo number_format($totalExams); ?></strong>
                    <span>Toplam Soru</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalComments); ?></strong>
                    <span>Çözüm</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalLikes); ?></strong>
                    <span>Beğeni</span>
                </div>
                <div class="stat-item">
                    <strong><?php echo number_format($totalFavorites); ?></strong>
                    <span>Favori</span>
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
                    <input type="text" name="search" placeholder="Soru ara..." value="<?php echo htmlspecialchars($search); ?>">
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
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-calendar"></i> Yıl
                    </label>
                    <select name="year">
                        <option value="">Tüm Yıllar</option>
                        <?php foreach ($availableYears as $y): ?>
                            <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-calendar-alt"></i> Dönem
                    </label>
                    <select name="semester">
                        <option value="">Tüm Dönemler</option>
                        <?php foreach ($availableSemesters as $sem): ?>
                            <option value="<?php echo htmlspecialchars($sem); ?>" <?php echo $semester === $sem ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sem); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="height: fit-content; padding: 0.75rem 2rem; background: white; color: var(--success); border-color: var(--success);" onmouseover="this.style.background='#f8f9fa';" onmouseout="this.style.background='white';">
                        <i class="fas fa-search"></i> Ara
                    </button>
                </div>
            </form>
            <?php if ($search || $subject || $year || $semester): ?>
                <div style="margin-top: 1rem;">
                    <a href="exams.php" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.875rem;">
                        <i class="fas fa-times"></i> Filtreleri Temizle
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Sıralama -->
        <div class="sort-tabs">
            <a href="exams.php?sort=newest<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $year ? '&year=' . urlencode($year) : ''; ?><?php echo $semester ? '&semester=' . urlencode($semester) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'newest' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Yeni
            </a>
            <a href="exams.php?sort=popular<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $year ? '&year=' . urlencode($year) : ''; ?><?php echo $semester ? '&semester=' . urlencode($semester) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'popular' ? 'active' : ''; ?>">
                <i class="fas fa-fire"></i> Popüler
            </a>
            <a href="exams.php?sort=most_liked<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $year ? '&year=' . urlencode($year) : ''; ?><?php echo $semester ? '&semester=' . urlencode($semester) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_liked' ? 'active' : ''; ?>">
                <i class="fas fa-heart"></i> Çok Beğenilen
            </a>
            <a href="exams.php?sort=most_commented<?php echo $subject ? '&subject=' . urlencode($subject) : ''; ?><?php echo $year ? '&year=' . urlencode($year) : ''; ?><?php echo $semester ? '&semester=' . urlencode($semester) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
               class="sort-tab <?php echo $sort === 'most_commented' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> Çok Çözümlü
            </a>
        </div>
        
        <!-- Exams Grid -->
        <?php if (empty($exams)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Henüz soru yok</h3>
                <p><?php echo $search || $subject || $year || $semester ? 'Arama sonucu bulunamadı.' : 'İlk soruyu sen ekle!'; ?></p>
                <?php if (isLoggedIn() && !$search && !$subject && !$year && !$semester): ?>
                    <button onclick="openModal('addExamModal')" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-plus"></i> Soru Ekle
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cards-grid" style="grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));">
            <?php foreach ($exams as $exam): ?>
                    <div class="exam-card" onclick="window.location.href='exam_detail.php?id=<?php echo $exam['id']; ?>'">
                        <div class="exam-header">
                            <h3 class="exam-title">
                                <a href="exam_detail.php?id=<?php echo $exam['id']; ?>" onclick="event.stopPropagation();">
                                    <?php echo htmlspecialchars($exam['title']); ?>
                                </a>
                            </h3>
                            <span class="exam-subject"><?php echo htmlspecialchars(getSubjectDisplay($exam['subject'])); ?></span>
                        </div>
                        
                        <?php if ($hasImageUrl && !empty($exam['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($exam['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($exam['title']); ?>" 
                                 class="exam-image"
                                 onclick="event.stopPropagation(); if(typeof window.openLightbox === 'function') { window.openLightbox('<?php echo htmlspecialchars($exam['image_url']); ?>'); }">
                        <?php endif; ?>
                        
                    <?php if ($exam['description']): ?>
                            <div class="exam-content">
                                <?php echo nl2br(htmlspecialchars(substr($exam['description'], 0, 200))); ?>
                                <?php if (strlen($exam['description']) > 200) echo '...'; ?>
                        </div>
                    <?php endif; ?>
                        
                    <?php if ($exam['year'] || $exam['semester']): ?>
                            <div style="margin-bottom: 1rem; color: var(--secondary); display: flex; gap: 1rem; flex-wrap: wrap;">
                            <?php if ($exam['year']): ?>
                                <span><i class="fas fa-calendar"></i> <?php echo $exam['year']; ?></span>
                            <?php endif; ?>
                            <?php if ($exam['semester']): ?>
                                    <span><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($exam['semester']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                        
                        <div class="exam-footer">
                            <div class="exam-meta">
                                <div class="exam-meta-item">
                                    <i class="fas fa-user"></i>
                        <span><?php echo htmlspecialchars($exam['author_name']); ?></span>
                                </div>
                                <div class="exam-meta-item">
                                    <i class="fas fa-comments"></i>
                                    <span><?php echo $exam['comment_count']; ?></span>
                                </div>
                                <div class="exam-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php 
                                        $date = new DateTime($exam['created_at']);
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
                            <div id="rating-exam-<?php echo $exam['id']; ?>" 
                                 class="exam-rating-container"
                                 data-item-type="exam" 
                                 data-item-id="<?php echo $exam['id']; ?>" 
                                 data-load-rating="true"
                                 data-logged-in="<?php echo isLoggedIn() ? 'true' : 'false'; ?>"
                                 onclick="event.stopPropagation();"
                                 style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--gray); width: 100%; display: flex; align-items: center; justify-content: flex-start;"></div>
                            
                            <?php if (isLoggedIn()): ?>
                                <div class="exam-actions" onclick="event.stopPropagation();">
                                    <button class="action-btn like-btn" 
                                            data-item-type="exam" 
                                            data-item-id="<?php echo $exam['id']; ?>"
                                            onclick="event.stopPropagation();"
                                            title="Beğen">
                                        <i class="far fa-heart"></i>
                                        <span class="like-count"><?php echo $exam['likes_count']; ?></span>
                                    </button>
                                    <button class="action-btn favorite-btn" 
                                            data-item-type="exam" 
                                            data-item-id="<?php echo $exam['id']; ?>"
                                            onclick="event.stopPropagation();"
                                            title="Favorile">
                                        <i class="far fa-star"></i>
                                        <span class="favorite-count"><?php echo $exam['favorites_count']; ?></span>
                                    </button>
                                    <?php if ($exam['author_id'] == $_SESSION['user_id'] || isAdmin()): ?>
                                        <button class="action-btn delete-btn" 
                                                onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.deleteExam === 'function') { window.deleteExam(<?php echo $exam['id']; ?>); } else { console.error('deleteExam fonksiyonu bulunamadı'); } return false;"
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
    
    <!-- Add Exam Modal -->
    <?php if (isLoggedIn()): ?>
    <div id="addExamModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> Yeni Soru Ekle</h2>
                <button class="modal-close" onclick="closeModal('addExamModal')">&times;</button>
            </div>
            <form method="POST" action="api/add_exam.php" enctype="multipart/form-data" id="addExamForm">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Başlık</label>
                    <input type="text" name="title" required placeholder="Soru başlığını yazın...">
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
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Yıl (Opsiyonel)</label>
                        <input type="number" name="year" placeholder="2024">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Dönem (Opsiyonel)</label>
                        <select name="semester">
                            <option value="">Seçin</option>
                            <option value="Güz">Güz</option>
                            <option value="Bahar">Bahar</option>
                            <option value="Yaz">Yaz</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Soru Görüntüleri (Opsiyonel - Maksimum 4 fotoğraf)</label>
                    <input type="file" name="question_image[]" accept="image/*" id="examImageInput" multiple>
                    <small style="color: var(--secondary); display: block; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> JPG, PNG, GIF veya WebP formatında, maksimum 10MB (her dosya için), en fazla 4 fotoğraf seçebilirsiniz
                    </small>
                    <div id="examImagePreview" style="display: none; margin-top: 1rem; display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">
                        <!-- Önizlemeler buraya eklenecek -->
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Açıklama (Opsiyonel)</label>
                    <textarea name="description" rows="4" placeholder="Soru açıklaması..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Soru Ekle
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
    
    <script src="assets/js/notifications.js"></script>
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
            
            // Exam image preview (multiple images)
            const examImageInput = document.getElementById('examImageInput');
            if (examImageInput) {
                examImageInput.addEventListener('change', function(e) {
                    const preview = document.getElementById('examImagePreview');
                    const maxFiles = 4;
                    
                    if (preview && e.target.files && e.target.files.length > 0) {
                        // Maksimum dosya sayısı kontrolü
                        if (e.target.files.length > maxFiles) {
                            if (window.showAlert) {
                                window.showAlert(`Maksimum ${maxFiles} fotoğraf seçebilirsiniz. Lütfen ${maxFiles} veya daha az fotoğraf seçin.`, 'Uyarı', 'warning');
                            } else {
                                alert(`Maksimum ${maxFiles} fotoğraf seçebilirsiniz. Lütfen ${maxFiles} veya daha az fotoğraf seçin.`);
                            }
                            e.target.value = ''; // Input'u temizle
                            preview.innerHTML = '';
                            preview.style.display = 'none';
                            return;
                        }
                        
                        preview.innerHTML = ''; // Önceki önizlemeleri temizle
                        preview.style.display = 'grid';
                        
                        Array.from(e.target.files).slice(0, maxFiles).forEach((file, index) => {
                            const reader = new FileReader();
                            reader.onload = function(event) {
                                const previewItem = document.createElement('div');
                                previewItem.style.position = 'relative';
                                previewItem.innerHTML = `
                                    <img src="${event.target.result}" alt="Önizleme ${index + 1}" style="width: 100%; height: 150px; object-fit: cover; border-radius: 0.5rem; border: 2px solid var(--success);">
                                    <button type="button" onclick="removeExamImageItem(${index})" style="position: absolute; top: -10px; right: -10px; background: var(--danger); color: white; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; font-size: 18px; font-weight: bold; box-shadow: 0 2px 6px rgba(0,0,0,0.3);">×</button>
                                `;
                                preview.appendChild(previewItem);
                            };
                            reader.readAsDataURL(file);
                        });
                    } else {
                        preview.style.display = 'none';
                    }
                });
            }
        });
        
        function removeExamImage() {
            const input = document.getElementById('examImageInput');
            const preview = document.getElementById('examImagePreview');
            if (input) input.value = '';
            if (preview) {
                preview.innerHTML = '';
                preview.style.display = 'none';
            }
        }
        
        function removeExamImageItem(index) {
            const input = document.getElementById('examImageInput');
            if (input && input.files) {
                const dt = new DataTransfer();
                Array.from(input.files).forEach((file, i) => {
                    if (i !== index) {
                        dt.items.add(file);
                    }
                });
                input.files = dt.files;
                // Change event'i tetikle
                input.dispatchEvent(new Event('change'));
            }
        }
        
        // deleteExam fonksiyonu main.js'de tanımlı, burada override etme
    </script>
</body>
</html>
