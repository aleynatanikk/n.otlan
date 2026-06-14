# Notlan - Öğrenci Paylaşım Platformu

PHP, HTML, CSS ve JavaScript ile geliştirilmiş öğrenci paylaşım platformu.

## Özellikler

- 📝 Not Paylaşımı
- 📄 PDF Paylaşımı
- ❓ Sınav Soruları
- 💬 Forum Sistemi
- 🚀 Proje Paylaşımı

## Gereksinimler

- PHP 7.4+
- MySQL/MariaDB
- Apache/Nginx web sunucusu

## Kurulum

1. Projeyi web sunucunuzun root dizinine kopyalayın

2. `config/database.php` dosyasını düzenleyin ve veritabanı bilgilerinizi girin:
```php
$host = 'localhost';
$dbname = 'notlan';
$username = 'root';
$password = '';
```

3. MySQL'de veritabanı oluşturun:
```sql
CREATE DATABASE notlan;
```

4. Veritabanı tablolarını oluşturmak için tarayıcınızda şu adrese gidin:
```
http://localhost/n.otlan/config/init_db.php
```
veya projenizin bulunduğu dizine göre:
```
http://localhost/[proje-klasörü]/config/init_db.php
```

5. Projeyi tarayıcınızda açın:
```
http://localhost/n.otlan/
```
veya projenizin bulunduğu dizine göre:
```
http://localhost/[proje-klasörü]/
```

## Kullanım

1. Kayıt olun veya giriş yapın
2. Notlar, PDF'ler, sınav soruları ekleyin
3. Forumda gönderi oluşturun ve yorum yapın
4. Projelerinizi paylaşın

## Dosya Yapısı

```
notlan/
├── api/              # API endpoint'leri
├── assets/           # CSS, JS, resimler
├── config/           # Yapılandırma dosyaları
├── includes/         # PHP include dosyaları
├── index.php         # Ana sayfa
├── login.php         # Giriş sayfası
├── register.php      # Kayıt sayfası
├── notes.php         # Notlar sayfası
├── pdfs.php          # PDF'ler sayfası
├── exams.php         # Sınav soruları sayfası
├── forum.php         # Forum sayfası
└── projects.php      # Projeler sayfası
```

## Güvenlik

- Şifreler bcrypt ile hashlenir
- SQL injection koruması (PDO prepared statements)
- XSS koruması (htmlspecialchars)
- Session yönetimi

