<?php
// MySQL bağlantı testi
$host = 'localhost';
$dbname = 'notlan';
$username = 'root';
$password = '';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Bağlantı Testi</title>";
echo "<style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;}";
echo ".success{background:#10b981;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".error{background:#ef4444;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".info{background:#3b82f6;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".warning{background:#f59e0b;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo "</style></head><body>";
echo "<h1>🔌 MySQL Bağlantı Testi</h1>";

// Test 1: MySQL sunucusuna bağlan (veritabanı olmadan)
echo "<h2>1. MySQL Sunucusu Bağlantısı</h2>";
try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div class='success'>✓ MySQL sunucusuna bağlantı başarılı!</div>";
    
    // Test 2: Veritabanına bağlan
    echo "<h2>2. Veritabanı Bağlantısı</h2>";
    try {
        $pdo_db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "<div class='success'>✓ '$dbname' veritabanına bağlantı başarılı!</div>";
        
        // Test 3: Tabloları kontrol et
        echo "<h2>3. Tablo Kontrolü</h2>";
        $tables = $pdo_db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($tables)) {
            echo "<div class='warning'>⚠ Veritabanında tablo yok. <a href='init_db.php' style='color:white;'>Tabloları Oluştur</a></div>";
        } else {
            echo "<div class='success'>✓ " . count($tables) . " tablo bulundu:</div>";
            echo "<ul>";
            foreach ($tables as $table) {
                echo "<li>$table</li>";
            }
            echo "</ul>";
        }
        
    } catch(PDOException $e) {
        echo "<div class='error'>✗ Veritabanı bağlantı hatası: " . htmlspecialchars($e->getMessage()) . "</div>";
        
        // Veritabanı var mı kontrol et
        $databases = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array($dbname, $databases)) {
            echo "<div class='info'>ℹ '$dbname' veritabanı mevcut ama bağlanılamıyor.</div>";
        } else {
            echo "<div class='warning'>⚠ '$dbname' veritabanı bulunamadı. <a href='create_database.php' style='color:white;'>Veritabanı Oluştur</a></div>";
        }
    }
    
} catch(PDOException $e) {
    echo "<div class='error'>✗ MySQL sunucusuna bağlantı hatası!</div>";
    echo "<div class='error'><strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
    
    echo "<div class='warning'>";
    echo "<h3>🔧 Çözüm Önerileri:</h3>";
    echo "<ol>";
    echo "<li><strong>XAMPP Control Panel'i açın</strong></li>";
    echo "<li><strong>MySQL servisinin yanında 'Running' yazması gerekiyor</strong></li>";
    echo "<li>Eğer 'Stopped' yazıyorsa, <strong>'Start'</strong> butonuna tıklayın</li>";
    echo "<li>MySQL başlamazsa, port 3306 kullanımda olabilir</li>";
    echo "<li>Port sorunu varsa, XAMPP Control Panel'de MySQL'in yanındaki 'Config' butonuna tıklayıp portu değiştirebilirsiniz</li>";
    echo "</ol>";
    echo "</div>";
    
    // Port kontrolü
    echo "<h2>3. Port Kontrolü</h2>";
    $port = 3306;
    $connection = @fsockopen($host, $port, $errno, $errstr, 2);
    if ($connection) {
        echo "<div class='success'>✓ Port $port açık</div>";
        fclose($connection);
    } else {
        echo "<div class='error'>✗ Port $port kapalı veya erişilemiyor</div>";
        echo "<div class='info'>MySQL servisi çalışmıyor olabilir.</div>";
    }
}

echo "<hr>";
echo "<p><a href='../index.php'>← Ana Sayfa</a></p>";
echo "</body></html>";
?>

