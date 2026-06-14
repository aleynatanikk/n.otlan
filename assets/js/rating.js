// Yıldızlı Puanlama Sistemi
(function() {
    'use strict';
    
    // Yıldız gösterimi için HTML oluştur
    function createStarRating(containerId, itemType, itemId, avgRating = 0, userRating = 0, totalRatings = 0) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        const isLoggedIn = container.dataset.loggedIn === 'true';
        const ratingId = `rating-${itemType}-${itemId}`;
        
        let html = `
            <div class="star-rating-container" data-item-type="${itemType}" data-item-id="${itemId}">
                <div class="star-rating-display">
                    ${createStars(avgRating, userRating, isLoggedIn, ratingId)}
                </div>
                <div class="star-rating-info">
                    <span class="star-rating-avg">${avgRating > 0 ? avgRating.toFixed(1) : '0.0'}</span>
                    ${totalRatings > 0 ? `<span class="star-rating-count">(${totalRatings} değerlendirme)</span>` : '<span class="star-rating-count">(Henüz değerlendirilmedi)</span>'}
                </div>
            </div>
        `;
        
        container.innerHTML = html;
        
        // Event listener'ları ekle
        if (isLoggedIn) {
            attachStarListeners(ratingId, itemType, itemId);
        }
    }
    
    // Yıldız HTML'i oluştur
    function createStars(avgRating, userRating, isLoggedIn, ratingId) {
        let starsHtml = '';
        const displayRating = userRating > 0 ? userRating : avgRating;
        
        for (let i = 1; i <= 5; i++) {
            const starClass = isLoggedIn ? 'star-rating-star interactive' : 'star-rating-star';
            const filled = i <= Math.floor(displayRating);
            const half = !filled && i - 0.5 <= displayRating && displayRating < i;
            
            starsHtml += `
                <span class="${starClass}" 
                      data-rating="${i}" 
                      data-rating-id="${ratingId}"
                      ${isLoggedIn ? 'onmouseover="hoverStar(this)" onmouseout="resetStarHover(this)" onclick="rateContent(this)"' : ''}>
                    <i class="fas ${filled ? 'fa-star' : (half ? 'fa-star-half-alt' : 'far fa-star')}"></i>
                </span>
            `;
        }
        
        return starsHtml;
    }
    
    // Yıldız hover efekti
    window.hoverStar = function(star) {
        const rating = parseInt(star.dataset.rating);
        const ratingId = star.dataset.ratingId;
        const stars = document.querySelectorAll(`[data-rating-id="${ratingId}"]`);
        
        stars.forEach((s, index) => {
            if (index < rating) {
                s.classList.add('hovered');
            } else {
                s.classList.remove('hovered');
            }
        });
    };
    
    // Yıldız hover reset
    window.resetStarHover = function(star) {
        const ratingId = star.dataset.ratingId;
        const stars = document.querySelectorAll(`[data-rating-id="${ratingId}"]`);
        stars.forEach(s => s.classList.remove('hovered'));
    };
    
    // Puanlama işlemi
    window.rateContent = function(star) {
        const rating = parseInt(star.dataset.rating);
        const ratingId = star.dataset.ratingId;
        const container = star.closest('.star-rating-container');
        const itemType = container.dataset.itemType;
        const itemId = container.dataset.itemId;
        
        // API'ye istek gönder
        fetch('api/rate_content.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                item_type: itemType,
                item_id: itemId,
                rating: rating
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Yıldızları güncelle
                updateStarDisplay(container, data.avg_rating, data.user_rating, data.total_ratings);
                
                // Başarı mesajı (opsiyonel)
                if (window.showAlert) {
                    window.showAlert(`Puanınız kaydedildi: ${rating} yıldız`, 'Başarılı', 'success');
                }
            } else {
                if (window.showAlert) {
                    window.showAlert(data.message || 'Puan kaydedilemedi', 'Hata', 'error');
                } else {
                    alert(data.message || 'Puan kaydedilemedi');
                }
            }
        })
        .catch(error => {
            console.error('Rating error:', error);
            if (window.showAlert) {
                window.showAlert('Bir hata oluştu', 'Hata', 'error');
            } else {
                alert('Bir hata oluştu');
            }
        });
    };
    
    // Yıldız görünümünü güncelle
    function updateStarDisplay(container, avgRating, userRating, totalRatings) {
        const display = container.querySelector('.star-rating-display');
        const info = container.querySelector('.star-rating-info');
        const ratingId = `rating-${container.dataset.itemType}-${container.dataset.itemId}`;
        const isLoggedIn = true; // Zaten giriş yapmış kullanıcı
        
        display.innerHTML = createStars(avgRating, userRating, isLoggedIn, ratingId);
        info.innerHTML = `
            <span class="star-rating-avg">${avgRating > 0 ? avgRating.toFixed(1) : '0.0'}</span>
            <span class="star-rating-count">(${totalRatings} değerlendirme)</span>
        `;
        
        // Event listener'ları tekrar ekle
        attachStarListeners(ratingId, container.dataset.itemType, container.dataset.itemId);
    }
    
    // Event listener'ları ekle
    function attachStarListeners(ratingId, itemType, itemId) {
        const stars = document.querySelectorAll(`[data-rating-id="${ratingId}"]`);
        stars.forEach(star => {
            star.addEventListener('mouseover', () => hoverStar(star));
            star.addEventListener('mouseout', () => resetStarHover(star));
            star.addEventListener('click', () => rateContent(star));
        });
    }
    
    // Sayfa yüklendiğinde tüm puanları yükle
    document.addEventListener('DOMContentLoaded', function() {
        // Tüm rating container'larını bul (farklı class isimleriyle)
        const ratingContainers = document.querySelectorAll('[data-load-rating="true"]');
        
        ratingContainers.forEach(container => {
            const itemType = container.dataset.itemType;
            const itemId = container.dataset.itemId;
            
            if (!itemType || !itemId) return;
            
            // Puan bilgisini al
            fetch(`api/get_rating.php?item_type=${itemType}&item_id=${itemId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const isLoggedIn = container.dataset.loggedIn === 'true';
                        const ratingId = `rating-${itemType}-${itemId}`;
                        
                        // Container boşsa, HTML'i oluştur
                        if (!container.querySelector('.star-rating-display')) {
                            const avgRating = parseFloat(data.avg_rating) || 0;
                            const userRating = parseInt(data.user_rating) || 0;
                            const totalRatings = parseInt(data.total_ratings) || 0;
                            const ratingId = `rating-${itemType}-${itemId}`;
                            
                            // Container'a direkt HTML ekle
                            let html = `
                                <div class="star-rating-container" data-item-type="${itemType}" data-item-id="${itemId}">
                                    <div class="star-rating-display">
                                        ${createStars(avgRating, userRating, isLoggedIn, ratingId)}
                                    </div>
                                    <div class="star-rating-info">
                                        <span class="star-rating-avg">${avgRating > 0 ? avgRating.toFixed(1) : '0.0'}</span>
                                        ${totalRatings > 0 ? `<span class="star-rating-count">(${totalRatings} değerlendirme)</span>` : '<span class="star-rating-count">(Henüz değerlendirilmedi)</span>'}
                                    </div>
                                </div>
                            `;
                            container.innerHTML = html;
                            
                            // Event listener'ları ekle
                            if (isLoggedIn) {
                                attachStarListeners(ratingId, itemType, itemId);
                            }
                        } else {
                            const avgRating = parseFloat(data.avg_rating) || 0;
                            const userRating = parseInt(data.user_rating) || 0;
                            const totalRatings = parseInt(data.total_ratings) || 0;
                            // Container doluysa, sadece güncelle
                            const display = container.querySelector('.star-rating-display');
                            const info = container.querySelector('.star-rating-info');
                            
                            if (display) {
                                display.innerHTML = createStars(data.avg_rating, data.user_rating, isLoggedIn, ratingId);
                                if (isLoggedIn) {
                                    attachStarListeners(ratingId, itemType, itemId);
                                }
                            }
                            
                            if (info) {
                                info.innerHTML = `
                                    <span class="star-rating-avg">${data.avg_rating > 0 ? data.avg_rating.toFixed(1) : '0.0'}</span>
                                    ${data.total_ratings > 0 ? `<span class="star-rating-count">(${data.total_ratings} değerlendirme)</span>` : '<span class="star-rating-count">(Henüz değerlendirilmedi)</span>'}
                                `;
                            }
                        }
                    }
                })
                .catch(error => {
                    console.error('Get rating error:', error);
                    // Hata durumunda bile yıldızları göster
                    const isLoggedIn = container.dataset.loggedIn === 'true';
                    const ratingId = `rating-${itemType}-${itemId}`;
                    let html = `
                        <div class="star-rating-container" data-item-type="${itemType}" data-item-id="${itemId}">
                            <div class="star-rating-display">
                                ${createStars(0, 0, isLoggedIn, ratingId)}
                            </div>
                            <div class="star-rating-info">
                                <span class="star-rating-avg">0.0</span>
                                <span class="star-rating-count">(Henüz değerlendirilmedi)</span>
                            </div>
                        </div>
                    `;
                    container.innerHTML = html;
                    if (isLoggedIn) {
                        attachStarListeners(ratingId, itemType, itemId);
                    }
                });
        });
    });
    
    // Global fonksiyonlar
    window.createStarRating = createStarRating;
    window.loadRating = function(itemType, itemId, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        fetch(`api/get_rating.php?item_type=${itemType}&item_id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const isLoggedIn = container.dataset.loggedIn === 'true';
                    createStarRating(containerId, itemType, itemId, data.avg_rating, data.user_rating, data.total_ratings);
                }
            })
            .catch(error => {
                console.error('Load rating error:', error);
            });
    };
})();

