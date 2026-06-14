<?php
// Dosya yükleme yardımcı fonksiyonları

// İzin verilen dosya tipleri
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_PDF_TYPES', ['application/pdf']);
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Upload klasörleri
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_IMAGES_DIR', UPLOAD_DIR . 'images/');
define('UPLOAD_PDFS_DIR', UPLOAD_DIR . 'pdfs/');

// Upload klasörlerini oluştur
if (!file_exists(UPLOAD_IMAGES_DIR)) {
    mkdir(UPLOAD_IMAGES_DIR, 0755, true);
}
if (!file_exists(UPLOAD_PDFS_DIR)) {
    mkdir(UPLOAD_PDFS_DIR, 0755, true);
}

/**
 * Resim dosyası yükle
 * @param array $file $_FILES dizisinden gelen dosya
 * @return array ['success' => bool, 'message' => string, 'url' => string]
 */
function uploadImage($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Dosya yükleme hatası.'];
    }
    
    // Dosya tipi kontrolü
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Sadece JPG, PNG, GIF ve WebP dosyaları yüklenebilir.'];
    }
    
    // Dosya boyutu kontrolü
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Dosya boyutu 10MB\'dan büyük olamaz.'];
    }
    
    // Güvenli dosya adı oluştur
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('img_', true) . '_' . time() . '.' . $extension;
    $filePath = UPLOAD_IMAGES_DIR . $fileName;
    
    // Dosyayı yükle
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        $url = 'uploads/images/' . $fileName;
        return ['success' => true, 'message' => 'Resim başarıyla yüklendi.', 'url' => $url];
    }
    
    return ['success' => false, 'message' => 'Dosya yüklenirken bir hata oluştu.'];
}

/**
 * Birden fazla resim dosyası yükle
 * @param array $files $_FILES dizisinden gelen dosyalar (multiple input)
 * @return array ['success' => bool, 'message' => string, 'urls' => array]
 */
function uploadMultipleImages($files) {
    $uploadedUrls = [];
    $errors = [];
    
    // Multiple input için dosya dizisini düzenle
    if (isset($files['name']) && is_array($files['name'])) {
        $fileCount = count($files['name']);
        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $file = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                ];
                
                $result = uploadImage($file);
                if ($result['success']) {
                    $uploadedUrls[] = $result['url'];
                } else {
                    $errors[] = $files['name'][$i] . ': ' . $result['message'];
                }
            } elseif ($files['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $errors[] = $files['name'][$i] . ': Dosya yükleme hatası (kod: ' . $files['error'][$i] . ')';
            }
        }
    } else {
        // Tek dosya (geriye dönük uyumluluk)
        $result = uploadImage($files);
        if ($result['success']) {
            $uploadedUrls[] = $result['url'];
        } else {
            $errors[] = $result['message'];
        }
    }
    
    if (empty($uploadedUrls) && !empty($errors)) {
        return ['success' => false, 'message' => implode(', ', $errors), 'urls' => []];
    }
    
    return [
        'success' => true, 
        'message' => count($uploadedUrls) . ' resim başarıyla yüklendi.' . (!empty($errors) ? ' Bazı dosyalar yüklenemedi: ' . implode(', ', $errors) : ''),
        'urls' => $uploadedUrls
    ];
}

/**
 * PDF dosyası yükle
 * @param array $file $_FILES dizisinden gelen dosya
 * @return array ['success' => bool, 'message' => string, 'url' => string, 'filename' => string]
 */
function uploadPDF($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Dosya yükleme hatası.'];
    }
    
    // Dosya tipi kontrolü
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_PDF_TYPES)) {
        return ['success' => false, 'message' => 'Sadece PDF dosyaları yüklenebilir.'];
    }
    
    // Dosya boyutu kontrolü
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Dosya boyutu 10MB\'dan büyük olamaz.'];
    }
    
    // Güvenli dosya adı oluştur
    $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalName);
    $fileName = $safeName . '_' . uniqid('', true) . '_' . time() . '.' . $extension;
    $filePath = UPLOAD_PDFS_DIR . $fileName;
    
    // Dosyayı yükle
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        $url = 'uploads/pdfs/' . $fileName;
        return [
            'success' => true, 
            'message' => 'PDF başarıyla yüklendi.', 
            'url' => $url,
            'filename' => $file['name']
        ];
    }
    
    return ['success' => false, 'message' => 'Dosya yüklenirken bir hata oluştu.'];
}

/**
 * URL'den dosya yükle (eski sistem için geriye dönük uyumluluk)
 * @param string $url Dosya URL'i
 * @return string URL'i olduğu gibi döndür
 */
function handleFileUrl($url) {
    // URL geçerliyse olduğu gibi döndür
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        return $url;
    }
    return '';
}
?>

