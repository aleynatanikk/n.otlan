# XAMPP Kurulum Rehberi

## Adım 1: Projeyi htdocs Klasörüne Taşıyın

XAMPP'te projeler `htdocs` klasöründe çalışır. Projenizi şu konuma taşıyın:

```
C:\xampp\htdocs\n.otlan\
```

**Nasıl yapılır:**
1. XAMPP'i başlatın
2. `C:\xampp\htdocs\` klasörünü açın
3. Mevcut `n.otlan` klasörünüzü (masaüstünden) `htdocs` klasörüne kopyalayın

## Adım 2: Veritabanı Ayarları

1. `config/database.php` dosyasını açın
2. Veritabanı bilgilerinizi girin (genellikle varsayılan değerler çalışır):

```php
$host = 'localhost';
$dbname = 'notlan';
$username = 'root';
$password = '';  // XAMPP'te genellikle boş
```

## Adım 3: MySQL'de Veritabanı Oluşturun

1. XAMPP Control Panel'den MySQL'i başlatın
2. `http://localhost/phpmyadmin` adresine gidin
3. Sol menüden "New" (Yeni) tıklayın
4. Veritabanı adı: `notlan`
5. "Create" (Oluştur) tıklayın

## Adım 4: Tabloları Oluşturun

Tarayıcınızda şu adrese gidin:

```
http://localhost/n.otlan/config/init_db.php
```

veya kurulum sayfasından:

```
http://localhost/n.otlan/config/install.php
```

## Adım 5: Ana Sayfaya Gidin

```
http://localhost/n.otlan/
```

## Sorun Giderme

### "Sayfa bulunamadı" hatası alıyorsanız:

1. **XAMPP Apache çalışıyor mu?** - Control Panel'de Apache'nin yanında "Running" yazmalı
2. **Proje doğru yerde mi?** - `C:\xampp\htdocs\n.otlan\` klasöründe olmalı
3. **Test sayfasını deneyin:** `http://localhost/n.otlan/test.php`

### Veritabanı bağlantı hatası alıyorsanız:

1. MySQL çalışıyor mu kontrol edin
2. `config/database.php` dosyasındaki bilgileri kontrol edin
3. phpMyAdmin'de veritabanının oluşturulduğunu kontrol edin

### Port sorunu varsa:

Eğer Apache farklı bir portta çalışıyorsa (örn: 8080), linkleri şöyle kullanın:
```
http://localhost:8080/n.otlan/
```

## Hızlı Test

1. `http://localhost/n.otlan/test.php` - PHP çalışıyor mu?
2. `http://localhost/phpmyadmin` - MySQL çalışıyor mu?

Her ikisi de çalışıyorsa kuruluma devam edebilirsiniz!

