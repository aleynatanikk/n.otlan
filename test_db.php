<?php
// Veritabanı bağlantı testi
$host = 'localhost';
$dbname = 'notlan';
$username = 'root';
$password = '';

echo "<h2>Veritabanı Bağlantı Testi</h2>";

// Önce veritabanı olmadan bağlanmayı deneyelim
try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ MySQL sunucusuna bağlantı başarılı!</p>";
    
    // Veritabanlarını listele
    $databases = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<h3>Mevcut Veritabanları:</h3><ul>";
    foreach ($databases as $db) {
        $highlight = (strtolower($db) === 'notlan') ? " style='color: green; font-weight: bold;'" : "";
        echo "<li$highlight>$db</li>";
    }
    echo "</ul>";
    
    // Şimdi notlan veritabanına bağlanmayı deneyelim
    try {
        $pdo2 = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "<p style='color: green;'>✓ 'notlan' veritabanına bağlantı başarılı!</p>";
        
        // Tabloları listele
        $tables = $pdo2->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        echo "<h3>Mevcut Tablolar:</h3><ul>";
        if (empty($tables)) {
            echo "<li style='color: orange;'>Hiç tablo yok! init_db.php'yi çalıştırmanız gerekebilir.</li>";
        } else {
            foreach ($tables as $table) {
                echo "<li>$table</li>";
            }
        }
        echo "</ul>";
    } catch(PDOException $e) {
        echo "<p style='color: red;'>✗ 'notlan' veritabanına bağlantı hatası: " . htmlspecialchars($e->getMessage()) . "</p>";
        
        // Büyük/küçük harf farkını kontrol et
        $found = false;
        foreach ($databases as $db) {
            if (strtolower($db) === 'notlan') {
                echo "<p style='color: orange;'>⚠ Dikkat: Veritabanı adı farklı yazılmış olabilir. Bulunan: '<strong>$db</strong>'</p>";
                echo "<p>Çözüm: config/database.php dosyasında dbname değerini '<strong>$db</strong>' olarak değiştirin.</p>";
                $found = true;
                break;
            }
        }
        if (!$found) {
            echo "<p style='color: red;'>✗ 'notlan' isimli bir veritabanı bulunamadı!</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ MySQL sunucusuna bağlantı hatası: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Kontrol edin:</p><ul>";
    echo "<li>XAMPP Control Panel'de MySQL çalışıyor mu?</li>";
    echo "<li>Host adı doğru mu? (şu an: $host)</li>";
    echo "<li>Kullanıcı adı doğru mu? (şu an: $username)</li>";
    echo "<li>Şifre doğru mu? (şu an: " . ($password === '' ? 'boş' : 'dolu') . ")</li>";
    echo "</ul>";
}
?>

