<?php
// Basit test dosyası
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Test başladı...\n";

try {
    require_once '../includes/auth.php';
    echo "Auth dosyası yüklendi.\n";
    
    if (isset($_SESSION['user_id'])) {
        echo "Kullanıcı ID: " . $_SESSION['user_id'] . "\n";
    } else {
        echo "Kullanıcı giriş yapmamış.\n";
    }
    
    if (isset($pdo)) {
        echo "PDO bağlantısı var.\n";
    } else {
        echo "PDO bağlantısı YOK!\n";
    }
    
} catch (Exception $e) {
    echo "HATA: " . $e->getMessage() . "\n";
    echo "Dosya: " . $e->getFile() . "\n";
    echo "Satır: " . $e->getLine() . "\n";
} catch (Error $e) {
    echo "FATAL HATA: " . $e->getMessage() . "\n";
    echo "Dosya: " . $e->getFile() . "\n";
    echo "Satır: " . $e->getLine() . "\n";
}
?>

