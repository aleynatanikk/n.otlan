<?php
require_once '../includes/auth.php';
require_once '../config/upload_helper.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $image_url = null;
    
    // Tek resim yükleme (opsiyonel)
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadImage($_FILES['image']);
        if ($uploadResult['success']) {
            $image_url = $uploadResult['url'];
        } else {
            if (!empty($uploadResult['message'])) {
                header('Location: ../notes.php?error=' . urlencode($uploadResult['message']));
                exit;
            }
        }
    }
    
    if ($title && $content && $subject) {
        // Önce sütunların varlığını kontrol et
        $checkStmt = $pdo->query("SHOW COLUMNS FROM notes LIKE 'image_url'");
        $hasImageUrl = $checkStmt->rowCount() > 0;
        
        if ($hasImageUrl) {
            $stmt = $pdo->prepare("INSERT INTO notes (title, content, subject, image_url, author_id) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([$title, $content, $subject, $image_url, $_SESSION['user_id']]);
        } else {
            // image_url sütunu yoksa, ekle
            try {
                $pdo->exec("ALTER TABLE notes ADD COLUMN image_url TEXT NULL AFTER content");
                $hasImageUrl = true;
                $stmt = $pdo->prepare("INSERT INTO notes (title, content, subject, image_url, author_id) VALUES (?, ?, ?, ?, ?)");
                $result = $stmt->execute([$title, $content, $subject, $image_url, $_SESSION['user_id']]);
            } catch (PDOException $e) {
                error_log('image_url sütunu eklenirken hata: ' . $e->getMessage());
                // Sütun eklenemezse, image_url olmadan ekle
                $stmt = $pdo->prepare("INSERT INTO notes (title, content, subject, author_id) VALUES (?, ?, ?, ?)");
                $result = $stmt->execute([$title, $content, $subject, $_SESSION['user_id']]);
            }
        }
        
        if ($result) {
            header('Location: ../notes.php?success=1');
            exit;
        }
    }
}

header('Location: ../notes.php?error=1');
exit;
?>

