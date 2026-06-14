<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    global $pdo;
    try {
        // Önce sütunların varlığını kontrol et
        $checkStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'university'");
        $hasUniversity = $checkStmt->rowCount() > 0;
        
        if ($hasUniversity) {
            $stmt = $pdo->prepare("SELECT id, email, name, is_admin, university, department, grade, age, status, password FROM users WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("SELECT id, email, name, is_admin, password FROM users WHERE id = ?");
        }
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && !$hasUniversity) {
            $user['university'] = '';
            $user['department'] = '';
            $user['grade'] = null;
            $user['age'] = null;
            $user['status'] = 'active';
        }
    } catch (PDOException $e) {
        // Hata durumunda sadece temel bilgileri al
        $stmt = $pdo->prepare("SELECT id, email, name, is_admin, password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user) {
            $user['university'] = '';
            $user['department'] = '';
            $user['grade'] = null;
            $user['age'] = null;
            $user['status'] = 'active';
        }
    }
    return $user;
}

function isAdmin() {
    $user = getCurrentUser();
    return $user && isset($user['is_admin']) && $user['is_admin'] == 1;
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>

