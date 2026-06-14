<?php
require_once '../includes/auth.php';
require_once '../config/upload_helper.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $file_name = '';
    $file_url = '';
    
    // Dosya yükleme veya URL
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        // Dosya yükleme
        $uploadResult = uploadPDF($_FILES['pdf_file']);
        if ($uploadResult['success']) {
            $file_url = $uploadResult['url'];
            $file_name = $uploadResult['filename'];
        } else {
            header('Location: ../pdfs.php?error=' . urlencode($uploadResult['message']));
            exit;
        }
    } elseif (!empty($_POST['file_url'])) {
        // URL ile ekleme (eski sistem)
        $file_url = $_POST['file_url'];
        $file_name = $_POST['file_name'] ?? basename($file_url);
    }
    
    if ($title && $file_name && $file_url && $subject) {
        $stmt = $pdo->prepare("INSERT INTO pdfs (title, description, file_name, file_url, subject, author_id) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $description ?: null, $file_name, $file_url, $subject, $_SESSION['user_id']])) {
            header('Location: ../pdfs.php?success=1');
            exit;
        }
    }
}

header('Location: ../pdfs.php?error=1');
exit;
?>

