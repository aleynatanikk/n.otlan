-- Exams tablosuna image_url sütunu ekle
-- Eğer sütun zaten varsa hata verebilir, bu normaldir

ALTER TABLE exams ADD COLUMN image_url VARCHAR(500) NULL AFTER semester;

