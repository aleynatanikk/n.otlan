<?php
// Veritabanını otomatik oluştur
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'notlan';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Veritabanı Oluştur</title>";
echo "<style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;}";
echo ".success{color:green;padding:10px;background:#d4edda;border:1px solid #c3e6cb;border-radius:5px;margin:10px 0;}";
echo ".error{color:red;padding:10px;background:#f8d7da;border:1px solid #f5c6cb;border-radius:5px;margin:10px 0;}";
echo ".info{color:#0c5460;padding:10px;background:#d1ecf1;border:1px solid #bee5eb;border-radius:5px;margin:10px 0;}";
echo "a{color:#007bff;text-decoration:none;} a:hover{text-decoration:underline;}";
echo "</style></head><body>";
echo "<h1>🔧 Veritabanı Oluşturma</h1>";

try {
    // MySQL sunucusuna bağlan (veritabanı olmadan)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='success'>✓ MySQL sunucusuna bağlantı başarılı!</div>";
    
    // Veritabanının var olup olmadığını kontrol et
    $databases = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
    $db_exists = false;
    $actual_dbname = null;
    
    foreach ($databases as $db) {
        if (strtolower($db) === strtolower($dbname)) {
            $db_exists = true;
            $actual_dbname = $db;
            break;
        }
    }
    
    if ($db_exists) {
        echo "<div class='info'>ℹ '$actual_dbname' veritabanı zaten mevcut.</div>";
    } else {
        // Veritabanını oluştur
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "<div class='success'>✓ '$dbname' veritabanı başarıyla oluşturuldu!</div>";
        $actual_dbname = $dbname;
    }
    
    // Şimdi veritabanına bağlan ve tabloları kontrol et
    $pdo_db = new PDO("mysql:host=$host;dbname=$actual_dbname;charset=utf8mb4", $username, $password);
    $pdo_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tables = $pdo_db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<div class='info'>ℹ Veritabanı oluşturuldu ancak henüz tablo yok.</div>";
        echo "<div class='info'>📋 Şimdi tabloları oluşturmak için <a href='init_db.php'>init_db.php</a> sayfasına gidin.</div>";
    } else {
        echo "<div class='success'>✓ Veritabanında " . count($tables) . " tablo mevcut:</div>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    }
    
    echo "<hr>";
    echo "<p><strong>Sonraki adımlar:</strong></p>";
    echo "<ol>";
    echo "<li>Eğer tablolar yoksa: <a href='init_db.php'>Tabloları Oluştur</a></li>";
    echo "<li>Ana sayfaya dön: <a href='../index.php'>Ana Sayfa</a></li>";
    echo "</ol>";
    
} catch(PDOException $e) {
    echo "<div class='error'>✗ Hata: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div class='info'>";
    echo "<p><strong>Manuel Oluşturma:</strong></p>";
    echo "<ol>";
    echo "<li><a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a> adresine gidin</li>";
    echo "<li>Sol menüden 'New' (Yeni) butonuna tıklayın</li>";
    echo "<li>Veritabanı adı: <strong>notlan</strong></li>";
    echo "<li>Karakter seti: <strong>utf8mb4_unicode_ci</strong></li>";
    echo "<li>'Create' (Oluştur) butonuna tıklayın</li>";
    echo "</ol>";
    echo "</div>";
}

echo "</body></html>";
?>

