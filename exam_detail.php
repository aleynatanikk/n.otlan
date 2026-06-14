<?php
require_once 'includes/auth.php';
require_once 'config/subjects.php';

$id = $_GET['id'] ?? 0;
$current_user_id = $_SESSION['user_id'] ?? 0;

// Önce sütunların varlığını kontrol et
$checkStmt = $pdo->query("SHOW COLUMNS FROM exams LIKE 'image_url'");
$hasImageUrl = $checkStmt->rowCount() > 0;

// Engelleme kontrolü
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

$sql = "SELECT e.*, u.name as author_name, u.id as author_id FROM exams e 
        JOIN users u ON e.author_id = u.id 
        WHERE e.id = ?";

// Engellenen kullanıcının sorusunu gösterme
if ($hasBlocks && $current_user_id) {
    $sql .= " AND e.author_id NOT IN (
                SELECT blocked_id FROM blocks WHERE blocker_id = ?
            )
            AND e.author_id NOT IN (
                SELECT blocker_id FROM blocks WHERE blocked_id = ?
            )";
}

if ($hasImageUrl) {
    $stmt = $pdo->prepare($sql);
} else {
    $stmt = $pdo->prepare($sql);
}

if ($hasBlocks && $current_user_id) {
    $stmt->execute([$id, $current_user_id, $current_user_id]);
} else {
    $stmt->execute([$id]);
}
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: exams.php');
    exit;
}

// image_url yoksa null yap
if (!$hasImageUrl) {
    $exam['image_url'] = null;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($exam['title']); ?> - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .lightbox {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
            cursor: pointer;
        }
        .lightbox-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            max-width: 90%;
            max-height: 90%;
        }
        .lightbox-content img {
            max-width: 100%;
            max-height: 90vh;
            object-fit: contain;
        }
        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10000;
            pointer-events: auto;
            transition: opacity 0.2s;
        }
        .lightbox-close:hover {
            opacity: 0.8;
        }
        .comment-image {
            max-width: 200px;
            max-height: 200px;
            width: auto;
            height: auto;
            border-radius: 0.5rem;
            margin-top: 0.5rem;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s;
            object-fit: cover;
        }
        .comment-image:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <a href="exams.php" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--dark); text-decoration: none; margin: 1.5rem 0; font-weight: 500; transition: all 0.3s;" onmouseover="this.style.color='var(--primary)'; this.style.transform='translateX(-3px)';" onmouseout="this.style.color='var(--dark)'; this.style.transform='translateX(0)';">
            <i class="fas fa-arrow-left"></i> Geri Dön
        </a>
        
        <div class="card">
            <div class="card-header">
                <h1 style="font-size: 2rem;"><?php echo htmlspecialchars($exam['title']); ?></h1>
                <span class="card-badge badge-primary"><?php echo htmlspecialchars(getSubjectDisplay($exam['subject'])); ?></span>
            </div>
            <?php if (!empty($exam['image_url'])): ?>
                <div style="margin: 1.5rem 0; text-align: center;">
                    <img src="<?php echo htmlspecialchars($exam['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($exam['title']); ?>" 
                         class="question-image"
                         style="max-width: 100%; height: auto; border-radius: 0.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); cursor: pointer;"
                         onclick="if(typeof window.openLightbox === 'function') { window.openLightbox('<?php echo htmlspecialchars($exam['image_url']); ?>'); } else { console.error('openLightbox fonksiyonu bulunamadı'); }">
                </div>
            <?php endif; ?>
            <?php if ($exam['description']): ?>
                <div class="card-content" style="white-space: pre-wrap; font-size: 1.1rem; line-height: 1.8;">
                    <?php echo nl2br(htmlspecialchars($exam['description'])); ?>
                </div>
            <?php endif; ?>
            <?php if ($exam['year'] || $exam['semester']): ?>
                <div style="margin: 1rem 0; color: var(--secondary);">
                    <?php if ($exam['year']): ?>
                        <span><i class="fas fa-calendar"></i> <?php echo $exam['year']; ?></span>
                    <?php endif; ?>
                    <?php if ($exam['semester']): ?>
                        <span style="margin-left: 1rem;"><?php echo htmlspecialchars($exam['semester']); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($exam['author_name']); ?></span>
                    <span style="margin-left: 1rem;"><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($exam['created_at'])); ?></span>
                </div>
                <?php if (isLoggedIn()): ?>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="like-btn btn btn-sm btn-outline" data-item-type="exam" data-item-id="<?php echo $exam['id']; ?>" style="cursor: pointer; z-index: 10; position: relative; pointer-events: auto;">
                        <i class="far fa-heart"></i> <span class="like-count">0</span>
                    </button>
                    <button class="favorite-btn btn btn-sm btn-outline" data-item-type="exam" data-item-id="<?php echo $exam['id']; ?>" style="cursor: pointer; z-index: 10; position: relative; pointer-events: auto;">
                        <i class="far fa-star"></i> <span class="favorite-count">0</span>
                    </button>
                    <?php if ($exam['author_id'] == $_SESSION['user_id'] || isAdmin()): ?>
                        <button class="btn btn-sm btn-danger" onclick="event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); if(typeof window.deleteExam === 'function') { window.deleteExam(<?php echo $exam['id']; ?>).catch(err => console.error('Delete exam error:', err)); } else { console.error('deleteExam fonksiyonu bulunamadı'); } return false;" title="Sil" style="cursor: pointer; z-index: 10; position: relative; pointer-events: auto !important;">
                            <i class="fas fa-trash"></i> Sil
                        </button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Çözümler (Yorumlar) Bölümü - Kunduz Tarzı -->
        <div class="card" style="margin: 2rem 0;">
            <h2 style="margin-bottom: 1rem; border-bottom: 2px solid var(--primary); padding-bottom: 0.5rem;">
                <i class="fas fa-solution"></i> Çözümler
            </h2>
            
            <!-- Yorumlar Listesi -->
            <div id="comments-list" style="max-height: 600px; overflow-y: auto; margin-bottom: 1rem;">
                <div id="comments-container" style="display: flex; flex-direction: column; gap: 1rem;">
                    <!-- Yorumlar buraya yüklenecek -->
                </div>
            </div>
            
            <!-- Çözüm Yapma Formu - En Altta -->
            <?php if (isLoggedIn()): ?>
                <div style="border-top: 1px solid var(--gray); padding-top: 1rem; position: relative; z-index: 1;">
                    <form id="commentForm" onsubmit="return false;" style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                        <div style="flex: 1; position: relative; z-index: 2;">
                            <textarea 
                                id="commentContent" 
                                name="content" 
                                placeholder="Çözümünüzü yazın veya fotoğraf ekleyin..." 
                                style="width: 100%; min-height: 80px; padding: 0.75rem; border: 1px solid var(--gray); border-radius: 0.5rem; resize: vertical; font-family: inherit; cursor: text; pointer-events: auto; position: relative; z-index: 10;"
                                rows="3"
                            ></textarea>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                <label for="commentImage" style="cursor: pointer; padding: 0.5rem 1rem; background: var(--light); border-radius: 0.5rem; display: inline-flex; align-items: center; gap: 0.5rem; border: 1px solid var(--gray); transition: all 0.2s; z-index: 10; position: relative; pointer-events: auto;">
                                    <i class="fas fa-image"></i> Fotoğraf
                                </label>
                                <input type="file" id="commentImage" name="comment_image" accept="image/*" style="display: none;" onchange="if(typeof previewCommentImage === 'function') { previewCommentImage(this); } else { console.error('previewCommentImage fonksiyonu bulunamadı'); }">
                                <button 
                                    type="button" 
                                    id="submitCommentBtn" 
                                    class="btn btn-primary"
                                    style="margin-left: auto; padding: 0.75rem 1.5rem; cursor: pointer; z-index: 10; position: relative; pointer-events: auto;"
                                    onclick="if(typeof sendCommentNow === 'function') { sendCommentNow(event); return false; } else { console.error('sendCommentNow fonksiyonu bulunamadı'); return false; }"
                                >
                                    <i class="fas fa-paper-plane"></i> Gönder
                                </button>
                            </div>
                            <!-- Fotoğraf Önizleme Alanı -->
                            <div id="commentImagePreview" style="display: none; position: relative; margin-top: 0.5rem; padding: 1rem; background: var(--light); border-radius: 0.5rem; border: 2px dashed var(--gray);">
                                <div id="commentImagePreviewContainer" style="position: relative; display: inline-block;">
                                    <img id="commentImagePreviewImg" src="" alt="Önizleme" style="max-width: 200px; max-height: 200px; width: auto; height: auto; border-radius: 0.5rem; border: 2px solid var(--primary); box-shadow: 0 2px 8px rgba(0,0,0,0.1); object-fit: contain; cursor: pointer;" onclick="event.stopPropagation(); const img = document.getElementById('commentImagePreviewImg'); if(img && img.src && typeof window.openLightbox === 'function') { console.log('Önizleme fotoğrafına tıklandı:', img.src); window.openLightbox(img.src); } else { console.error('openLightbox fonksiyonu bulunamadı veya resim yok'); }">
                                    <button type="button" id="removeCommentImageBtn" onclick="if(typeof removeCommentImage === 'function') { removeCommentImage(); } else { console.error('removeCommentImage fonksiyonu bulunamadı'); }" style="position: absolute; top: -10px; right: -10px; background: var(--danger); color: white; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; font-size: 18px; font-weight: bold; box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; line-height: 1; z-index: 11; pointer-events: auto;">×</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div style="border-top: 1px solid var(--gray); padding-top: 1rem; text-align: center;">
                    <p style="color: var(--secondary);">
                        Çözüm paylaşmak için <a href="login.php" style="color: var(--primary);">giriş yapın</a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
    
    <!-- Lightbox -->
    <div id="lightbox" class="lightbox">
        <span class="lightbox-close" id="lightbox-close">&times;</span>
        <div class="lightbox-content">
            <img id="lightbox-img" src="" alt="Lightbox">
        </div>
    </div>
    
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/social.js"></script>
    <script>
        // Lightbox fonksiyonları - Global scope
        window.openLightbox = function(imageUrl) {
            console.log('Lightbox açılıyor:', imageUrl);
            const lightbox = document.getElementById('lightbox');
            const lightboxImg = document.getElementById('lightbox-img');
            
            if (!lightbox || !lightboxImg) {
                console.error('Lightbox elementi bulunamadı');
                return;
            }
            
            if (!imageUrl || imageUrl === '') {
                console.error('Geçersiz resim URL');
                return;
            }
            
            lightboxImg.src = imageUrl;
            lightbox.style.display = 'block';
            document.body.style.overflow = 'hidden';
            
            // Resim yüklendikten sonra merkeze al
            lightboxImg.onload = function() {
                console.log('Lightbox resmi yüklendi:', imageUrl);
            };
            
            lightboxImg.onerror = function() {
                console.error('Lightbox resmi yüklenemedi:', imageUrl);
                alert('Resim yüklenemedi');
                window.closeLightbox();
            };
        };
        
        window.closeLightbox = function() {
            const lightbox = document.getElementById('lightbox');
            if (lightbox) {
                lightbox.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        };
        
        // Lightbox event listener'ları
        document.addEventListener('DOMContentLoaded', function() {
            const lightbox = document.getElementById('lightbox');
            const lightboxClose = document.getElementById('lightbox-close');
            const lightboxContent = document.querySelector('.lightbox-content');
            
            if (lightbox) {
                // Arka plana tıklayınca kapat
                lightbox.addEventListener('click', function(e) {
                    if (e.target === lightbox) {
                        window.closeLightbox();
                    }
                });
            }
            
            if (lightboxClose) {
                // Kapat butonuna tıklayınca kapat
                lightboxClose.addEventListener('click', function(e) {
                    e.stopPropagation();
                    window.closeLightbox();
                });
            }
            
            if (lightboxContent) {
                // İçeriğe tıklayınca kapatma (resim üzerine tıklayınca kapanmasın)
                lightboxContent.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
            
            // ESC tuşu ile kapat
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' || e.keyCode === 27) {
                    const lightbox = document.getElementById('lightbox');
                    if (lightbox && lightbox.style.display === 'block') {
                        window.closeLightbox();
                    }
                }
            });
        });
        
        // Instagram benzeri yorum sistemi
        
        // Yorumları yükle
        function loadComments() {
            console.log('Yorumlar yükleniyor...');
            fetch(`api/get_comments.php?exam_id=<?php echo $exam['id']; ?>`)
                .then(response => {
                    console.log('Response:', response);
                    return response.json();
                })
                .then(data => {
                    console.log('Yorum verisi:', data);
                    if (data.success) {
                        displayComments(data.comments);
                    } else {
                        console.error('Yorum yükleme başarısız:', data);
                    }
                })
                .catch(error => {
                    console.error('Yorum yükleme hatası:', error);
                });
        }
        
        // Yorumları göster
        function displayComments(comments) {
            console.log('Yorumlar yükleniyor:', comments);
            const container = document.getElementById('comments-container');
            container.innerHTML = '';
            
            if (comments.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz çözüm yok. İlk çözümü sen paylaş!</p>';
                return;
            }
            
            comments.forEach(comment => {
                console.log('Yorum işleniyor:', comment, 'image_url:', comment.image_url);
                container.appendChild(createCommentElement(comment));
            });
            
            // Beğeni ve favori butonlarını başlat
            setTimeout(() => {
                // initLikeButtons'ı çağır - bu tüm like-btn butonlarını başlatacak
                if (typeof initLikeButtons === 'function') {
                    initLikeButtons();
                } else if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                } else {
                    console.error('initLikeButtons fonksiyonu bulunamadı');
                }
                
                // Favori butonları
                if (typeof initFavoriteButtons === 'function') {
                    initFavoriteButtons();
                }
            }, 300);
        }
        
        // Yorum elementi oluştur
        function createCommentElement(comment) {
            const div = document.createElement('div');
            const isOwner = <?php echo isLoggedIn() ? 'true' : 'false'; ?> && comment.author_id == <?php echo isLoggedIn() ? $_SESSION['user_id'] : '0'; ?>;
            const isAdmin = <?php echo isAdmin() ? 'true' : 'false'; ?>;
            const canDelete = isOwner || isAdmin || (<?php echo isLoggedIn() ? 'true' : 'false'; ?> && <?php echo $exam['author_id']; ?> == <?php echo isLoggedIn() ? $_SESSION['user_id'] : '0'; ?>);
            
            div.innerHTML = `
                <div style="display: flex; gap: 0.75rem; padding: 0.75rem; background: var(--light); border-radius: 0.5rem;">
                    <div style="flex-shrink: 0;">
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                            ${comment.is_anonymous == 1 ? '?' : (comment.author_name ? comment.author_name.charAt(0).toUpperCase() : '?')}
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <div style="margin-bottom: 0.5rem;">
                            <strong style="margin-right: 0.5rem;">${comment.is_anonymous == 1 ? 'Anonim' : escapeHtml(comment.author_name)}</strong>
                            <span style="color: var(--secondary); font-size: 0.85rem;">${formatDate(comment.created_at)}</span>
                        </div>
                        <div style="white-space: pre-wrap; font-size: 0.95rem; line-height: 1.5;">${escapeHtml(comment.content || '')}</div>
                        ${comment.image_url && comment.image_url !== null && comment.image_url !== '' ? `
                            <div style="margin-top: 0.75rem; padding: 0.75rem; background: white; border-radius: 0.5rem; border: 1px solid var(--gray); box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                    <i class="fas fa-image" style="color: var(--primary);"></i>
                                    <span style="font-size: 0.85rem; color: var(--secondary); font-weight: 500;">Çözüm Fotoğrafı</span>
                                </div>
                                <div style="position: relative; display: inline-block;">
                                    <img src="${escapeHtml(comment.image_url)}" alt="Çözüm" class="comment-image" data-image-url="${escapeHtml(comment.image_url)}" style="max-width: 200px; max-height: 200px; width: auto; height: auto; border-radius: 0.5rem; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.1); object-fit: contain; border: 2px solid var(--primary);" onerror="console.error('Resim yüklenemedi:', this.src); this.style.display='none';" onload="console.log('Yorum resmi yüklendi:', this.src);">
                                    <button type="button" class="zoom-image-btn" data-image-url="${escapeHtml(comment.image_url)}" style="position: absolute; bottom: 8px; right: 8px; background: rgba(0,0,0,0.7); color: white; padding: 0.3rem 0.6rem; border-radius: 0.25rem; font-size: 0.75rem; border: none; cursor: pointer; display: flex; align-items: center; gap: 0.25rem; z-index: 11; pointer-events: auto; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,0,0,0.9)'" onmouseout="this.style.background='rgba(0,0,0,0.7)'">
                                        <i class="fas fa-search-plus"></i> Büyüt
                                    </button>
                                </div>
                            </div>
                        ` : ''}
                        <div style="display: flex; gap: 1rem; align-items: center; margin-top: 0.5rem;">
                            ${<?php echo isLoggedIn() ? 'true' : 'false'; ?> ? `
                                <button class="like-btn btn btn-sm btn-outline" data-item-type="comment" data-item-id="${comment.id}" style="padding: 0.25rem 0.5rem; border: 1px solid var(--gray); background: white; color: var(--secondary); cursor: pointer; z-index: 10; position: relative; pointer-events: auto; border-radius: 0.5rem; transition: all 0.2s;">
                                    <i class="far fa-heart"></i> <span class="like-count">${comment.likes_count || 0}</span>
                                </button>
                            ` : ''}
                            ${canDelete ? `
                                <button class="delete-comment-btn btn btn-sm btn-danger" data-comment-id="${comment.id}" style="padding: 0.25rem 0.5rem; border: none; background: none; color: var(--danger); cursor: pointer; z-index: 10; position: relative; pointer-events: auto;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
            
            return div;
        }
        
        // Yorum sil - global fonksiyon
        window.deleteComment = async function(commentId) {
            if (!commentId) return;
            
            // Custom confirm modal kullan
            let confirmed = false;
            if (window.showConfirm) {
                confirmed = await window.showConfirm('Bu çözümü silmek istediğinize emin misiniz?', 'Çözümü Sil');
            } else {
                confirmed = confirm('Bu çözümü silmek istediğinize emin misiniz?');
            }
            
            if (!confirmed) {
                return; // İptal edildi, hiçbir şey yapma
            }
            
            fetch('api/delete_comment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `comment_id=${commentId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadComments();
                } else {
                    if (window.showAlert) {
                        window.showAlert(data.message || 'Çözüm silinirken hata oluştu', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Çözüm silinirken hata oluştu');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                if (window.showAlert) {
                    window.showAlert('Bir hata oluştu', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu');
                }
            });
        };
        
        // Yardımcı fonksiyonlar
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = now - date;
            const seconds = Math.floor(diff / 1000);
            const minutes = Math.floor(seconds / 60);
            const hours = Math.floor(minutes / 60);
            const days = Math.floor(hours / 24);
            
            if (seconds < 60) return 'şimdi';
            if (minutes < 60) return `${minutes} dk`;
            if (hours < 24) return `${hours} sa`;
            if (days < 7) return `${days} gün`;
            
            return date.toLocaleDateString('tr-TR', { day: '2-digit', month: 'short', year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined });
        }
        
        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            // Ana sayfadaki beğeni ve favori butonlarını başlat
            if (typeof initLikeButtons === 'function') {
                initLikeButtons();
            }
            if (typeof initFavoriteButtons === 'function') {
                initFavoriteButtons();
            }
            
            // Yorum silme butonları için event listener
            document.addEventListener('click', function(e) {
                if (e.target.closest('.delete-comment-btn')) {
                    e.preventDefault();
                    e.stopPropagation();
                    const btn = e.target.closest('.delete-comment-btn');
                    const commentId = btn.dataset.commentId;
                    if (commentId && typeof window.deleteComment === 'function') {
                        window.deleteComment(commentId);
                    }
                }
                
                // Fotoğraf büyütme butonları ve resimler için event listener
                if (e.target.closest('.zoom-image-btn')) {
                    e.preventDefault();
                    e.stopPropagation();
                    const btn = e.target.closest('.zoom-image-btn');
                    const imageUrl = btn.dataset.imageUrl;
                    if (imageUrl && typeof window.openLightbox === 'function') {
                        console.log('Büyüt butonuna tıklandı, URL:', imageUrl);
                        window.openLightbox(imageUrl);
                    }
                }
                
                // Resimlere tıklama
                if (e.target.classList.contains('comment-image')) {
                    e.preventDefault();
                    e.stopPropagation();
                    const imageUrl = e.target.dataset.imageUrl || e.target.src;
                    if (imageUrl && typeof window.openLightbox === 'function') {
                        console.log('Resme tıklandı, URL:', imageUrl);
                        window.openLightbox(imageUrl);
                    }
                }
            });
            
            loadComments();
        });
        
        // Global değişkenler
        let commentImageFile = null;
        
        // Global fonksiyonlar
        window.deleteExam = async function(examId) {
            if (!examId) {
                console.error('deleteExam: examId gerekli');
                return false;
            }
            
            console.log('deleteExam çağrıldı, examId:', examId);
            
            // Önce modal'ın yüklendiğinden emin ol
            if (!document.getElementById('customConfirmModal')) {
                console.error('Confirm modal bulunamadı, notifications.js yüklenmiş mi?');
                // Fallback: native confirm kullan
                if (!confirm('Bu soruyu silmek istediğinize emin misiniz?')) {
                    return false;
                }
            } else {
                // Custom confirm modal kullan - Promise döndürüyor
                let confirmed = false;
                try {
                    if (typeof window.showConfirm === 'function') {
                        console.log('showConfirm kullanılıyor');
                        confirmed = await window.showConfirm('Bu soruyu silmek istediğinize emin misiniz?', 'Soruyu Sil');
                        console.log('showConfirm sonucu:', confirmed);
                    } else {
                        console.log('showConfirm fonksiyonu yok, native confirm kullanılıyor');
                        confirmed = confirm('Bu soruyu silmek istediğinize emin misiniz?');
                    }
                } catch (error) {
                    console.error('Confirm hatası:', error);
                    confirmed = confirm('Bu soruyu silmek istediğinize emin misiniz?');
                }
                
                console.log('Onay durumu:', confirmed);
                
                if (!confirmed) {
                    console.log('Kullanıcı iptal etti');
                    return false; // İptal edildi, hiçbir şey yapma
                }
            }
            
            console.log('Silme işlemi başlıyor...');
            
            try {
                const response = await fetch('api/delete_exam.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `exam_id=${examId}`
                });
                
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                
                const data = await response.json();
                console.log('Silme yanıtı:', data);
                
                if (data.success) {
                    if (typeof window.showAlert === 'function') {
                        await window.showAlert('Soruyu başarıyla sildiniz', 'Başarılı', 'success');
                    } else {
                        alert('Soruyu başarıyla sildiniz');
                    }
                    setTimeout(() => {
                        window.location.href = 'exams.php';
                    }, 500);
                } else {
                    if (typeof window.showAlert === 'function') {
                        await window.showAlert(data.message || 'Silme işlemi başarısız', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Silme işlemi başarısız');
                    }
                }
            } catch (error) {
                console.error('Silme hatası:', error);
                if (typeof window.showAlert === 'function') {
                    await window.showAlert('Bir hata oluştu: ' + error.message, 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu: ' + error.message);
                }
            }
        };
        
        // Global yorum gönderme fonksiyonu
        window.sendCommentNow = function(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            const textarea = document.getElementById('commentContent');
            const btn = document.getElementById('submitCommentBtn');
            const examId = <?php echo $exam['id']; ?>;
            
            if (!textarea) {
                alert('Textarea bulunamadı');
                return false;
            }
            
            const content = textarea.value.trim();
            const commentImageInput = document.getElementById('commentImage');
            const commentImageFile = commentImageInput ? commentImageInput.files[0] : null;
            
            if (!content && !commentImageFile) {
                if (window.showAlert) {
                    window.showAlert('Lütfen çözüm içeriği veya fotoğraf ekleyin', 'Uyarı', 'warning');
                } else {
                    alert('Lütfen çözüm içeriği veya fotoğraf ekleyin');
                }
                return false;
            }
            
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...';
            
            // FormData ile gönder (resim desteği için)
            const formData = new FormData();
            formData.append('exam_id', examId);
            if (content) {
                formData.append('content', content);
            }
            if (commentImageFile) {
                formData.append('comment_image', commentImageFile);
            }
            
            fetch('api/add_comment.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(r => {
                const ct = r.headers.get('content-type') || '';
                if (ct.includes('application/json')) {
                    return r.json();
                } else {
                    window.location.reload();
                    return null;
                }
            })
            .then(data => {
                console.log('Yorum gönderme cevabı:', data);
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (data && data.success) {
                    console.log('Yorum başarıyla eklendi. image_url:', data.image_url);
                    textarea.value = '';
                    // Fotoğraf input'unu temizle
                    const commentImageInput = document.getElementById('commentImage');
                    if (commentImageInput) {
                        commentImageInput.value = '';
                    }
                    // Önizlemeyi temizle
                    const preview = document.getElementById('commentImagePreview');
                    if (preview) {
                        preview.style.display = 'none';
                        const previewImg = document.getElementById('commentImagePreviewImg');
                        if (previewImg) previewImg.src = '';
                    }
                    if (typeof loadComments === 'function') {
                        // Biraz bekle ki veritabanı güncellensin
                        setTimeout(() => {
                            loadComments();
                            setTimeout(() => {
                                const list = document.getElementById('comments-list');
                                if (list) list.scrollTop = list.scrollHeight;
                            }, 100);
                        }, 300);
                    } else {
                        window.location.reload();
                    }
                } else if (data && !data.success) {
                    alert(data.message || 'Hata oluştu');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                btn.disabled = false;
                btn.innerHTML = originalText;
                alert('Hata: ' + err.message);
            });
            
            return false;
        };
        
        // Global fotoğraf önizleme fonksiyonu
        window.previewCommentImage = function(input) {
            const previewContainer = document.getElementById('commentImagePreviewContainer');
            const previewDiv = document.getElementById('commentImagePreview');
            const previewImg = document.getElementById('commentImagePreviewImg');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (previewImg && previewDiv) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        previewDiv.style.display = 'block';
                        console.log('Fotoğraf seçildi:', file.name, 'Boyut:', (file.size / 1024).toFixed(2) + ' KB');
                    };
                    reader.readAsDataURL(file);
                }
            } else {
                console.log('Fotoğraf seçilmedi');
                if (previewDiv) {
                    previewDiv.style.display = 'none';
                }
                if (previewImg) {
                    previewImg.src = '';
                }
            }
        };
        
        // Global fotoğraf kaldırma fonksiyonu
        window.removeCommentImage = function() {
            const commentImageInput = document.getElementById('commentImage');
            const commentImagePreview = document.getElementById('commentImagePreview');
            const previewImg = document.getElementById('commentImagePreviewImg');
            if (commentImageInput) {
                commentImageInput.value = '';
            }
            if (commentImagePreview) {
                commentImagePreview.style.display = 'none';
            }
            if (previewImg) {
                previewImg.src = '';
            }
        };
    </script>
</body>
</html>

