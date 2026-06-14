<?php
require_once 'includes/db.php';

echo "<h2>Veritabanı Kolon Kontrolü</h2>";

// comments tablosunda image_url kolonu var mı?
$stmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
$hasImageUrl = $stmt->rowCount() > 0;

echo "<h3>comments tablosu:</h3>";
if ($hasImageUrl) {
    echo "<p style='color: green;'>✓ image_url kolonu VAR</p>";
    
    // Örnek bir yorum al
    $stmt = $pdo->query("SELECT id, content, image_url FROM comments WHERE image_url IS NOT NULL AND image_url != '' LIMIT 5");
    $comments = $stmt->fetchAll();
    
    if (count($comments) > 0) {
        echo "<p>image_url olan yorumlar:</p>";
        echo "<ul>";
        foreach ($comments as $comment) {
            echo "<li>ID: {$comment['id']}, image_url: {$comment['image_url']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠ image_url olan yorum yok</p>";
    }
} else {
    echo "<p style='color: red;'>✗ image_url kolonu YOK - Eklenmesi gerekiyor!</p>";
    echo "<p>SQL komutu:</p>";
    echo "<code>ALTER TABLE comments ADD COLUMN image_url VARCHAR(500) NULL;</code>";
}

// exams tablosunda image_url kolonu var mı?
$stmt = $pdo->query("SHOW COLUMNS FROM exams LIKE 'image_url'");
$hasExamImageUrl = $stmt->rowCount() > 0;

echo "<h3>exams tablosu:</h3>";
if ($hasExamImageUrl) {
    echo "<p style='color: green;'>✓ image_url kolonu VAR</p>";
} else {
    echo "<p style='color: red;'>✗ image_url kolonu YOK - Eklenmesi gerekiyor!</p>";
    echo "<p>SQL komutu:</p>";
    echo "<code>ALTER TABLE exams ADD COLUMN image_url VARCHAR(500) NULL;</code>";
}

echo "<hr>";
echo "<h3>Son eklenen yorumlar (tüm kolonlar):</h3>";
$stmt = $pdo->query("SELECT * FROM comments ORDER BY id DESC LIMIT 3");
$recentComments = $stmt->fetchAll();
echo "<pre>";
print_r($recentComments);
echo "</pre>";
?>

