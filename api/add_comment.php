<?php
require_once '../includes/auth.php';
require_once '../config/upload_helper.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = $_POST['content'] ?? '';
    $post_id = $_POST['post_id'] ?? 0;
    $note_id = $_POST['note_id'] ?? 0;
    $pdf_id = $_POST['pdf_id'] ?? 0;
    $exam_id = $_POST['exam_id'] ?? 0;
    $parent_id = $_POST['parent_id'] ?? 0;
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $image_url = null;
    
    // Birden fazla resim yükleme (çözümler için)
    if (isset($_FILES['comment_image'])) {
        error_log('Resim yükleniyor: ' . print_r($_FILES['comment_image'], true));
        $uploadResult = uploadMultipleImages($_FILES['comment_image']);
        error_log('Yükleme sonucu: ' . print_r($uploadResult, true));
        if ($uploadResult['success'] && !empty($uploadResult['urls'])) {
            // Birden fazla fotoğraf varsa JSON array, tek fotoğraf varsa string (geriye dönük uyumluluk)
            if (count($uploadResult['urls']) > 1) {
                $image_url = json_encode($uploadResult['urls']);
            } else {
                $image_url = $uploadResult['urls'][0];
            }
            error_log('Resim URL(s): ' . $image_url);
        } else {
            if (!empty($uploadResult['message'])) {
                $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
                    exit;
                } else {
                    header('Location: ../index.php?error=' . urlencode($uploadResult['message']));
                    exit;
                }
            }
        }
    } else {
        error_log('Resim dosyası gönderilmedi');
    }
    
    if (($content || $image_url) && ($post_id || $note_id || $pdf_id || $exam_id)) {
        // Engelleme kontrolü - yorum eklemeden önce içeriğin sahibini kontrol et
        $content_author_id = null;
        $checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
        $hasBlocks = $checkBlocks->rowCount() > 0;
        
        if ($hasBlocks) {
            if ($post_id) {
                $stmt = $pdo->prepare("SELECT author_id FROM forum_posts WHERE id = ?");
                $stmt->execute([$post_id]);
                $result = $stmt->fetch();
                if ($result) $content_author_id = $result['author_id'];
            } elseif ($note_id) {
                $stmt = $pdo->prepare("SELECT author_id FROM notes WHERE id = ?");
                $stmt->execute([$note_id]);
                $result = $stmt->fetch();
                if ($result) $content_author_id = $result['author_id'];
            } elseif ($pdf_id) {
                $stmt = $pdo->prepare("SELECT author_id FROM pdfs WHERE id = ?");
                $stmt->execute([$pdf_id]);
                $result = $stmt->fetch();
                if ($result) $content_author_id = $result['author_id'];
            } elseif ($exam_id) {
                $stmt = $pdo->prepare("SELECT author_id FROM exams WHERE id = ?");
                $stmt->execute([$exam_id]);
                $result = $stmt->fetch();
                if ($result) $content_author_id = $result['author_id'];
            }
            
            // Eğer içerik sahibi varsa ve engellenmişse, yorum eklemeyi engelle
            if ($content_author_id) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)");
                $stmt->execute([$content_author_id, $_SESSION['user_id'], $_SESSION['user_id'], $content_author_id]);
                $is_blocked = $stmt->fetch()['count'] > 0;
                
                if ($is_blocked) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Bu içeriğe yorum yapamazsınız']);
                    exit;
                }
            }
        }
        
        try {
            // Önce sütunların varlığını kontrol et
            $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'parent_id'");
            $hasParentId = $checkStmt->rowCount() > 0;
            
            $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'is_anonymous'");
            $hasIsAnonymous = $checkStmt->rowCount() > 0;
            
            $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
            $hasImageUrl = $checkStmt->rowCount() > 0;
            
            $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'note_id'");
            $hasNoteId = $checkStmt->rowCount() > 0;
            
            $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'pdf_id'");
            $hasPdfId = $checkStmt->rowCount() > 0;
            
            $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'exam_id'");
            $hasExamId = $checkStmt->rowCount() > 0;
            
            error_log('Kolon kontrolü - hasParentId: ' . ($hasParentId ? 'true' : 'false') . ', hasIsAnonymous: ' . ($hasIsAnonymous ? 'true' : 'false') . ', hasImageUrl: ' . ($hasImageUrl ? 'true' : 'false') . ', hasNoteId: ' . ($hasNoteId ? 'true' : 'false') . ', hasPdfId: ' . ($hasPdfId ? 'true' : 'false') . ', hasExamId: ' . ($hasExamId ? 'true' : 'false'));
            error_log('image_url değeri: ' . ($image_url ?: 'null'));
            
            // Eksik sütunları ekle
            if (!$hasNoteId) {
                try {
                    $pdo->exec("ALTER TABLE comments ADD COLUMN note_id INT NULL");
                    $hasNoteId = true;
                    error_log('note_id kolonu eklendi');
                } catch (PDOException $e) {
                    error_log('note_id kolonu eklenirken hata: ' . $e->getMessage());
                }
            }
            
            if (!$hasPdfId) {
                try {
                    $pdo->exec("ALTER TABLE comments ADD COLUMN pdf_id INT NULL");
                    $hasPdfId = true;
                    error_log('pdf_id kolonu eklendi');
                } catch (PDOException $e) {
                    error_log('pdf_id kolonu eklenirken hata: ' . $e->getMessage());
                }
            }
            
            if (!$hasExamId) {
                try {
                    $pdo->exec("ALTER TABLE comments ADD COLUMN exam_id INT NULL");
                    $hasExamId = true;
                    error_log('exam_id kolonu eklendi');
                } catch (PDOException $e) {
                    error_log('exam_id kolonu eklenirken hata: ' . $e->getMessage());
                }
            }
            
            // image_url varsa ve kolon yoksa, kolonu eklemeyi dene
            if ($image_url && !$hasImageUrl) {
                error_log('image_url kolonu yok, ekleniyor...');
                try {
                    $pdo->exec("ALTER TABLE comments ADD COLUMN image_url TEXT NULL");
                    $hasImageUrl = true;
                    error_log('image_url kolonu eklendi');
                } catch (PDOException $e) {
                    error_log('image_url kolonu eklenirken hata: ' . $e->getMessage());
                }
            }
            
            // SQL sorgusunu dinamik olarak oluştur
            $columns = ['content', 'author_id'];
            $values = [$content, $_SESSION['user_id']];
            
            // post_id her zaman olmalı (eski sistem için)
            $columns[] = 'post_id';
            $values[] = $post_id ?: null;
            
            // Sadece sütun varsa ekle
            if ($hasNoteId) {
                $columns[] = 'note_id';
                $values[] = $note_id ?: null;
            }
            
            if ($hasPdfId) {
                $columns[] = 'pdf_id';
                $values[] = $pdf_id ?: null;
            }
            
            if ($hasExamId) {
                $columns[] = 'exam_id';
                $values[] = $exam_id ?: null;
            }
            
            if ($hasParentId) {
                $columns[] = 'parent_id';
                $values[] = $parent_id ?: null;
            }
            
            if ($hasIsAnonymous) {
                $columns[] = 'is_anonymous';
                $values[] = $is_anonymous;
            }
            
            if ($hasImageUrl) {
                $columns[] = 'image_url';
                $values[] = $image_url;
            }
            
            $placeholders = str_repeat('?,', count($values) - 1) . '?';
            $sql = "INSERT INTO comments (" . implode(', ', $columns) . ") VALUES ($placeholders)";
            
            error_log('SQL: ' . $sql);
            error_log('Values: ' . print_r($values, true));
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($values);
            
            if ($result) {
            // Bildirim oluştur
            $author_id = null;
            $item_type = null;
            $item_id = null;
            $item_title = '';
            
            if ($post_id) {
                $stmt = $pdo->prepare("SELECT author_id, title FROM forum_posts WHERE id = ?");
                $stmt->execute([$post_id]);
                $post = $stmt->fetch();
                if ($post) {
                    $author_id = $post['author_id'];
                    $item_type = 'forum_post';
                    $item_id = $post_id;
                    $item_title = $post['title'];
                }
            } elseif ($note_id) {
                $stmt = $pdo->prepare("SELECT author_id, title FROM notes WHERE id = ?");
                $stmt->execute([$note_id]);
                $note = $stmt->fetch();
                if ($note) {
                    $author_id = $note['author_id'];
                    $item_type = 'note';
                    $item_id = $note_id;
                    $item_title = $note['title'];
                }
            } elseif ($pdf_id) {
                $stmt = $pdo->prepare("SELECT author_id, title FROM pdfs WHERE id = ?");
                $stmt->execute([$pdf_id]);
                $pdf = $stmt->fetch();
                if ($pdf) {
                    $author_id = $pdf['author_id'];
                    $item_type = 'pdf';
                    $item_id = $pdf_id;
                    $item_title = $pdf['title'];
                }
            } elseif ($exam_id) {
                $stmt = $pdo->prepare("SELECT author_id, title FROM exams WHERE id = ?");
                $stmt->execute([$exam_id]);
                $exam = $stmt->fetch();
                if ($exam) {
                    $author_id = $exam['author_id'];
                    $item_type = 'exam';
                    $item_id = $exam_id;
                    $item_title = $exam['title'];
                }
            }
            
            // Bildirim oluştur (sadece ana yorumlar için, cevaplar için değil)
            if ((!$hasParentId || !$parent_id) && $author_id && $author_id != $_SESSION['user_id']) {
                // Yeni eklenen yorumun ID'sini al
                $new_comment_id = $pdo->lastInsertId();
                $user_name = getUserName($_SESSION['user_id']);
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, 'comment', 'Yeni yorum', ?, ?, ?)");
                // item_type parent item'ın tipi, item_id parent item'ın ID'si (yorumun kendisi değil)
                $stmt->execute([$author_id, "$user_name içeriğinize yorum yaptı: " . (mb_strlen($item_title) > 50 ? mb_substr($item_title, 0, 50) . '...' : $item_title), $item_type, $item_id]);
            }
            
            // Cevap ise, yorum sahibine bildirim gönder
            if ($hasParentId && $parent_id) {
                // Parent yorumu çekerken sütunların varlığını kontrol et
                $parentColumns = ['author_id', 'post_id'];
                if ($hasNoteId) $parentColumns[] = 'note_id';
                if ($hasPdfId) $parentColumns[] = 'pdf_id';
                if ($hasExamId) $parentColumns[] = 'exam_id';
                
                $stmt = $pdo->prepare("SELECT " . implode(', ', $parentColumns) . " FROM comments WHERE id = ?");
                $stmt->execute([$parent_id]);
                $parentComment = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($parentComment && $parentComment['author_id'] != $_SESSION['user_id']) {
                    // Parent yorumun hangi içeriğe ait olduğunu bul
                    $parent_item_type = null;
                    $parent_item_id = null;
                    if (!empty($parentComment['post_id'])) {
                        $parent_item_type = 'forum_post';
                        $parent_item_id = $parentComment['post_id'];
                    } elseif ($hasNoteId && !empty($parentComment['note_id'])) {
                        $parent_item_type = 'note';
                        $parent_item_id = $parentComment['note_id'];
                    } elseif ($hasExamId && !empty($parentComment['exam_id'])) {
                        $parent_item_type = 'exam';
                        $parent_item_id = $parentComment['exam_id'];
                    } elseif ($hasPdfId && !empty($parentComment['pdf_id'])) {
                        $parent_item_type = 'pdf';
                        $parent_item_id = $parentComment['pdf_id'];
                    }
                    
                    $user_name = getUserName($_SESSION['user_id']);
                    $new_comment_id = $pdo->lastInsertId();
                    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, item_type, item_id) VALUES (?, 'reply', 'Yeni cevap', ?, ?, ?)");
                    // item_type parent item'ın tipi, item_id parent item'ın ID'si
                    $stmt->execute([$parentComment['author_id'], "$user_name yorumunuza cevap verdi", $parent_item_type, $parent_item_id]);
                }
            }
            
            // AJAX isteği kontrolü - FormData ile gönderilen istekler için
            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
            
            // Eğer Accept header'ı JSON ise veya X-Requested-With header'ı varsa AJAX olarak kabul et
            if ($isAjax || (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
                header('Content-Type: application/json');
                // Yeni eklenen yorumun ID'sini al
                $commentId = $pdo->lastInsertId();
                
                // Yeni eklenen yorumu tekrar çek (image_url ile birlikte)
                $checkStmt = $pdo->query("SHOW COLUMNS FROM comments LIKE 'image_url'");
                $hasImageUrl = $checkStmt->rowCount() > 0;
                
                $savedImageUrl = null;
                if ($hasImageUrl && $commentId) {
                    $fetchStmt = $pdo->prepare("SELECT image_url FROM comments WHERE id = ?");
                    $fetchStmt->execute([$commentId]);
                    $savedComment = $fetchStmt->fetch();
                    if ($savedComment) {
                        $savedImageUrl = $savedComment['image_url'];
                    }
                }
                
                error_log('Yorum kaydedildi - ID: ' . $commentId . ', image_url: ' . ($savedImageUrl ?: 'null'));
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Yorum eklendi',
                    'comment_id' => $commentId,
                    'image_url' => $savedImageUrl ?: $image_url
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Normal form gönderimi için yönlendirme
            if ($post_id) {
                header('Location: ../forum_post.php?id=' . $post_id);
            } elseif ($note_id) {
                header('Location: ../note_detail.php?id=' . $note_id);
            } elseif ($pdf_id) {
                header('Location: ../pdfs.php');
            } elseif ($exam_id) {
                header('Location: ../exams.php');
            } else {
                header('Location: ../index.php');
            }
            exit;
            } else {
                throw new Exception('Yorum eklenirken veritabanı hatası oluştu');
            }
        } catch (Exception $e) {
            // Hata durumunda JSON döndür
            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            } else {
                header('Location: ../index.php?error=' . urlencode($e->getMessage()));
                exit;
            }
        }
    } else {
        $error_msg = 'Yorum içeriği ve hedef belirtilmelidir';
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_msg]);
            exit;
        }
    }
}

header('Location: ../index.php');
exit;
?>

