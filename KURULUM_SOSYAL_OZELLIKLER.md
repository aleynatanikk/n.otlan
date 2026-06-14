# Sosyal Özellikler Kurulum Rehberi

## ⚠️ ÖNEMLİ: SQL Dosyasını Nasıl Çalıştırılır

**YANLIŞ YÖNTEM:** phpMyAdmin'de dosya yolunu (`config/add_social_features.sql`) yapıştırmak ❌

**DOĞRU YÖNTEM:** SQL dosyasının **İÇERİĞİNİ** kopyalayıp phpMyAdmin'e yapıştırmak ✅

---

## Adım Adım Kurulum

### 1. phpMyAdmin'i Açın
```
http://localhost/phpmyadmin
```

### 2. Veritabanını Seçin
Sol menüden `notlan` veritabanını seçin.

### 3. SQL Sekmesine Gidin
Üst menüden **SQL** sekmesine tıklayın.

### 4. SQL Dosyasını Açın
`config/add_social_features_safe.sql` dosyasını bir metin editöründe açın.

### 5. Tüm İçeriği Kopyalayın
Dosyanın **TÜM İÇERİĞİNİ** (Ctrl+A, Ctrl+C) kopyalayın.

### 6. phpMyAdmin'e Yapıştırın
phpMyAdmin'deki SQL kutusuna (Ctrl+V) yapıştırın.

### 7. Çalıştırın
**Git** butonuna tıklayın.

---

## Hata Mesajları

Eğer şu hataları görürseniz **SORUN DEĞİL**, devam edin:

- `Duplicate column name 'is_admin'` → Sütun zaten var
- `Duplicate column name 'note_id'` → Sütun zaten var
- `Duplicate key name 'fk_note'` → Foreign key zaten var

Bu hatalar, sütunların veya key'lerin zaten mevcut olduğunu gösterir.

---

## Alternatif: Tek Tek Çalıştırma

Eğer toplu çalıştırmada sorun yaşıyorsanız, SQL komutlarını tek tek çalıştırabilirsiniz:

1. İlk 3 CREATE TABLE komutunu çalıştırın (likes, favorites, notifications)
2. ALTER TABLE komutlarını tek tek çalıştırın
3. Hata veren komutları atlayın (zaten var demektir)

---

## Kontrol

Kurulum başarılı olduysa, şu tablolar oluşmuş olmalı:
- ✅ `likes`
- ✅ `favorites`
- ✅ `notifications`
- ✅ `users` tablosunda `is_admin` sütunu
- ✅ `comments` tablosunda `note_id`, `pdf_id`, `exam_id` sütunları

---

## Sonraki Adım

Veritabanı kurulumu tamamlandıktan sonra:
1. Admin kullanıcısı oluşturun: `http://localhost/n.otlan/config/create_admin.php`
2. Admin bilgileri: `ADMIN_INFO.txt` dosyasında

