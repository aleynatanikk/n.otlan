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
        $message = "✓ Admin hesabı güncellendi!";
        $user_id = $existing['id'];
    } else {
        // Yeni admin kullanıcısı oluştur
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, 1)");
        $stmt->execute([$admin_name, $admin_email, $hashed_password]);
        $message = "✓ Admin hesabı oluşturuldu!";
        $user_id = $pdo->lastInsertId();
    }
    
    // Doğrulama: Kullanıcıyı kontrol et
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Şifre doğrulaması
    $password_verified = password_verify($admin_password, $user['password']);
    
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Admin Oluşturuldu</title>";
    echo "<style>body{font-family:Arial;max-width:700px;margin:50px auto;padding:20px;background:#f0f9ff;}";
    echo ".container{background:white;padding:2rem;border-radius:1rem;box-shadow:0 4px 6px rgba(0,0,0,0.1);}";
    echo "h1{color:#10b981;text-align:center;font-size:2rem;}";
    echo ".success{background:#10b981;color:white;padding:20px;border-radius:8px;margin:20px 0;}";
    echo ".info{background:#3b82f6;color:white;padding:20px;border-radius:8px;margin:20px 0;}";
    echo ".btn{display:inline-block;padding:1rem 2rem;background:#dc2626;color:white;text-decoration:none;border-radius:0.5rem;margin-top:1rem;font-weight:600;}";
    echo ".btn:hover{background:#b91c1c;}";
    echo "table{width:100%;border-collapse:collapse;margin-top:1rem;background:white;}";
    echo "th,td{padding:1rem;text-align:left;border-bottom:2px solid #e5e7eb;}";
    echo "th{background:#f3f4f6;font-weight:600;color:#374151;}";
    echo "td{color:#1f2937;}";
    echo ".check{color:#10b981;font-weight:bold;}";
    echo ".warning{background:#f59e0b;color:white;padding:15px;border-radius:5px;margin:15px 0;}";
    echo "</style></head><body>";
    echo "<div class='container'>";
    echo "<h1>✅ " . htmlspecialchars($message) . "</h1>";
    
    echo "<div class='success'>";
    echo "<h2 style='margin-top:0;'>👤 Admin Bilgileri</h2>";
    echo "<table>";
    echo "<tr><th>Alan</th><th>Değer</th></tr>";
    echo "<tr><td><strong>ID</strong></td><td>" . $user['id'] . "</td></tr>";
    echo "<tr><td><strong>İsim</strong></td><td>" . htmlspecialchars($user['name']) . "</td></tr>";
    echo "<tr><td><strong>E-posta</strong></td><td>" . htmlspecialchars($user['email']) . "</td></tr>";
    echo "<tr><td><strong>Şifre</strong></td><td><strong>aleyna</strong></td></tr>";
    echo "<tr><td><strong>Admin</strong></td><td class='check'>✓ Evet</td></tr>";
    echo "<tr><td><strong>Şifre Doğrulama</strong></td><td class='check'>" . ($password_verified ? '✓ Başarılı' : '✗ Başarısız') . "</td></tr>";
    echo "</table>";
    echo "</div>";
    
    echo "<div class='info'>";
    echo "<h2 style='margin-top:0;'>🔐 Giriş Bilgileri</h2>";
    echo "<div style='background:rgba(255,255,255,0.2);padding:15px;border-radius:5px;margin-top:10px;'>";
    echo "<p style='font-size:1.2rem;margin:10px 0;'><strong>E-posta:</strong> <code style='background:rgba(0,0,0,0.2);padding:5px 10px;border-radius:3px;'>admin@notlan.com</code></p>";
    echo "<p style='font-size:1.2rem;margin:10px 0;'><strong>Şifre:</strong> <code style='background:rgba(0,0,0,0.2);padding:5px 10px;border-radius:3px;'>aleyna</code></p>";
    echo "</div>";
    echo "<p style='margin-top:20px;text-align:center;'>";
    echo "<a href='../login.php' class='btn'>🚀 Giriş Sayfasına Git</a>";
    echo "</p>";
    echo "</div>";
    
    echo "<div class='warning'>";
    echo "<strong>⚠️ GÜVENLİK UYARISI:</strong> Bu dosyayı (create_admin_now.php) kullanımdan sonra silin veya erişimi kısıtlayın!";
    echo "</div>";
    
    echo "</div></body></html>";
    
} catch(PDOException $e) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Hata</title>";
    echo "<style>body{font-family:Arial;max-width:600px;margin:50px auto;padding:20px;}";
    echo ".error{background:#ef4444;color:white;padding:20px;border-radius:8px;}";
    echo "</style></head><body>";
    echo "<div class='error'>";
    echo "<h1>❌ Hata Oluştu</h1>";
    echo "<p><strong>Hata:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>MySQL servisinin çalıştığından emin olun.</p>";
    echo "<p><a href='../index.php' style='color:white;text-decoration:underline;'>Ana Sayfaya Dön</a></p>";
    echo "</div></body></html>";
}
?>

