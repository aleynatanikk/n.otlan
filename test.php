<?php
echo "<h1>PHP Çalışıyor!</h1>";
echo "<p>Eğer bu sayfayı görüyorsanız PHP çalışıyor.</p>";
echo "<p>Şu anki dizin: " . __DIR__ . "</p>";
echo "<p>PHP Versiyonu: " . phpversion() . "</p>";

// Veritabanı bağlantısını test et
if (file_exists('config/database.php')) {
    echo "<h2>Veritabanı Testi</h2>";
    try {
        require_once 'config/database.php';
        echo "<p style='color: green;'>✓ Veritabanı bağlantısı başarılı!</p>";
    } catch(Exception $e) {
        echo "<p style='color: red;'>✗ Veritabanı hatası: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠ config/database.php dosyası bulunamadı</p>";
}
?>

