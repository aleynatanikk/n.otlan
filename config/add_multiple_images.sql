-- Birden fazla fotoğraf desteği için veritabanı güncellemeleri

-- Comments tablosunda image_url'i TEXT yap (JSON array için)
ALTER TABLE comments MODIFY COLUMN image_url TEXT NULL;

-- Exams tablosunda image_url'i TEXT yap (JSON array için)
ALTER TABLE exams MODIFY COLUMN image_url TEXT NULL;

-- Notes tablosunda image_url'i TEXT yap (JSON array için) - eğer varsa
ALTER TABLE notes MODIFY COLUMN image_url TEXT NULL;

