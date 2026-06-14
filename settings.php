<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'config/universities.php';

$currentUser = getCurrentUser();
$success = '';
$error = '';

// Engellenen kullanıcıları getir
$blocked_users = [];
try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'blocks'");
    if ($checkStmt->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, b.created_at 
                              FROM blocks b 
                              JOIN users u ON b.blocked_id = u.id 
                              WHERE b.blocker_id = ? 
                              ORDER BY b.created_at DESC");
        $stmt->execute([$currentUser['id']]);
        $blocked_users = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log('Get blocked users error: ' . $e->getMessage());
}

// Şifre değiştirme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($current_password && $new_password && $confirm_password) {
        if (!verifyPassword($current_password, $currentUser['password'])) {
            $error = 'Mevcut şifre hatalı';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Yeni şifreler eşleşmiyor';
        } elseif (strlen($new_password) < 6) {
            $error = 'Yeni şifre en az 6 karakter olmalıdır';
        } else {
            $hashedPassword = hashPassword($new_password);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashedPassword, $currentUser['id']])) {
                $success = 'Şifre başarıyla değiştirildi';
            } else {
                $error = 'Şifre değiştirilirken bir hata oluştu';
            }
        }
    }
}

// Yaş güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_age') {
    $age = $_POST['age'] ?? '';
    
    // Boş string ise null yap
    if ($age === '') {
        $age = null;
    } else {
        $age = (int)$age;
    }
    
    if ($age === null || ($age >= 0 && $age <= 150)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET age = ? WHERE id = ?");
            if ($stmt->execute([$age, $currentUser['id']])) {
                $success = 'Yaş başarıyla güncellendi';
                $currentUser = getCurrentUser(); // Refresh user data
            } else {
                $error = 'Yaş güncellenirken bir hata oluştu';
            }
        } catch (PDOException $e) {
            $error = 'Veritabanı hatası: ' . $e->getMessage();
        }
    } else {
        $error = 'Geçerli bir yaş girin (0-150)';
    }
}

// Hesap dondurma
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'suspend_account') {
    $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
    if ($stmt->execute([$currentUser['id']])) {
        session_destroy();
        header('Location: login.php?message=Hesabınız donduruldu');
        exit;
    } else {
        $error = 'Hesap dondurulurken bir hata oluştu';
    }
}

// Hesap silme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_account') {
    $confirm_text = $_POST['confirm_text'] ?? '';
    
    if ($confirm_text === 'SİL') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'deleted' WHERE id = ?");
        if ($stmt->execute([$currentUser['id']])) {
            session_destroy();
            header('Location: login.php?message=Hesabınız silindi');
            exit;
        } else {
            $error = 'Hesap silinirken bir hata oluştu';
        }
    } else {
        $error = 'Onay metni "SİL" olmalıdır';
    }
}

// Kullanıcı bilgilerini yeniden yükle
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayarlar - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .settings-header {
            background: linear-gradient(135deg, var(--primary) 0%, #8B0000 100%);
            color: white;
            padding: 2rem;
            border-radius: 1rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .settings-header h1 {
            margin: 0;
            font-size: 2.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .settings-grid {
            display: grid;
            gap: 2rem;
        }
        .settings-card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: 2px solid var(--gray);
            transition: all 0.3s;
        }
        .settings-card:hover {
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            transform: translateY(-2px);
        }
        .settings-card.danger {
            border-color: var(--danger);
        }
        .settings-card.warning {
            border-color: var(--warning);
        }
        .card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gray);
        }
        .card-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
            font-weight: 600;
        }
        .form-group input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 0.5rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--light);
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(229, 115, 115, 0.15);
        }
        .form-group select {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 0.5rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--light);
            cursor: pointer;
        }
        .form-group button[type="submit"] {
            padding: 12px 24px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(229, 115, 115, 0.3);
            transition: all 0.3s ease;
        }
        .form-group button[type="submit"]:hover {
            box-shadow: 0 6px 20px rgba(229, 115, 115, 0.4);
            transform: translateY(-2px);
        }
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slide-in 0.3s ease-out;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border: 2px solid #28a745;
            color: #155724;
        }
        .alert-error {
            background: linear-gradient(135deg, #fee 0%, #fcc 100%);
            border: 2px solid #dc3545;
            color: #721c24;
        }
        @keyframes slide-in {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .settings-card .info-text {
            background: var(--light);
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            color: var(--gray-dark);
            line-height: 1.6;
            border-left: 3px solid var(--primary);
        }
        .settings-card .info-text strong {
            color: var(--dark);
        }
        .settings-card .info-text.warning-text {
            background: #fff3cd;
            border-left-color: var(--warning);
            color: #856404;
        }
        .settings-card .info-text.danger-text {
            background: #f8d7da;
            border-left-color: var(--danger);
            color: #721c24;
        }
        .settings-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            border-bottom: 2px solid var(--gray);
            padding-bottom: 0.5rem;
        }
        .settings-tab {
            padding: 0.75rem 1.5rem;
            background: var(--light);
            border: none;
            border-radius: 0.5rem 0.5rem 0 0;
            cursor: pointer;
            font-weight: 600;
            color: var(--secondary);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .settings-tab:hover {
            background: var(--gray);
            color: var(--dark);
        }
        .settings-tab.active {
            background: var(--primary);
            color: white;
        }
        .settings-content {
            display: none;
        }
        .settings-content.active {
            display: block;
            animation: fadeIn 0.3s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="settings-header">
            <h1>
                <i class="fas fa-cog"></i>
                <span>Ayarlar</span>
            </h1>
            <a href="profile.php" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--dark); text-decoration: none; font-weight: 500; transition: all 0.3s;" onmouseover="this.style.color='var(--primary)'; this.style.transform='translateX(-3px)';" onmouseout="this.style.color='var(--dark)'; this.style.transform='translateX(0)';">
                <i class="fas fa-arrow-left"></i> Profile Dön
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="settings-tabs">
            <button class="settings-tab active" onclick="showTab('profile')">
                <i class="fas fa-user"></i> Profil
            </button>
            <button class="settings-tab" onclick="showTab('security')">
                <i class="fas fa-shield-alt"></i> Güvenlik
            </button>
            <button class="settings-tab" onclick="showTab('blocked')">
                <i class="fas fa-ban"></i> Engellenenler
            </button>
            <button class="settings-tab" onclick="showTab('account')">
                <i class="fas fa-cog"></i> Hesap
            </button>
        </div>

        <div id="profile-tab" class="settings-content active">
        <div class="settings-grid">
            <!-- Profil Bilgileri -->
            <div class="settings-card" style="border-left: 4px solid var(--primary); max-width: 600px; margin: 0 auto;">
                <div class="card-header">
                    <h2>
                        <i class="fas fa-user-circle" style="color: var(--primary);"></i>
                        <span>Profil Bilgileri</span>
                    </h2>
                </div>
                <form id="profileForm" onsubmit="updateProfile(event)" style="max-width: 100%;">
                    <div class="form-group">
                        <label for="profile_name">
                            <i class="fas fa-user"></i>
                            <span>Ad Soyad <span style="color: var(--danger);">*</span></span>
                        </label>
                        <input type="text" id="profile_name" name="name" required 
                               value="<?php echo htmlspecialchars($currentUser['name'] ?? ''); ?>" 
                               placeholder="Adınız ve soyadınız">
                    </div>
                    <?php 
                    $checkStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'university'");
                    $hasUniversity = $checkStmt->rowCount() > 0;
                    if ($hasUniversity):
                        $universitiesList = getUniversities();
                        $selectedUniversity = $currentUser['university'] ?? '';
                        $departmentsList = $selectedUniversity ? getDepartments($selectedUniversity) : [];
                    ?>
                    <div class="form-group">
                        <label for="profile_university">
                            <i class="fas fa-university"></i>
                            <span>Üniversite</span>
                        </label>
                        <select id="profile_university" name="university" style="width: 100%; padding: 0.875rem 1rem; border: 1px solid #e0e0e0; border-radius: 0.5rem; font-size: 1rem; background: var(--light); transition: all 0.3s ease;" onchange="loadDepartments(this.value)" onfocus="this.style.borderColor='var(--primary)'; this.style.background='white'; this.style.boxShadow='0 0 0 3px rgba(229, 115, 115, 0.15)';" onblur="this.style.borderColor='#e0e0e0'; this.style.background='var(--light)'; this.style.boxShadow='none';">
                            <option value="">Üniversite Seçin</option>
                            <?php foreach ($universitiesList as $uni): ?>
                                <option value="<?php echo htmlspecialchars($uni); ?>" <?php echo $selectedUniversity === $uni ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($uni); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="profile_department">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Bölüm</span>
                        </label>
                        <select id="profile_department" name="department" style="width: 100%; padding: 0.875rem 1rem; border: 1px solid #e0e0e0; border-radius: 0.5rem; font-size: 1rem; background: var(--light); transition: all 0.3s ease;" onfocus="this.style.borderColor='var(--primary)'; this.style.background='white'; this.style.boxShadow='0 0 0 3px rgba(229, 115, 115, 0.15)';" onblur="this.style.borderColor='#e0e0e0'; this.style.background='var(--light)'; this.style.boxShadow='none';">
                            <option value="">Bölüm Seçin</option>
                            <?php foreach ($departmentsList as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo ($currentUser['department'] ?? '') === $dept ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="profile_grade">
                            <i class="fas fa-layer-group"></i>
                            <span>Sınıf</span>
                        </label>
                        <select id="profile_grade" name="grade" style="width: 100%; padding: 0.875rem 1rem; border: 1px solid #e0e0e0; border-radius: 0.5rem; font-size: 1rem; background: var(--light); transition: all 0.3s ease; cursor: pointer;" onfocus="this.style.borderColor='var(--primary)'; this.style.background='white'; this.style.boxShadow='0 0 0 3px rgba(229, 115, 115, 0.15)';" onblur="this.style.borderColor='#e0e0e0'; this.style.background='var(--light)'; this.style.boxShadow='none';">
                            <option value="">Sınıf Seçin (Opsiyonel)</option>
                            <option value="1" <?php echo ($currentUser['grade'] ?? '') == '1' ? 'selected' : ''; ?>>1. Sınıf</option>
                            <option value="2" <?php echo ($currentUser['grade'] ?? '') == '2' ? 'selected' : ''; ?>>2. Sınıf</option>
                            <option value="3" <?php echo ($currentUser['grade'] ?? '') == '3' ? 'selected' : ''; ?>>3. Sınıf</option>
                            <option value="4" <?php echo ($currentUser['grade'] ?? '') == '4' ? 'selected' : ''; ?>>4. Sınıf</option>
                            <option value="5" <?php echo ($currentUser['grade'] ?? '') == '5' ? 'selected' : ''; ?>>5. Sınıf</option>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="profile_age">
                            <i class="fas fa-birthday-cake"></i>
                            <span>Yaş</span>
                        </label>
                        <input type="number" id="profile_age" name="age" min="0" max="150" 
                               value="<?php echo htmlspecialchars($currentUser['age'] ?? ''); ?>" 
                               placeholder="Yaşınız">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px 24px; font-weight: 600; box-shadow: 0 4px 15px rgba(229, 115, 115, 0.3); transition: all 0.3s ease;" onmouseover="this.style.boxShadow='0 6px 20px rgba(229, 115, 115, 0.4)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 4px 15px rgba(229, 115, 115, 0.3)'; this.style.transform='translateY(0)';">
                        <i class="fas fa-save"></i> Profil Bilgilerini Güncelle
                    </button>
                </form>
            </div>
        </div>
        </div>

        <div id="security-tab" class="settings-content">
        <div class="settings-grid">
            <!-- Şifre Değiştirme -->
            <div class="settings-card" style="max-width: 600px; margin: 0 auto;">
                <div class="card-header">
                    <h2>
                        <i class="fas fa-key" style="color: var(--primary);"></i>
                        <span>Şifre Değiştir</span>
                    </h2>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label for="current_password">
                            <i class="fas fa-lock"></i>
                            <span>Mevcut Şifre</span>
                        </label>
                        <input type="password" id="current_password" name="current_password" required 
                               placeholder="Mevcut şifrenizi girin">
                    </div>
                    <div class="form-group">
                        <label for="new_password">
                            <i class="fas fa-lock"></i>
                            <span>Yeni Şifre</span>
                        </label>
                        <input type="password" id="new_password" name="new_password" required minlength="6" 
                               placeholder="En az 6 karakter">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i>
                            <span>Yeni Şifre Tekrar</span>
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6" 
                               placeholder="Yeni şifrenizi tekrar girin">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px 24px; font-weight: 600; box-shadow: 0 4px 15px rgba(229, 115, 115, 0.3); transition: all 0.3s ease;" onmouseover="this.style.boxShadow='0 6px 20px rgba(229, 115, 115, 0.4)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 4px 15px rgba(229, 115, 115, 0.3)'; this.style.transform='translateY(0)';">
                        <i class="fas fa-lock"></i> Şifreyi Değiştir
                    </button>
                </form>
            </div>
        </div>
        </div>

        <div id="blocked-tab" class="settings-content">
            <div class="settings-grid">
                <div class="settings-card" style="border-left: 4px solid var(--danger);">
                    <div class="card-header">
                        <h2>
                            <i class="fas fa-ban" style="color: var(--danger);"></i>
                            <span>Engellenen Kullanıcılar</span>
                        </h2>
                    </div>
                    <div class="info-text">
                        <i class="fas fa-info-circle"></i>
                        Engellediğiniz kullanıcılar burada listelenir. Engeli kaldırmak için kullanıcının yanındaki butona tıklayın.
                    </div>
                    <?php if (empty($blocked_users)): ?>
                        <div style="text-align: center; padding: 3rem; color: var(--secondary);">
                            <i class="fas fa-user-check" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p>Henüz kimseyi engellemediniz.</p>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 1rem; margin-top: 1rem;">
                            <?php foreach ($blocked_users as $blocked): ?>
                                <div class="card" style="display: flex; align-items: center; gap: 1rem; padding: 1.5rem;">
                                    <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; flex-shrink: 0;">
                                        <i class="fas fa-user-slash"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <h3 style="margin: 0 0 0.25rem 0; color: var(--dark);">
                                            <?php echo htmlspecialchars($blocked['name']); ?>
                                        </h3>
                                        <p style="margin: 0; color: var(--secondary); font-size: 0.9rem;">
                                            <?php echo htmlspecialchars($blocked['email']); ?>
                                        </p>
                                        <small style="color: var(--secondary);">
                                            <i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($blocked['created_at'])); ?> tarihinde engellendi
                                        </small>
                                    </div>
                                    <button type="button" 
                                            onclick="event.stopPropagation(); event.preventDefault(); window.unblockUser(<?php echo $blocked['id']; ?>, this); return false;" 
                                            class="btn btn-outline"
                                            style="cursor: pointer; z-index: 10; position: relative; pointer-events: auto !important;"
                                            data-user-id="<?php echo $blocked['id']; ?>">
                                        <i class="fas fa-unlock"></i> Engeli Kaldır
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div id="account-tab" class="settings-content">
        <div class="settings-grid">
            <!-- Hesap Dondurma -->
            <div class="settings-card warning" style="max-width: 600px; margin: 0 auto;">
                <div class="card-header">
                    <h2>
                        <i class="fas fa-pause-circle" style="color: var(--warning);"></i>
                        <span>Hesabı Dondur</span>
                    </h2>
                </div>
                <div class="info-text warning-text">
                    <i class="fas fa-info-circle"></i>
                    <strong>Hesap Dondurma:</strong> Hesabınızı dondurduğunuzda, hesabınıza giriş yapamazsınız ancak verileriniz korunur. 
                    İstediğiniz zaman admin ile iletişime geçerek hesabınızı tekrar aktif edebilirsiniz.
                </div>
                <form method="POST" action="" onsubmit="return confirm('Hesabınızı dondurmak istediğinizden emin misiniz?');">
                    <input type="hidden" name="action" value="suspend_account">
                    <button type="submit" class="btn btn-warning" style="width: 100%; padding: 12px 24px; font-weight: 600; box-shadow: 0 4px 15px rgba(255, 183, 77, 0.3); transition: all 0.3s ease;" onmouseover="this.style.boxShadow='0 6px 20px rgba(255, 183, 77, 0.4)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 4px 15px rgba(255, 183, 77, 0.3)'; this.style.transform='translateY(0)';">
                        <i class="fas fa-pause"></i> Hesabı Dondur
                    </button>
                </form>
            </div>

            <!-- Hesap Silme -->
            <div class="settings-card danger" style="max-width: 600px; margin: 0 auto;">
                <div class="card-header">
                    <h2>
                        <i class="fas fa-trash-alt" style="color: var(--danger);"></i>
                        <span>Hesabı Sil</span>
                    </h2>
                </div>
                <div class="info-text danger-text">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>UYARI:</strong> Hesabınızı sildiğinizde, tüm verileriniz kalıcı olarak silinecektir. 
                    Bu işlem geri alınamaz! Tüm notlarınız, PDF'leriniz, sorularınız ve diğer içerikleriniz silinecektir.
                </div>
                <form method="POST" action="" onsubmit="return confirm('Hesabınızı silmek istediğinizden emin misiniz? Bu işlem geri alınamaz!');">
                    <input type="hidden" name="action" value="delete_account">
                    <div class="form-group">
                        <label for="confirm_text">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span>Onaylamak için "SİL" yazın</span>
                        </label>
                        <input type="text" id="confirm_text" name="confirm_text" required 
                               placeholder="SİL" style="text-transform: uppercase; max-width: 600px; margin: 0 auto; display: block;">
                    </div>
                    <button type="submit" class="btn btn-danger" style="width: 100%; padding: 12px 24px; font-weight: 600; box-shadow: 0 4px 15px rgba(229, 115, 115, 0.3); transition: all 0.3s ease;" onmouseover="this.style.boxShadow='0 6px 20px rgba(229, 115, 115, 0.4)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 4px 15px rgba(229, 115, 115, 0.3)'; this.style.transform='translateY(0)';">
                        <i class="fas fa-trash"></i> Hesabı Kalıcı Olarak Sil
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        <?php if ($hasUniversity): ?>
        const universities = <?php echo json_encode($universities); ?>;
        
        function loadDepartments(universityName) {
            const departmentSelect = document.getElementById('profile_department');
            departmentSelect.innerHTML = '<option value="">Bölüm Seçin</option>';
            
            if (universityName && universities[universityName]) {
                departmentSelect.disabled = false;
                universities[universityName].forEach(dept => {
                    const option = document.createElement('option');
                    option.value = dept;
                    option.textContent = dept;
                    departmentSelect.appendChild(option);
                });
            } else {
                departmentSelect.disabled = true;
            }
        }
        <?php endif; ?>
        
        function showTab(tabName) {
            // Tüm tabları gizle
            document.querySelectorAll('.settings-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Seçilen tabı göster
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
        
        function updateProfile(e) {
            e.preventDefault();
            
            const form = e.target;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Güncelleniyor...';
            
            fetch('api/update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Mevcut alert'leri kaldır
                    const existingAlerts = document.querySelectorAll('.alert');
                    existingAlerts.forEach(alert => alert.remove());
                    
                    // Başarı mesajı göster
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-success';
                    alert.innerHTML = '<i class="fas fa-check-circle"></i><span>' + data.message + '</span>';
                    
                    const container = document.querySelector('.container');
                    const header = document.querySelector('.settings-header');
                    
                    if (container && header && header.parentNode === container) {
                        // Header'dan sonra ekle
                        if (header.nextSibling) {
                            container.insertBefore(alert, header.nextSibling);
                        } else {
                            container.appendChild(alert);
                        }
                    } else if (container) {
                        // Container'ın başına ekle
                        if (container.firstChild) {
                            container.insertBefore(alert, container.firstChild);
                        } else {
                            container.appendChild(alert);
                        }
                    }
                    
                    // 2 saniye sonra sayfayı yenile
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    // Hata mesajı göster
                    if (window.showAlert) {
                        window.showAlert(data.message || 'Profil güncellenemedi', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Profil güncellenemedi');
                    }
                }
            })
            .catch(error => {
                console.error('Update profile error:', error);
                if (window.showAlert) {
                    window.showAlert('Bir hata oluştu: ' + error.message, 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu: ' + error.message);
                }
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
        
        // Engeli kaldır fonksiyonu
        window.unblockUser = async function(userId, buttonElement) {
            if (!userId) return;
            
            // Custom confirm modal kullan
            let confirmed = false;
            if (window.showConfirm) {
                confirmed = await window.showConfirm('Bu kullanıcının engelini kaldırmak istediğinize emin misiniz?', 'Engeli Kaldır');
            } else {
                confirmed = confirm('Bu kullanıcının engelini kaldırmak istediğinize emin misiniz?');
            }
            
            if (!confirmed) {
                return; // İptal edildi, hiçbir şey yapma
            }
            
            const originalText = buttonElement ? buttonElement.innerHTML : '';
            if (buttonElement) {
                buttonElement.disabled = true;
                buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            }
            
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                
                const response = await fetch('api/toggle_block.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    if (window.showAlert) {
                        await window.showAlert('Engel başarıyla kaldırıldı!', 'Başarılı', 'success');
                    } else {
                        alert('Engel başarıyla kaldırıldı!');
                    }
                    location.reload();
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Engel kaldırılırken bir hata oluştu', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Engel kaldırılırken bir hata oluştu');
                    }
                    if (buttonElement) {
                        buttonElement.innerHTML = originalText;
                        buttonElement.disabled = false;
                    }
                }
            } catch (error) {
                console.error('Unblock user error:', error);
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu');
                }
                if (buttonElement) {
                    buttonElement.innerHTML = originalText;
                    buttonElement.disabled = false;
                }
            }
        };
    </script>
</body>
</html>
