<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
    exit;
}

$user_id = $_SESSION['user_id'];
$name = trim($_POST['name'] ?? '');
$university = trim($_POST['university'] ?? '');
$department = trim($_POST['department'] ?? '');
$grade = isset($_POST['grade']) && $_POST['grade'] !== '' ? (int)$_POST['grade'] : null;
$age = isset($_POST['age']) && $_POST['age'] !== '' ? (int)$_POST['age'] : null;

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'İsim boş olamaz']);
    exit;
}

try {
    // Sütunların varlığını kontrol et
    $checkStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'university'");
    $hasUniversity = $checkStmt->rowCount() > 0;
    
    // Age sütununun varlığını kontrol et
    $checkAgeStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'age'");
    $hasAge = $checkAgeStmt->rowCount() > 0;
    
    if ($hasUniversity && $hasAge) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, university = ?, department = ?, grade = ?, age = ? WHERE id = ?");
        $stmt->execute([$name, $university ?: null, $department ?: null, $grade, $age, $user_id]);
    } elseif ($hasUniversity) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, university = ?, department = ?, grade = ? WHERE id = ?");
        $stmt->execute([$name, $university ?: null, $department ?: null, $grade, $user_id]);
    } elseif ($hasAge) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, age = ? WHERE id = ?");
        $stmt->execute([$name, $age, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt->execute([$name, $user_id]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Profil başarıyla güncellendi']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    error_log('Update profile error: ' . $e->getMessage());
}
?>

