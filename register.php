<?php
require_once 'includes/auth.php';
require_once 'config/universities.php';

// Eksik sütunları otomatik ekle
try {
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('university', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN university VARCHAR(255) NULL AFTER email");
    }
    if (!in_array('department', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN department VARCHAR(255) NULL AFTER university");
    }
    if (!in_array('grade', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN grade INT NULL AFTER department");
    }
    if (!in_array('is_admin', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0");
    }
    if (!in_array('status', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'deleted') DEFAULT 'active'");
    }
} catch(PDOException $e) {
    // Hata olursa devam et, sütunlar zaten var olabilir
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $university = $_POST['university'] ?? '';
    $department = $_POST['department'] ?? '';
    $grade = $_POST['grade'] ?? null;
    
    if ($name && $email && $password && $confirm_password && $university && $department) {
        if ($password !== $confirm_password) {
            $error = 'Şifreler eşleşmiyor';
        } elseif (strlen($password) < 6) {
            $error = 'Şifre en az 6 karakter olmalıdır';
        } else {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Bu e-posta adresi zaten kullanılıyor';
            } else {
                $hashedPassword = hashPassword($password);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, university, department, grade) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$name, $email, $hashedPassword, $university, $department, $grade ?: null])) {
                    $_SESSION['user_id'] = $pdo->lastInsertId();
                    header('Location: index.php');
                    exit;
                } else {
                    $error = 'Kayıt sırasında bir hata oluştu';
                }
            }
        }
    } else {
        $error = 'Tüm zorunlu alanları doldurun';
    }
}

$universitiesList = getUniversities();
$selectedUniversity = $_POST['university'] ?? '';
$departmentsList = $selectedUniversity ? getDepartments($selectedUniversity) : [];
$universities = $universities; // Make available for JavaScript
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        .auth-card {
            background: white;
            border-radius: 1rem;
            padding: 3rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 3px solid var(--secondary);
            max-width: 550px;
            width: 100%;
            animation: slide-in 0.5s ease-out;
            position: relative;
            overflow: hidden;
        }
        .auth-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--secondary) 0%, var(--primary) 100%);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .auth-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, var(--secondary) 0%, #44a08d 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            box-shadow: 0 4px 12px rgba(78, 205, 196, 0.3);
        }
        .auth-header h1 {
            font-size: 2rem;
            background: var(--gradient-2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        .auth-header p {
            color: var(--secondary);
            font-size: 1rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
            font-weight: 600;
            font-size: 0.95rem;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.875rem 1rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #ffffff;
            color: var(--text-color);
            font-family: inherit;
            box-sizing: border-box;
        }
        .dark-theme .form-group input,
        .dark-theme .form-group select,
        .dark-theme .form-group textarea {
            background: #2d2d2d;
            color: var(--text-color);
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border: 2px solid var(--secondary);
            box-shadow: 0 0 0 2px rgba(129, 199, 132, 0.2);
        }
        .dark-theme .form-group input:focus,
        .dark-theme .form-group select:focus,
        .dark-theme .form-group textarea:focus {
            border: 2px solid var(--secondary);
            box-shadow: 0 0 0 2px rgba(129, 199, 132, 0.3);
        }
        .form-group select:disabled {
            background: #f0f0f0;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .dark-theme .form-group select:disabled {
            background: #1a1a1a;
            opacity: 0.5;
        }
        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slide-in 0.3s ease-out;
        }
        .alert-error {
            background: #fee;
            border: 2px solid #fcc;
            color: #c33;
        }
        .auth-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--gray);
            color: var(--secondary);
        }
        .auth-footer a {
            color: var(--secondary);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }
        .auth-footer a:hover {
            color: var(--primary);
        }
        @keyframes slide-in {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="auth-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h1>Kayıt Ol</h1>
                    <p>Notlan ailesine katılın! 🚀</p>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="registerForm">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-user"></i>
                            <span>Ad Soyad</span>
                        </label>
                        <input type="text" id="name" name="name" required placeholder="Adınız Soyadınız" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>
                            <span>E-posta</span>
                        </label>
                        <input type="email" id="email" name="email" required placeholder="ornek@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="university">
                            <i class="fas fa-university"></i>
                            <span>Üniversite *</span>
                        </label>
                        <select id="university" name="university" required onchange="updateDepartments()">
                            <option value="">Üniversite Seçin</option>
                            <?php foreach ($universitiesList as $uni): ?>
                                <option value="<?php echo htmlspecialchars($uni); ?>" <?php echo ($selectedUniversity === $uni) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($uni); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="department">
                            <i class="fas fa-graduation-cap"></i>
                            <span>Bölüm *</span>
                        </label>
                        <select id="department" name="department" required <?php echo empty($departmentsList) ? 'disabled' : ''; ?>>
                            <option value="">Önce Üniversite Seçin</option>
                            <?php if (!empty($departmentsList)): ?>
                                <?php foreach ($departmentsList as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo (isset($_POST['department']) && $_POST['department'] === $dept) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="grade">
                            <i class="fas fa-layer-group"></i>
                            <span>Sınıf</span>
                        </label>
                        <select id="grade" name="grade">
                            <option value="">Sınıf Seçin (Opsiyonel)</option>
                            <option value="1" <?php echo (isset($_POST['grade']) && $_POST['grade'] == '1') ? 'selected' : ''; ?>>1. Sınıf</option>
                            <option value="2" <?php echo (isset($_POST['grade']) && $_POST['grade'] == '2') ? 'selected' : ''; ?>>2. Sınıf</option>
                            <option value="3" <?php echo (isset($_POST['grade']) && $_POST['grade'] == '3') ? 'selected' : ''; ?>>3. Sınıf</option>
                            <option value="4" <?php echo (isset($_POST['grade']) && $_POST['grade'] == '4') ? 'selected' : ''; ?>>4. Sınıf</option>
                            <option value="5" <?php echo (isset($_POST['grade']) && $_POST['grade'] == '5') ? 'selected' : ''; ?>>5. Sınıf</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i>
                            <span>Şifre</span>
                        </label>
                        <input type="password" id="password" name="password" required minlength="6" placeholder="En az 6 karakter">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i>
                            <span>Şifre Tekrar</span>
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Şifrenizi tekrar girin">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 1.1rem; padding: 1rem; margin-top: 0.5rem; background: var(--gradient-2); border-color: var(--secondary);">
                        <i class="fas fa-rocket"></i> Kayıt Ol
                    </button>
                </form>
                
                <script>
                const universities = <?php echo json_encode($universities); ?>;
                
                function updateDepartments() {
                    const universitySelect = document.getElementById('university');
                    const departmentSelect = document.getElementById('department');
                    const selectedUni = universitySelect.value;
                    
                    departmentSelect.innerHTML = '<option value="">Bölüm Seçin</option>';
                    
                    if (selectedUni && universities[selectedUni]) {
                        departmentSelect.disabled = false;
                        universities[selectedUni].forEach(dept => {
                            const option = document.createElement('option');
                            option.value = dept;
                            option.textContent = dept;
                            departmentSelect.appendChild(option);
                        });
                    } else {
                        departmentSelect.disabled = true;
                    }
                }
                </script>
                
                <div class="auth-footer">
                    Zaten hesabınız var mı? <a href="login.php">Giriş Yap →</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
