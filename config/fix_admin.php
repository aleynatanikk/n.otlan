<?php
require_once 'database.php';

$message = '';
$success = false;
$error = '';

// Admin hesabını kontrol et ve düzelt
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? 'admin@notlan.com';
    $password = $_POST['password'] ?? 'Admin123!';
    $name = $_POST['name'] ?? 'Admin';
    
    try {
        // Önce kullanıcıyı kontrol et
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Kullanıcı var, şifreyi güncelle ve admin yap
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // is_admin sütunu var mı kontrol et
            $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            if (in_array('is_admin', $columns)) {
                $stmt = $pdo->prepare("UPDATE users SET password = ?, is_admin = 1, name = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $name, $user['id']]);
            } else {
                // is_admin sütunu yoksa ekle
                $pdo->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0");
                $stmt = $pdo->prepare("UPDATE users SET password = ?, is_admin = 1, name = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $name, $user['id']]);
            }
            
            $message = "Admin hesabı güncellendi!";
            $success = true;
        } else {
            // Kullanıcı yok, yeni oluştur
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // is_admin sütunu var mı kontrol et
            $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('is_admin', $columns)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0");
            }
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, 1)");
            $stmt->execute([$name, $email, $hashed_password]);
            
            $message = "Yeni admin hesabı oluşturuldu!";
            $success = true;
        }
        
        // Test: Şifreyi doğrula
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $test_user = $stmt->fetch();
        
        if ($test_user && password_verify($password, $test_user['password'])) {
            $message .= " Şifre doğrulandı!";
        } else {
            $error = "Şifre doğrulama hatası!";
        }
        
    } catch(PDOException $e) {
        $error = "Hata: " . $e->getMessage();
    }
}

// Mevcut admin hesaplarını listele
$admins = [];
try {
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('is_admin', $columns)) {
        $stmt = $pdo->query("SELECT id, name, email, is_admin FROM users WHERE is_admin = 1");
        $admins = $stmt->fetchAll();
    }
} catch(PDOException $e) {
    // Hata yok say
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Düzelt - Notlan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        h1 {
            color: #dc2626;
            text-align: center;
        }
        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
        .alert-success {
            background: #10b981;
            color: white;
        }
        .alert-error {
            background: #ef4444;
            color: white;
        }
        .alert-info {
            background: #3b82f6;
            color: white;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #ddd;
            border-radius: 0.5rem;
            font-size: 1rem;
        }
        .form-group input:focus {
            outline: none;
            border-color: #dc2626;
        }
        .btn {
            background: #dc2626;
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 0.5rem;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
        }
        .btn:hover {
            background: #b91c1c;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Hesabı Düzelt</h1>
        
        <?php if ($message): ?>
            <div class="alert <?php echo $success ? 'alert-success' : 'alert-error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($admins)): ?>
            <div class="alert alert-info">
                <strong>Mevcut Admin Hesapları:</strong>
                <table>
                    <tr>
                        <th>ID</th>
                        <th>İsim</th>
                        <th>E-posta</th>
                        <th>Admin</th>
                    </tr>
                    <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td><?php echo $admin['id']; ?></td>
                            <td><?php echo htmlspecialchars($admin['name']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td><?php echo $admin['is_admin'] ? '✓' : '✗'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                Henüz admin hesabı bulunamadı.
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>İsim</label>
                <input type="text" name="name" value="Admin" required>
            </div>
            <div class="form-group">
                <label>E-posta</label>
                <input type="email" name="email" value="admin@notlan.com" required>
            </div>
            <div class="form-group">
                <label>Şifre</label>
                <input type="password" name="password" value="Admin123!" required>
                <small style="color: #666;">Varsayılan: Admin123!</small>
            </div>
            <button type="submit" class="btn">Admin Hesabını Oluştur/Güncelle</button>
        </form>
        
        <div style="margin-top: 2rem; padding: 1rem; background: #fef3c7; border-radius: 0.5rem;">
            <strong>ℹ️ Bilgi:</strong>
            <ul style="margin-top: 0.5rem;">
                <li>Bu sayfa admin hesabını oluşturur veya günceller</li>
                <li>Eğer hesap varsa şifresini günceller</li>
                <li>Eğer hesap yoksa yeni oluşturur</li>
                <li>is_admin sütunu yoksa otomatik ekler</li>
            </ul>
        </div>
        
        <div style="margin-top: 1rem; text-align: center;">
            <a href="../login.php" style="color: #dc2626; text-decoration: none;">← Giriş Sayfasına Dön</a>
        </div>
    </div>
</body>
</html>

