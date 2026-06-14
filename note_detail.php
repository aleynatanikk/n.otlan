<?php
require_once 'includes/auth.php';
require_once 'config/subjects.php';

$id = $_GET['id'] ?? 0;
$current_user_id = $_SESSION['user_id'] ?? 0;

// Engelleme kontrolü
$checkBlocks = $pdo->query("SHOW TABLES LIKE 'blocks'");
$hasBlocks = $checkBlocks->rowCount() > 0;

$sql = "SELECT n.*, u.name as author_name, u.id as author_id FROM notes n 
        JOIN users u ON n.author_id = u.id 
        WHERE n.id = ?";

// Engellenen kullanıcının notunu gösterme
if ($hasBlocks && $current_user_id) {
    $sql .= " AND n.author_id NOT IN (
                SELECT blocked_id FROM blocks WHERE blocker_id = ?
            )
            AND n.author_id NOT IN (
                SELECT blocker_id FROM blocks WHERE blocked_id = ?
            )";
}

$stmt = $pdo->prepare($sql);
if ($hasBlocks && $current_user_id) {
    $stmt->execute([$id, $current_user_id, $current_user_id]);
} else {
    $stmt->execute([$id]);
}
$note = $stmt->fetch();

if (!$note) {
    header('Location: notes.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($note['title']); ?> - Notlan</title>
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
            background-color: rgba(0, 0, 0, 0.9);
            overflow: auto;
        }
        .lightbox-content {
            position: relative;
            margin: auto;
            padding: 20px;
            width: 90%;
            max-width: 1200px;
            text-align: center;
        }
        .lightbox-content img {
            max-width: 100%;
            max-height: 90vh;
            object-fit: contain;
            border-radius: 0.5rem;
        }
        .lightbox-close {
            position: absolute;
            top: 20px;
            right: 40px;
            color: #fff;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10000;
            transition: all 0.3s;
        }
        .lightbox-close:hover {
            color: #f0f0f0;
            transform: scale(1.2);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <a href="notes.php" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--dark); text-decoration: none; margin: 1.5rem 0; font-weight: 500; transition: all 0.3s;" onmouseover="this.style.color='var(--primary)'; this.style.transform='translateX(-3px)';" onmouseout="this.style.color='var(--dark)'; this.style.transform='translateX(0)';">
            <i class="fas fa-arrow-left"></i> Geri Dön
        </a>
        
        <div class="card">
            <div class="card-header">
                <h1 style="font-size: 2rem;"><?php echo htmlspecialchars($note['title']); ?></h1>
                <span class="card-badge badge-primary"><?php echo htmlspecialchars(getSubjectDisplay($note['subject'])); ?></span>
            </div>
            <?php if (!empty($note['image_url'])): ?>
                <div style="margin: 1.5rem 0; text-align: center;">
                    <img src="<?php echo htmlspecialchars($note['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($note['title']); ?>" 
                         style="max-width: 100%; height: auto; border-radius: 0.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                </div>
            <?php endif; ?>
            <div class="card-content" style="white-space: pre-wrap; font-size: 1.1rem; line-height: 1.8;">
                <?php echo nl2br(htmlspecialchars($note['content'])); ?>
            </div>
            <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <a href="profile.php?id=<?php echo $note['author_id']; ?>" style="text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-user"></i> <strong><?php echo htmlspecialchars($note['author_name']); ?></strong>
                    </a>
                    <span style="color: var(--secondary);"><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($note['created_at'])); ?></span>
                    <?php if (isLoggedIn() && $note['author_id'] != $_SESSION['user_id']): 
                        // Takip durumunu kontrol et
                        $is_following_author = false;
                        try {
                            $checkStmt = $pdo->query("SHOW TABLES LIKE 'follows'");
                            if ($checkStmt->rowCount() > 0) {
                                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM follows WHERE follower_id = ? AND following_id = ?");
                                $stmt->execute([$_SESSION['user_id'], $note['author_id']]);
                                $is_following_author = $stmt->fetch()['count'] > 0;
                            }
                        } catch (PDOException $e) {}
                    ?>
                        <button type="button" 
                                onclick="toggleFollow(<?php echo $note['author_id']; ?>, this)" 
                                class="btn btn-sm <?php echo $is_following_author ? 'btn-outline' : 'btn-primary'; ?>"
                                data-user-id="<?php echo $note['author_id']; ?>"
                                style="font-size: 0.85rem; padding: 0.4rem 0.8rem;">
                            <i class="fas <?php echo $is_following_author ? 'fa-user-check' : 'fa-user-plus'; ?>"></i>
                            <?php echo $is_following_author ? 'Takipten Çık' : 'Takip Et'; ?>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if (isLoggedIn()): ?>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="like-btn btn btn-sm btn-outline" data-item-type="note" data-item-id="<?php echo $note['id']; ?>">
                        <i class="far fa-heart"></i> <span class="like-count">0</span>
                    </button>
                    <button class="favorite-btn btn btn-sm btn-outline" data-item-type="note" data-item-id="<?php echo $note['id']; ?>">
                        <i class="far fa-star"></i> <span class="favorite-count">0</span>
                    </button>
                    <?php if ($note['author_id'] == $_SESSION['user_id'] || isAdmin()): ?>
                        <button class="btn btn-sm btn-danger" onclick="if(typeof window.deleteNote === 'function') { window.deleteNote(<?php echo $note['id']; ?>); } else { console.error('deleteNote fonksiyonu bulunamadı'); }" title="Sil">
                            <i class="fas fa-trash"></i> Sil
                        </button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Yorumlar Bölümü - Instagram Tarzı -->
        <div class="card" style="margin: 2rem 0;">
            <h2 style="margin-bottom: 1rem; border-bottom: 2px solid var(--primary); padding-bottom: 0.5rem;">
                <i class="fas fa-comments"></i> Yorumlar
            </h2>
            
            <!-- Yorumlar Listesi -->
            <div id="comments-list" style="max-height: 600px; min-height: 200px; overflow-y: auto; overflow-x: hidden; margin-bottom: 1rem; padding-right: 0.5rem; position: relative; scrollbar-width: thin; scrollbar-color: var(--primary) var(--light);">
                <style>
                    #comments-list {
                        max-height: 600px !important;
                        min-height: 200px !important;
                        overflow-y: auto !important;
                        overflow-x: hidden !important;
                    }
                    #comments-list::-webkit-scrollbar {
                        width: 8px;
                    }
                    #comments-list::-webkit-scrollbar-track {
                        background: var(--light);
                        border-radius: 10px;
                    }
                    #comments-list::-webkit-scrollbar-thumb {
                        background: var(--primary);
                        border-radius: 10px;
                        transition: background 0.3s;
                    }
                    #comments-list::-webkit-scrollbar-thumb:hover {
                        background: var(--dark);
                    }
                </style>
                <div id="comments-container" style="display: flex; flex-direction: column; gap: 1rem; min-height: 100%;">
                    <!-- Yorumlar buraya yüklenecek -->
                </div>
            </div>
            
            <!-- Yorum Yapma Formu - En Altta -->
            <?php if (isLoggedIn()): ?>
                <div style="border-top: 1px solid var(--gray); padding-top: 1rem; position: relative; z-index: 1;">
                    <form id="commentForm" onsubmit="return false;" style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                        <div style="display: flex; gap: 0.5rem; align-items: flex-start;">
                            <div style="flex: 1; position: relative; z-index: 2;">
                                <textarea 
                                    id="commentContent" 
                                    name="content" 
                                    placeholder="Yorum ekle..." 
                                    style="width: 100%; min-height: 60px; padding: 0.75rem; border: 1px solid var(--gray); border-radius: 0.5rem; resize: vertical; font-family: inherit; cursor: text; pointer-events: auto; position: relative; z-index: 10;"
                                    rows="2"
                                ></textarea>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 0.5rem; align-items: flex-end;">
                                <label for="commentImage" style="cursor: pointer; padding: 0.5rem 1rem; background: var(--light); border-radius: 0.5rem; display: inline-flex; align-items: center; gap: 0.5rem; border: 1px solid var(--gray); transition: all 0.2s; z-index: 10; position: relative; pointer-events: auto;">
                                    <i class="fas fa-image"></i> Fotoğraf
                                </label>
                                <input type="file" id="commentImage" name="comment_image" accept="image/*" style="display: none;" onchange="if(typeof previewCommentImage === 'function') { previewCommentImage(this); } else { console.error('previewCommentImage fonksiyonu bulunamadı'); }">
                                <button 
                                    type="button" 
                                    id="submitCommentBtn" 
                                    class="btn btn-primary"
                                    style="padding: 0.75rem 1.5rem; cursor: pointer; z-index: 10; position: relative;"
                                    onclick="sendCommentNow(event); return false;"
                                >
                                    <i class="fas fa-paper-plane"></i> Gönder
                                </button>
                            </div>
                        </div>
                        <!-- Fotoğraf Önizleme Alanı -->
                        <div id="commentImagePreview" style="display: none; position: relative; margin-top: 0.5rem; padding: 1rem; background: var(--light); border-radius: 0.5rem; border: 2px dashed var(--gray);">
                            <div id="commentImagePreviewContainer" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">
                                <!-- Önizlemeler buraya eklenecek -->
                            </div>
                        </div>
                    </form>
                </div>
                <script>
                // En basit yorum gönderme fonksiyonu
                function sendCommentNow(e) {
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                    
                    console.log('sendCommentNow çağrıldı');
                    
                    const textarea = document.getElementById('commentContent');
                    const btn = document.getElementById('submitCommentBtn');
                    const noteId = <?php echo $note['id']; ?>;
                    
                    if (!textarea) {
                        alert('Textarea bulunamadı');
                        return false;
                    }
                    
                    const content = textarea.value.trim();
                    const commentImageInput = document.getElementById('commentImage');
                    const commentImageFile = commentImageInput ? commentImageInput.files[0] : null;
                    
                    if (!content && !commentImageFile) {
                        if (window.showAlert) {
                            window.showAlert('Lütfen yorum içeriği veya fotoğraf ekleyin', 'Uyarı', 'warning');
                        } else {
                            alert('Lütfen yorum içeriği veya fotoğraf ekleyin');
                        }
                        return false;
                    }
                    
                    console.log('Yorum gönderiliyor:', content, 'Fotoğraf:', commentImageFile ? commentImageFile.name : 'Yok');
                    
                    const originalText = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    
                    // FormData kullan (fotoğraf için)
                    const formData = new FormData();
                    formData.append('note_id', noteId);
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
                        console.log('Response status:', r.status);
                        const ct = r.headers.get('content-type') || '';
                        console.log('Content-Type:', ct);
                        if (ct.includes('application/json')) {
                            return r.json();
                        } else {
                            console.log('JSON değil, sayfa yenileniyor');
                            window.location.reload();
                            return null;
                        }
                    })
                    .then(data => {
                        console.log('Response data:', data);
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                        if (data && data.success) {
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
                                const container = document.getElementById('commentImagePreviewContainer');
                                if (container) container.innerHTML = '';
                            }
                            if (typeof loadComments === 'function') {
                                loadComments();
                                // Yeni yorum eklendikten sonra en alta kaydır
                                setTimeout(() => {
                                    const list = document.getElementById('comments-list');
                                    if (list) {
                                        list.scrollTop = list.scrollHeight;
                                    }
                                }, 200);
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
                }
                </script>
            <?php else: ?>
                <div style="border-top: 1px solid var(--gray); padding-top: 1rem; text-align: center;">
                    <p style="color: var(--secondary);">
                        Yorum yapmak için <a href="login.php" style="color: var(--primary);">giriş yapın</a>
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
        // Instagram benzeri yorum sistemi
        
        // Yorumları yükle
        function loadComments() {
            fetch(`api/get_comments.php?note_id=<?php echo $note['id']; ?>`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayComments(data.comments);
                    }
                })
                .catch(error => {
                    console.error('Yorum yükleme hatası:', error);
                });
        }
        
        // Yorumları göster
        function displayComments(comments) {
            const container = document.getElementById('comments-container');
            const commentsList = document.getElementById('comments-list');
            
            if (!container || !commentsList) {
                console.error('Yorum container veya list bulunamadı');
                return;
            }
            
            container.innerHTML = '';
            
            if (comments.length === 0) {
                container.innerHTML = '<p style="text-align: center; color: var(--secondary); padding: 2rem;">Henüz yorum yok. İlk yorumu sen yap!</p>';
                // Scroll'u sıfırla
                commentsList.scrollTop = 0;
                return;
            }
            
            comments.forEach(comment => {
                const commentElement = createCommentElement(comment);
                container.appendChild(commentElement);
                
                // Yorum içindeki fotoğraflara event listener ekle
                setTimeout(() => {
                    const images = commentElement.querySelectorAll('img[data-comment-image]');
                    images.forEach(img => {
                        img.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            e.stopImmediatePropagation();
                            const imageUrl = this.getAttribute('data-comment-image');
                            console.log('Fotoğrafa tıklandı (addEventListener), URL:', imageUrl);
                            if (imageUrl && typeof window.openLightbox === 'function') {
                                window.openLightbox(imageUrl);
                            } else {
                                console.error('openLightbox yok veya URL yok');
                                if (imageUrl) window.open(imageUrl, '_blank');
                            }
                            return false;
                        }, true);
                    });
                }, 50);
            });
            
            // Yorumlar yüklendikten sonra scroll'u kontrol et ve en alta kaydır
            setTimeout(() => {
                const containerHeight = container.scrollHeight;
                const listHeight = commentsList.clientHeight;
                
                console.log('Container height:', containerHeight, 'List height:', listHeight);
                
                // Eğer içerik yüksekliği container yüksekliğinden fazlaysa scroll aktif olur
                if (containerHeight > listHeight) {
                    commentsList.style.overflowY = 'auto';
                    // En alta kaydır
                    commentsList.scrollTop = commentsList.scrollHeight;
                } else {
                    commentsList.style.overflowY = 'hidden';
                }
            }, 150);
            
            // Beğeni butonlarını başlat - biraz gecikme ile
            setTimeout(() => {
                // initLikeButtons'ı çağır - bu tüm like-btn butonlarını başlatacak
                if (typeof initLikeButtons === 'function') {
                    initLikeButtons();
                } else if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                } else {
                    console.error('initLikeButtons fonksiyonu bulunamadı');
                }
            }, 300);
        }
        
        // Yorum elementi oluştur
        function createCommentElement(comment) {
            const div = document.createElement('div');
            div.className = 'comment-item';
            div.style.cssText = 'display: flex; gap: 0.75rem; padding: 0.75rem 0; border-bottom: 1px solid var(--light);';
            div.dataset.commentId = comment.id;
            
            const isOwner = <?php echo isLoggedIn() ? 'true' : 'false'; ?> && comment.author_id == <?php echo isLoggedIn() ? $_SESSION['user_id'] : '0'; ?>;
            const isAdmin = <?php echo isAdmin() ? 'true' : 'false'; ?>;
            const canDelete = isOwner || isAdmin;
            
            div.innerHTML = `
                <div style="flex-shrink: 0;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2rem;">
                        ${comment.is_anonymous == 1 ? '?' : (comment.author_name ? comment.author_name.charAt(0).toUpperCase() : '?')}
                    </div>
                </div>
                <div style="flex: 1;">
                    <div style="margin-bottom: 0.25rem;">
                        <strong style="font-size: 0.9rem; margin-right: 0.5rem;">${comment.is_anonymous == 1 ? 'Anonim' : escapeHtml(comment.author_name)}</strong>
                        <span style="color: var(--secondary); font-size: 0.85rem;">${formatDate(comment.created_at)}</span>
                    </div>
                    <div style="white-space: pre-wrap; margin-bottom: 0.5rem; line-height: 1.5;">${escapeHtml(comment.content || '')}</div>
                    ${comment.image_url ? `
                        <div style="margin-bottom: 0.5rem;">
                            ${(() => {
                                try {
                                    const images = JSON.parse(comment.image_url);
                                    if (Array.isArray(images)) {
                                        return images.map((img, idx) => {
                                            const safeUrl = escapeHtml(img);
                                            return `
                                            <img src="${escapeHtml(img)}" alt="Yorum fotoğrafı" 
                                                 data-comment-image="${safeUrl}"
                                                 style="max-width: 100%; max-height: 300px; border-radius: 0.5rem; margin-bottom: 0.5rem; cursor: pointer; object-fit: cover; transition: transform 0.2s; pointer-events: auto; z-index: 10; position: relative;"
                                                 onmouseover="this.style.transform='scale(1.02)'"
                                                 onmouseout="this.style.transform='scale(1)'"
                                                 onclick="console.log('onclick tetiklendi!'); event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); const url = this.getAttribute('data-comment-image'); console.log('URL:', url); if(window.openLightbox) { console.log('openLightbox çağrılıyor'); window.openLightbox(url); } else { console.error('openLightbox yok'); window.open(url, '_blank'); } return false;">
                                        `;
                                        }).join('');
                                    }
                                } catch(e) {}
                                const safeUrl = escapeHtml(comment.image_url);
                                return `<img src="${escapeHtml(comment.image_url)}" alt="Yorum fotoğrafı" 
                                         data-comment-image="${safeUrl}"
                                         style="max-width: 100%; max-height: 300px; border-radius: 0.5rem; margin-bottom: 0.5rem; cursor: pointer; object-fit: cover; transition: transform 0.2s; pointer-events: auto; z-index: 10; position: relative;"
                                         onmouseover="this.style.transform='scale(1.02)'"
                                         onmouseout="this.style.transform='scale(1)'"
                                         onclick="console.log('onclick tetiklendi!'); event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); const url = this.getAttribute('data-comment-image'); console.log('URL:', url); if(window.openLightbox) { console.log('openLightbox çağrılıyor'); window.openLightbox(url); } else { console.error('openLightbox yok'); window.open(url, '_blank'); } return false;">`;
                            })()}
                        </div>
                    ` : ''}
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        ${<?php echo isLoggedIn() ? 'true' : 'false'; ?> ? `
                            <button class="like-btn btn btn-sm btn-outline" data-item-type="comment" data-item-id="${comment.id}" style="padding: 0.25rem 0.5rem; border: 1px solid var(--gray); background: white; color: var(--secondary); cursor: pointer; z-index: 10; position: relative; border-radius: 0.5rem; transition: all 0.2s;">
                                <i class="far fa-heart"></i> <span class="like-count">${comment.likes_count || 0}</span>
                            </button>
                            <button class="btn btn-sm btn-outline" data-reply-btn="${comment.id}" style="padding: 0.25rem 0.5rem; border: none; background: none; color: var(--secondary); cursor: pointer; z-index: 10; position: relative;" onclick="event.stopPropagation(); event.preventDefault(); if(typeof window.showReplyForm === 'function') { window.showReplyForm(${comment.id}); } else { console.error('showReplyForm bulunamadı'); }">
                                <i class="fas fa-reply"></i> Cevap
                            </button>
                        ` : ''}
                        ${canDelete ? `
                            <button class="btn btn-sm btn-danger" style="padding: 0.25rem 0.5rem; border: none; background: none; color: var(--danger); cursor: pointer; z-index: 10; position: relative;" onclick="event.stopPropagation(); if(typeof deleteComment === 'function') { deleteComment(${comment.id}); }">
                                <i class="fas fa-trash"></i>
                            </button>
                        ` : ''}
                    </div>
                    <div id="replies-${comment.id}" style="margin-top: 0.75rem; padding-left: 1rem; border-left: 2px solid var(--light);">
                        ${comment.replies && comment.replies.length > 0 ? comment.replies.map(reply => createReplyElement(reply)).join('') : ''}
                    </div>
                </div>
            `;
            
            return div;
        }
        
        // Cevap elementi oluştur
        function createReplyElement(reply) {
            const isOwner = <?php echo isLoggedIn() ? 'true' : 'false'; ?> && reply.author_id == <?php echo isLoggedIn() ? $_SESSION['user_id'] : '0'; ?>;
            
            // Fotoğraf gösterimi için HTML
            let imageHtml = '';
            if (reply.image_url) {
                try {
                    const images = JSON.parse(reply.image_url);
                    if (Array.isArray(images)) {
                        imageHtml = images.map((img, idx) => {
                            const safeUrl = escapeHtml(img).replace(/'/g, "\\'");
                            return `
                            <img src="${escapeHtml(img)}" alt="Cevap fotoğrafı" 
                                 style="max-width: 100%; max-height: 300px; border-radius: 0.5rem; margin-bottom: 0.5rem; cursor: pointer; object-fit: cover; transition: transform 0.2s;"
                                 onmouseover="this.style.transform='scale(1.02)'"
                                 onmouseout="this.style.transform='scale(1)'"
                                 onclick="event.stopPropagation(); event.preventDefault(); if(window.openLightbox) { window.openLightbox('${safeUrl}'); } else { console.error('openLightbox yok'); window.open('${safeUrl}', '_blank'); } return false;">
                        `;
                        }).join('');
                    }
                } catch(e) {
                    const safeUrl = escapeHtml(reply.image_url);
                    imageHtml = `<img src="${escapeHtml(reply.image_url)}" alt="Cevap fotoğrafı" 
                                 data-comment-image="${safeUrl}"
                                 style="max-width: 100%; max-height: 300px; border-radius: 0.5rem; margin-bottom: 0.5rem; cursor: pointer; object-fit: cover; transition: transform 0.2s; pointer-events: auto; z-index: 10; position: relative;"
                                 onmouseover="this.style.transform='scale(1.02)'"
                                 onmouseout="this.style.transform='scale(1)'"
                                 onclick="console.log('onclick tetiklendi!'); event.stopPropagation(); event.preventDefault(); event.stopImmediatePropagation(); const url = this.getAttribute('data-comment-image'); console.log('URL:', url); if(window.openLightbox) { console.log('openLightbox çağrılıyor'); window.openLightbox(url); } else { console.error('openLightbox yok'); window.open(url, '_blank'); } return false;">`;
                }
            }
            const isAdmin = <?php echo isAdmin() ? 'true' : 'false'; ?>;
            const canDelete = isOwner || isAdmin;
            
            return `
                <div style="display: flex; gap: 0.5rem; padding: 0.5rem 0; border-bottom: 1px solid var(--light);">
                    <div style="flex-shrink: 0;">
                        <div style="width: 30px; height: 30px; border-radius: 50%; background: var(--secondary); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 0.9rem;">
                            ${reply.is_anonymous == 1 ? '?' : (reply.author_name ? reply.author_name.charAt(0).toUpperCase() : '?')}
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <div style="margin-bottom: 0.25rem;">
                            <strong style="font-size: 0.85rem; margin-right: 0.5rem;">${reply.is_anonymous == 1 ? 'Anonim' : escapeHtml(reply.author_name)}</strong>
                            <span style="color: var(--secondary); font-size: 0.8rem;">${formatDate(reply.created_at)}</span>
                        </div>
                        <div style="white-space: pre-wrap; font-size: 0.9rem; line-height: 1.4;">${escapeHtml(reply.content || '')}</div>
                        ${imageHtml ? `<div style="margin-bottom: 0.5rem;">${imageHtml}</div>` : ''}
                        <div style="display: flex; gap: 1rem; margin-top: 0.25rem;">
                            ${<?php echo isLoggedIn() ? 'true' : 'false'; ?> ? `
                                <button class="like-btn btn btn-sm btn-outline" data-item-type="comment" data-item-id="${reply.id}" style="padding: 0.15rem 0.4rem; border: 1px solid var(--gray); background: white; color: var(--secondary); font-size: 0.8rem; cursor: pointer; z-index: 10; position: relative; border-radius: 0.5rem; transition: all 0.2s;">
                                    <i class="far fa-heart"></i> <span class="like-count">${reply.likes_count || 0}</span>
                                </button>
                            ` : ''}
                            ${canDelete ? `
                                <button class="btn btn-sm btn-danger" style="padding: 0.15rem 0.4rem; border: none; background: none; color: var(--danger); font-size: 0.8rem; cursor: pointer; z-index: 10; position: relative;" onclick="event.stopPropagation(); if(typeof deleteComment === 'function') { deleteComment(${reply.id}); }">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Cevap formu göster - global fonksiyon
        window.showReplyForm = function(parentId) {
            const repliesContainer = document.getElementById(`replies-${parentId}`);
            if (!repliesContainer) {
                console.error('Replies container bulunamadı:', parentId);
                return;
            }
            
            const existingForm = repliesContainer.querySelector('.reply-form');
            if (existingForm) {
                existingForm.remove();
                return;
            }
            
            const form = document.createElement('div');
            form.className = 'reply-form';
            form.style.cssText = 'margin-top: 0.5rem; padding: 0.75rem; background: var(--light); border-radius: 0.5rem; position: relative; z-index: 20;';
            form.innerHTML = `
                <form id="reply-form-${parentId}" style="display: flex; gap: 0.5rem; align-items: flex-start;">
                    <div style="flex: 1; position: relative; z-index: 21;">
                        <textarea name="content" id="reply-textarea-${parentId}" required placeholder="Cevap yaz..." style="width: 100%; min-height: 50px; padding: 0.5rem; border: 1px solid var(--gray); border-radius: 0.5rem; resize: vertical; font-family: inherit; font-size: 0.9rem; cursor: text; pointer-events: auto; position: relative; z-index: 21;" rows="2"></textarea>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" style="align-self: flex-end; padding: 0.5rem 1rem; cursor: pointer; z-index: 21; position: relative;" onclick="if(typeof window.sendReplyNow === 'function') { window.sendReplyNow(${parentId}); } else { console.error('sendReplyNow bulunamadı'); }">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            `;
            repliesContainer.appendChild(form);
        };
        
        // Cevap gönderme fonksiyonu
        window.sendReplyNow = function(parentId) {
            const textarea = document.getElementById(`reply-textarea-${parentId}`);
            const btn = document.querySelector(`#reply-form-${parentId} button`);
            
            if (!textarea) {
                alert('Textarea bulunamadı');
                return;
            }
            
            const content = textarea.value.trim();
            if (!content) {
                alert('Lütfen cevap içeriği girin');
                return;
            }
            
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            const formData = new URLSearchParams();
            formData.append('note_id', <?php echo $note['id']; ?>);
            formData.append('parent_id', parentId);
            formData.append('content', content);
            
            fetch('api/add_comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData.toString()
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
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (data && data.success) {
                    loadComments();
                } else if (data && !data.success) {
                    alert(data.message || 'Cevap gönderilirken hata oluştu');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                btn.disabled = false;
                btn.innerHTML = originalText;
                alert('Hata: ' + err.message);
            });
        };
        
        // Cevap gönder - global fonksiyon
        window.submitReply = function(event, parentId) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            const form = event ? event.target : document.querySelector(`#replies-${parentId} form`);
            if (!form) {
                alert('Form bulunamadı');
                return false;
            }
            
            const formData = new FormData(form);
            formData.append('note_id', <?php echo $note['id']; ?>);
            formData.append('parent_id', parentId);
            
            fetch('api/add_comment.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => {
                const contentType = response.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    return response.json();
                } else {
                    window.location.reload();
                    return null;
                }
            })
            .then(data => {
                if (data && data.success) {
                    loadComments();
                } else if (data && !data.success) {
                    alert(data.message || 'Cevap gönderilirken hata oluştu');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu');
            });
            
            return false;
        };
        
        // Yorum sil - global fonksiyon
        window.deleteComment = async function(commentId) {
            if (!commentId) return;
            
            // Custom confirm modal kullan
            let confirmed = false;
            if (window.showConfirm) {
                confirmed = await window.showConfirm('Bu yorumu silmek istediğinize emin misiniz?', 'Yorumu Sil');
            } else {
                confirmed = confirm('Bu yorumu silmek istediğinize emin misiniz?');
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
                        window.showAlert(data.message || 'Yorum silinirken hata oluştu', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Yorum silinirken hata oluştu');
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
        
        // Takip fonksiyonu (global)
        window.toggleFollow = async function(userId, buttonElement) {
            if (!userId || !buttonElement) {
                if (window.showAlert) {
                    await window.showAlert('Bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Bir hata oluştu.');
                }
                return;
            }
            
            const isFollowing = buttonElement.classList.contains('btn-outline');
            const originalText = buttonElement.innerHTML;
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
            
            try {
                const response = await fetch('api/toggle_follow.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ user_id: userId })
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Non-JSON response:', text);
                    throw new Error('Sunucudan geçersiz yanıt alındı');
                }
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.is_following) {
                        buttonElement.classList.remove('btn-primary');
                        buttonElement.classList.add('btn-outline');
                        buttonElement.innerHTML = '<i class="fas fa-user-check"></i> Takipten Çık';
                    } else {
                        buttonElement.classList.remove('btn-outline');
                        buttonElement.classList.add('btn-primary');
                        buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Takip Et';
                    }
                } else {
                    if (window.showAlert) {
                        await window.showAlert(data.message || 'Bir hata oluştu', 'Hata', 'error');
                    } else {
                        alert(data.message || 'Bir hata oluştu');
                    }
                    buttonElement.innerHTML = originalText;
                }
            } catch (error) {
                console.error('Error:', error);
                const errorMessage = error.message || 'Bir hata oluştu';
                if (window.showAlert) {
                    await window.showAlert(errorMessage, 'Hata', 'error');
                } else {
                    alert(errorMessage);
                }
                buttonElement.innerHTML = originalText;
            } finally {
                buttonElement.disabled = false;
            }
        };
        
        // Yardımcı fonksiyonlar
        function escapeHtml(text) {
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
        
        // Lightbox fonksiyonları
        window.openLightbox = function(imageUrl) {
            console.log('Lightbox açılıyor:', imageUrl);
            const lightbox = document.getElementById('lightbox');
            const lightboxImg = document.getElementById('lightbox-img');
            
            if (!lightbox) {
                console.error('Lightbox elementi bulunamadı!');
                alert('Lightbox elementi bulunamadı!');
                return;
            }
            
            if (!lightboxImg) {
                console.error('Lightbox img elementi bulunamadı!');
                alert('Lightbox img elementi bulunamadı!');
                return;
            }
            
            if (!imageUrl || imageUrl === '') {
                console.error('Geçersiz resim URL:', imageUrl);
                return;
            }
            
            console.log('Lightbox açılıyor, URL:', imageUrl);
            lightboxImg.src = imageUrl;
            lightbox.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Resim yüklendikten sonra merkeze al
            lightboxImg.onload = function() {
                console.log('Lightbox resmi yüklendi:', imageUrl);
            };
            
            lightboxImg.onerror = function() {
                console.error('Lightbox resmi yüklenemedi:', imageUrl);
                if (window.showAlert) {
                    window.showAlert('Resim yüklenemedi', 'Hata', 'error');
                } else {
                    alert('Resim yüklenemedi');
                }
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
        
        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            loadComments();
            
            // Lightbox event listener'ları
            const lightbox = document.getElementById('lightbox');
            const lightboxClose = document.getElementById('lightbox-close');
            const lightboxContent = document.querySelector('.lightbox-content');
            
            if (lightbox) {
                lightbox.addEventListener('click', function(e) {
                    if (e.target === lightbox) {
                        window.closeLightbox();
                    }
                });
            }
            
            if (lightboxClose) {
                lightboxClose.addEventListener('click', function(e) {
                    e.stopPropagation();
                    window.closeLightbox();
                });
            }
            
            if (lightboxContent) {
                lightboxContent.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
            
            // ESC tuşu ile kapat
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const lightbox = document.getElementById('lightbox');
                    if (lightbox && lightbox.style.display === 'block') {
                        window.closeLightbox();
                    }
                }
            });
            
            // Yorum fotoğraflarına tıklama event delegation
            document.addEventListener('click', function(e) {
                if (e.target && e.target.classList.contains('comment-image-clickable')) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    const imageUrl = e.target.getAttribute('data-image-url');
                    console.log('Yorum fotoğrafına tıklandı, URL:', imageUrl);
                    console.log('openLightbox fonksiyonu var mı?', typeof window.openLightbox);
                    
                    if (imageUrl) {
                        if (typeof window.openLightbox === 'function') {
                            console.log('openLightbox çağrılıyor...');
                            window.openLightbox(imageUrl);
                        } else {
                            console.error('openLightbox fonksiyonu bulunamadı!');
                            window.open(imageUrl, '_blank');
                        }
                    } else {
                        console.error('imageUrl bulunamadı!');
                    }
                    return false;
                }
            }, true); // Capture phase'de dinle
            
            // Enter tuşu ile gönder (Shift+Enter ile yeni satır)
            const contentInput = document.getElementById('commentContent');
            if (contentInput) {
                contentInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        if (typeof window.sendComment === 'function') {
                            window.sendComment();
                        }
                    }
                });
            }
        });
        
        // Global değişkenler
        let commentImageFile = null;
        
        // Fotoğraf önizleme fonksiyonu
        window.previewCommentImage = function(input) {
            const previewContainer = document.getElementById('commentImagePreviewContainer');
            const previewDiv = document.getElementById('commentImagePreview');
            
            if (input.files && input.files[0]) {
                commentImageFile = input.files[0]; // Tek fotoğraf
                if (previewContainer && previewDiv) {
                    previewContainer.innerHTML = ''; // Önceki önizlemeleri temizle
                    previewDiv.style.display = 'block';
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const previewItem = document.createElement('div');
                        previewItem.style.position = 'relative';
                        previewItem.innerHTML = `
                            <img src="${e.target.result}" alt="Önizleme" style="width: 100%; height: 150px; object-fit: cover; border-radius: 0.5rem; border: 2px solid var(--primary); cursor: pointer;" onclick="if(typeof window.openLightbox === 'function') { window.openLightbox('${e.target.result}'); }">
                            <button type="button" onclick="removeCommentImage()" style="position: absolute; top: -10px; right: -10px; background: var(--danger); color: white; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; font-size: 18px; font-weight: bold; box-shadow: 0 2px 6px rgba(0,0,0,0.3); z-index: 10; pointer-events: auto;">×</button>
                        `;
                        previewContainer.appendChild(previewItem);
                    };
                    reader.readAsDataURL(input.files[0]);
                    console.log('Fotoğraf seçildi:', input.files[0].name, 'Boyut:', (input.files[0].size / 1024).toFixed(2) + ' KB');
                }
            } else {
                console.log('Fotoğraf seçilmedi');
                commentImageFile = null;
                if (previewDiv) {
                    previewDiv.style.display = 'none';
                }
            }
        };
        
        // Global fotoğraf kaldırma fonksiyonu
        window.removeCommentImage = function() {
            commentImageFile = null;
            const commentImageInput = document.getElementById('commentImage');
            const commentImagePreview = document.getElementById('commentImagePreview');
            if (commentImageInput) {
                commentImageInput.value = '';
            }
            if (commentImagePreview) {
                commentImagePreview.style.display = 'none';
                const container = document.getElementById('commentImagePreviewContainer');
                if (container) container.innerHTML = '';
            }
        };
        
        // deleteNote fonksiyonu main.js'de tanımlı, burada sadece alias oluşturuyoruz
        // Eğer main.js yüklenmemişse fallback fonksiyon
        if (typeof window.deleteNote !== 'function') {
            window.deleteNote = async function(noteId) {
                if (!noteId) {
                    console.error('deleteNote: noteId gerekli');
                    return false;
                }
                
                console.log('deleteNote çağrıldı, noteId:', noteId);
                
                // Önce modal'ın yüklendiğinden emin ol
                if (!document.getElementById('customConfirmModal')) {
                    console.error('Confirm modal bulunamadı, notifications.js yüklenmiş mi?');
                    // Fallback: native confirm kullan
                    if (!confirm('Bu notu silmek istediğinize emin misiniz?')) {
                        return false;
                    }
                } else {
                    // Custom confirm modal kullan - Promise döndürüyor
                    let confirmed = false;
                    try {
                        if (typeof window.showConfirm === 'function') {
                            console.log('showConfirm kullanılıyor');
                            confirmed = await window.showConfirm('Bu notu silmek istediğinize emin misiniz?', 'Not Sil');
                            console.log('showConfirm sonucu:', confirmed);
                        } else {
                            console.log('showConfirm fonksiyonu yok, native confirm kullanılıyor');
                            confirmed = confirm('Bu notu silmek istediğinize emin misiniz?');
                        }
                    } catch (error) {
                        console.error('Confirm hatası:', error);
                        confirmed = confirm('Bu notu silmek istediğinize emin misiniz?');
                    }
                    
                    console.log('Onay durumu:', confirmed);
                    
                    if (!confirmed) {
                        console.log('Kullanıcı iptal etti');
                        return false; // İptal edildi, hiçbir şey yapma
                    }
                }
                
                console.log('Silme işlemi başlıyor...');
                
                try {
                    const response = await fetch('api/delete_note.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `note_id=${noteId}`
                    });
                    
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    
                    const data = await response.json();
                    console.log('Silme yanıtı:', data);
                    
                    if (data.success) {
                        if (typeof window.showAlert === 'function') {
                            await window.showAlert('Notu başarıyla sildiniz', 'Başarılı', 'success');
                        } else {
                            alert('Notu başarıyla sildiniz');
                        }
                        setTimeout(() => {
                            window.location.href = 'notes.php';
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
        }
        
        // Sayfa yüklendiğinde butonları başlat
        document.addEventListener('DOMContentLoaded', function() {
            // Social.js yüklendikten sonra butonları başlat
            setTimeout(function() {
                if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                }
                if (typeof window.initFavoriteButtons === 'function') {
                    window.initFavoriteButtons();
                }
            }, 100);
        });
        
        // Eğer DOM zaten yüklendiyse hemen başlat
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(function() {
                if (typeof window.initLikeButtons === 'function') {
                    window.initLikeButtons();
                }
                if (typeof window.initFavoriteButtons === 'function') {
                    window.initFavoriteButtons();
                }
            }, 100);
        }
    </script>
</body>
</html>

