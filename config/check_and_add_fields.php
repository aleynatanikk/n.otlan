<?php
// Bu dosyayı tarayıcıdan çalıştırın: http://localhost/n.otlan/config/check_and_add_fields.php
// Veritabanı sütunlarını kontrol eder ve eksik olanları ekler

require_once __DIR__ . '/database.php';

$errors = [];
$success = [];

try {
    // Mevcut sütunları kontrol et
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Eksik sütunları ekle
    $fieldsToAdd = [
        'university' => "ALTER TABLE users ADD COLUMN university VARCHAR(255) NULL AFTER email",
        'department' => "ALTER TABLE users ADD COLUMN department VARCHAR(255) NULL AFTER university",
        'grade' => "ALTER TABLE users ADD COLUMN grade INT NULL AFTER department",
        'age' => "ALTER TABLE users ADD COLUMN age INT NULL AFTER grade",
        'status' => "ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'deleted') DEFAULT 'active' AFTER is_admin"
    ];
    
    foreach ($fieldsToAdd as $fieldName => $sql) {
        if (!in_array($fieldName, $columns)) {
            try {
                $pdo->exec($sql);
                $success[] = "✓ '$fieldName' sütunu eklendi";
            } catch (PDOException $e) {
                $errors[] = "✗ '$fieldName' sütunu eklenirken hata: " . $e->getMessage();
            }
        } else {
            $success[] = "✓ '$fieldName' sütunu zaten mevcut";
        }
    }
    
} catch (PDOException $e) {
    $errors[] = "Veritabanı hatası: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veritabanı Sütun Kontrolü</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        h1 {
            color: #333;
        }
    </style>
</head>
<body>
    <h1>Veritabanı Sütun Kontrolü</h1>
    
    <?php if (!empty($success)): ?>
        <?php foreach ($success as $msg): ?>
            <div class="success"><?php echo htmlspecialchars($msg); ?></div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $msg): ?>
            <div class="error"><?php echo htmlspecialchars($msg); ?></div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (empty($errors) && !empty($success)): ?>
        <div class="success" style="margin-top: 20px;">
            <strong>✓ Tüm sütunlar başarıyla kontrol edildi!</strong><br>
            <a href="../index.php" style="color: #155724; text-decoration: underline;">Ana Sayfaya Dön</a>
        </div>
    <?php endif; ?>
</body>
</html>

