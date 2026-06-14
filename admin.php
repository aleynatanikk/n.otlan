<?php
require_once 'includes/auth.php';
requireLogin();
requireAdmin();

// İstatistikler
$stats = [
    'total_users' => 0,
    'total_notes' => 0,
    'total_pdfs' => 0,
    'total_exams' => 0,
    'total_posts' => 0,
    'total_comments' => 0,
    'total_likes' => 0,
    'total_projects' => 0,
    'total_favorites' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_users'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM notes");
    $stats['total_notes'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_notes'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM pdfs");
    $stats['total_pdfs'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_pdfs'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM exams");
    $stats['total_exams'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_exams'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM forum_posts");
    $stats['total_posts'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_posts'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM comments");
    $stats['total_comments'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_comments'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM likes");
    $stats['total_likes'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_likes'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM projects");
    $stats['total_projects'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_projects'] = 0;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM favorites");
    $stats['total_favorites'] = $stmt->fetch()['count'];
} catch (PDOException $e) {
    $stats['total_favorites'] = 0;
}

// Son kullanıcılar (rapor sayıları ile)
try {
    // Önce reports tablosunun varlığını kontrol et
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'reports'");
    $hasReportsTable = $checkStmt->rowCount() > 0;
    
    if ($hasReportsTable) {
        // Tüm kullanıcıları al (duplicate olmadan)
        $stmt = $pdo->query("SELECT id, name, email, created_at, is_admin FROM users ORDER BY created_at DESC");
        $all_users = $stmt->fetchAll();
        
        // Her kullanıcı için rapor sayısını hesapla
        $recent_users = [];
        foreach ($all_users as $user) {
            // Rapor sayısını hesapla - tüm pending ve reviewed raporları say
            $reportStmt = $pdo->prepare("SELECT COUNT(*) as count FROM reports WHERE reported_id = ? AND (status = 'pending' OR status = 'reviewed')");
            $reportStmt->execute([$user['id']]);
            $reportResult = $reportStmt->fetch();
            $user['report_count'] = (int)($reportResult['count'] ?? 0);
            $recent_users[] = $user;
        }
        
        // Son 10 kullanıcıyı al
        $recent_users = array_slice($recent_users, 0, 10);
    } else {
        $stmt = $pdo->query("SELECT id, name, email, created_at, is_admin FROM users ORDER BY created_at DESC LIMIT 10");
        $recent_users = $stmt->fetchAll();
        foreach ($recent_users as &$user) {
            $user['report_count'] = 0;
        }
    }
} catch (PDOException $e) {
    error_log('Get users error: ' . $e->getMessage());
    $recent_users = [];
}

// Son içerikler
try {
    $stmt = $pdo->query("SELECT 'note' as type, id, title, author_id, created_at FROM notes 
                     UNION ALL
                     SELECT 'pdf', id, title, author_id, created_at FROM pdfs
                     UNION ALL
                     SELECT 'exam', id, title, author_id, created_at FROM exams
                     UNION ALL
                     SELECT 'project', id, title, author_id, created_at FROM projects
                     ORDER BY created_at DESC LIMIT 20");
    $recent_content = $stmt->fetchAll();
} catch (PDOException $e) {
    $recent_content = [];
}

// Site uyarıları
try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'site_announcements'");
    if ($checkStmt->rowCount() > 0) {
        $stmt = $pdo->query("SELECT sa.*, u.name as creator_name FROM site_announcements sa 
                            LEFT JOIN users u ON sa.created_by = u.id 
                            ORDER BY sa.created_at DESC");
        $announcements = $stmt->fetchAll();
    } else {
        $announcements = [];
    }
} catch (PDOException $e) {
    $announcements = [];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Paneli - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            overflow-x: hidden !important;
            margin: 0;
            padding: 0;
        }
        
        html {
            overflow-x: hidden !important;
        }
        
        * {
            max-width: 100%;
        }
        
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem 2rem 1.5rem;
            width: 100%;
            box-sizing: border-box;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 0;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: nowrap;
            gap: 15px;
            width: 100%;
            box-sizing: border-box;
            position: relative;
            max-width: 100%;
            overflow: visible;
        }
        
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .admin-header-actions {
                width: 100%;
                flex-wrap: wrap;
            }
        }
        
        .admin-header-wrapper {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: white;
            width: 100%;
            left: 0;
            right: 0;
            margin: 0;
            padding: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow-x: hidden !important;
        }
        
        .admin-header-wrapper .admin-container {
            padding: 0 1.5rem;
        }
        
        .admin-header h1 {
            margin: 0;
            font-size: 2.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 800;
            flex: 0 1 auto;
            min-width: 0;
            white-space: nowrap;
        }
        
        .admin-header-actions {
            display: flex;
            gap: 15px;
            flex-wrap: nowrap;
            align-items: center;
            flex-shrink: 0;
            min-width: auto;
            overflow: visible;
            justify-content: flex-end;
        }
        
        .admin-header-actions .btn {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            position: relative;
            z-index: 1;
            min-height: 44px;
        }
        
        .admin-header-actions .logout-btn {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
        }
        
        .admin-header-actions .logout-btn:hover {
            background: rgba(255, 255, 255, 0.4);
            border-color: rgba(255, 255, 255, 0.7);
        }
        
        .admin-header-actions .btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        .stats-section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 3px solid var(--primary);
        }
        
        .stats-grid {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            margin-bottom: 2rem;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }
        
        .stat-card {
            background: white;
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            border-left: 4px solid transparent;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--card-gradient);
            transform: scaleX(0);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            border-left-color: var(--card-color);
        }
        
        .stat-card:hover::before {
            transform: scaleX(1);
        }
        
        .stat-card-header {
            display: none;
        }
        
        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            background: var(--card-gradient);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            flex-shrink: 0;
        }
        
        .stat-card-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .stat-card-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            line-height: 1.2;
        }
        
        .stat-card-label {
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.85rem;
            margin: 0.25rem 0 0 0;
        }
        
        /* Kart Renkleri */
        .stat-card[data-type="users"] {
            --card-color: #667eea;
            --card-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-card[data-type="notes"] {
            --card-color: #8B0000;
            --card-gradient: linear-gradient(135deg, var(--primary) 0%, #8B0000 100%);
        }
        
        .stat-card[data-type="pdfs"] {
            --card-color: #2563eb;
            --card-gradient: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
        }
        
        .stat-card[data-type="exams"] {
            --card-color: #10b981;
            --card-gradient: linear-gradient(135deg, var(--success) 0%, #006400 100%);
        }
        
        .stat-card[data-type="posts"] {
            --card-color: #6b21a8;
            --card-gradient: linear-gradient(135deg, #6b21a8 0%, #4c1d95 100%);
        }
        
        .stat-card[data-type="projects"] {
            --card-color: #f59e0b;
            --card-gradient: linear-gradient(135deg, var(--warning) 0%, #FF8C00 100%);
        }
        
        .stat-card[data-type="comments"] {
            --card-color: #06b6d4;
            --card-gradient: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
        }
        
        .stat-card[data-type="likes"] {
            --card-color: #ef4444;
            --card-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .stat-card[data-type="favorites"] {
            --card-color: #f59e0b;
            --card-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .content-sections-wrapper {
            display: flex;
            flex-direction: column;
            gap: 40px;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }
        
        .content-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            overflow-x: hidden;
            overflow-y: visible;
        }
        
        .content-section-header {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        section {
            margin-bottom: 40px;
        }
            gap: 1rem;
        }
        
        .content-section-header h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .data-table {
            overflow-x: hidden;
            overflow-y: visible;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            background: white;
        }
        
        table {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        table th, table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        table th {
            background: #f9fafb;
            font-weight: 700;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        
        table tr {
            transition: background-color 0.2s ease;
        }
        
        table tr:hover {
            background: #f0f4f8;
            cursor: pointer;
        }
        
        table tr:hover td {
            background: transparent;
        }
        
        .badge {
            display: inline-block;
            padding: 0.35rem 0.85rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-warning {
            background: var(--warning);
            color: var(--dark);
        }
        
        .badge-primary {
            background: var(--primary);
            color: white;
        }
        
        .badge-success {
            background: var(--success);
            color: white;
        }
        
        .badge-danger {
            background: var(--danger);
            color: white;
        }
        
        .badge-info {
            background: #06b6d4;
            color: white;
        }
        
        /* Admin Tablo Butonları */
        .admin-action-btn {
            padding: 0.4rem 0.75rem !important;
            font-size: 0.8rem !important;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.3s ease;
        }
        
        .admin-action-btn span {
            font-size: 0.8rem;
        }
        
        .admin-delete-btn {
            padding: 0.4rem 0.75rem !important;
            font-size: 0.8rem !important;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: rgba(229, 115, 115, 0.1) !important;
            color: rgba(229, 115, 115, 0.6) !important;
            border: 1px solid rgba(229, 115, 115, 0.2) !important;
            transition: all 0.3s ease;
        }
        
        .admin-delete-btn span {
            font-size: 0.8rem;
        }
        
        .admin-delete-btn:hover {
            background: var(--danger) !important;
            color: white !important;
            border-color: var(--danger) !important;
            transform: scale(1.05);
        }
        
        .admin-action-btn:hover {
            transform: scale(1.05);
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .quick-action-btn {
            background: white;
            border: 2px solid #e5e7eb;
            padding: 1rem;
            border-radius: 0.75rem;
            text-decoration: none;
            color: var(--dark);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s;
        }
        
        .quick-action-btn:hover {
            border-color: var(--primary);
            background: var(--light);
            transform: translateX(5px);
        }
        
        .quick-action-btn i {
            font-size: 1.25rem;
            color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .admin-header h1 {
                font-size: 2rem;
            }
            
            .stats-grid {
                flex-direction: column;
            }
            
            .stat-card-value {
                font-size: 2.25rem;
            }
            
            .content-section {
                flex: 1 1 100%;
            }
            
            .admin-container {
                padding: 1.5rem 1rem;
            }
            
            .admin-header {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="admin-header-wrapper">
        <div class="admin-container">
            <div class="admin-header">
                <h1>
                    <i class="fas fa-shield-alt"></i>
                    <span>Admin Paneli</span>
                </h1>
                <div class="admin-header-actions">
                    <a href="index.php" class="btn">
                        <i class="fas fa-home"></i> Ana Sayfa
                    </a>
                    <a href="#users-section" class="btn">
                        <i class="fas fa-users"></i> Kullanıcılar
                    </a>
                    <a href="logout.php" class="btn logout-btn" style="background: rgba(255, 255, 255, 0.3); border-color: rgba(255, 255, 255, 0.5);" onclick="return confirmLogout(event);">
                        <i class="fas fa-sign-out-alt"></i> Çıkış Yap
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="admin-container">

        <!-- İstatistikler -->
        <div class="stats-section">
            <h2 class="section-title">
                <i class="fas fa-chart-line"></i>
                <span>Genel İstatistikler</span>
            </h2>
            
            <div class="stats-grid">
                <!-- Kullanıcılar -->
                <div class="stat-card" data-type="users" onclick="document.getElementById('users-section').scrollIntoView({behavior: 'smooth'});" title="Kullanıcıları Görüntüle">
                    <div class="stat-card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_users']); ?></div>
                        <p class="stat-card-label">Toplam Kullanıcı</p>
                    </div>
                </div>
                
                <!-- Notlar -->
                <div class="stat-card" data-type="notes" onclick="window.location.href='notes.php';" title="Notları Görüntüle">
                    <div class="stat-card-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_notes']); ?></div>
                        <p class="stat-card-label">Toplam Not</p>
                    </div>
                </div>
                
                <!-- PDF'ler -->
                <div class="stat-card" data-type="pdfs" onclick="window.location.href='pdfs.php';" title="PDF'leri Görüntüle">
                    <div class="stat-card-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_pdfs']); ?></div>
                        <p class="stat-card-label">Toplam PDF</p>
                    </div>
                </div>
                
                <!-- Sorular -->
                <div class="stat-card" data-type="exams" onclick="window.location.href='exams.php';" title="Soruları Görüntüle">
                    <div class="stat-card-icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_exams']); ?></div>
                        <p class="stat-card-label">Toplam Soru</p>
                    </div>
                </div>
                
                <!-- Forum Gönderileri -->
                <div class="stat-card" data-type="posts" onclick="window.location.href='forum.php';" title="Forum Gönderilerini Görüntüle">
                    <div class="stat-card-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_posts']); ?></div>
                        <p class="stat-card-label">Toplam Gönderi</p>
                    </div>
                </div>
                
                <!-- Projeler -->
                <div class="stat-card" data-type="projects" onclick="window.location.href='projects.php';" title="Projeleri Görüntüle">
                    <div class="stat-card-icon">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_projects']); ?></div>
                        <p class="stat-card-label">Toplam Proje</p>
                    </div>
                </div>
                
                <!-- Yorumlar -->
                <div class="stat-card" data-type="comments" title="Yorumlar">
                    <div class="stat-card-icon">
                        <i class="fas fa-comment"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_comments']); ?></div>
                        <p class="stat-card-label">Toplam Yorum</p>
                    </div>
                </div>
                
                <!-- Beğeniler -->
                <div class="stat-card" data-type="likes" title="Beğeniler">
                    <div class="stat-card-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_likes']); ?></div>
                        <p class="stat-card-label">Toplam Beğeni</p>
                    </div>
                </div>
                
                <!-- Favoriler -->
                <div class="stat-card" data-type="favorites" title="Favoriler">
                    <div class="stat-card-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-value"><?php echo number_format($stats['total_favorites']); ?></div>
                        <p class="stat-card-label">Toplam Favori</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- İçerik Bölümleri -->
        <div class="content-sections-wrapper">
        <!-- Son Kullanıcılar -->
        <div class="content-section" id="users-section">
            <div class="content-section-header">
                <h2>
                    <i class="fas fa-users"></i>
                    <span>Son Kullanıcılar</span>
                </h2>
                <a href="search_users.php" class="btn btn-outline" style="text-decoration: none;" target="_blank">
                    <i class="fas fa-external-link-alt"></i> Kullanıcı Arama
                </a>
            </div>
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>İsim</th>
                            <th>E-posta</th>
                            <th>Kayıt Tarihi</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_users)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem; color: var(--secondary);">
                                    Henüz kullanıcı yok.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <?php 
                                        $report_count = (int)($user['report_count'] ?? 0);
                                        // Debug: Rapor sayısını kontrol et
                                        // echo "<!-- Debug: User {$user['id']} has {$report_count} reports -->";
                                        ?>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <strong style="<?php echo $report_count >= 3 ? 'color: #dc2626; font-weight: 800;' : ''; ?>">
                                                <?php echo htmlspecialchars($user['name']); ?>
                                            </strong>
                                            <span style="display: inline-flex; gap: 0.3rem; align-items: center;">
                                                <?php for ($i = 1; $i <= 3; $i++): ?>
                                                    <i class="fas fa-flag" style="color: <?php echo $i <= $report_count ? '#dc2626' : '#9ca3af'; ?>; font-size: 1.1rem; opacity: <?php echo $i <= $report_count ? '1' : '0.4'; ?>; <?php echo $i <= $report_count ? 'text-shadow: 0 0 4px rgba(220, 38, 38, 0.4);' : ''; ?>"></i>
                                                <?php endfor; ?>
                                                <?php if ($report_count > 0): ?>
                                                    <span style="margin-left: 0.25rem; color: <?php echo $report_count >= 3 ? '#dc2626' : '#6b7280'; ?>; font-size: 0.8rem; font-weight: 700; background: <?php echo $report_count >= 3 ? 'rgba(220, 38, 38, 0.15)' : 'rgba(107, 114, 128, 0.1)'; ?>; padding: 0.2rem 0.6rem; border-radius: 0.5rem; border: 1px solid <?php echo $report_count >= 3 ? 'rgba(220, 38, 38, 0.3)' : 'rgba(107, 114, 128, 0.2)'; ?>;">
                                                        <?php echo $report_count; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($user['is_admin']): ?>
                                            <span class="badge badge-warning">Admin</span>
                                        <?php else: ?>
                                            <span class="badge badge-primary">Kullanıcı</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                                            <a href="profile.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline admin-action-btn" style="text-decoration: none; padding: 0.4rem 0.75rem; font-size: 0.8rem;" title="Profile Git">
                                                <i class="fas fa-user"></i> <span>Profil</span>
                                            </a>
                                            <?php if (!$user['is_admin'] && $user['id'] != $_SESSION['user_id']): ?>
                                                <button onclick="openWarningModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name'], ENT_QUOTES); ?>')" class="btn btn-sm admin-action-btn" style="background: var(--warning); color: var(--dark); padding: 0.4rem 0.75rem; font-size: 0.8rem;" title="Uyarı Gönder">
                                                    <i class="fas fa-exclamation-triangle"></i> <span>Uyarı</span>
                                                </button>
                                                <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name'], ENT_QUOTES); ?>')" class="btn btn-sm admin-delete-btn" style="padding: 0.4rem 0.75rem; font-size: 0.8rem;" title="Kullanıcıyı Sil">
                                                    <i class="fas fa-trash"></i> <span>Sil</span>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Son İçerikler -->
        <div class="content-section" id="content-section">
            <div class="content-section-header">
                <h2>
                    <i class="fas fa-list"></i>
                    <span>Son İçerikler</span>
                </h2>
            </div>
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Tip</th>
                            <th>Başlık</th>
                            <th>Yazar ID</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_content)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 2rem; color: var(--secondary);">
                                    Henüz içerik yok.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_content as $content): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $type_names = [
                                            'note' => 'Not',
                                            'pdf' => 'PDF',
                                            'exam' => 'Soru',
                                            'project' => 'Proje'
                                        ];
                                        $type_colors = [
                                            'note' => 'badge-primary',
                                            'pdf' => 'badge-danger',
                                            'exam' => 'badge-success',
                                            'project' => 'badge-warning'
                                        ];
                                        $type = $content['type'];
                                        $type_urls = [
                                            'note' => 'note_detail.php?id=',
                                            'pdf' => 'pdfs.php#pdf-' . $content['id'],
                                            'exam' => 'exam_detail.php?id=',
                                            'project' => 'projects.php#project-' . $content['id']
                                        ];
                                        ?>
                                        <span class="badge <?php echo $type_colors[$type] ?? 'badge-info'; ?>">
                                            <?php echo $type_names[$type] ?? $type; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($content['title']); ?></strong></td>
                                    <td><?php echo $content['author_id']; ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($content['created_at'])); ?></td>
                                    <td>
                                        <a href="<?php echo ($type_urls[$type] ?? '') . $content['id']; ?>" class="btn btn-sm btn-outline admin-action-btn" style="text-decoration: none; padding: 0.4rem 0.75rem; font-size: 0.8rem;" title="Görüntüle">
                                            <i class="fas fa-eye"></i> <span>Görüntüle</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Site Uyarıları -->
        <div class="content-section">
            <div class="content-section-header">
                <h2 style="margin: 0;">
                    <i class="fas fa-bullhorn"></i>
                    <span>Site Uyarıları</span>
                </h2>
                <button onclick="openAnnouncementModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Yeni Uyarı Ekle
                </button>
            </div>
            <div class="data-table">
                <?php if (empty($announcements)): ?>
                    <p style="text-align: center; padding: 2rem; color: var(--secondary);">
                        Henüz site uyarısı eklenmemiş.
                    </p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Başlık</th>
                                <th>Mesaj</th>
                                <th>Tip</th>
                                <th>Durum</th>
                                <th>Oluşturan</th>
                                <th>Tarih</th>
                                <th>İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($announcements as $ann): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($ann['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars(substr($ann['message'], 0, 50)) . (strlen($ann['message']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <?php
                                        $type_colors = [
                                            'info' => 'badge-info',
                                            'success' => 'badge-success',
                                            'warning' => 'badge-warning',
                                            'danger' => 'badge-danger'
                                        ];
                                        $type_names = [
                                            'info' => 'Bilgi',
                                            'success' => 'Başarı',
                                            'warning' => 'Uyarı',
                                            'danger' => 'Tehlike'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $type_colors[$ann['type']] ?? 'badge-info'; ?>">
                                            <?php echo $type_names[$ann['type']] ?? $ann['type']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($ann['is_active']): ?>
                                            <span class="badge badge-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: var(--gray); color: white;">Pasif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($ann['creator_name'] ?? 'Bilinmiyor'); ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($ann['created_at'])); ?></td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                                            <button onclick="toggleAnnouncement(<?php echo $ann['id']; ?>, <?php echo $ann['is_active'] ? 'false' : 'true'; ?>)" 
                                                    class="btn btn-sm admin-action-btn <?php echo $ann['is_active'] ? 'btn-outline' : 'btn-primary'; ?>"
                                                    style="padding: 0.4rem 0.75rem; font-size: 0.8rem;"
                                                    title="<?php echo $ann['is_active'] ? 'Pasifleştir' : 'Aktifleştir'; ?>">
                                                <i class="fas <?php echo $ann['is_active'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i> <span><?php echo $ann['is_active'] ? 'Pasif' : 'Aktif'; ?></span>
                                            </button>
                                            <button onclick="deleteAnnouncement(<?php echo $ann['id']; ?>)" 
                                                    class="btn btn-sm admin-delete-btn"
                                                    style="padding: 0.4rem 0.75rem; font-size: 0.8rem;"
                                                    title="Sil">
                                                <i class="fas fa-trash"></i> <span>Sil</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </div>
    </div>
    
    <!-- Site Uyarısı Ekleme Modal -->
    <div id="announcementModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-bullhorn" style="color: var(--primary);"></i>
                    <span>Yeni Site Uyarısı Ekle</span>
                </h2>
                <button type="button" onclick="closeAnnouncementModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--secondary);">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="announcementForm" onsubmit="submitAnnouncement(event)">
                <div class="form-group">
                    <label>Başlık <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="announcement_title" name="title" required placeholder="Uyarı başlığını yazın..." style="width: 100%; padding: 0.75rem; border: 2px solid var(--gray); border-radius: 0.5rem;">
                </div>
                <div class="form-group">
                    <label>Mesaj <span style="color: var(--danger);">*</span></label>
                    <textarea id="announcement_message" name="message" required rows="5" placeholder="Uyarı mesajınızı yazın..." style="width: 100%; padding: 0.75rem; border: 2px solid var(--gray); border-radius: 0.5rem; font-family: inherit; resize: vertical;"></textarea>
                </div>
                <div class="form-group">
                    <label>Tip <span style="color: var(--danger);">*</span></label>
                    <select id="announcement_type" name="type" required style="width: 100%; padding: 0.75rem; border: 2px solid var(--gray); border-radius: 0.5rem;">
                        <option value="info">Bilgi</option>
                        <option value="success">Başarı</option>
                        <option value="warning">Uyarı</option>
                        <option value="danger">Tehlike</option>
                    </select>
                </div>
                <div style="display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1.5rem;">
                    <button type="button" onclick="closeAnnouncementModal()" class="btn btn-outline">İptal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Uyarı Gönderme Modal -->
    <div id="warningModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-exclamation-triangle" style="color: var(--warning);"></i>
                    <span>Uyarı Gönder</span>
                </h2>
                <button type="button" onclick="document.getElementById('warningModal').classList.remove('active')" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--secondary);">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="warningForm" onsubmit="sendWarning(event)">
                <input type="hidden" id="warning_user_id" name="user_id">
                <div class="form-group">
                    <label>Kullanıcı</label>
                    <input type="text" id="warning_user_name" readonly style="background: var(--light); width: 100%; padding: 0.75rem; border: 2px solid var(--gray); border-radius: 0.5rem;">
                </div>
                <div class="form-group">
                    <label>Uyarı Mesajı <span style="color: var(--danger);">*</span></label>
                    <textarea id="warning_message" name="warning_message" rows="4" required placeholder="Uyarı mesajınızı yazın..." style="width: 100%; padding: 0.75rem; border: 2px solid var(--gray); border-radius: 0.5rem; font-family: inherit; resize: vertical;"></textarea>
                </div>
                <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1.5rem;">
                    <button type="button" onclick="document.getElementById('warningModal').classList.remove('active')" class="btn btn-outline">İptal</button>
                    <button type="submit" class="btn" style="background: var(--warning); color: var(--dark);">
                        <i class="fas fa-paper-plane"></i> Gönder
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script>
        // Site Uyarısı Modal Fonksiyonları
        window.openAnnouncementModal = function() {
            document.getElementById('announcementForm').reset();
            const modal = document.getElementById('announcementModal');
            if (modal) {
                modal.classList.add('active');
            }
        }
        
        window.closeAnnouncementModal = function() {
            const modal = document.getElementById('announcementModal');
            if (modal) {
                modal.classList.remove('active');
            }
        }
        
        window.submitAnnouncement = async function(e) {
            e.preventDefault();
            const title = document.getElementById('announcement_title').value;
            const message = document.getElementById('announcement_message').value;
            const type = document.getElementById('announcement_type').value;
            
            if (!title || !message) {
                if (window.showAlert) {
                    await window.showAlert('Lütfen tüm alanları doldurun.', 'Hata', 'error');
                } else {
                    alert('Lütfen tüm alanları doldurun.');
                }
                return;
            }
            
            try {
                const response = await fetch('api/add_announcement.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ title, message, type })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (window.showAlert) {
                        await window.showAlert('Site uyarısı başarıyla eklendi!', 'Başarılı', 'success');
                    } else {
                        alert('Site uyarısı başarıyla eklendi!');
                    }
                    closeAnnouncementModal();
                    location.reload();
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Bir hata oluştu.', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Bir hata oluştu.');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu.');
                }
            }
        }
        
        window.toggleAnnouncement = async function(id, isActive) {
            try {
                const response = await fetch('api/toggle_announcement.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id, is_active: isActive })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Bir hata oluştu.', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Bir hata oluştu.');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu.');
                }
            }
        }
        
        window.deleteAnnouncement = async function(id) {
            if (window.showConfirm) {
                const confirmed = await window.showConfirm('Bu site uyarısını silmek istediğinize emin misiniz?', 'Uyarıyı Sil');
                if (!confirmed) return;
            } else {
                if (!confirm('Bu site uyarısını silmek istediğinize emin misiniz?')) return;
            }
            
            try {
                const response = await fetch('api/delete_announcement.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (window.showAlert) {
                        await window.showAlert('Site uyarısı başarıyla silindi!', 'Başarılı', 'success');
                    } else {
                        alert('Site uyarısı başarıyla silindi!');
                    }
                    location.reload();
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Bir hata oluştu.', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Bir hata oluştu.');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu.');
                }
            }
        }
        
        // Uyarı modalını aç
        window.openWarningModal = function(userId, userName) {
            document.getElementById('warning_user_id').value = userId;
            document.getElementById('warning_user_name').value = userName;
            document.getElementById('warning_message').value = '';
            const modal = document.getElementById('warningModal');
            if (modal) {
                modal.classList.add('active');
            }
        }
        
        // Uyarı gönder
        function sendWarning(e) {
            e.preventDefault();
            
            const userId = document.getElementById('warning_user_id').value;
            const message = document.getElementById('warning_message').value.trim();
            
            if (!message) {
                alert('Uyarı mesajı boş olamaz');
                return;
            }
            
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...';
            
            fetch('api/send_warning.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `user_id=${userId}&warning_message=${encodeURIComponent(message)}`
            })
            .then(response => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Uyarı başarıyla gönderildi');
                    document.getElementById('warningModal').classList.remove('active');
                } else {
                    alert(data.message || 'Uyarı gönderilemedi');
                }
            })
            .catch(error => {
                console.error('Send warning error:', error);
                alert('Bir hata oluştu: ' + error.message);
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
        
        
        // Kullanıcı sil
        window.deleteUser = function(userId, userName) {
            if (window.showConfirm) {
                window.showConfirm(`"${userName}" kullanıcısını silmek istediğinize emin misiniz?\n\nBu işlem geri alınamaz!`, 'Kullanıcıyı Sil').then(confirmed => {
                    if (!confirmed) return;
                    if (window.showConfirm) {
                        window.showConfirm('Bu işlem kullanıcının tüm verilerini silecektir. Devam etmek istediğinize emin misiniz?', 'Onay').then(confirmed2 => {
                            if (!confirmed2) return;
                            performDeleteUser(userId);
                        });
                    } else {
                        if (confirm('Bu işlem kullanıcının tüm verilerini silecektir. Devam etmek istediğinize emin misiniz?')) {
                            performDeleteUser(userId);
                        }
                    }
                });
            } else {
                if (!confirm(`"${userName}" kullanıcısını silmek istediğinize emin misiniz?\n\nBu işlem geri alınamaz!`)) {
                    return;
                }
                if (!confirm('Bu işlem kullanıcının tüm verilerini silecektir. Devam etmek istediğinize emin misiniz?')) {
                    return;
                }
                performDeleteUser(userId);
            }
        };
        
        function performDeleteUser(userId) {
            fetch('api/delete_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `user_id=${userId}`
            })
            .then(response => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    if (window.showAlert) {
                        window.showAlert('Kullanıcı başarıyla silindi', 'Başarılı', 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        alert('Kullanıcı başarıyla silindi');
                        location.reload();
                    }
                } else {
                    if (window.showAlert) {
                        window.showAlert(data.message || 'Kullanıcı silinemedi', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Kullanıcı silinemedi');
                    }
                }
            })
            .catch(error => {
                console.error('Delete user error:', error);
                if (window.showAlert) {
                    window.showAlert('Bir hata oluştu: ' + error.message, 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu: ' + error.message);
                }
            });
        }
        
        function confirmLogout(event) {
            event.preventDefault();
            if (confirm('Çıkış yapmak istediğinize emin misiniz?')) {
                window.location.href = 'logout.php';
            }
            return false;
        }
    </script>
</body>
</html>
