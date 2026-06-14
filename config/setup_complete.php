<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'database.php';
} catch(Exception $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}

$results = [];
$errors = [];

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Tam Kurulum</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 20px auto; padding: 20px; background: #f0f9ff; }
        .container { background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { color: #10b981; text-align: center; }
        .success { background: #10b981; color: white; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #ef4444; color: white; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #3b82f6; color: white; padding: 15px; border-radius: 5px; margin: 10px 0; }
        ul { margin: 10px 0; padding-left: 20px; }
        .btn { display: inline-block; padding: 1rem 2rem; background: #dc2626; color: white; text-decoration: none; border-radius: 0.5rem; margin: 10px 5px; font-weight: 600; }
        .btn:hover { background: #b91c1c; }
    </style>
</head>
<body>
<div class="container">
    <h1>🚀 Tam Kurulum - Tüm Eksikleri Düzelt</h1>

<?php
try {
    // 1. TABLOLARI OLUŞTUR
    echo "<div class='info'><h2>1. Tabloları Oluştur</h2></div>";
    
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            name VARCHAR(255) NOT NULL,
            password VARCHAR(255) NOT NULL,
            university VARCHAR(255) NULL,
            department VARCHAR(255) NULL,
            grade INT NULL,
            age INT NULL,
            is_admin TINYINT(1) DEFAULT 0,
            status ENUM('active', 'suspended', 'deleted') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS forum_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            subject VARCHAR(100) NOT NULL,
            author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_subject (subject),
            INDEX idx_author (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS pdfs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            file_name VARCHAR(255) NOT NULL,
            file_url VARCHAR(500) NOT NULL,
            subject VARCHAR(100) NOT NULL,
            author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_subject (subject),
            INDEX idx_author (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS exams (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            subject VARCHAR(100) NOT NULL,
            year INT,
            semester VARCHAR(50),
            author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_subject (subject),
            INDEX idx_author (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS forum_posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            category_id INT NOT NULL,
            author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_category (category_id),
            INDEX idx_author (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            content TEXT NOT NULL,
            post_id INT,
            author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_post (post_id),
            INDEX idx_author (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        "CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            github_url VARCHAR(500),
            live_url VARCHAR(500),
            technologies VARCHAR(500) NOT NULL,
            author_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_author (author_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    
    foreach ($tables as $sql) {
        try {
            $pdo->exec($sql);
            $results[] = "✓ Tablo oluşturuldu/güncellendi";
        } catch(PDOException $e) {
            $errors[] = "✗ Tablo hatası: " . $e->getMessage();
        }
    }
    
    // 2. EKSİK SÜTUNLARI EKLE
    echo "<div class='info'><h2>2. Eksik Sütunları Ekle</h2></div>";
    
    try {
        $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $columnsToAdd = [];
        
        if (!in_array('is_admin', $columns)) {
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0";
        }
        if (!in_array('university', $columns)) {
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN university VARCHAR(255) NULL AFTER email";
        }
        if (!in_array('department', $columns)) {
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN department VARCHAR(255) NULL AFTER university";
        }
        if (!in_array('grade', $columns)) {
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN grade INT NULL AFTER department";
        }
        if (!in_array('age', $columns)) {
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN age INT NULL AFTER grade";
        }
        if (!in_array('status', $columns)) {
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'deleted') DEFAULT 'active'";
        }
        
        foreach ($columnsToAdd as $sql) {
            try {
                $pdo->exec($sql);
                $results[] = "✓ Sütun eklendi";
            } catch(PDOException $e) {
                // Sütun zaten varsa hata vermez
            }
        }
    } catch(PDOException $e) {
        $errors[] = "Sütun kontrolü hatası: " . $e->getMessage();
    }
    
    // 3. FORUM KATEGORİLERİNİ EKLE
    echo "<div class='info'><h2>3. Forum Kategorilerini Ekle</h2></div>";
    
    $categories = [
        ['Genel Tartışma', 'Genel konular hakkında tartışmalar'],
        ['Ders Soruları', 'Derslerle ilgili sorular ve cevaplar'],
        ['Ödev Yardımı', 'Ödevleriniz için yardım isteyin'],
        ['Sınav Hazırlığı', 'Sınav hazırlık ipuçları ve tartışmalar'],
        ['Proje Fikirleri', 'Proje fikirlerinizi paylaşın']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO forum_categories (name, description) VALUES (?, ?)");
    foreach ($categories as $cat) {
        try {
            $stmt->execute($cat);
            $results[] = "✓ Forum kategorisi eklendi: " . $cat[0];
        } catch(PDOException $e) {
            // Zaten varsa hata vermez
        }
    }
    
    // 4. ADMIN HESABI OLUŞTUR
    echo "<div class='info'><h2>4. Admin Hesabı Oluştur</h2></div>";
    
    $admin_email = 'admin@notlan.com';
    $admin_password = 'aleyna';
    $admin_name = 'Admin';
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$admin_email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE users SET is_admin = 1, password = ?, name = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $admin_name, $existing['id']]);
        $results[] = "✓ Admin hesabı güncellendi";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, 1)");
        $stmt->execute([$admin_name, $admin_email, $hashed_password]);
        $results[] = "✓ Admin hesabı oluşturuldu";
    }
    
    // 5. SONUÇLARI GÖSTER
    echo "<div class='success'>";
    echo "<h2>✅ Kurulum Tamamlandı!</h2>";
    echo "<ul>";
    foreach ($results as $result) {
        echo "<li>$result</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    if (!empty($errors)) {
        echo "<div class='error'>";
        echo "<h2>⚠️ Hatalar:</h2>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    // 6. GİRİŞ BİLGİLERİ
    echo "<div class='info'>";
    echo "<h2>🔐 Admin Giriş Bilgileri:</h2>";
    echo "<p style='font-size:1.2rem;'><strong>E-posta:</strong> admin@notlan.com</p>";
    echo "<p style='font-size:1.2rem;'><strong>Şifre:</strong> aleyna</p>";
    echo "</div>";
    
    // 7. LİNKLER
    echo "<div style='text-align:center;margin-top:2rem;'>";
    echo "<a href='../login.php' class='btn'>Giriş Yap</a>";
    echo "<a href='../index.php' class='btn' style='background:#10b981;'>Ana Sayfa</a>";
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Kritik Hata</h2>";
    echo "<p><strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>MySQL servisinin çalıştığından emin olun.</p>";
    echo "</div>";
} catch(Exception $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Genel Hata</h2>";
    echo "<p><strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>

</div>
</body>
</html>
