<?php
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('index.php?page=login');
}

$currentUser = getCurrentUser();
$userData = getUserByUsername($currentUser);
$profilePic = $userData['profile_pic'] ?? 'default-avatar.png';

// Get recent messages
$messages = getPublicMessages(50);
$onlineUsers = getOnlineUsers();

// Handle file upload for chat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    $uploadDir = __DIR__ . '/static/chat_uploads/';
    $result = uploadFile($_FILES['chat_file'], $uploadDir);
    if ($result) {
        echo json_encode(['success' => true, 'file' => $result]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Upload failed']);
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>neverAlone | Public Chat</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background:#eaeded; }
        .navbar { background:#131a22; padding:0 20px; color:#fff; }
        .nav-container { max-width:1400px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; height:60px; }
        .nav-logo { font-size:24px; font-weight:700; display:flex; align-items:center; gap:8px; }
        .nav-logo i { color:#ff9900; }
        .nav-menu { display:flex; gap:20px; align-items:center; }
        .nav-menu a { color:#ccc; text-decoration:none; font-size:14px; padding:6px 8px; transition:0.2s; }
        .nav-menu a:hover, .nav-menu a.active { color:#fff; border-bottom:2px solid #ff9900; }
        .nav-menu a i { margin-right:4px; }
        .nav-user { display:flex; align-items:center; gap:12px; }
        .user-avatar { width:32px; height:32px; border-radius:50%; overflow:hidden; border:2px solid #ff9900; }
        .user-avatar img { width:100%; height:100%; object-fit:cover; }
        .user-badge { color:#ccc; font-size:14px; }
        .chat-container { max-width:900px; margin:30px auto; padding:0 20px; }
        .chat-header { background:#fff; border-radius:8px 8px 0 0; padding:16px 24px; border-bottom:1px solid #e7e9ec; display:flex; justify-content:space-between; align-items:center; }
        .chat-header h2 { font-weight:400; font-size:20px; }
        .chat-header h2 i { color:#ff9900; margin-right:8px; }
        .online-users { font-size:13px; color:#28a745; }
        .online-users i { margin-right:4px; }
        .chat-messages { background:#fff; border-radius:0 0 8px 8px; padding:20px; min-height:400px; max-height:500px; overflow-y:auto; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:20px; }
        .message { display:flex; margin-bottom:16px; align-items:flex-start; }
        .message .avatar { width:36px; height:36px; border-radius:50%; background:#f0f2f2; display:flex; align-items:center; justify-content:center; color:#666; margin-right:12px; flex-shrink:0; font-size:14px; overflow:hidden; }
        .message .avatar img { width:100%; height:100%; object-fit:cover; }
        .message .bubble { background:#f7f8fa; padding:10px 14px; border-radius:12px; max-width:75%; }
        .message .bubble .name { font-weight:600; font-size:13px; color:#131a22; }
        .message .bubble .time { font-size:10px; color:#888; margin-left:6px; font-weight:400; }
        .message .bubble .text { font-size:14px; color:#333; margin-top:2px; word-wrap:break-word; }
        .message .bubble .file-attachment { margin-top:6px; }
        .message .bubble .file-attachment a { color:#007185; text-decoration:none; }
        .message .bubble .file-attachment a:hover { text-decoration:underline; }
        .message.own { flex-direction:row-reverse; }
        .message.own .avatar { margin-right:0; margin-left:12px; }
        .message.own .bubble { background:#ffd814; }
        .chat-input { background:#fff; border-radius:8px; padding:12px 16px; box-shadow:0 1px 3px rgba(0,0,0,0.05); display:flex; gap:10px; align-items:center; }
        .chat-input input[type="text"] { flex:1; padding:10px 14px; border:1px solid #d5d9dd; border-radius:4px; font-size:14px; outline:none; }
        .chat-input input[type="text"]:focus { border-color:#ff9900; box-shadow:0 0 0 3px rgba(255,153,0,0.2); }
        .chat-input .file-btn { background:none; border:none; color:#888; font-size:20px; cursor:pointer; padding:8px; }
        .chat-input .file-btn:hover { color:#ff9900; }
        .chat-input .send-btn { background:#ff9900; border:none; border-radius:4px; padding:10px 20px; color:#131a22; font-weight:600; cursor:pointer; transition:0.2s; }
        .chat-input .send-btn:hover { background:#e68a00; }
        .chat-input .send-btn:disabled { opacity:0.5; cursor:not-allowed; }
        .typing-indicator { color:#888; font-size:13px; padding:4px 12px; font-style:italic; display:none; }
        .flash-message { padding:12px 16px; border-radius:4px; margin-bottom:16px; }
        .flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .footer { background:#131a22; color:#ccc; padding:40px 20px 20px; margin-top:40px; }
        .footer-container { max-width:1400px; margin:0 auto; display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:30px; }
        .footer-section h3, .footer-section h4 { color:#fff; margin-bottom:12px; }
        .footer-section h3 i { color:#ff9900; }
        .footer-section a { display:block; color:#ccc; text-decoration:none; padding:4px 0; font-size:14px; }
        .footer-section a:hover { text-decoration:underline; }
        .footer-bottom { text-align:center; padding-top:20px; border-top:1px solid #3a4553; margin-top:20px; font-size:14px; }
        @media(max-width:768px){ .nav-menu { display:none; } .chat-messages { max-height:350px; } }
        .file-preview { display:inline-block; padding:4px 10px; background:#f0f2f2; border-radius:4px; font-size:12px; }
        .file-preview i { margin-right:4px; }
        .typing-indicator .dots { display:inline-block; animation:dots 1.4s infinite; }
        .typing-indicator .dots:nth-child(2) { animation-delay:0.2s; }
        .typing-indicator .dots:nth-child(3) { animation-delay:0.4s; }
        @keyframes dots { 0%, 80%, 100% { opacity:0; } 40% { opacity:1; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo"><i class="fas fa-leaf"></i><span>neverAlone</span></div>
            <div class="nav-menu">
                <a href="index.php?page=homepage"><i class="fas fa-home"></i> Home</a>
                <a href="index.php?page=market"><i class="fas fa-store"></i> Marketplace</a>
                <a href="index.php?page=public" class="active"><i class="fas fa-comments"></i> Chat</a>
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i> Blog</a>
                <a href="index.php?page=mydashboard"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="index.php?page=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
            <div class="nav-user">
                <div class="user-avatar">
                    <img src="static/users/<?php echo htmlspecialchars($profilePic); ?>" 
                         alt="<?php echo htmlspecialchars($currentUser); ?>"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser); ?>&background=ff9900&color=fff&size=32'">
                </div>
                <span class="user-badge">@<?php echo htmlspecialchars($currentUser); ?></span>
            </div>
        </div>
    </nav>

    <div class="chat-container">
        <div class="chat-header">
            <h2><i class="fas fa-comments"></i> Public Chat</h2>
            <span class="online-users"><i class="fas fa-circle"></i> <span id="onlineCount">0</span> online</span>
        </div>
        
        <?php displayFlash(); ?>
        
        <div class="chat-messages" id="chatMessages">
            <?php foreach ($messages as $msg): ?>
                <div class="message <?php echo ($msg['sender_username'] === $currentUser) ? 'own' : ''; ?>">
                    <div class="avatar">
                        <?php 
                            $senderData = getUserByUsername($msg['sender_username']);
                            $senderPic = $senderData['profile_pic'] ?? null;
                        ?>
                        <?php if ($senderPic && file_exists('static/users/' . $senderPic)): ?>
                            <img src="static/users/<?php echo htmlspecialchars($senderPic); ?>" alt="<?php echo htmlspecialchars($msg['sender_username']); ?>">
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <div class="bubble">
                        <span class="name"><?php echo htmlspecialchars($msg['sender_username']); ?></span>
                        <span class="time"><?php echo htmlspecialchars($msg['display_time']); ?></span>
                        <div class="text"><?php echo htmlspecialchars($msg['message_text']); ?></div>
                        <?php if (!empty($msg['file_path'])): ?>
                            <div class="file-attachment">
                                <a href="static/chat_uploads/<?php echo htmlspecialchars($msg['file_path']); ?>" target="_blank">
                                    <i class="fas fa-paperclip"></i> Attachment
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="typing-indicator" id="typingIndicator">
            <span>Someone is typing</span>
            <span class="dots">.</span>
            <span class="dots">.</span>
            <span class="dots">.</span>
        </div>
        
        <div class="chat-input">
            <form id="fileUploadForm" style="display:none;">
                <input type="file" id="fileInput" name="chat_file">
            </form>
            <button class="file-btn" onclick="document.getElementById('fileInput').click()" title="Attach file">
                <i class="fas fa-paperclip"></i>
            </button>
            <input type="text" id="messageInput" placeholder="Type a message..." autocomplete="off">
            <button class="send-btn" id="sendBtn"><i class="fas fa-paper-plane"></i> Send</button>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3><i class="fas fa-leaf"></i> neverAlone</h3>
                <p>Connecting communities through commerce and conversation.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="index.php?page=homepage"><i class="fas fa-home"></i>Home</a>
                <a href="index.php?page=market"><i class="fas fa-store"></i>Marketplace</a>
                <a href="index.php?page=public"><i class="fas fa-comments"></i>Public Chat</a>
                <a href="index.php?page=tusepe"><i class="fas fa-blog"></i>Blog</a>
            </div>
            <div class="footer-section">
                <h4>Contact Us</h4>
                <a href="https://wa.me/255614047802" target="_blank"><i class="fab fa-whatsapp"></i>WhatsApp</a>
                <a href="tel:255618882762" target="_blank"><i class="fas fa-phone"></i>+255618882762</a>
                <a href="tel:255656078254" target="_blank"><i class="fas fa-phone"></i>+255656078254</a>
                <a href="mailto:sambahustler@gmail.com" target="_blank"><i class="fas fa-envelope"></i>Email Us</a>
            </div>
            <div class="footer-section">
                <h4>Support</h4>
                <a href="index.php?page=subscribe"><i class="fas fa-tag"></i>Pricing</a>
                <a href="index.php?page=policy"><i class="fas fa-file-contract"></i>Terms & Privacy</a>
                <a href="mailto:support@neveralone.com"><i class="fas fa-envelope"></i>support@neveralone.com</a>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 neverAlone. All rights reserved.</p></div>
    </footer>

    <script>
        // WebSocket connection
        const username = '<?php echo htmlspecialchars($currentUser); ?>';
        const sessionId = '<?php echo session_id(); ?>';
        let ws;
        let reconnectAttempts = 0;
        const maxReconnectAttempts = 5;
        const chatMessages = document.getElementById('chatMessages');
        const messageInput = document.getElementById('messageInput');
        const sendBtn = document.getElementById('sendBtn');
        const fileInput = document.getElementById('fileInput');
        const typingIndicator = document.getElementById('typingIndicator');
        let typingTimeout = null;
        let isTyping = false;
        let uploadedFile = null;
        
        function connectWebSocket() {
            ws = new WebSocket('ws://localhost:8080');
            
            ws.onopen = function() {
                console.log('WebSocket connected');
                reconnectAttempts = 0;
                
                // Send user info
                ws.send(JSON.stringify({
                    type: 'connect',
                    username: username,
                    session_id: sessionId
                }));
                
                // Load message history
                ws.send(JSON.stringify({
                    type: 'load_messages',
                    message_type: 'public',
                    limit: 50
                }));
            };
            
            ws.onmessage = function(event) {
                const data = JSON.parse(event.data);
                handleWebSocketMessage(data);
            };
            
            ws.onclose = function() {
                console.log('WebSocket disconnected');
                if (reconnectAttempts < maxReconnectAttempts) {
                    reconnectAttempts++;
                    setTimeout(connectWebSocket, 3000 * reconnectAttempts);
                }
            };
            
            ws.onerror = function(error) {
                console.error('WebSocket error:', error);
            };
        }
        
        function handleWebSocketMessage(data) {
            switch(data.type) {
                case 'public_message':
                    addMessage(data.username, data.text, data.time, data.file_path, data.file_type);
                    break;
                    
                case 'messages_history':
                    // Clear messages and load history
                    chatMessages.innerHTML = '';
                    data.messages.forEach(msg => {
                        const isOwn = msg.sender_username === username;
                        addMessage(msg.sender_username, msg.message_text, msg.display_time, msg.file_path, msg.file_type, isOwn);
                    });
                    scrollToBottom();
                    break;
                    
                case 'online_users':
                    document.getElementById('onlineCount').textContent = data.users.length;
                    break;
                    
                case 'typing':
                    if (data.is_typing && data.sender !== username) {
                        typingIndicator.textContent = data.sender + ' is typing...';
                        typingIndicator.style.display = 'block';
                        clearTimeout(typingTimeout);
                        typingTimeout = setTimeout(() => {
                            typingIndicator.style.display = 'none';
                        }, 3000);
                    } else if (!data.is_typing) {
                        typingIndicator.style.display = 'none';
                    }
                    break;
                    
                case 'error':
                    alert('Error: ' + data.message);
                    break;
            }
        }
        
        function addMessage(sender, text, time, filePath, fileType, isOwn = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message' + (isOwn ? ' own' : '');
            
            const avatar = document.createElement('div');
            avatar.className = 'avatar';
            avatar.innerHTML = '<i class="fas fa-user"></i>';
            
            const bubble = document.createElement('div');
            bubble.className = 'bubble';
            
            const nameSpan = document.createElement('span');
            nameSpan.className = 'name';
            nameSpan.textContent = sender;
            
            const timeSpan = document.createElement('span');
            timeSpan.className = 'time';
            timeSpan.textContent = time || new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
            
            const textDiv = document.createElement('div');
            textDiv.className = 'text';
            textDiv.textContent = text;
            
            bubble.appendChild(nameSpan);
            bubble.appendChild(timeSpan);
            bubble.appendChild(textDiv);
            
            if (filePath) {
                const fileDiv = document.createElement('div');
                fileDiv.className = 'file-attachment';
                const link = document.createElement('a');
                link.href = 'static/chat_uploads/' + filePath;
                link.target = '_blank';
                link.innerHTML = '<i class="fas fa-paperclip"></i> Attachment';
                fileDiv.appendChild(link);
                bubble.appendChild(fileDiv);
            }
            
            messageDiv.appendChild(avatar);
            messageDiv.appendChild(bubble);
            chatMessages.appendChild(messageDiv);
            scrollToBottom();
        }
        
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function sendMessage() {
            const text = messageInput.value.trim();
            if (!text && !uploadedFile) {
                return;
            }
            
            const message = {
                type: 'public_message',
                username: username,
                text: text || 'Shared a file'
            };
            
            if (uploadedFile) {
                message.file_path = uploadedFile;
                message.file_type = 'file';
            }
            
            ws.send(JSON.stringify(message));
            
            // Add message to chat immediately (optimistic)
            addMessage(username, text || 'Shared a file', new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}), uploadedFile, 'file', true);
            
            messageInput.value = '';
            uploadedFile = null;
            sendBtn.disabled = false;
        }
        
        function handleTyping() {
            if (!isTyping && messageInput.value.length > 0) {
                isTyping = true;
                ws.send(JSON.stringify({
                    type: 'typing',
                    sender: username,
                    is_typing: true
                }));
            } else if (isTyping && messageInput.value.length === 0) {
                isTyping = false;
                ws.send(JSON.stringify({
                    type: 'typing',
                    sender: username,
                    is_typing: false
                }));
            }
        }
        
        // File upload
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            
            // Check file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File too large. Maximum size is 5MB.');
                this.value = '';
                return;
            }
            
            // Upload file
            const formData = new FormData();
            formData.append('chat_file', file);
            formData.append('upload_file', '1');
            
            fetch('index.php?page=public', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    uploadedFile = data.file;
                    messageInput.placeholder = 'File attached: ' + file.name;
                    messageInput.style.borderColor = '#28a745';
                } else {
                    alert('Upload failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Upload error:', error);
                alert('Failed to upload file.');
            });
            
            this.value = '';
        });
        
        // Event listeners
        messageInput.addEventListener('input', handleTyping);
        
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sendMessage();
            }
        });
        
        sendBtn.addEventListener('click', sendMessage);
        
        // Connect to WebSocket
        connectWebSocket();
        
        // Periodic ping to keep connection alive
        setInterval(() => {
            if (ws && ws.readyState === WebSocket.OPEN) {
                ws.send(JSON.stringify({ type: 'ping' }));
            }
        }, 30000);
    </script>
</body>
</html>