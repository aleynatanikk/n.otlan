// Modern Alert ve Confirm Sistemi

// Birden fazla yüklenmeyi engelle - IIFE kullan
(function() {
    'use strict';
    
    if (typeof window.notificationsLoaded !== 'undefined' && window.notificationsLoaded === true) {
        console.warn('notifications.js zaten yüklü, çıkılıyor...');
        return; // Script'i durdur
    }

// Alert Modal HTML'i
const alertModalHTML = `
    <div id="customAlertModal" class="custom-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); align-items: center; justify-content: center; animation: fadeIn 0.3s ease-out;">
        <div class="custom-modal-content" style="background: white; border-radius: 1rem; padding: 0; max-width: 450px; width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); animation: slideUp 0.3s ease-out; overflow: hidden;">
            <div class="custom-modal-header" style="padding: 1.5rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; gap: 0.75rem;">
                <i class="modal-icon" style="font-size: 1.5rem;"></i>
                <h3 class="modal-title" style="margin: 0; font-size: 1.25rem; font-weight: 600;"></h3>
            </div>
            <div class="custom-modal-body" style="padding: 2rem;">
                <p class="modal-message" style="margin: 0; color: var(--dark); font-size: 1rem; line-height: 1.6;"></p>
            </div>
            <div class="custom-modal-footer" style="padding: 1rem 1.5rem; background: var(--light); display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button class="modal-btn modal-btn-primary" style="padding: 0.75rem 1.5rem; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; transition: all 0.3s; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    Tamam
                </button>
            </div>
        </div>
    </div>
`;

// Confirm Modal HTML'i
const confirmModalHTML = `
    <div id="customConfirmModal" class="custom-modal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); align-items: center; justify-content: center; animation: fadeIn 0.3s ease-out;">
        <div class="custom-modal-content" style="background: white; border-radius: 1rem; padding: 0; max-width: 450px; width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); animation: slideUp 0.3s ease-out; overflow: hidden;">
            <div class="custom-modal-header" style="padding: 1.5rem; background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: white; display: flex; align-items: center; gap: 0.75rem;">
                <i class="modal-icon fas fa-exclamation-triangle" style="font-size: 1.5rem;"></i>
                <h3 class="modal-title" style="margin: 0; font-size: 1.25rem; font-weight: 600;">Onay Gerekli</h3>
            </div>
            <div class="custom-modal-body" style="padding: 2rem;">
                <p class="modal-message" style="margin: 0; color: var(--dark); font-size: 1rem; line-height: 1.6;"></p>
            </div>
            <div class="custom-modal-footer" style="padding: 1rem 1.5rem; background: var(--light); display: flex; gap: 0.75rem; justify-content: flex-end;">
                <button class="modal-btn modal-btn-cancel" style="padding: 0.75rem 1.5rem; border: 2px solid var(--gray); border-radius: 0.5rem; font-weight: 600; cursor: pointer; transition: all 0.3s; background: white; color: var(--dark);">
                    İptal
                </button>
                <button class="modal-btn modal-btn-confirm" style="padding: 0.75rem 1.5rem; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; transition: all 0.3s; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white;">
                    Onayla
                </button>
            </div>
        </div>
    </div>
`;

// Modal'ları sayfaya ekle
if (!document.getElementById('customAlertModal')) {
    document.body.insertAdjacentHTML('beforeend', alertModalHTML);
}
if (!document.getElementById('customConfirmModal')) {
    document.body.insertAdjacentHTML('beforeend', confirmModalHTML);
}

// CSS Animasyonları
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    .custom-modal.active {
        display: flex !important;
    }
    .modal-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .modal-btn:active {
        transform: translateY(0);
    }
    .modal-btn-cancel:hover {
        background: var(--gray) !important;
    }
    .modal-btn-confirm:hover {
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%) !important;
    }
    .modal-btn-primary:hover {
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%) !important;
    }
`;
document.head.appendChild(style);

// Modern Alert Fonksiyonu
window.showAlert = function(message, title = 'Bilgi', type = 'info') {
    return new Promise((resolve) => {
        const modal = document.getElementById('customAlertModal');
        const modalContent = modal.querySelector('.custom-modal-content');
        const modalHeader = modal.querySelector('.custom-modal-header');
        const modalIcon = modal.querySelector('.modal-icon');
        const modalTitle = modal.querySelector('.modal-title');
        const modalMessage = modal.querySelector('.modal-message');
        
        // Tip'e göre renk ve ikon ayarla
        const typeConfig = {
            'success': { gradient: 'linear-gradient(135deg, #10b981 0%, #059669 100%)', icon: 'fa-check-circle' },
            'error': { gradient: 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)', icon: 'fa-times-circle' },
            'warning': { gradient: 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)', icon: 'fa-exclamation-triangle' },
            'info': { gradient: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)', icon: 'fa-info-circle' }
        };
        
        const config = typeConfig[type] || typeConfig['info'];
        modalHeader.style.background = config.gradient;
        modalIcon.className = 'modal-icon fas ' + config.icon;
        modalTitle.textContent = title;
        modalMessage.textContent = message;
        
        const closeHandler = () => {
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
            resolve();
        };
        
        // Eski butonu kaldır ve yenisini ekle
        const oldBtn = modal.querySelector('.modal-btn-primary');
        if (oldBtn) {
            const newBtn = oldBtn.cloneNode(true);
            oldBtn.parentNode.replaceChild(newBtn, oldBtn);
            newBtn.onclick = closeHandler;
        }
        
        // Modal dışına tıklanınca kapat
        const outsideClickHandler = (e) => {
            if (e.target === modal) {
                closeHandler();
            }
        };
        modal.onclick = outsideClickHandler;
        
        // Modal içeriğine tıklamayı engelle
        if (modalContent) {
            modalContent.onclick = (e) => {
                e.stopPropagation();
            };
        }
        
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.classList.add('active');
        }, 10);
    });
};

// Modern Confirm Fonksiyonu - TAMAMEN YENİDEN YAZILDI
window.showConfirm = function(message, title = 'Onay Gerekli') {
    return new Promise((resolve) => {
        const modal = document.getElementById('customConfirmModal');
        if (!modal) {
            console.error('Confirm modal bulunamadı!');
            resolve(confirm(message));
            return;
        }
        
        const modalMessage = modal.querySelector('.modal-message');
        const modalTitle = modal.querySelector('.modal-title');
        
        // Modal içeriğini güncelle
        modalTitle.textContent = title;
        modalMessage.textContent = message;
        
        // Resolve flag - sadece bir kez resolve edilsin
        let isResolved = false;
        const doResolve = (result) => {
            if (isResolved) {
                console.log('showConfirm: Zaten resolve edilmiş, tekrar çağrı yok sayılıyor');
                return;
            }
            isResolved = true;
            console.log('showConfirm: Resolve ediliyor, sonuç:', result);
            
            // Modal'ı kapat
            modal.classList.remove('active');
            setTimeout(() => {
                modal.style.display = 'none';
                resolve(result);
            }, 300);
        };
        
        // Butonları yeniden oluştur (eski event listener'ları temizlemek için)
        const footer = modal.querySelector('.custom-modal-footer');
        const oldCancelBtn = modal.querySelector('.modal-btn-cancel');
        const oldConfirmBtn = modal.querySelector('.modal-btn-confirm');
        
        // İptal butonu
        if (oldCancelBtn) {
            const newCancelBtn = oldCancelBtn.cloneNode(true);
            oldCancelBtn.parentNode.replaceChild(newCancelBtn, oldCancelBtn);
            newCancelBtn.onclick = (e) => {
                e.stopPropagation();
                e.preventDefault();
                e.stopImmediatePropagation();
                console.log('showConfirm: İptal butonuna tıklandı');
                doResolve(false);
            };
        }
        
        // Onayla butonu
        if (oldConfirmBtn) {
            const newConfirmBtn = oldConfirmBtn.cloneNode(true);
            oldConfirmBtn.parentNode.replaceChild(newConfirmBtn, oldConfirmBtn);
            newConfirmBtn.onclick = (e) => {
                e.stopPropagation();
                e.preventDefault();
                e.stopImmediatePropagation();
                console.log('showConfirm: Onayla butonuna tıklandı');
                doResolve(true);
            };
        }
        
        // Modal dışına tıklanınca iptal et
        const outsideClickHandler = (e) => {
            if (e.target === modal && !isResolved) {
                console.log('showConfirm: Modal dışına tıklandı');
                e.stopPropagation();
                e.preventDefault();
                doResolve(false);
            }
        };
        modal.onclick = outsideClickHandler;
        
        // Modal içeriğine tıklamayı engelle
        const modalContent = modal.querySelector('.custom-modal-content');
        if (modalContent) {
            modalContent.onclick = (e) => {
                e.stopPropagation();
            };
        }
        
        // ESC tuşunu dinle
        const escHandler = (e) => {
            if (e.key === 'Escape' && modal.style.display === 'flex' && !isResolved) {
                console.log('showConfirm: ESC tuşuna basıldı');
                e.stopPropagation();
                e.preventDefault();
                document.removeEventListener('keydown', escHandler);
                doResolve(false);
            }
        };
        document.addEventListener('keydown', escHandler);
        
        // Modal'ı göster
        console.log('showConfirm: Modal gösteriliyor');
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.classList.add('active');
        }, 10);
    });
};

// Eski alert ve confirm fonksiyonlarını override et
window.originalAlert = window.alert;
window.originalConfirm = window.confirm;

window.alert = function(message) {
    return window.showAlert(message, 'Bilgi', 'info');
};

window.confirm = function(message) {
    return window.showConfirm(message, 'Onay Gerekli');
};

// Yüklendiğini işaretle
window.notificationsLoaded = true;

})(); // IIFE kapat

// Yüklendiğini işaretle
window.notificationsLoaded = true;
