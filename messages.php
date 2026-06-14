<?php
require_once 'includes/auth.php';
requireLogin();

$current_user_id = $_SESSION['user_id'];
$selected_user_id = $_GET['user_id'] ?? null;

// Mesajlaşma yapılan kullanıcıları getir
$conversations = [];
try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    if ($checkStmt->rowCount() > 0) {
        // Son mesajlaşma yapılan kullanıcıları getir
        $sql = "SELECT DISTINCT 
                    CASE 
                        WHEN sender_id = ? THEN receiver_id 
                        ELSE sender_id 
                    END as other_user_id,
                    MAX(created_at) as last_message_time
                FROM messages 
                WHERE sender_id = ? OR receiver_id = ?
                GROUP BY other_user_id
                ORDER BY last_message_time DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
        $conversation_ids = $stmt->fetchAll();
        
        foreach ($conversation_ids as $conv) {
            $other_user_id = $conv['other_user_id'];
            $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
            $stmt->execute([$other_user_id]);
            $other_user = $stmt->fetch();
            
            if ($other_user) {
                // Okunmamış mesaj sayısı
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                $stmt->execute([$other_user_id, $current_user_id]);
                $unread_count = $stmt->fetch()['count'];
                
                // Son mesaj
                $stmt = $pdo->prepare("SELECT content, created_at FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$current_user_id, $other_user_id, $other_user_id, $current_user_id]);
                $last_message = $stmt->fetch();
                
                $conversations[] = [
                    'user_id' => $other_user_id,
                    'name' => $other_user['name'],
                    'email' => $other_user['email'],
                    'unread_count' => $unread_count,
                    'last_message' => $last_message ? $last_message['content'] : '',
                    'last_message_time' => $last_message ? $last_message['created_at'] : $conv['last_message_time']
                ];
            }
        }
    }
} catch (PDOException $e) {
    error_log('Messages error: ' . $e->getMessage());
}

// Seçili kullanıcının mesajlarını getir
$messages = [];
$selected_user = null;
if ($selected_user_id) {
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $stmt->execute([$selected_user_id]);
    $selected_user = $stmt->fetch();
    
    if ($selected_user) {
        try {
            $checkStmt = $pdo->query("SHOW TABLES LIKE 'messages'");
            if ($checkStmt->rowCount() > 0) {
                // Mesajları getir
                $stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?) ORDER BY m.created_at ASC");
                $stmt->execute([$current_user_id, $selected_user_id, $selected_user_id, $current_user_id]);
                $messages = $stmt->fetchAll();
                
                // Mesajları okundu olarak işaretle
                $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                $stmt->execute([$selected_user_id, $current_user_id]);
            }
        } catch (PDOException $e) {
            error_log('Get messages error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesajlar - Notlan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .messages-container {
            display: flex;
            gap: 0;
            height: calc(100vh - 200px);
            margin: 2rem 0;
        }
        .conversations-list {
            width: 300px;
            background: white;
            border-radius: 1rem 0 0 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(233, 236, 239, 0.5);
        }
        .conversations-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .conversation-item {
            padding: 1rem;
            border-bottom: 1px solid var(--gray);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .conversation-item:hover {
            background: var(--light);
        }
        .conversation-item.active {
            background: rgba(102, 126, 234, 0.1);
            border-left: 3px solid #667eea;
        }
        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .conversation-info {
            flex: 1;
            min-width: 0;
        }
        .conversation-name {
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }
        .conversation-preview {
            font-size: 0.85rem;
            color: var(--secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .conversation-badge {
            background: #ff4444;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
            flex-shrink: 0;
        }
        .messages-area {
            flex: 1;
            background: white;
            border-radius: 0 1rem 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }
        .messages-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .messages-list {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .message {
            display: flex;
            gap: 0.5rem;
            max-width: 70%;
        }
        .message.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }
        .message-content {
            background: var(--light);
            padding: 1rem 1.25rem;
            border-radius: 20px;
            word-wrap: break-word;
        }
        .message.sent .message-content {
            background: linear-gradient(to right, #6a11cb, #2575fc);
            color: white;
        }
        .message-time {
            font-size: 0.75rem;
            color: var(--secondary);
            margin-top: 0.25rem;
        }
        .message.sent .message-time {
            color: rgba(255,255,255,0.8);
        }
        .message-input-area {
            padding: 1rem;
            border-top: 1px solid var(--gray);
            display: flex;
            gap: 0;
            position: relative;
        }
        .message-input-wrapper {
            flex: 1;
            position: relative;
        }
        .message-input {
            width: 100%;
            padding: 1rem 3.5rem 1rem 1.25rem;
            min-height: 50px;
            border: 1px solid var(--gray);
            border-radius: 0.5rem;
            font-size: 1rem;
            outline: none;
            resize: none;
            box-sizing: border-box;
        }
        .message-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .send-btn {
            position: absolute;
            right: 0.5rem;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            padding: 0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(to right, #6a11cb, #2575fc);
            border: none;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10;
        }
        .send-btn:hover {
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 4px 12px rgba(106, 17, 203, 0.3);
        }
        .send-btn:active {
            transform: translateY(-50%) scale(0.95);
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--secondary);
        }
        @media (max-width: 768px) {
            .messages-container {
                flex-direction: column;
                height: auto;
            }
            .conversations-list {
                width: 100%;
                max-height: 300px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <h1 style="margin: 2rem 0; color: var(--dark);">
            <i class="fas fa-envelope"></i> Mesajlar
        </h1>
        
        <div class="messages-container">
            <!-- Konuşmalar Listesi -->
            <div class="conversations-list">
                <div class="conversations-header">
                    <i class="fas fa-comments"></i> Konuşmalar
                </div>
                <div style="flex: 1; overflow-y: auto;">
                    <?php if (empty($conversations)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p>Henüz mesajınız yok</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <a href="messages.php?user_id=<?php echo $conv['user_id']; ?>" class="conversation-item <?php echo $selected_user_id == $conv['user_id'] ? 'active' : ''; ?>" style="text-decoration: none; color: inherit;">
                                <div class="conversation-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="conversation-info">
                                    <div class="conversation-name"><?php echo htmlspecialchars($conv['name']); ?></div>
                                    <div class="conversation-preview"><?php echo htmlspecialchars(substr($conv['last_message'], 0, 50)); ?></div>
                                </div>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <div class="conversation-badge"><?php echo $conv['unread_count'] > 99 ? '99+' : $conv['unread_count']; ?></div>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Mesajlar Alanı -->
            <div class="messages-area">
                <?php if ($selected_user): ?>
                    <div class="messages-header">
                        <div class="conversation-avatar" style="width: 40px; height: 40px; font-size: 1rem;">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <div class="conversation-name"><?php echo htmlspecialchars($selected_user['name']); ?></div>
                            <div style="font-size: 0.85rem; color: var(--secondary);"><?php echo htmlspecialchars($selected_user['email']); ?></div>
                        </div>
                    </div>
                    <div class="messages-list" id="messagesList">
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo $msg['sender_id'] == $current_user_id ? 'sent' : ''; ?>">
                                <div class="message-content">
                                    <div><?php echo nl2br(htmlspecialchars($msg['content'])); ?></div>
                                    <div class="message-time">
                                        <?php echo date('d M Y H:i', strtotime($msg['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form id="messageForm" class="message-input-area" onsubmit="sendMessage(event); return false;">
                        <input type="hidden" name="receiver_id" value="<?php echo $selected_user_id; ?>">
                        <div class="message-input-wrapper">
                            <input type="text" name="content" id="messageInput" class="message-input" placeholder="Mesaj yazın..." required autocomplete="off">
                            <button type="submit" class="send-btn" title="Gönder">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="empty-state" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                        <div>
                            <i class="fas fa-comments" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p>Bir konuşma seçin veya yeni mesaj gönderin</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function sendMessage(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const input = document.getElementById('messageInput');
            const content = input.value.trim();
            
            if (!content) return;
            
            input.disabled = true;
            form.querySelector('button').disabled = true;
            
            fetch('api/send_message.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    location.reload();
                } else {
                    alert(data.message || 'Mesaj gönderilemedi');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu');
            })
            .finally(() => {
                input.disabled = false;
                form.querySelector('button').disabled = false;
            });
        }
        
        // Mesajlar listesini en alta kaydır
        const messagesList = document.getElementById('messagesList');
        if (messagesList) {
            messagesList.scrollTop = messagesList.scrollHeight;
        }
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>

