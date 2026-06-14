<?php
// Tüm veritabanlarını listele ve kontrol et
$host = 'localhost';
$username = 'root';
$password = '';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Veritabanı Kontrolü</title>";
echo "<style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;}";
echo "table{border-collapse:collapse;width:100%;margin:20px 0;}";
echo "th,td{padding:10px;text-align:left;border:1px solid #ddd;}";
echo "th{background:#007bff;color:white;}";
echo ".match{background:#d4edda;font-weight:bold;}";
echo ".suggest{background:#fff3cd;font-weight:bold;}";
echo "</style></head><body>";
echo "<h1>🔍 Veritabanı Kontrolü</h1>";

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $databases = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
    
    // Sistem veritabanlarını filtrele
    $system_dbs = ['information_schema', 'mysql', 'performance_schema', 'phpmyadmin', 'sys'];
    $user_dbs = array_filter($databases, function($db) use ($system_dbs) {
        return !in_array(strtolower($db), $system_dbs);
    });
    
    echo "<h2>Kullanıcı Veritabanları:</h2>";
    echo "<table>";
    echo "<tr><th>Veritabanı Adı</th><th>Durum</th></tr>";
    
    $possible_names = ['notlan', 'n.otlan', 'notlan_db', 'n_otlan'];
    $found_match = false;
    
    foreach ($user_dbs as $db) {
        $is_match = false;
        $match_type = '';
        
        // Tam eşleşme kontrolü
        if (strtolower($db) === 'notlan') {
            $is_match = true;
            $match_type = '✓ Tam eşleşme (notlan)';
            $found_match = true;
        } elseif (strtolower($db) === 'n.otlan') {
            $is_match = true;
            $match_type = '✓ Tam eşleşme (n.otlan)';
            $found_match = true;
        } elseif (stripos($db, 'notlan') !== false || stripos($db, 'otlan') !== false) {
            $is_match = true;
            $match_type = '⚠ Benzer isim';
        }
        
        $class = $is_match ? ($match_type === '✓ Tam eşleşme (notlan)' || $match_type === '✓ Tam eşleşme (n.otlan)' ? 'match' : 'suggest') : '';
        echo "<tr class='$class'><td><strong>$db</strong></td><td>$match_type</td></tr>";
    }
    
    if (empty($user_dbs)) {
        echo "<tr><td colspan='2' style='text-align:center;color:#999;'>Kullanıcı veritabanı bulunamadı</td></tr>";
    }
    
    echo "</table>";
    
    echo "<hr>";
    echo "<h2>Öneri:</h2>";
    
    if ($found_match) {
        // Hangi veritabanı bulundu?
        $target_db = null;
        foreach ($user_dbs as $db) {
            if (strtolower($db) === 'notlan' || strtolower($db) === 'n.otlan') {
                $target_db = $db;
                break;
            }
        }
        
        if ($target_db) {
            echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
            echo "<p><strong>✓ Bulunan veritabanı: '$target_db'</strong></p>";
            echo "<p>config/database.php dosyasında dbname değerini şu şekilde güncelleyin:</p>";
            echo "<pre style='background:#f8f9fa;padding:10px;border-radius:5px;'>\$dbname = '$target_db';</pre>";
            echo "</div>";
        }
    } else {
        echo "<div style='background:#fff3cd;padding:15px;border-radius:5px;margin:10px 0;'>";
        echo "<p><strong>⚠ 'notlan' veya 'n.otlan' isimli veritabanı bulunamadı.</strong></p>";
        echo "<p>Veritabanını oluşturmak için: <a href='create_database.php'>Veritabanı Oluştur</a></p>";
        echo "</div>";
    }
    
    echo "<hr>";
    echo "<p><a href='../index.php'>← Ana Sayfa</a></p>";
    
} catch(PDOException $e) {
    echo "<div style='background:#f8d7da;padding:15px;border-radius:5px;color:#721c24;'>";
    echo "<strong>Hata:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "</body></html>";
?>

