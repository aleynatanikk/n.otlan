<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'site_announcements'");
    if ($checkStmt->rowCount() == 0) {
        // Tabloyu oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
            is_active BOOLEAN DEFAULT TRUE,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        // user_announcement_views tablosunu da oluştur
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_announcement_views (
            user_id INT NOT NULL,
            announcement_id INT NOT NULL,
            viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, announcement_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (announcement_id) REFERENCES site_announcements(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        // Örnek uyarılar ekle
        $adminId = $_SESSION['user_id'];
        $pdo->exec("INSERT INTO site_announcements (title, message, type, created_by) VALUES
            ('Hoş Geldiniz!', 'Notlan platformuna hoş geldiniz! Ders notlarınızı, PDF\'lerinizi ve sorularınızı paylaşabilir, diğer öğrencilerle etkileşim kurabilirsiniz.', 'info', $adminId),
            ('Yeni Özellikler', 'Artık kullanıcıları takip edebilir, mesajlaşabilir ve içeriklerinizi daha kolay yönetebilirsiniz!', 'success', $adminId),
            ('Önemli Duyuru', 'Sistem bakımı 15 Ocak 2024 tarihinde saat 02:00-04:00 arasında yapılacaktır. Bu süre zarfında site erişilemeyebilir.', 'warning', $adminId)");
    }
    
    // Aktif uyarıları getir ve kullanıcının görmediği uyarıları filtrele
    $stmt = $pdo->prepare("
        SELECT sa.* 
        FROM site_announcements sa
        WHERE sa.is_active = 1
        AND sa.id NOT IN (
            SELECT uav.announcement_id 
            FROM user_announcement_views uav 
            WHERE uav.user_id = ?
        )
        ORDER BY sa.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'announcements' => $announcements]);
} catch (PDOException $e) {
    error_log('Get announcements error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'announcements' => []]);
}

