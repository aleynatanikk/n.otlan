<?php
require_once '../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $technologies = $_POST['technologies'] ?? '';
    $github_url = $_POST['github_url'] ?? null;
    $live_url = $_POST['live_url'] ?? null;
    
    if ($title && $description && $technologies) {
        $stmt = $pdo->prepare("INSERT INTO projects (title, description, technologies, github_url, live_url, author_id) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $description, $technologies, $github_url ?: null, $live_url ?: null, $_SESSION['user_id']])) {
            header('Location: ../projects.php');
            exit;
        }
    }
}

header('Location: ../projects.php?error=1');
exit;
?>

