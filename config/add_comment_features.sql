-- Yorum sistemi için ek özellikler

-- Comments tablosuna parent_id ekle (cevap verme için)
ALTER TABLE comments ADD COLUMN parent_id INT NULL AFTER id;

-- Comments tablosuna is_anonymous ekle (anonim yorum için)
ALTER TABLE comments ADD COLUMN is_anonymous TINYINT(1) DEFAULT 0 AFTER author_id;

-- Comments tablosuna foreign key ekle (parent_id için)
ALTER TABLE comments ADD FOREIGN KEY fk_parent (parent_id) REFERENCES comments(id) ON DELETE CASCADE;

-- Eğer sütunlar zaten varsa hata verebilir, bu normaldir

