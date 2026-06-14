-- Kullanıcı tablosuna yeni alanlar ekle

-- Üniversite alanı
ALTER TABLE users ADD COLUMN university VARCHAR(255) NULL AFTER email;

-- Bölüm alanı
ALTER TABLE users ADD COLUMN department VARCHAR(255) NULL AFTER university;

-- Sınıf alanı
ALTER TABLE users ADD COLUMN grade INT NULL AFTER department;

-- Yaş alanı
ALTER TABLE users ADD COLUMN age INT NULL AFTER grade;

-- Hesap durumu (active, suspended, deleted)
ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'deleted') DEFAULT 'active' AFTER is_admin;

-- Eğer sütunlar zaten varsa hata verebilir, bu normaldir

