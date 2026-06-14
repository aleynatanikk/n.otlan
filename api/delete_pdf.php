<?php
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdf_id = $_POST['pdf_id'] ?? 0;
    $user_id = $_SESSION['user_id'];
    
    if (!$pdf_id) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz PDF ID']);
        exit;
    }
    
    // PDF'i kontrol et
    $stmt = $pdo->prepare("SELECT author_id, file_url FROM pdfs WHERE id = ?");
    $stmt->execute([$pdf_id]);
    $pdf = $stmt->fetch();
    
    if (!$pdf) {
        echo json_encode(['success' => false, 'message' => 'PDF bulunamadı']);
        exit;
    }
    
    // Sahip mi veya admin mi kontrol et
    $is_admin = isAdmin();
    $is_owner = ($pdf['author_id'] == $user_id);
    
    if (!$is_owner && !$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok']);
        exit;
    }
    
    // Dosyayı sil (eğer uploads klasöründeyse)
    if (strpos($pdf['file_url'], 'uploads/') === 0) {
        $file_path = __DIR__ . '/../' . $pdf['file_url'];
        if (file_exists($file_path)) {
            @unlink($file_path);
        }
    }
    
    // PDF'i sil
    $stmt = $pdo->prepare("DELETE FROM pdfs WHERE id = ?");
    if ($stmt->execute([$pdf_id])) {
        echo json_encode(['success' => true, 'message' => 'PDF başarıyla silindi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Silme işlemi başarısız']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
}
?>

