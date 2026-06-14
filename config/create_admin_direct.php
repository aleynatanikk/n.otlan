<?php
require_once 'database.php';

// Admin bilgileri
$admin_email = 'admin@notlan.com';
$admin_password = 'aleyna';
$admin_name = 'Admin';

try {
    // is_admin sütunu var mı kontrol et ve yoksa ekle
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_admin', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0");
    }
    
    // Şifreyi hashle
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    
    // Kullanıcı var mı kontrol et
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$admin_email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Mevcut kullanıcıyı admin yap ve şifresini güncelle
        $stmt = $pdo->prepare("UPDATE users SET is_admin = 1, password = ?, name = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $admin_name, $existing['id']]);
        $message = "Admin hesabı güncellendi!";
        $user_id = $existing['id'];
    } else {
        // Yeni admin kullanıcısı oluştur
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, 1)");
        $stmt->execute([$admin_name, $admin_email, $hashed_password]);
        $message = "Admin hesabı oluşturuldu!";
        $user_id = $pdo->lastInsertId();
    }
    
    // Doğrulama: Kullanıcıyı kontrol et
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Şifre doğrulaması
    $password_verified = password_verify($admin_password, $user['password']);
    
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Admin Oluşturuldu</title>";
    echo "<style>body{font-family:Arial;max-width:600px;margin:50px auto;padding:20px;background:#f5f5f5;}";
    echo ".container{background:white;padding:2rem;border-radius:1rem;box-shadow:0 4px 6px rgba(0,0,0,0.1);}";
    echo "h1{color:#10b981;text-align:center;}";
    echo ".success{background:#10b981;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
    echo ".info{background:#3b82f6;color:white;padding:15px;border-radius:5px;margin:10px 0;}";
    echo ".btn{display:inline-block;padding:0.75rem 2rem;background:#dc2626;color:white;text-decoration:none;border-radius:0.5rem;margin-top:1rem;}";
    echo ".btn:hover{background:#b91c1c;}";
    echo "table{width:100%;border-collapse:collapse;margin-top:1rem;}";
    echo "th,td{padding:0.75rem;text-align:left;border-bottom:1px solid #ddd;}";
    echo "th{background:#f3f4f6;}";
    echo "</style></head><body>";
    echo "<div class='container'>";
    echo "<h1>✅ " . htmlspecialchars($message) . "</h1>";
    
    echo "<div class='success'>";
    echo "<h2>Admin Bilgileri:</h2>";
    echo "<table>";
    echo "<tr><th>Alan</th><th>Değer</th></tr>";
    echo "<tr><td><strong>ID</strong></td><td>" . $user['id'] . "</td></tr>";
    echo "<tr><td><strong>İsim</strong></td><td>" . htmlspecialchars($user['name']) . "</td></tr>";
    echo "<tr><td><strong>E-posta</strong></td><td>" . htmlspecialchars($user['email']) . "</td></tr>";
    echo "<tr><td><strong>Şifre</strong></td><td>aleyna</td></tr>";
    echo "<tr><td><strong>Admin</strong></td><td>" . ($user['is_admin'] ? '✓ Evet' : '✗ Hayır') . "</td></tr>";
    echo "<tr><td><strong>Şifre Doğrulama</strong></td><td>" . ($password_verified ? '✓ Başarılı' : '✗ Başarısız') . "</td></tr>";
    echo "</table>";
    echo "</div>";
    
    echo "<div class='info'>";
    echo "<h3>📝 Giriş Bilgileri:</h3>";
    echo "<p><strong>E-posta:</strong> admin@notlan.com</p>";
    echo "<p><strong>Şifre:</strong> aleyna</p>";
    echo "<p style='margin-top:1rem;'><a href='../login.php' class='btn'>Giriş Sayfasına Git →</a></p>";
    echo "</div>";
    
    echo "</div></body></html>";
    
} catch(PDOException $e) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Hata</title>";
    echo "<style>body{font-family:Arial;max-width:600px;margin:50px auto;padding:20px;}";
    echo ".error{background:#ef4444;color:white;padding:15px;border-radius:5px;}";
    echo "</style></head><body>";
    echo "<div class='error'>";
    echo "<h1>❌ Hata Oluştu</h1>";
    echo "<p><strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>MySQL servisinin çalıştığından emin olun.</p>";
    echo "</div></body></html>";
}
?>

