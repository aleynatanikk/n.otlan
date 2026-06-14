<?php
require_once '../includes/auth.php';
require_once '../config/upload_helper.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $year = $_POST['year'] ?? null;
    $semester = $_POST['semester'] ?? null;
    $image_url = null;
    
    // Birden fazla resim yükleme (opsiyonel)
    if (isset($_FILES['question_image']) && !empty($_FILES['question_image']['name'][0])) {
        $uploadResult = uploadMultipleImages($_FILES['question_image']);
        if ($uploadResult['success'] && !empty($uploadResult['urls'])) {
            // Birden fazla fotoğraf varsa JSON array, tek fotoğraf varsa string (geriye dönük uyumluluk)
            if (count($uploadResult['urls']) > 1) {
                $image_url = json_encode($uploadResult['urls']);
            } else {
                $image_url = $uploadResult['urls'][0];
            }
        } else {
            // Fotoğraf yükleme hatası varsa, sadece log'a yaz ama soruyu eklemeye devam et
            if (!empty($uploadResult['message'])) {
                error_log('Image upload error (but continuing with exam creation): ' . $uploadResult['message']);
                // Fotoğraf olmadan devam et, soruyu ekle
                $image_url = null;
            }
        }
    }
    
    if ($title && $subject) {
        // Önce sütunların varlığını kontrol et
        $checkStmt = $pdo->query("SHOW COLUMNS FROM exams LIKE 'image_url'");
        $hasImageUrl = $checkStmt->rowCount() > 0;
        
        if ($hasImageUrl) {
            $stmt = $pdo->prepare("INSERT INTO exams (title, description, subject, year, semester, author_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$title, $description ?: null, $subject, $year ?: null, $semester ?: null, $_SESSION['user_id'], $image_url]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO exams (title, description, subject, year, semester, author_id) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$title, $description ?: null, $subject, $year ?: null, $semester ?: null, $_SESSION['user_id']]);
        }
        
        if ($result) {
            // Başarılı - sayfayı yenile (mevcut filtreleri koru)
            error_log('Exam added successfully. ID: ' . $pdo->lastInsertId() . ', Author ID: ' . $_SESSION['user_id']);
            
            // Mevcut GET parametrelerini koru (referer'dan al)
            $redirectParams = ['success=1', 'sort=newest'];
            
            // Form'dan gelen değerleri kullan (yeni eklenen soru için)
            if (!empty($subject)) {
                $redirectParams[] = 'subject=' . urlencode($subject);
            }
            if (!empty($year)) {
                $redirectParams[] = 'year=' . urlencode($year);
            }
            if (!empty($semester)) {
                $redirectParams[] = 'semester=' . urlencode($semester);
            }
            
            header('Location: ../exams.php?' . implode('&', $redirectParams));
            exit;
        } else {
            error_log('Failed to insert exam. Error: ' . print_r($stmt->errorInfo(), true));
            header('Location: ../exams.php?error=' . urlencode('Soru eklenirken bir hata oluştu'));
            exit;
        }
    } else {
        header('Location: ../exams.php?error=' . urlencode('Başlık ve ders alanları zorunludur'));
        exit;
    }
} else {
    header('Location: ../exams.php?error=' . urlencode('Geçersiz istek'));
    exit;
}
?>

