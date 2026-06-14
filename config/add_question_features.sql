-- Sorular (exams) tablosuna resim yükleme desteği ekle
ALTER TABLE exams ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) NULL;

-- Yorumlar (comments) tablosuna resim yükleme desteği ekle (çözümler için)
ALTER TABLE comments ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) NULL;

