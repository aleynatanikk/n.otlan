<?php
require_once 'database.php';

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
    )",
    
    "CREATE TABLE IF NOT EXISTS forum_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) UNIQUE NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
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
    )",
    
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
    )",
    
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
    )",
    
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
    )",
    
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
    )",
    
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
    )"
];

try {
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
    
    // Forum kategorilerini ekle
    $categories = [
        ['Genel Tartışma', 'Genel konular hakkında tartışmalar'],
        ['Ders Soruları', 'Derslerle ilgili sorular ve cevaplar'],
        ['Ödev Yardımı', 'Ödevleriniz için yardım isteyin'],
        ['Sınav Hazırlığı', 'Sınav hazırlık ipuçları ve tartışmalar'],
        ['Proje Fikirleri', 'Proje fikirlerinizi paylaşın']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO forum_categories (name, description) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }
    
    // Eksik sütunları ekle (eğer tablo zaten varsa)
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
            $columnsToAdd[] = "ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'deleted') DEFAULT 'active' AFTER is_admin";
        }
        
        foreach ($columnsToAdd as $sql) {
            try {
                $pdo->exec($sql);
            } catch(PDOException $e) {
                // Hata olursa devam et
            }
        }
    } catch(PDOException $e) {
        // Tablo yoksa veya hata varsa devam et
    }
    
    echo "<!DOCTYPE html>
<html lang='tr'>
<head>
    <meta charset='UTF-8'>
    <title>Kurulum Başarılı</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 2rem; background: #f0f9ff; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { color: #10b981; }
        .btn { display: inline-block; padding: 0.75rem 1.5rem; background: #0ea5e9; color: white; text-decoration: none; border-radius: 0.5rem; margin-top: 1rem; }
        .btn:hover { background: #0284c7; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>✅ Veritabanı Başarıyla Oluşturuldu!</h1>
        <p>Tüm tablolar oluşturuldu ve forum kategorileri eklendi.</p>
        <p style='margin-top: 1.5rem;'><strong>Sonraki Adım:</strong> Admin hesabı oluşturmak için aşağıdaki butona tıklayın.</p>
        <a href='create_admin.php' class='btn' style='background: #10b981;'>Admin Hesabı Oluştur</a>
        <br><br>
        <a href='../index.php' class='btn'>Ana Sayfaya Git</a>
    </div>
</body>
</html>";
} catch(PDOException $e) {
    echo "<!DOCTYPE html>
<html lang='tr'>
<head>
    <meta charset='UTF-8'>
    <title>Kurulum Hatası</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 2rem; background: #fee2e2; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 2rem; border-radius: 1rem; }
        h1 { color: #ef4444; }
        .error { background: #fee2e2; padding: 1rem; border-radius: 0.5rem; margin-top: 1rem; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>❌ Hata Oluştu</h1>
        <div class='error'>
            <strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "
        </div>
        <p>Lütfen veritabanı ayarlarınızı kontrol edin.</p>
        <a href='install.php'>Kurulum Sayfasına Dön</a>
    </div>
</body>
</html>";
}
?>

