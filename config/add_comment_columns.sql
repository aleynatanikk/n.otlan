-- Comments tablosuna eksik sütunları ekle
-- Not: Eğer sütun zaten varsa hata verebilir, bu normaldir - görmezden gelebilirsiniz

-- note_id sütunu yoksa ekle
ALTER TABLE comments ADD COLUMN note_id INT NULL;

-- pdf_id sütunu yoksa ekle
ALTER TABLE comments ADD COLUMN pdf_id INT NULL;

-- exam_id sütunu yoksa ekle
ALTER TABLE comments ADD COLUMN exam_id INT NULL;

-- Foreign key'leri ekle (eğer yoksa)
-- Not: MySQL'de IF NOT EXISTS yok, bu yüzden hata vermemesi için önce kontrol edin

-- note_id için foreign key
-- ALTER TABLE comments ADD FOREIGN KEY fk_note (note_id) REFERENCES notes(id) ON DELETE CASCADE;

-- pdf_id için foreign key
-- ALTER TABLE comments ADD FOREIGN KEY fk_pdf (pdf_id) REFERENCES pdfs(id) ON DELETE CASCADE;

-- exam_id için foreign key
-- ALTER TABLE comments ADD FOREIGN KEY fk_exam (exam_id) REFERENCES exams(id) ON DELETE CASCADE;

