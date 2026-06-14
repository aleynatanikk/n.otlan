-- Site Uyarıları Tablosu
CREATE TABLE IF NOT EXISTS site_announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kullanıcıların hangi uyarıları gördüğünü takip et
CREATE TABLE IF NOT EXISTS user_announcement_views (
    user_id INT NOT NULL,
    announcement_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, announcement_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (announcement_id) REFERENCES site_announcements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Örnek uyarılar ekle (admin kullanıcısı ID'si 1 olarak varsayılıyor, gerekirse değiştirin)
INSERT INTO site_announcements (title, message, type, created_by) VALUES
('Hoş Geldiniz!', 'Notlan platformuna hoş geldiniz! Ders notlarınızı, PDF\'lerinizi ve sorularınızı paylaşabilir, diğer öğrencilerle etkileşim kurabilirsiniz.', 'info', 1),
('Yeni Özellikler', 'Artık kullanıcıları takip edebilir, mesajlaşabilir ve içeriklerinizi daha kolay yönetebilirsiniz!', 'success', 1),
('Önemli Duyuru', 'Sistem bakımı 15 Ocak 2024 tarihinde saat 02:00-04:00 arasında yapılacaktır. Bu süre zarfında site erişilemeyebilir.', 'warning', 1)
ON DUPLICATE KEY UPDATE title=title;
