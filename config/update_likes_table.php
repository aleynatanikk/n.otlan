<?php
require_once 'database.php';

try {
    $pdo->exec("ALTER TABLE likes MODIFY COLUMN item_type ENUM('note', 'pdf', 'exam', 'forum_post', 'project', 'comment') NOT NULL");
    echo "✓ likes tablosu güncellendi! 'comment' tipi eklendi.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate entry') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        echo "✓ 'comment' tipi zaten mevcut.\n";
    } else {
        echo "✗ Hata: " . $e->getMessage() . "\n";
    }
}

