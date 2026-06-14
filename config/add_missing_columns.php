<?php
require_once 'database.php';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Eksik Sütunları Ekle</title>";
echo "<style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}";
echo ".container{background:white;padding:2rem;border-radius:1rem;box-shadow:0 4px 6px rgba(0,0,0,0.1);}";
echo "h1{color:#10b981;}";
echo ".success{background:#10b981;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".error{background:#ef4444;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".info{background:#3b82f6;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
echo "ul{margin:10px 0;padding-left:20px;}";
echo "</style></head><body>";
echo "<div class='container'>";
echo "<h1>🔧 Eksik Sütunları Ekle</h1>";

try {
    // Mevcut sütunları al
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<div class='info'>";
    echo "<h2>Mevcut Sütunlar:</h2>";
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>$col</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    // Eklenecek sütunlar
    $columnsToAdd = [
        'university' => "ALTER TABLE users ADD COLUMN university VARCHAR(255) NULL AFTER email",
        'department' => "ALTER TABLE users ADD COLUMN department VARCHAR(255) NULL AFTER university",
        'grade' => "ALTER TABLE users ADD COLUMN grade INT NULL AFTER department",
        'age' => "ALTER TABLE users ADD COLUMN age INT NULL AFTER grade",
        'is_admin' => "ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0",
        'status' => "ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'deleted') DEFAULT 'active' AFTER is_admin"
    ];
    
    $added = [];
    $skipped = [];
    $errors = [];
    
    foreach ($columnsToAdd as $colName => $sql) {
        if (!in_array($colName, $columns)) {
            try {
                $pdo->exec($sql);
                $added[] = $colName;
            } catch(PDOException $e) {
                $errors[] = "$colName: " . $e->getMessage();
            }
        } else {
            $skipped[] = $colName;
        }
    }
    
    if (!empty($added)) {
        echo "<div class='success'>";
        echo "<h2>✅ Eklenen Sütunlar:</h2>";
        echo "<ul>";
        foreach ($added as $col) {
            echo "<li>$col</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    if (!empty($skipped)) {
        echo "<div class='info'>";
        echo "<h2>ℹ️ Zaten Mevcut Sütunlar:</h2>";
        echo "<ul>";
        foreach ($skipped as $col) {
            echo "<li>$col</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    if (!empty($errors)) {
        echo "<div class='error'>";
        echo "<h2>❌ Hatalar:</h2>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    // Güncel sütunları tekrar göster
    $columns_after = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<div class='info'>";
    echo "<h2>📋 Güncel Sütunlar (" . count($columns_after) . " adet):</h2>";
    echo "<ul>";
    foreach ($columns_after as $col) {
        echo "<li>$col</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    if (empty($errors) && !empty($added)) {
        echo "<div class='success'>";
        echo "<h2>✅ Başarılı!</h2>";
        echo "<p>Tüm eksik sütunlar eklendi. Artık kayıt olabilirsiniz.</p>";
        echo "<p><a href='../register.php' style='color:white;text-decoration:underline;'>Kayıt Sayfasına Git →</a></p>";
        echo "</div>";
    }
    
} catch(PDOException $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Hata Oluştu</h2>";
    echo "<p><strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>MySQL servisinin çalıştığından emin olun.</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='../index.php'>← Ana Sayfa</a> | <a href='../register.php'>Kayıt Sayfası</a></p>";
echo "</div></body></html>";
?>

