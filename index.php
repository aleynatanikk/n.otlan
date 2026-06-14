<?php 
require_once 'includes/auth.php';

// İstatistikler (tablolar yoksa 0 döndür)
try {
    $totalNotes = $pdo->query("SELECT COUNT(*) FROM notes")->fetchColumn();
} catch(PDOException $e) {
    $totalNotes = 0;
}

try {
    $totalPdfs = $pdo->query("SELECT COUNT(*) FROM pdfs")->fetchColumn();
} catch(PDOException $e) {
    $totalPdfs = 0;
}

try {
    $totalExams = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
} catch(PDOException $e) {
    $totalExams = 0;
}

try {
    $totalPosts = $pdo->query("SELECT COUNT(*) FROM forum_posts")->fetchColumn();
} catch(PDOException $e) {
    $totalPosts = 0;
}

try {
    $totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
} catch(PDOException $e) {
    $totalProjects = 0;
}

try {
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
} catch(PDOException $e) {
    $totalUsers = 0;
}

// Son içerikler (giriş yapmış kullanıcılar için)
$recentNotes = [];
$recentExams = [];
$recentPosts = [];
if (isLoggedIn()) {
    try {
        $recentNotes = $pdo->query("SELECT n.*, u.name as author_name FROM notes n JOIN users u ON n.author_id = u.id ORDER BY n.created_at DESC LIMIT 3")->fetchAll();
    } catch(PDOException $e) {
        $recentNotes = [];
    }
    
    try {
        $recentExams = $pdo->query("SELECT e.*, u.name as author_name FROM exams e JOIN users u ON e.author_id = u.id ORDER BY e.created_at DESC LIMIT 3")->fetchAll();
    } catch(PDOException $e) {
        $recentExams = [];
    }
    
    try {
        $recentPosts = $pdo->query("SELECT fp.*, u.name as author_name, fc.name as category_name FROM forum_posts fp JOIN users u ON fp.author_id = u.id JOIN forum_categories fc ON fp.category_id = fc.id ORDER BY fp.created_at DESC LIMIT 3")->fetchAll();
    } catch(PDOException $e) {
        $recentPosts = [];
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notlan - Öğrenci Paylaşım Platformu</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .hero-section {
            background: var(--banner-red);
            color: white;
            padding: 5rem 2rem;
            transition: background 0.3s ease;
            border-radius: 2rem;
            margin-bottom: 4rem;
            box-shadow: 0 20px 60px rgba(139, 0, 0, 0.3);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .hero-section::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -10%;
            width: 40%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><path d="M50 50 L150 50 L150 150 L50 150 Z" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="2"/><circle cx="100" cy="100" r="30" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="2"/><path d="M80 80 L120 120 M120 80 L80 120" stroke="rgba(255,255,255,0.05)" stroke-width="2"/></svg>') no-repeat;
            background-size: contain;
            opacity: 0.3;
            animation: float 20s ease-in-out infinite;
        }
        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        .hero-content {
            position: relative;
            z-index: 1;
        }
        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            text-shadow: 0 4px 20px rgba(0,0,0,0.2);
            animation: fadeInDown 0.8s ease-out;
            letter-spacing: -1px;
        }
        .hero-section h1 i {
            font-size: 3rem;
            margin-right: 1rem;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
            opacity: 0.95;
        }
        .hero-section p {
            font-size: 1.3rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            animation: fadeInUp 0.8s ease-out 0.2s both;
            line-height: 1.8;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.8s ease-out 0.4s both;
        }
        .hero-buttons .btn {
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        .hero-buttons .btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: none;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        .stat-card:hover {
            transform: translateY(-8px) scale(1.03);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .stat-card-icon {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem auto;
            color: var(--primary);
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
            transition: transform 0.3s;
        }
        .stat-card-icon i {
            font-size: 2rem;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .stat-card:hover .stat-card-icon {
            transform: scale(1.1);
        }
        .stat-card-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        .stat-card-label {
            color: var(--secondary);
            font-size: 1rem;
            font-weight: 600;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        .feature-card {
            background: white;
            padding: 2.5rem;
            border: none;
            border-radius: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }
        .feature-card:hover::before {
            left: 100%;
        }
        .feature-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .feature-icon {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem auto;
            animation: float 3s ease-in-out infinite;
            filter: drop-shadow(0 4px 12px rgba(0,0,0,0.1));
            transition: all 0.4s ease;
        }
        .feature-icon i {
            font-size: 2rem;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .feature-card:hover .feature-icon {
            transform: scale(1.15) rotate(5deg);
        }
        .feature-card:nth-child(1) .feature-icon { animation-delay: 0s; color: var(--primary); }
        .feature-card:nth-child(2) .feature-icon { animation-delay: 0.2s; color: var(--danger); }
        .feature-card:nth-child(3) .feature-icon { animation-delay: 0.4s; color: var(--success); }
        .feature-card:nth-child(4) .feature-icon { animation-delay: 0.6s; color: var(--warning); }
        .feature-card:nth-child(5) .feature-icon { animation-delay: 0.8s; color: #9b59b6; }
        .feature-card h3 {
            margin-bottom: 1rem;
            color: var(--dark);
            font-size: 1.5rem;
            font-weight: 700;
        }
        .feature-card p {
            color: var(--secondary);
            margin-bottom: 1.5rem;
            line-height: 1.7;
            font-size: 1rem;
        }
        .feature-card .btn {
            transition: all 0.3s;
        }
        .feature-card .btn:hover {
            transform: scale(1.05);
        }
        .recent-content {
            margin: 3rem 0;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .section-header h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .content-card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: none;
            cursor: pointer;
        }
        .content-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .content-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.75rem;
            line-height: 1.4;
        }
        .content-card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--secondary);
            font-size: 0.85rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray);
        }
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        @keyframes pulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 0.8; }
        }
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2.5rem;
            }
            .hero-section p {
                font-size: 1.1rem;
            }
            .stats-section {
                grid-template-columns: repeat(2, 1fr);
            }
            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-content" style="position: relative; z-index: 2;">
                <div style="display: flex; align-items: center; justify-content: center; gap: 3rem; flex-wrap: wrap;">
                    <!-- Sol taraf - İllüstrasyon -->
                    <div style="flex: 0 0 auto; opacity: 0.15; position: relative; z-index: 1;">
                        <div style="font-size: 200px; line-height: 1;">
                            <i class="fas fa-book-reader" style="filter: drop-shadow(0 10px 30px rgba(0,0,0,0.3));"></i>
                        </div>
                    </div>
                    
                    <!-- Orta - İçerik -->
                    <div style="flex: 1; min-width: 300px; text-align: center; position: relative; z-index: 2;">
                        <h1><i class="fas fa-graduation-cap"></i> Notlan'a Hoş Geldiniz!</h1>
                        <p>Öğrenciler için notlar, PDF'ler, sorular ve daha fazlasını paylaşabileceğiniz modern platform</p>
                        <div class="hero-buttons">
                            <?php if (!isLoggedIn()): ?>
                                <a href="register.php" class="btn" style="background: white; color: var(--primary); font-weight: 600; border: none;">
                                    <i class="fas fa-rocket"></i> Hemen Başla
                                </a>
                                <a href="login.php" class="btn" style="background: transparent; border: 2px solid white; color: white;">
                                    <i class="fas fa-sign-in-alt"></i> Giriş Yap
                                </a>
                            <?php else: ?>
                                <a href="notes.php" class="btn" style="background: white; color: var(--primary); font-weight: 600; border: none;">
                                    <i class="fas fa-book"></i> Notlara Git
                                </a>
                                <a href="profile.php" class="btn" style="background: transparent; border: 2px solid white; color: white;">
                                    <i class="fas fa-user"></i> Profilim
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Sağ taraf - İllüstrasyon -->
                    <div style="flex: 0 0 auto; opacity: 0.15; position: relative; z-index: 1;">
                        <div style="font-size: 200px; line-height: 1;">
                            <i class="fas fa-graduation-cap" style="filter: drop-shadow(0 10px 30px rgba(0,0,0,0.3));"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Özellikler -->
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-book"></i></div>
                <h3>Not Paylaşımı</h3>
                <p>Ders notlarınızı diğer öğrencilerle paylaşın ve onların notlarından faydalanın. Resim ekleyerek notlarınızı zenginleştirin!</p>
                <a href="notes.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-arrow-right"></i> Notlara Git
                </a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-file-pdf"></i></div>
                <h3>PDF Paylaşımı</h3>
                <p>PDF dosyalarınızı kolayca yükleyin, arşivleyin ve diğer öğrencilerle paylaşın. Beğen ve favorilere ekle!</p>
                <a href="pdfs.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-arrow-right"></i> PDF'lere Git
                </a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-question-circle"></i></div>
                <h3>Sorular</h3>
                <p>Sorularınızı ekran görüntüsü olarak paylaşın, başkaları çözümlerini yorumlara fotoğraf ekleyerek paylaşsın!</p>
                <a href="exams.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-arrow-right"></i> Sorulara Git
                </a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-comments"></i></div>
                <h3>Forum</h3>
                <p>Diğer öğrencilerle tartışın, sorular sorun, cevaplar alın ve bilgi paylaşın. Modern yorum sistemi ile!</p>
                <a href="forum.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-arrow-right"></i> Foruma Git
                </a>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-project-diagram"></i></div>
                <h3>Projeler</h3>
                <p>Yaptığınız projeleri paylaşın, ilham alın ve portföyünüzü oluşturun. GitHub ve canlı site linkleri ekleyin!</p>
                <a href="projects.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-arrow-right"></i> Projelere Git
                </a>
            </div>
        </div>

        <!-- Son İçerikler (Giriş yapmış kullanıcılar için) -->
        <?php if (isLoggedIn() && (!empty($recentNotes) || !empty($recentExams) || !empty($recentPosts))): ?>
            <div class="recent-content">
                <div class="section-header">
                    <h2><i class="fas fa-clock"></i> Son İçerikler</h2>
                </div>
                
                <?php if (!empty($recentNotes)): ?>
                    <div style="margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1rem; color: var(--dark); display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-book" style="color: var(--primary);"></i> Son Notlar
                        </h3>
                        <div class="content-grid">
                            <?php foreach ($recentNotes as $note): ?>
                                <div class="content-card" onclick="window.location.href='note_detail.php?id=<?php echo $note['id']; ?>'">
                                    <div class="content-card-title"><?php echo htmlspecialchars($note['title']); ?></div>
                                    <p style="color: var(--secondary); font-size: 0.9rem; margin: 0;">
                                        <?php echo htmlspecialchars(substr($note['content'], 0, 100)); ?>...
                                    </p>
                                    <div class="content-card-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($note['author_name']); ?></span>
                                        <span><i class="fas fa-clock"></i> <?php echo date('d M Y', strtotime($note['created_at'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($recentExams)): ?>
                    <div style="margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1rem; color: var(--dark); display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-question-circle" style="color: var(--success);"></i> Son Sorular
                        </h3>
                        <div class="content-grid">
                            <?php foreach ($recentExams as $exam): ?>
                                <div class="content-card" onclick="window.location.href='exam_detail.php?id=<?php echo $exam['id']; ?>'">
                                    <div class="content-card-title"><?php echo htmlspecialchars($exam['title']); ?></div>
                                    <?php if ($exam['description']): ?>
                                        <p style="color: var(--secondary); font-size: 0.9rem; margin: 0;">
                                            <?php echo htmlspecialchars(substr($exam['description'], 0, 100)); ?>...
                                        </p>
                                    <?php endif; ?>
                                    <div class="content-card-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($exam['author_name']); ?></span>
                                        <span><i class="fas fa-clock"></i> <?php echo date('d M Y', strtotime($exam['created_at'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($recentPosts)): ?>
                    <div style="margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1rem; color: var(--dark); display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-comments" style="color: var(--warning);"></i> Son Forum Gönderileri
                        </h3>
                        <div class="content-grid">
                            <?php foreach ($recentPosts as $post): ?>
                                <div class="content-card" onclick="window.location.href='forum_post.php?id=<?php echo $post['id']; ?>'">
                                    <div class="content-card-title"><?php echo htmlspecialchars($post['title']); ?></div>
                                    <p style="color: var(--secondary); font-size: 0.9rem; margin: 0;">
                                        <?php echo htmlspecialchars(substr($post['content'], 0, 100)); ?>...
                                    </p>
                                    <div class="content-card-meta">
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($post['author_name']); ?></span>
                                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($post['category_name']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
