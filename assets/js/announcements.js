// Site Uyarıları Sistemi
document.addEventListener('DOMContentLoaded', function() {
    const announcementBtn = document.getElementById('announcementBtn');
    const announcementBadge = document.getElementById('announcementBadge');
    
    if (!announcementBtn) return;
    
    // ESC tuşu ile modal kapatmayı engelle - GLOBAL EVENT LISTENER
    const escHandler = function(e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            const modal = document.getElementById('announcementsModal');
            if (modal && (modal.style.display === 'flex' || modal.classList.contains('active'))) {
                // ESC tuşu ile kapatmayı engelle - sadece butonlarla kapanacak
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }
        }
    };
    
    // Capture phase'de dinle - diğer handler'lardan önce çalışsın
    document.addEventListener('keydown', escHandler, true);
    
    // Site uyarılarını kontrol et ve göster
    checkAnnouncements();
    
    // Her 30 saniyede bir kontrol et
    setInterval(checkAnnouncements, 30000);
    
    // Butona tıklanınca uyarıları göster
    announcementBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        showAnnouncements();
    });
    
    function checkAnnouncements() {
        fetch('api/get_announcements.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.announcements && data.announcements.length > 0) {
                    if (announcementBadge) {
                        announcementBadge.style.display = 'block';
                    }
                } else {
                    if (announcementBadge) {
                        announcementBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => {
                console.error('Check announcements error:', error);
            });
    }
    
    function showAnnouncements() {
        fetch('api/get_announcements.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.announcements && data.announcements.length > 0) {
                    displayAnnouncementsModal(data.announcements);
                } else {
                    if (window.showAlert) {
                        window.showAlert('Yeni site uyarısı bulunmuyor.', 'Bilgi', 'info');
                    } else {
                        alert('Yeni site uyarısı bulunmuyor.');
                    }
                }
            })
            .catch(error => {
                console.error('Get announcements error:', error);
                if (window.showAlert) {
                    window.showAlert('Uyarılar yüklenirken bir hata oluştu.', 'Hata', 'error');
                } else {
                    alert('Uyarılar yüklenirken bir hata oluştu.');
                }
            });
    }
    
    function displayAnnouncementsModal(announcements) {
        // Modal oluştur
        let modal = document.getElementById('announcementsModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'announcementsModal';
            modal.className = 'custom-modal';
            modal.style.cssText = 'display: none; position: fixed; z-index: 10001; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); align-items: center; justify-content: center;';
            document.body.appendChild(modal);
        }
        
        const typeColors = {
            'info': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
            'success': 'linear-gradient(135deg, #51cf66 0%, #40c057 100%)',
            'warning': 'linear-gradient(135deg, #ffc107 0%, #ff9800 100%)',
            'danger': 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)'
        };
        
        const typeIcons = {
            'info': 'fa-info-circle',
            'success': 'fa-check-circle',
            'warning': 'fa-exclamation-triangle',
            'danger': 'fa-times-circle'
        };
        
        let announcementsHTML = '';
        announcements.forEach((ann, index) => {
            const color = typeColors[ann.type] || typeColors['info'];
            const icon = typeIcons[ann.type] || typeIcons['info'];
            
            announcementsHTML += `
                <div class="announcement-item" data-id="${ann.id}" style="background: white; border-radius: 15px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: none;">
                    <div style="display: flex; align-items: flex-start; gap: 1rem;">
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: ${color}; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; flex-shrink: 0;">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div style="flex: 1;">
                            <h3 style="margin: 0 0 0.5rem 0; color: var(--dark); font-size: 1.1rem;">${escapeHtml(ann.title)}</h3>
                            <p style="margin: 0; color: var(--secondary); line-height: 1.6; white-space: pre-wrap;">${escapeHtml(ann.message)}</p>
                            <small style="color: var(--secondary); display: block; margin-top: 0.5rem;">
                                <i class="fas fa-calendar"></i> ${formatDate(ann.created_at)}
                            </small>
                        </div>
                        <button onclick="event.stopPropagation(); markAnnouncementViewed(${ann.id}, this);" style="background: none; border: none; color: var(--secondary); font-size: 1.25rem; cursor: pointer; padding: 0.25rem; transition: color 0.2s; z-index: 10; position: relative;" title="Kapat">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        
        const modalContent = document.createElement('div');
        modalContent.className = 'announcements-modal-content';
        modalContent.style.cssText = 'background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-radius: 1rem; padding: 2rem; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.15); position: relative; pointer-events: auto; border: none;';
        modalContent.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid var(--gray);">
                <h2 style="margin: 0; display: flex; align-items: center; gap: 0.5rem; color: var(--dark);">
                    <i class="fas fa-bullhorn" style="color: var(--warning);"></i>
                    <span>Site Uyarıları</span>
                </h2>
                <button id="closeAnnouncementsModalBtn" style="background: none; border: none; color: var(--secondary); font-size: 1.5rem; cursor: pointer; padding: 0.25rem; transition: color 0.2s; z-index: 10; position: relative; pointer-events: auto;" title="Kapat">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="announcementsList" style="pointer-events: auto;">
                ${announcementsHTML}
            </div>
            <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 2px solid var(--gray); text-align: center;">
                <button id="closeAnnouncementsModalBtn2" class="btn btn-primary" style="width: 100%; pointer-events: auto;">
                    <i class="fas fa-check"></i> Tamam
                </button>
            </div>
        `;
        
        // Eski içeriği temizle
        modal.innerHTML = '';
        modal.appendChild(modalContent);
        
        // Modal arka planını tıklanamaz yap
        modal.style.pointerEvents = 'auto';
        modal.style.cursor = 'default';
        
        // Event listener'ları ekle - SADECE butonlara
        const closeBtn1 = document.getElementById('closeAnnouncementsModalBtn');
        const closeBtn2 = document.getElementById('closeAnnouncementsModalBtn2');
        
        if (closeBtn1) {
            closeBtn1.onclick = function(e) {
                e.stopPropagation();
                e.preventDefault();
                e.stopImmediatePropagation();
                closeAnnouncementsModal();
                return false;
            };
            closeBtn1.onmousedown = function(e) {
                e.stopPropagation();
                e.stopImmediatePropagation();
            };
        }
        
        if (closeBtn2) {
            closeBtn2.onclick = function(e) {
                e.stopPropagation();
                e.preventDefault();
                e.stopImmediatePropagation();
                closeAnnouncementsModal();
                return false;
            };
            closeBtn2.onmousedown = function(e) {
                e.stopPropagation();
                e.stopImmediatePropagation();
            };
        }
        
        // Modal içeriğine tıklanınca durdur - hiçbir şekilde kapanmasın
        modalContent.onclick = function(e) {
            e.stopPropagation();
            e.stopImmediatePropagation();
            // Eğer butonlara tıklanmışsa zaten yukarıdaki handler'lar çalışacak
        };
        
        modalContent.onmousedown = function(e) {
            e.stopPropagation();
            e.stopImmediatePropagation();
        };
        
        // Modal arka planına tıklanınca da kapanmasın - SADECE butonlarla kapanacak
        modal.onclick = function(e) {
            // Modal arka planına tıklanırsa bile kapatma
            if (e.target === modal) {
                e.stopPropagation();
                e.stopImmediatePropagation();
                e.preventDefault();
                return false;
            }
        };
        
        modal.onmousedown = function(e) {
            if (e.target === modal) {
                e.stopPropagation();
                e.stopImmediatePropagation();
                e.preventDefault();
                return false;
            }
        };
        
        // Eski event listener'ları tamamen kaldır
        const oldHandler = modal._outsideClickHandler;
        if (oldHandler) {
            modal.removeEventListener('click', oldHandler, true);
            modal.removeEventListener('click', oldHandler, false);
            modal.removeEventListener('mousedown', oldHandler, true);
            modal.removeEventListener('mousedown', oldHandler, false);
            delete modal._outsideClickHandler;
        }
        
        // Her bir uyarı öğesinin kapat butonuna event listener ekle
        setTimeout(() => {
            announcements.forEach((ann) => {
                const closeBtn = document.getElementById(`closeAnnouncementItem_${ann.id}`);
                if (closeBtn) {
                    closeBtn.onclick = function(e) {
                        e.stopPropagation();
                        e.preventDefault();
                        markAnnouncementViewed(ann.id, this);
                        return false;
                    };
                }
            });
        }, 100);
        
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.classList.add('active');
        }, 10);
    }
    
    window.markAnnouncementViewed = function(id, button) {
        if (!id || !button) return;
        
        fetch('api/mark_announcement_viewed.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ announcement_id: id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const item = button.closest('.announcement-item');
                if (item) {
                    item.style.opacity = '0.5';
                    item.style.transition = 'opacity 0.3s';
                    setTimeout(() => {
                        item.remove();
                        checkAnnouncements();
                        
                        // Eğer tüm uyarılar kapatıldıysa modal'ı kapat
                        const list = document.getElementById('announcementsList');
                        if (list && list.children.length === 0) {
                            closeAnnouncementsModal();
                        }
                    }, 300);
                }
            }
        })
        .catch(error => {
            console.error('Mark announcement viewed error:', error);
        });
    }
    
    window.closeAnnouncementsModal = function() {
        const modal = document.getElementById('announcementsModal');
        if (modal) {
            // Tüm event listener'ları temizle
            if (modal._outsideClickHandler) {
                modal.removeEventListener('click', modal._outsideClickHandler, true);
                modal.removeEventListener('click', modal._outsideClickHandler, false);
                delete modal._outsideClickHandler;
            }
            
            // Modal'ın onclick'ini de temizle
            modal.onclick = null;
            
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
        }
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        
        if (days === 0) {
            const hours = Math.floor(diff / (1000 * 60 * 60));
            if (hours === 0) {
                const minutes = Math.floor(diff / (1000 * 60));
                return minutes + ' dakika önce';
            }
            return hours + ' saat önce';
        } else if (days < 7) {
            return days + ' gün önce';
        } else {
            return date.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' });
        }
    }
});

