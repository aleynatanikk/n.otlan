-- Beğenme, Favorileme ve Bildirim Sistemi Tabloları
-- Bu dosyanın TÜM İÇERİĞİNİ kopyalayıp phpMyAdmin'de SQL sekmesine yapıştırın

-- 1. Likes (Beğeniler) Tablosu
CREATE TABLE IF NOT EXISTS likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_type ENUM('note', 'pdf', 'exam', 'forum_post', 'project') NOT NULL,
    item_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, item_type, item_id),
    INDEX idx_item (item_type, item_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Favorites (Favoriler) Tablosu
CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_type ENUM('note', 'pdf', 'exam', 'forum_post', 'project') NOT NULL,
    item_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (user_id, item_type, item_id),
    INDEX idx_item (item_type, item_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Notifications (Bildirimler) Tablosu
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('like', 'comment', 'favorite', 'reply', 'admin') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    item_type ENUM('note', 'pdf', 'exam', 'forum_post', 'project', 'comment') NULL,
    item_id INT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (user_id, is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Users tablosuna is_admin ekle (eğer yoksa)
-- Bu komut hata verirse sütun zaten var demektir, sorun değil
ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0;

-- 5. Comments tablosuna note_id, pdf_id, exam_id ekle
-- Bu komutlar hata verirse sütunlar zaten var demektir, sorun değil
ALTER TABLE comments ADD COLUMN note_id INT NULL AFTER post_id;
ALTER TABLE comments ADD COLUMN pdf_id INT NULL AFTER note_id;
ALTER TABLE comments ADD COLUMN exam_id INT NULL AFTER pdf_id;

-- 6. Foreign keys ekle (eğer yoksa)
-- Bu komutlar hata verirse foreign key'ler zaten var demektir, sorun değil
ALTER TABLE comments ADD FOREIGN KEY fk_note (note_id) REFERENCES notes(id) ON DELETE CASCADE;
ALTER TABLE comments ADD FOREIGN KEY fk_pdf (pdf_id) REFERENCES pdfs(id) ON DELETE CASCADE;
ALTER TABLE comments ADD FOREIGN KEY fk_exam (exam_id) REFERENCES exams(id) ON DELETE CASCADE;

