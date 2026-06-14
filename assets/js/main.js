// Modal functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
    }
});

// Search functionality
function filterCards(searchTerm, cardSelector) {
    const cards = document.querySelectorAll(cardSelector);
    const term = searchTerm.toLowerCase();
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (text.includes(term)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.style.borderColor = '#ef4444';
        } else {
            field.style.borderColor = '';
        }
    });
    
    return isValid;
}

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Delete functions - Global olarak kullanılabilir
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
                location.reload();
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

window.deletePdf = async function(pdfId) {
    if (!pdfId) {
        console.error('deletePdf: pdfId gerekli');
        return false;
    }
    
    console.log('deletePdf çağrıldı, pdfId:', pdfId);
    
    // Önce modal'ın yüklendiğinden emin ol
    if (!document.getElementById('customConfirmModal')) {
        console.error('Confirm modal bulunamadı, notifications.js yüklenmiş mi?');
        // Fallback: native confirm kullan
        if (!confirm('Bu PDF\'i silmek istediğinize emin misiniz?')) {
            return false;
        }
    } else {
        // Custom confirm modal kullan - Promise döndürüyor
        let confirmed = false;
        try {
            if (typeof window.showConfirm === 'function') {
                console.log('showConfirm kullanılıyor');
                confirmed = await window.showConfirm('Bu PDF\'i silmek istediğinize emin misiniz?', 'PDF Sil');
                console.log('showConfirm sonucu:', confirmed);
            } else {
                console.log('showConfirm fonksiyonu yok, native confirm kullanılıyor');
                confirmed = confirm('Bu PDF\'i silmek istediğinize emin misiniz?');
            }
        } catch (error) {
            console.error('Confirm hatası:', error);
            confirmed = confirm('Bu PDF\'i silmek istediğinize emin misiniz?');
        }
        
        console.log('Onay durumu:', confirmed);
        
        if (!confirmed) {
            console.log('Kullanıcı iptal etti');
            return false; // İptal edildi, hiçbir şey yapma
        }
    }
    
    console.log('Silme işlemi başlıyor...');
    
    try {
        const response = await fetch('api/delete_pdf.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `pdf_id=${pdfId}`
        });
        
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        
        const data = await response.json();
        console.log('Silme yanıtı:', data);
        
        if (data.success) {
            if (typeof window.showAlert === 'function') {
                await window.showAlert('PDF\'i başarıyla sildiniz', 'Başarılı', 'success');
            } else {
                alert('PDF\'i başarıyla sildiniz');
            }
            setTimeout(() => {
                location.reload();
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
                confirmed = await window.showConfirm('Bu soruyu silmek istediğinize emin misiniz?', 'Soru Sil');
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
                location.reload();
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

window.deleteProject = async function(projectId) {
    if (!projectId) {
        console.error('deleteProject: projectId gerekli');
        return false;
    }
    
    console.log('deleteProject çağrıldı, projectId:', projectId);
    
    // Önce modal'ın yüklendiğinden emin ol
    if (!document.getElementById('customConfirmModal')) {
        console.error('Confirm modal bulunamadı, notifications.js yüklenmiş mi?');
        // Fallback: native confirm kullan
        if (!confirm('Bu projeyi silmek istediğinize emin misiniz?')) {
            return false;
        }
    } else {
        // Custom confirm modal kullan - Promise döndürüyor
        let confirmed = false;
        try {
            if (typeof window.showConfirm === 'function') {
                console.log('showConfirm kullanılıyor');
                confirmed = await window.showConfirm('Bu projeyi silmek istediğinize emin misiniz?', 'Proje Sil');
                console.log('showConfirm sonucu:', confirmed);
            } else {
                console.log('showConfirm fonksiyonu yok, native confirm kullanılıyor');
                confirmed = confirm('Bu projeyi silmek istediğinize emin misiniz?');
            }
        } catch (error) {
            console.error('Confirm hatası:', error);
            confirmed = confirm('Bu projeyi silmek istediğinize emin misiniz?');
        }
        
        console.log('Onay durumu:', confirmed);
        
        if (!confirmed) {
            console.log('Kullanıcı iptal etti');
            return false; // İptal edildi, hiçbir şey yapma
        }
    }
    
    console.log('Silme işlemi başlıyor...');
    
    try {
        const response = await fetch('api/delete_project.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `project_id=${projectId}`
        });
        
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        
        const data = await response.json();
        console.log('Silme yanıtı:', data);
        
        if (data.success) {
            if (typeof window.showAlert === 'function') {
                await window.showAlert('Projeyi başarıyla sildiniz', 'Başarılı', 'success');
            } else {
                alert('Projeyi başarıyla sildiniz');
            }
            setTimeout(() => {
                location.reload();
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

// Eski fonksiyonlar için alias (geriye uyumluluk)
window.deletePost = async function(postId) {
    if (!postId) {
        console.error('deletePost: postId gerekli');
        return false;
    }
    
    console.log('deletePost çağrıldı, postId:', postId);
    
    // Önce modal'ın yüklendiğinden emin ol
    if (!document.getElementById('customConfirmModal')) {
        console.error('Confirm modal bulunamadı, notifications.js yüklenmiş mi?');
        // Fallback: native confirm kullan
        if (!confirm('Bu gönderiyi silmek istediğinize emin misiniz?')) {
            return false;
        }
    } else {
        // Custom confirm modal kullan - Promise döndürüyor
        let confirmed = false;
        try {
            if (typeof window.showConfirm === 'function') {
                console.log('showConfirm kullanılıyor');
                confirmed = await window.showConfirm('Bu gönderiyi silmek istediğinize emin misiniz?', 'Gönderi Sil');
                console.log('showConfirm sonucu:', confirmed);
            } else {
                console.log('showConfirm fonksiyonu yok, native confirm kullanılıyor');
                confirmed = confirm('Bu gönderiyi silmek istediğinize emin misiniz?');
            }
        } catch (error) {
            console.error('Confirm hatası:', error);
            confirmed = confirm('Bu gönderiyi silmek istediğinize emin misiniz?');
        }
        
        console.log('Onay durumu:', confirmed);
        
        if (!confirmed) {
            console.log('Kullanıcı iptal etti');
            return false; // İptal edildi, hiçbir şey yapma
        }
    }
    
    console.log('Silme işlemi başlıyor...');
    
    try {
        const response = await fetch('api/delete_post.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `post_id=${postId}`
        });
        
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        
        const data = await response.json();
        console.log('Silme yanıtı:', data);
        
        if (data.success) {
            if (typeof window.showAlert === 'function') {
                await window.showAlert('Gönderiyi başarıyla sildiniz', 'Başarılı', 'success');
            } else {
                alert('Gönderiyi başarıyla sildiniz');
            }
            setTimeout(() => {
                location.reload();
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

function deleteNote(noteId) { window.deleteNote(noteId); }
function deletePdf(pdfId) { window.deletePdf(pdfId); }
function deleteExam(examId) { window.deleteExam(examId); }
function deleteProject(projectId) { window.deleteProject(projectId); }
function deletePost(postId) { window.deletePost(postId); }

