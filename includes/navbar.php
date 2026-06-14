<?php
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF']);

// Karanlık mod kontrolü
$isDarkMode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true';

// Sayfa temalarına göre logo rengi (Light Mode)
$logoGradientsLight = [
    'notes.php' => 'linear-gradient(135deg, #8b0000 0%, #a52a2a 100%)',
    'note_detail.php' => 'linear-gradient(135deg, #8b0000 0%, #a52a2a 100%)',
    'pdfs.php' => 'linear-gradient(135deg, #90caf9 0%, #64b5f6 100%)',
    'exams.php' => 'linear-gradient(135deg, #66bb6a 0%, #4caf50 100%)',
    'exam_detail.php' => 'linear-gradient(135deg, #66bb6a 0%, #4caf50 100%)',
    'forum.php' => 'linear-gradient(135deg, #ba68c8 0%, #ab47bc 100%)',
    'forum_post.php' => 'linear-gradient(135deg, #ba68c8 0%, #ab47bc 100%)',
    'projects.php' => 'linear-gradient(135deg, #ffb74d 0%, #ffa726 100%)',
    'admin.php' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
    'profile.php' => 'linear-gradient(135deg, #e57373 0%, #d32f2f 100%)',
    'settings.php' => 'linear-gradient(135deg, #e57373 0%, #d32f2f 100%)',
    'messages.php' => 'linear-gradient(135deg, #ba68c8 0%, #ab47bc 100%)',
    'index.php' => 'linear-gradient(135deg, #e57373 0%, #d32f2f 50%, #81c784 100%)'
];

// Sayfa temalarına göre logo rengi (Dark Mode)
$logoGradientsDark = [
    'notes.php' => 'linear-gradient(135deg, #6b0000 0%, #7a1a1a 100%)',
    'note_detail.php' => 'linear-gradient(135deg, #6b0000 0%, #7a1a1a 100%)',
    'pdfs.php' => 'linear-gradient(135deg, #6b9dcf 0%, #4a85b6 100%)',
    'exams.php' => 'linear-gradient(135deg, #4a8a4a 0%, #3a7a3a 100%)',
    'exam_detail.php' => 'linear-gradient(135deg, #4a8a4a 0%, #3a7a3a 100%)',
    'forum.php' => 'linear-gradient(135deg, #8a58a8 0%, #7a4798 100%)',
    'forum_post.php' => 'linear-gradient(135deg, #8a58a8 0%, #7a4798 100%)',
    'projects.php' => 'linear-gradient(135deg, #cf973d 0%, #bf872d 100%)',
    'admin.php' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
    'profile.php' => 'linear-gradient(135deg, #e57373 0%, #d32f2f 100%)',
    'settings.php' => 'linear-gradient(135deg, #e57373 0%, #d32f2f 100%)',
    'messages.php' => 'linear-gradient(135deg, #8a58a8 0%, #7a4798 100%)',
    'index.php' => 'linear-gradient(135deg, #e57373 0%, #d32f2f 50%, #81c784 100%)'
];

// Mevcut sayfa için gradient seç
$logoGradients = $isDarkMode ? $logoGradientsDark : $logoGradientsLight;
$logoGradient = $logoGradients[$currentPage] ?? ($isDarkMode ? 'linear-gradient(135deg, #e57373 0%, #d32f2f 50%, #81c784 100%)' : 'linear-gradient(135deg, #e57373 0%, #d32f2f 50%, #81c784 100%)');

// Gölge rengi için gradient'ten renk çıkar
$shadowColor = 'rgba(139, 39, 176, 0.25)'; // Varsayılan
if (strpos($logoGradient, '#8b0000') !== false || strpos($logoGradient, '#6b0000') !== false) {
    $shadowColor = $isDarkMode ? 'rgba(107, 0, 0, 0.4)' : 'rgba(139, 0, 0, 0.3)'; // Kırmızı
} elseif (strpos($logoGradient, '#90caf9') !== false || strpos($logoGradient, '#6b9dcf') !== false) {
    $shadowColor = $isDarkMode ? 'rgba(74, 133, 182, 0.4)' : 'rgba(100, 181, 246, 0.3)'; // Mavi
} elseif (strpos($logoGradient, '#66bb6a') !== false || strpos($logoGradient, '#4a8a4a') !== false) {
    $shadowColor = $isDarkMode ? 'rgba(58, 122, 58, 0.4)' : 'rgba(76, 175, 80, 0.3)'; // Yeşil
} elseif (strpos($logoGradient, '#ba68c8') !== false || strpos($logoGradient, '#8a58a8') !== false) {
    $shadowColor = $isDarkMode ? 'rgba(122, 71, 152, 0.4)' : 'rgba(171, 71, 188, 0.3)'; // Mor
} elseif (strpos($logoGradient, '#ffb74d') !== false || strpos($logoGradient, '#cf973d') !== false) {
    $shadowColor = $isDarkMode ? 'rgba(191, 135, 45, 0.4)' : 'rgba(255, 167, 38, 0.3)'; // Turuncu
}
?>
<nav class="navbar">
    <div class="container">
        <div class="nav-content">
            <a href="index.php" class="logo" style="display: flex; align-items: center; text-decoration: none;">
                <span style="display: flex; align-items: center; font-size: 2.1rem; font-weight: 800; font-family: 'Outfit', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: <?php echo $logoGradient; ?>; -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; text-transform: lowercase; letter-spacing: -1px; text-shadow: 0 2px 8px <?php echo $shadowColor; ?>;">n.otlan</span>
            </a>
            
            <div class="nav-links">
                <a href="notes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'notes.php' ? 'active' : ''; ?>">
                    <i class="fas fa-book"></i> Notlar
                </a>
                <a href="pdfs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pdfs.php' ? 'active' : ''; ?>">
                    <i class="fas fa-file-pdf"></i> PDF'ler
                </a>
                <a href="exams.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'exams.php' ? 'active' : ''; ?>">
                    <i class="fas fa-question-circle"></i> Sorular
                </a>
                <a href="forum.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'forum.php' ? 'active' : ''; ?>">
                    <i class="fas fa-comments"></i> Forum
                </a>
                <a href="projects.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'projects.php' ? 'active' : ''; ?>">
                    <i class="fas fa-project-diagram"></i> Projeler
                </a>
                <?php if ($currentUser): ?>
                <div class="nav-search-container" style="position: relative; display: flex; align-items: center; height: 100%; max-width: 180px; flex-shrink: 1;">
                    <form action="search_users.php" method="GET" style="display: flex; align-items: center; margin: 0; position: relative; height: 100%; width: 100%;">
                        <i class="fas fa-search" style="position: absolute; left: 1rem; color: #9e9e9e; font-size: 14px; z-index: 1; pointer-events: none;"></i>
                        <input type="text" name="search" placeholder="Kullanıcı ara..." class="nav-search-input" style="padding: 0.5rem 1rem 0.5rem 2.5rem; border: 1px solid var(--input-border); border-radius: 50px; font-size: 14px; width: 100%; max-width: 180px; transition: all 0.3s; outline: none; height: 36px; box-sizing: border-box; line-height: 1; background: var(--input-bg); color: var(--text-color);" onfocus="this.style.borderColor='var(--primary)'; this.style.background='var(--card-bg)';" onblur="this.style.borderColor='var(--input-border)'; this.style.background='var(--input-bg)';">
                        <button type="submit" style="position: absolute; right: 0.5rem; background: none; border: none; color: var(--primary); cursor: pointer; padding: 0.4rem; display: flex; align-items: center; justify-content: center; top: 50%; transform: translateY(-50%); height: 28px; width: 28px; transition: all 0.3s; opacity: 0.6;" onmouseover="this.style.color='var(--primary-dark)'; this.style.transform='translateY(-50%) scale(1.1)'; this.style.opacity='1';" onmouseout="this.style.color='var(--primary)'; this.style.transform='translateY(-50%) scale(1)'; this.style.opacity='0.6';">
                            <i class="fas fa-arrow-right" style="font-size: 12px;"></i>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="nav-auth" style="display: flex; align-items: center; gap: 12px; flex-wrap: nowrap; flex-shrink: 0; justify-content: flex-end; overflow: visible;">
                <?php if ($currentUser): ?>
                    <a href="profile.php" class="user-name" style="text-decoration: none; color: var(--dark); white-space: nowrap;">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($currentUser['name']); ?>
                    </a>
                    <div style="position: relative; z-index: 1001; display: flex; align-items: center; gap: 12px; flex-wrap: nowrap; overflow: visible;">
                        <button type="button" id="announcementBtn" style="position: relative; cursor: pointer; background: none; border: none; color: var(--text-color); font-size: 20px; padding: 0.5rem; transition: all 0.3s; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; flex-shrink: 0; overflow: visible;" onmouseover="this.style.color='var(--primary)'; this.style.transform='scale(1.1)';" onmouseout="this.style.color='var(--text-color)'; this.style.transform='scale(1)';">
                            <i class="fas fa-bullhorn"></i>
                            <span id="announcementBadge" style="display: none; position: absolute; top: -2px; right: -2px; background: #ff4757; border-radius: 50%; width: 10px; height: 10px; box-sizing: border-box; box-shadow: 0 0 0 2px white, 0 0 10px rgba(255, 71, 87, 0.8); z-index: 1002; animation: pulse-badge 2s infinite;"></span>
                        </button>
                        <button type="button" id="notificationBtn" style="position: relative; cursor: pointer; background: none; border: none; color: var(--text-color); font-size: 20px; padding: 0.5rem; transition: all 0.3s; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; flex-shrink: 0;" onmouseover="this.style.color='var(--primary)'; this.style.transform='scale(1.1)';" onmouseout="this.style.color='var(--text-color)'; this.style.transform='scale(1)';">
                            <i class="fas fa-bell"></i>
                            <span id="notificationBadge" style="display: none; position: absolute; top: -2px; right: -2px; background: #ff4757; border-radius: 50%; width: 10px; height: 10px; box-sizing: border-box; box-shadow: 0 0 0 2px white, 0 0 10px rgba(255, 71, 87, 0.8); z-index: 1002; animation: pulse-badge 2s infinite;"></span>
                        </button>
                        <!-- Notification Dropdown -->
                        <div id="notificationDropdown" style="display: none; position: fixed; top: calc(100% + 10px); right: 0; width: 400px; max-width: 90vw; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-radius: 0.75rem; box-shadow: 0 8px 32px rgba(0,0,0,0.1); z-index: 10000; max-height: 500px; overflow: hidden; border: none;">
                            <div style="padding: 1rem; border-bottom: 1px solid var(--gray); display: flex; justify-content: space-between; align-items: center; background: var(--primary); color: white;">
                                <h3 style="margin: 0; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-bell"></i> Bildirimler
                                </h3>
                                <button id="closeNotificationDropdown" style="background: none; border: none; color: white; font-size: 1.2rem; cursor: pointer; padding: 0.25rem 0.5rem;">&times;</button>
                            </div>
                            <div id="notificationList" style="max-height: 400px; overflow-y: auto; padding: 0.5rem 0;">
                                <div style="padding: 2rem; text-align: center; color: var(--secondary);">
                                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                                    <p>Yükleniyor...</p>
                                </div>
                            </div>
                            <div style="padding: 1rem; border-top: 1px solid var(--gray); text-align: center; background: var(--light);">
                                <a href="profile.php?notifications=1" style="color: var(--primary); text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-external-link-alt"></i> Tümünü Gör
                                </a>
                            </div>
                        </div>
                    </div>
                    <style>
                        @keyframes pulse-badge {
                            0%, 100% { 
                                transform: scale(1); 
                                opacity: 1;
                            }
                            50% { 
                                transform: scale(1.2); 
                                opacity: 0.8;
                            }
                        }
                    </style>
                    <?php if (isset($currentUser['is_admin']) && $currentUser['is_admin']): ?>
                        <a href="admin.php" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--text-color); text-decoration: none; font-weight: 500; transition: all 0.3s; flex-shrink: 0; white-space: nowrap;" onmouseover="this.style.color='var(--primary)';" onmouseout="this.style.color='var(--text-color)';">
                            <i class="fas fa-shield-alt"></i> <span>Panel</span>
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-sm btn-outline" style="font-weight: 400; border-radius: 8px; padding: 0.6rem 1.2rem; flex-shrink: 0; white-space: nowrap;" onclick="if(!confirm('Çıkış yapmak istediğinize emin misiniz?')) { return false; }">Çıkış</a>
                    <!-- Dark Mode Toggle - En Sağda -->
                    <button type="button" id="darkModeToggle" style="position: relative; cursor: pointer; background: none; border: none; color: var(--text-color); font-size: 20px; padding: 0.5rem; transition: all 0.3s; display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; flex-shrink: 0; margin-left: auto;" onmouseover="this.style.color='var(--primary)'; this.style.transform='scale(1.1)';" onmouseout="this.style.color='var(--text-color)'; this.style.transform='scale(1)';" title="Karanlık Mod">
                        <i class="fas fa-moon" id="darkModeIcon" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;"></i>
                    </button>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline">Giriş Yap</a>
                    <a href="register.php" class="btn btn-sm btn-primary">Kayıt Ol</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<script src="assets/js/notifications.js"></script>
<script src="assets/js/social.js"></script>
<script src="assets/js/announcements.js"></script>
<script src="assets/js/darkmode.js"></script>

