// Beğenme ve Favorileme Sistemi

// Sayfa yüklendiğinde çalıştır
(function() {
    function init() {
        // Beğenme butonlarını başlat
        initLikeButtons();
        
        // Favorileme butonlarını başlat
        initFavoriteButtons();
        
        // Bildirimleri yükle
        if (document.getElementById('notificationBadge')) {
            loadNotifications();
            // 30 saniyede bir güncelle
            setInterval(loadNotifications, 30000);
        }
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        // DOM zaten yüklendi
        init();
    }
})();

// Event delegation kullanarak tüm beğeni butonlarını yakala
var likeButtonHandlerAttached = false;

function initLikeButtons() {
    // Event delegation ile tüm .like-btn tıklamalarını yakala
    if (!likeButtonHandlerAttached) {
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.like-btn');
            if (!btn) return;
            
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            const itemType = btn.dataset.itemType || btn.getAttribute('data-item-type');
            const itemId = btn.dataset.itemId || btn.getAttribute('data-item-id');
            
            console.log('Beğeni butonuna tıklandı:', {itemType, itemId, btn: btn});
            
            if (itemType && itemId) {
                if (typeof window.toggleLike === 'function') {
                    window.toggleLike(itemType, itemId, btn);
                } else {
                    console.error('toggleLike fonksiyonu bulunamadı');
                }
            } else {
                console.error('Beğeni butonu eksik veri:', {itemType, itemId, dataset: btn.dataset});
            }
        }, true); // Capture phase kullan
        
        likeButtonHandlerAttached = true;
    }
    
    // Mevcut tüm butonların durumunu yükle
    document.querySelectorAll('.like-btn').forEach(btn => {
        const itemType = btn.dataset.itemType || btn.getAttribute('data-item-type');
        const itemId = btn.dataset.itemId || btn.getAttribute('data-item-id');
        
        if (itemType && itemId) {
            // Eğer zaten yüklenmişse tekrar yükleme
            if (btn.hasAttribute('data-status-loaded')) {
                return;
            }
            btn.setAttribute('data-status-loaded', 'true');
            
            if (typeof window.loadLikeStatus === 'function') {
                window.loadLikeStatus(itemType, itemId, btn);
            }
        }
    });
}

// Global scope'a ekle
window.initLikeButtons = initLikeButtons;

function initFavoriteButtons() {
    document.querySelectorAll('.favorite-btn').forEach(btn => {
        // Önce mevcut event listener'ları temizle
        const newBtn = btn.cloneNode(true);
        btn.parentNode.replaceChild(newBtn, btn);
        
        newBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            const itemType = this.dataset.itemType || this.getAttribute('data-item-type');
            const itemId = this.dataset.itemId || this.getAttribute('data-item-id');
            console.log('Favori butonuna tıklandı:', {itemType, itemId, btn: this});
            if (itemType && itemId) {
                if (typeof window.toggleFavorite === 'function') {
                    window.toggleFavorite(itemType, itemId, this);
                } else if (typeof toggleFavorite === 'function') {
                    toggleFavorite(itemType, itemId, this);
                } else {
                    console.error('toggleFavorite fonksiyonu bulunamadı');
                }
            } else {
                console.error('Favori butonu eksik veri:', {itemType, itemId});
            }
        });
        
        // Mevcut durumu yükle
        const itemType = newBtn.dataset.itemType || newBtn.getAttribute('data-item-type');
        const itemId = newBtn.dataset.itemId || newBtn.getAttribute('data-item-id');
        if (itemType && itemId) {
            if (typeof window.loadFavoriteStatus === 'function') {
                window.loadFavoriteStatus(itemType, itemId, newBtn);
            } else if (typeof loadFavoriteStatus === 'function') {
                loadFavoriteStatus(itemType, itemId, newBtn);
            }
        }
    });
}

// Global scope'a ekle
window.initFavoriteButtons = initFavoriteButtons;
window.loadFavoriteStatus = loadFavoriteStatus;

function toggleLike(itemType, itemId, btn) {
    if (!btn) {
        console.error('toggleLike: btn is null');
        return;
    }
    
    console.log('toggleLike çağrıldı:', {itemType, itemId, btn});
    
    // Butonu devre dışı bırak (çift tıklamayı önle)
    btn.disabled = true;
    
    fetch('api/toggle_like.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `item_type=${encodeURIComponent(itemType)}&item_id=${encodeURIComponent(itemId)}`
    })
    .then(response => {
        console.log('Response status:', response.status, response.statusText);
        if (!response.ok) {
            return response.text().then(text => {
                console.error('HTTP error response:', text);
                throw new Error('HTTP error! status: ' + response.status);
            });
        }
        return response.text().then(text => {
            console.log('Response text:', text);
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('JSON parse hatası:', e, 'Text:', text);
                throw new Error('Geçersiz JSON yanıtı: ' + text.substring(0, 100));
            }
        });
    })
    .then(data => {
        console.log('toggleLike response:', data);
        if (data && data.success) {
            updateLikeButton(btn, data.liked, data.count);
        } else {
            console.error('Beğeni hatası:', data);
            alert(data?.message || 'Beğeni işlemi başarısız');
        }
    })
    .catch(error => {
        console.error('toggleLike Error:', error);
        alert('Bir hata oluştu: ' + error.message);
    })
    .finally(() => {
        // Butonu tekrar etkinleştir
        btn.disabled = false;
    });
}

// Global scope'a ekle
window.toggleLike = toggleLike;

function loadLikeStatus(itemType, itemId, btn) {
    fetch(`api/get_likes.php?item_type=${itemType}&item_id=${itemId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateLikeButton(btn, data.liked, data.count);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Global scope'a ekle
window.loadLikeStatus = loadLikeStatus;

function updateLikeButton(btn, liked, count) {
    if (!btn) {
        console.error('updateLikeButton: btn is null');
        return;
    }
    
    const icon = btn.querySelector('i');
    const countSpan = btn.querySelector('.like-count');
    
    console.log('updateLikeButton çağrıldı:', {liked, count, btn: btn});
    
    if (icon) {
        if (liked) {
            icon.classList.remove('far');
            icon.classList.add('fas');
            btn.classList.add('liked');
            // Yorum beğeni butonları için yeşil renk
            if (btn.dataset.itemType === 'comment') {
                btn.style.color = '#10b981';
                btn.style.borderColor = '#10b981';
            } else {
                btn.style.color = '';
                btn.style.borderColor = '';
            }
        } else {
            icon.classList.remove('fas');
            icon.classList.add('far');
            btn.classList.remove('liked');
            // Yorum beğeni butonları için varsayılan renk
            if (btn.dataset.itemType === 'comment') {
                btn.style.color = '';
                btn.style.borderColor = '';
            }
        }
    }
    
    if (countSpan) {
        const newCount = count !== undefined && count !== null ? count : 0;
        countSpan.textContent = newCount;
        console.log('Beğeni sayısı güncellendi:', newCount);
    } else {
        console.error('updateLikeButton: .like-count elementi bulunamadı');
    }
}

// Global scope'a ekle
window.updateLikeButton = updateLikeButton;

function toggleFavorite(itemType, itemId, btn) {
    fetch('api/toggle_favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `item_type=${itemType}&item_id=${itemId}`
    })
    .then(response => {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
    })
    .then(data => {
        if (data.success) {
            updateFavoriteButton(btn, data.favorited, data.count);
        } else {
            console.error('Toggle favorite error:', data.message);
        }
    })
    .catch(error => {
        console.error('Toggle favorite error:', error);
        alert('Bir hata oluştu: ' + error.message);
    });
}

// Global scope'a ekle
window.toggleFavorite = toggleFavorite;

function loadFavoriteStatus(itemType, itemId, btn) {
    Promise.all([
        fetch(`api/get_favorite_status.php?item_type=${itemType}&item_id=${itemId}`),
        fetch(`api/get_favorite_count.php?item_type=${itemType}&item_id=${itemId}`)
    ])
    .then(responses => Promise.all(responses.map(r => r.json())))
    .then(([statusData, countData]) => {
        if (statusData.success && countData.success) {
            updateFavoriteButton(btn, statusData.favorited, countData.count);
        }
    })
    .catch(error => console.error('Error:', error));
}

function updateFavoriteButton(btn, favorited, count) {
    if (!btn) return;
    
    const icon = btn.querySelector('i');
    const countSpan = btn.querySelector('.favorite-count');
    
    if (icon) {
        if (favorited) {
            icon.classList.remove('far');
            icon.classList.add('fas');
            btn.classList.add('favorited');
        } else {
            icon.classList.remove('fas');
            icon.classList.add('far');
            btn.classList.remove('favorited');
        }
    }
    
    if (countSpan) {
        countSpan.textContent = count !== undefined && count !== null ? count : 0;
    }
}

function loadNotifications() {
    fetch('api/get_notifications.php?unread_only=1')
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP error! status: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.success !== undefined && data.success) {
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                const count = parseInt(data.unread_count) || 0;
                console.log('Bildirim sayısı:', count, 'Veri:', data);
                if (count > 0) {
                    badge.style.display = 'block';
                } else {
                    badge.style.display = 'none';
                }
            } else {
                console.warn('notificationBadge elementi bulunamadı');
            }
        } else {
            console.error('API başarısız:', data);
        }
    })
    .catch(error => {
        console.error('Bildirim yükleme hatası:', error);
    });
}

// Notification dropdown
function loadNotificationDropdown() {
    const dropdown = document.getElementById('notificationDropdown');
    const list = document.getElementById('notificationList');
    
    if (!dropdown || !list) return;
    
    fetch('api/get_notifications.php')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.notifications) {
            if (data.notifications.length === 0) {
                list.innerHTML = `
                    <div style="padding: 3rem 2rem; text-align: center; color: var(--secondary);">
                        <i class="fas fa-bell-slash" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
                        <p style="margin: 0;">Bildiriminiz yok</p>
                    </div>
                `;
            } else {
                list.innerHTML = data.notifications.slice(0, 10).map(notif => {
                    const date = new Date(notif.created_at);
                    const now = new Date();
                    const diff = now - date;
                    const seconds = Math.floor(diff / 1000);
                    const minutes = Math.floor(seconds / 60);
                    const hours = Math.floor(minutes / 60);
                    const days = Math.floor(hours / 24);
                    
                    let timeAgo = '';
                    if (days == 0) {
                        if (hours == 0) {
                            timeAgo = minutes + ' dk önce';
                        } else {
                            timeAgo = hours + ' sa önce';
                        }
                    } else if (days < 7) {
                        timeAgo = days + ' gün önce';
                    } else {
                        timeAgo = date.toLocaleDateString('tr-TR', { day: '2-digit', month: 'short' });
                    }
                    
                    // Bildirim linkini belirle
                    let notificationUrl = '#';
                    if (notif.item_type && notif.item_id) {
                        switch (notif.item_type) {
                            case 'note':
                                notificationUrl = 'note_detail.php?id=' + notif.item_id;
                                break;
                            case 'pdf':
                                notificationUrl = 'pdfs.php';
                                break;
                            case 'exam':
                                notificationUrl = 'exam_detail.php?id=' + notif.item_id;
                                break;
                            case 'forum_post':
                                notificationUrl = 'forum_post.php?id=' + notif.item_id;
                                break;
                            case 'project':
                                notificationUrl = 'projects.php';
                                break;
                            case 'comment':
                                // Comment için parent item bilgisi varsa kullan
                                if (notif.parent_post_id) {
                                    notificationUrl = 'forum_post.php?id=' + notif.parent_post_id + '#comment-' + notif.item_id;
                                } else if (notif.parent_note_id) {
                                    notificationUrl = 'note_detail.php?id=' + notif.parent_note_id + '#comment-' + notif.item_id;
                                } else if (notif.parent_exam_id) {
                                    notificationUrl = 'exam_detail.php?id=' + notif.parent_exam_id + '#comment-' + notif.item_id;
                                } else if (notif.parent_pdf_id) {
                                    notificationUrl = 'pdfs.php#comment-' + notif.item_id;
                                }
                                break;
                        }
                    }
                    
                    // İkon ve renk belirle
                    let icon = 'fa-bell';
                    let iconColor = '#667eea';
                    let iconBg = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                    if (notif.type) {
                        switch (notif.type) {
                            case 'like': 
                                icon = 'fa-heart'; 
                                iconColor = '#fa709a';
                                iconBg = 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)';
                                break;
                            case 'comment': 
                                icon = 'fa-comment'; 
                                iconColor = '#4facfe';
                                iconBg = 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)';
                                break;
                            case 'favorite': 
                                icon = 'fa-star'; 
                                iconColor = '#fee140';
                                iconBg = 'linear-gradient(135deg, #fee140 0%, #fa709a 100%)';
                                break;
                            case 'reply': 
                                icon = 'fa-reply'; 
                                iconColor = '#30cfd0';
                                iconBg = 'linear-gradient(135deg, #30cfd0 0%, #330867 100%)';
                                break;
                            default: 
                                icon = 'fa-bell';
                                iconColor = '#667eea';
                                iconBg = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                        }
                    }
                    
                    return `
                        <div class="notification-dropdown-item" 
                             data-notif-id="${notif.id}" 
                             data-url="${notificationUrl}"
                             data-read="${notif.is_read ? '1' : '0'}"
                             style="padding: 1.25rem; margin: 0.5rem; border-radius: 15px; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.05); cursor: pointer; transition: all 0.3s; transform: scale(1);" 
                             onmouseover="this.style.transform='scale(1.02)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.05)';"
                             onclick="if(event.target.closest('button')) return; const url = this.dataset.url; if(url && url !== '#') { window.location.href = url; } else { if(typeof markReadNotification === 'function') { markReadNotification(${notif.id}, null); } }">
                            <div style="display: flex; gap: 1rem;">
                                <div style="width: 48px; height: 48px; border-radius: 50%; background: ${iconBg}; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.15); font-size: 1.2rem;">
                                    <i class="fas ${icon}"></i>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: start; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.25rem;">
                                        <strong style="display: block; color: var(--dark); font-size: 1rem; font-weight: 600;">${escapeHtml(notif.title).replace(/note beğenildi/g, 'Not beğenildi').replace(/note/g, 'Not')}</strong>
                                        ${notif.is_read ? '<i class="fas fa-check" style="color: #10b981; font-size: 0.75rem; flex-shrink: 0; margin-top: 0.25rem; opacity: 0.7;"></i>' : '<div style="width: 10px; height: 10px; background: ' + iconColor + '; border-radius: 50%; flex-shrink: 0; margin-top: 0.25rem; animation: pulse 2s infinite; box-shadow: 0 0 8px ' + iconColor + ';"></div>'}
                                    </div>
                                    <p style="margin: 0.5rem 0 0 0; color: var(--secondary); font-size: 0.9rem; line-height: 1.5; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">${escapeHtml(notif.message)}</p>
                                    <small style="color: var(--gray-dark); font-size: 0.8rem; display: flex; align-items: center; gap: 0.5rem; margin-top: 0.75rem; font-weight: 500;">
                                        <i class="fas fa-clock" style="opacity: 0.6;"></i> ${timeAgo}
                                    </small>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }
    })
    .catch(error => {
        console.error('Bildirim dropdown yükleme hatası:', error);
        list.innerHTML = `
            <div style="padding: 2rem; text-align: center; color: var(--danger);">
                <i class="fas fa-exclamation-circle"></i>
                <p>Bildirimler yüklenirken hata oluştu</p>
            </div>
        `;
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Mark notification as read (for dropdown)
function markReadNotification(id, buttonElement) {
    if (!id) return;
    
    fetch('api/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `notification_id=${id}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
        // Update dropdown item
        const dropdownItem = document.querySelector(`.notification-dropdown-item[data-notif-id="${id}"]`);
        if (dropdownItem) {
            dropdownItem.style.background = '';
            const dot = dropdownItem.querySelector('div[style*="width: 8px"]');
            if (dot) dot.remove();
        }
        
        // Update profile page if open
        const profileItem = document.querySelector(`.notification-item[data-notif-id="${id}"]`);
        if (profileItem) {
            profileItem.style.background = 'var(--light)';
            profileItem.style.borderLeftColor = 'var(--gray)';
            const btn = profileItem.querySelector('.mark-read-btn');
            if (btn) btn.remove();
            const dot = profileItem.querySelector('div[style*="position: absolute"]');
            if (dot) dot.remove();
        }
        
        // Reload notifications
        loadNotifications();
        loadNotificationDropdown();
    }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Initialize notification dropdown
function initNotificationDropdown() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const closeBtn = document.getElementById('closeNotificationDropdown');
    
    if (!notificationBtn || !notificationDropdown) {
        // Retry if elements not ready
        setTimeout(initNotificationDropdown, 100);
        return;
    }
    
    let isDropdownOpen = false;
    
    // Add click event to button
    notificationBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        
        console.log('Bildirim butonuna tıklandı, mevcut durum:', isDropdownOpen);
        
        // Toggle dropdown
        if (!isDropdownOpen) {
            console.log('Dropdown açılıyor');
            
            // Dropdown'ı fixed position yap ve z-index'i artır
            notificationDropdown.style.position = 'fixed';
            notificationDropdown.style.zIndex = '10000';
            
            // Butonun konumunu al
            const rect = notificationBtn.getBoundingClientRect();
            const dropdownWidth = notificationDropdown.offsetWidth || 400;
            const dropdownHeight = notificationDropdown.offsetHeight || 500;
            
            // Dropdown'ı butonun altına yerleştir
            notificationDropdown.style.top = (rect.bottom + 10) + 'px';
            notificationDropdown.style.right = (window.innerWidth - rect.right) + 'px';
            notificationDropdown.style.left = 'auto';
            notificationDropdown.style.bottom = 'auto';
            
            // Eğer ekranın altına taşarsa yukarıdan göster
            if (rect.bottom + dropdownHeight + 10 > window.innerHeight) {
                notificationDropdown.style.top = 'auto';
                notificationDropdown.style.bottom = (window.innerHeight - rect.top + 10) + 'px';
            }
            
            // Eğer sağa taşarsa sola hizala
            if (rect.right - dropdownWidth < 0) {
                notificationDropdown.style.right = '10px';
            }
            
            notificationDropdown.style.display = 'block';
            isDropdownOpen = true;
            
            // Load notifications after a small delay to ensure dropdown is visible
            setTimeout(function() {
                if (typeof loadNotificationDropdown === 'function') {
                    loadNotificationDropdown();
                } else {
                    console.error('loadNotificationDropdown fonksiyonu bulunamadı');
                }
            }, 50);
        } else {
            console.log('Dropdown kapatılıyor');
            notificationDropdown.style.display = 'none';
            isDropdownOpen = false;
        }
        
        return false;
    }, true); // Use capture phase
    
    // Close button
    if (closeBtn) {
        closeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            notificationDropdown.style.display = 'none';
            isDropdownOpen = false;
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        // Only close if dropdown is open and click is outside
        if (isDropdownOpen && notificationBtn && notificationDropdown) {
            const clickedElement = e.target;
            const isClickInsideButton = notificationBtn.contains(clickedElement) || notificationBtn === clickedElement;
            const isClickInsideDropdown = notificationDropdown.contains(clickedElement) || notificationDropdown === clickedElement;
            
            if (!isClickInsideButton && !isClickInsideDropdown) {
                console.log('Dışarı tıklandı, dropdown kapatılıyor');
                notificationDropdown.style.display = 'none';
                isDropdownOpen = false;
            }
        }
    });
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNotificationDropdown);
} else {
    // DOM already loaded
    initNotificationDropdown();
}

