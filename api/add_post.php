<?php
require_once '../includes/auth.php';
require_once '../config/upload_helper.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $image_url = null;
    
    // Fotoğraf yükleme
    if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadImage($_FILES['post_image']);
        if ($uploadResult['success']) {
            $image_url = $uploadResult['url'];
        }
    }
    
    // image_url kolonunun varlığını kontrol et
    $checkStmt = $pdo->query("SHOW COLUMNS FROM forum_posts LIKE 'image_url'");
    $hasImageUrl = $checkStmt->rowCount() > 0;
    
    // image_url varsa ve kolon yoksa, kolonu eklemeyi dene
    if ($image_url && !$hasImageUrl) {
        try {
            $pdo->exec("ALTER TABLE forum_posts ADD COLUMN image_url VARCHAR(500) NULL");
            $hasImageUrl = true;
        } catch (PDOException $e) {
            error_log('image_url kolonu eklenirken hata: ' . $e->getMessage());
        }
    }
    
    if ($title && $content && $category_id) {
        if ($hasImageUrl) {
            $stmt = $pdo->prepare("INSERT INTO forum_posts (title, content, category_id, author_id, image_url) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([$title, $content, $category_id, $_SESSION['user_id'], $image_url]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO forum_posts (title, content, category_id, author_id) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$title, $content, $category_id, $_SESSION['user_id']]);
        }
        
        if ($result) {
            header('Location: ../forum.php');
            exit;
        }
    }
}

header('Location: ../forum.php?error=1');
exit;
