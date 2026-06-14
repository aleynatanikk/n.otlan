<?php
/**
 * Admin Kullanıcısı Oluşturma Scripti
 * Bu dosyayı tarayıcıda çalıştırarak admin kullanıcısı oluşturabilirsiniz
 * Güvenlik için kullanımdan sonra bu dosyayı silin!
 */

require_once 'database.php';

// Varsayılan admin bilgileri
$admin_email = 'admin@notlan.com';
$admin_password = 'Admin123!'; // Güçlü bir şifre kullanın!
$admin_name = 'Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? $admin_email;
    $password = $_POST['password'] ?? $admin_password;
    $name = $_POST['name'] ?? $admin_name;
    
    // Şifreyi hashle
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Kullanıcı var mı kontrol et
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Mevcut kullanıcıyı admin yap
        $stmt = $pdo->prepare("UPDATE users SET is_admin = 1, password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $existing['id']]);
        $message = "Kullanıcı admin yapıldı!";
        $success = true;
    } else {
        // Yeni admin kullanıcısı oluştur
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, 1)");
        $stmt->execute([$name, $email, $hashed_password]);
        $message = "Admin kullanıcısı oluşturuldu!";
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Oluştur - Notlan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: var(--light);
        }
        .admin-form {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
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
        .alert-danger {
            background: #ef4444;
            color: white;
        }
    </style>
</head>
<body>
    <div class="admin-form">
        <h1 style="text-align: center; margin-bottom: 2rem;">
            <i class="fas fa-shield-alt"></i> Admin Oluştur
        </h1>
        
        <?php if (isset($message)): ?>
            <div class="alert <?php echo $success ? 'alert-success' : 'alert-danger'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php if ($success): ?>
                <div style="background: var(--light); padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
                    <p><strong>E-posta:</strong> <?php echo htmlspecialchars($email); ?></p>
                    <p><strong>Şifre:</strong> <?php echo htmlspecialchars($password); ?></p>
                    <p style="color: var(--danger); margin-top: 1rem;">
                        <strong>⚠️ GÜVENLİK UYARISI:</strong> Bu dosyayı hemen silin!
                    </p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>İsim</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($admin_name); ?>" required>
            </div>
            <div class="form-group">
                <label>E-posta</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($admin_email); ?>" required>
            </div>
            <div class="form-group">
                <label>Şifre</label>
                <input type="password" name="password" value="<?php echo htmlspecialchars($admin_password); ?>" required>
                <small style="color: var(--secondary);">Güçlü bir şifre kullanın!</small>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Admin Oluştur</button>
        </form>
        
        <div style="margin-top: 2rem; padding: 1rem; background: var(--warning); color: white; border-radius: 0.5rem; text-align: center;">
            <strong>⚠️ GÜVENLİK:</strong> İşlem tamamlandıktan sonra bu dosyayı silin!
        </div>
    </div>
</body>
</html>

