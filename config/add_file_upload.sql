-- Notlar tablosuna resim URL'i eklemek için
-- Eğer sütun zaten varsa hata verebilir, bu normaldir
ALTER TABLE notes ADD COLUMN image_url VARCHAR(500) NULL AFTER content;

-- PDFs tablosunda file_url zaten var, dosya yükleme için mevcut yapı yeterli

