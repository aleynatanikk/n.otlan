<?php
require_once 'database.php';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Veri Kontrolü</title>";
echo "<style>body{font-family:Arial;max-width:900px;margin:50px auto;padding:20px;}";
echo "table{border-collapse:collapse;width:100%;margin:20px 0;}";
echo "th,td{padding:10px;text-align:left;border:1px solid #ddd;}";
echo "th{background:#007bff;color:white;}";
echo ".empty{color:#999;font-style:italic;}";
echo ".warning{background:#fff3cd;padding:15px;border-radius:5px;margin:10px 0;border-left:4px solid #ffc107;}";
echo ".info{background:#d1ecf1;padding:15px;border-radius:5px;margin:10px 0;border-left:4px solid #0c5460;}";
echo "</style></head><body>";
echo "<h1>📊 Veritabanı Veri Kontrolü</h1>";

try {
    // Tabloları listele
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<div class='warning'>";
        echo "<h2>⚠ Tablolar Bulunamadı</h2>";
        echo "<p>Veritabanında hiç tablo yok. Tabloları oluşturmak için: <a href='init_db.php'>Tabloları Oluştur</a></p>";
        echo "</div>";
    } else {
        echo "<div class='info'>";
        echo "<h2>✓ Mevcut Tablolar: " . count($tables) . "</h2>";
        echo "</div>";
        
        echo "<table>";
        echo "<tr><th>Tablo Adı</th><th>Kayıt Sayısı</th><th>Durum</th></tr>";
        
        $total_records = 0;
        $empty_tables = [];
        
        foreach ($tables as $table) {
            try {
                $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
                $total_records += $count;
                
                if ($count == 0) {
                    $empty_tables[] = $table;
                    echo "<tr><td><strong>$table</strong></td><td class='empty'>0</td><td class='empty'>Boş</td></tr>";
                } else {
                    echo "<tr><td><strong>$table</strong></td><td>$count</td><td>✓ Veri var</td></tr>";
                }
            } catch(PDOException $e) {
                echo "<tr><td><strong>$table</strong></td><td>-</td><td style='color:red;'>Hata: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
            }
        }
        
        echo "</table>";
        
        echo "<div style='margin-top:20px;padding:15px;background:#f8f9fa;border-radius:5px;'>";
        echo "<strong>Toplam Kayıt:</strong> $total_records";
        echo "</div>";
        
        if (!empty($empty_tables)) {
            echo "<div class='warning'>";
            echo "<h3>⚠ Boş Tablolar:</h3>";
            echo "<ul>";
            foreach ($empty_tables as $table) {
                echo "<li>$table</li>";
            }
            echo "</ul>";
            echo "<p>Bu tablolar boş. Eğer daha önce veri vardıysa, veritabanı yedeği geri yüklenebilir.</p>";
            echo "</div>";
        }
        
        // Önemli tablolardaki verileri detaylı göster
        $important_tables = ['users', 'notes', 'pdfs', 'exams', 'forum_posts', 'projects'];
        
        echo "<h2>📋 Detaylı Kontrol</h2>";
        
        foreach ($important_tables as $table) {
            if (in_array($table, $tables)) {
                try {
                    $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
                    echo "<div style='margin:10px 0;padding:10px;background:#f8f9fa;border-radius:5px;'>";
                    echo "<strong>$table:</strong> $count kayıt";
                    
                    if ($count > 0 && $count <= 10) {
                        // İlk birkaç kaydı göster
                        $records = $pdo->query("SELECT * FROM `$table` LIMIT 5")->fetchAll();
                        echo "<ul style='margin-top:5px;font-size:0.9em;color:#666;'>";
                        foreach ($records as $record) {
                            $preview = '';
                            if (isset($record['name'])) $preview = $record['name'];
                            elseif (isset($record['title'])) $preview = $record['title'];
                            elseif (isset($record['email'])) $preview = $record['email'];
                            if ($preview) echo "<li>" . htmlspecialchars(substr($preview, 0, 50)) . "</li>";
                        }
                        echo "</ul>";
                    }
                    echo "</div>";
                } catch(PDOException $e) {
                    echo "<div style='margin:10px 0;padding:10px;background:#fee;border-radius:5px;color:#c33;'>";
                    echo "<strong>$table:</strong> Hata - " . htmlspecialchars($e->getMessage());
                    echo "</div>";
                }
            }
        }
    }
    
    echo "<hr>";
    echo "<h2>🔧 Çözüm Önerileri</h2>";
    echo "<div class='info'>";
    echo "<h3>Eğer veriler kaybolduysa:</h3>";
    echo "<ol>";
    echo "<li><strong>phpMyAdmin'de yedek kontrol edin:</strong> <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin'i açın</a> ve 'notlan' veritabanına tıklayın. Sol menüde 'Export' (Dışa Aktar) sekmesine bakın - eğer daha önce yedek aldıysanız, 'Import' (İçe Aktar) ile geri yükleyebilirsiniz.</li>";
    echo "<li><strong>XAMPP backup klasörünü kontrol edin:</strong> C:\\xampp\\mysql\\backup\\ klasöründe yedek dosyalar olabilir.</li>";
    echo "<li><strong>Windows Backup'ı kontrol edin:</strong> Eğer Windows Backup aktifse, önceki bir sürümü geri yükleyebilirsiniz.</li>";
    echo "<li><strong>Tablo yapısı korunmuşsa:</strong> Tablolar varsa ama veri yoksa, sadece veri kaybolmuş demektir. Tabloları yeniden oluşturmaya gerek yok.</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<hr>";
    echo "<p><a href='../index.php'>← Ana Sayfa</a> | <a href='init_db.php'>Tabloları Yeniden Oluştur</a></p>";
    
} catch(PDOException $e) {
    echo "<div style='background:#fee;padding:15px;border-radius:5px;color:#c33;'>";
    echo "<strong>Hata:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "</body></html>";
?>

