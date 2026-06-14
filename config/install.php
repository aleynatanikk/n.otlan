<?php
// Basit kurulum sayfası
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notlan - Kurulum</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f9ff;
            padding: 2rem;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
        }
        h1 { color: #0ea5e9; margin-bottom: 1rem; }
        .step { margin: 1.5rem 0; padding: 1rem; background: #f8fafc; border-radius: 0.5rem; }
        .step h3 { color: #1e293b; margin-bottom: 0.5rem; }
        .step p { color: #64748b; line-height: 1.6; }
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: #0ea5e9;
            color: white;
            text-decoration: none;
            border-radius: 0.5rem;
            margin-top: 1rem;
            font-weight: 600;
        }
        .btn:hover { background: #0284c7; }
        .success { color: #10b981; font-weight: 600; }
        .error { color: #ef4444; font-weight: 600; }
        code {
            background: #1e293b;
            color: #e2e8f0;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Notlan Kurulum</h1>
        
        <div class="step">
            <h3>1. Veritabanı Ayarları</h3>
            <p><code>config/database.php</code> dosyasını açın ve veritabanı bilgilerinizi girin:</p>
            <pre style="background: #1e293b; color: #e2e8f0; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; margin-top: 0.5rem;"><code>$host = 'localhost';
$dbname = 'notlan';
$username = 'root';
$password = '';</code></pre>
        </div>
        
        <div class="step">
            <h3>2. Veritabanı Oluşturma</h3>
            <p>MySQL'de veritabanını oluşturun:</p>
            <pre style="background: #1e293b; color: #e2e8f0; padding: 1rem; border-radius: 0.5rem; overflow-x: auto; margin-top: 0.5rem;"><code>CREATE DATABASE notlan;</code></pre>
        </div>
        
        <div class="step">
            <h3>3. Tabloları Oluştur</h3>
            <p>Aşağıdaki butona tıklayarak veritabanı tablolarını otomatik oluşturun:</p>
            <a href="init_db.php" class="btn">Veritabanını Oluştur</a>
        </div>
        
        <div class="step">
            <h3>4. Ana Sayfaya Git</h3>
            <p>Kurulum tamamlandıktan sonra ana sayfaya gidin:</p>
            <a href="../index.php" class="btn">Ana Sayfaya Git</a>
        </div>
        
        <?php
        // Veritabanı bağlantısını test et
        if (file_exists('database.php')) {
            require_once 'database.php';
            try {
                $pdo->query("SELECT 1");
                echo '<div class="step"><p class="success">✓ Veritabanı bağlantısı başarılı!</p></div>';
            } catch(PDOException $e) {
                echo '<div class="step"><p class="error">✗ Veritabanı bağlantı hatası: ' . htmlspecialchars($e->getMessage()) . '</p></div>';
            }
        } else {
            echo '<div class="step"><p class="error">✗ database.php dosyası bulunamadı!</p></div>';
        }
        ?>
    </div>
</body>
</html>

