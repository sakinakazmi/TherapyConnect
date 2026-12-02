<?php
session_start();
require_once '../config/db.php';
if (!is_logged_in()) {
    header("Location: ../auth/login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$page_title = "Messages";

// Increase PHP limits for voice messages
@ini_set('post_max_size', '100M');
@ini_set('upload_max_filesize', '100M');
@ini_set('memory_limit', '256M');
@ini_set('max_input_time', '300');
@ini_set('max_execution_time', '300');

// Start output buffering
ob_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Clean any output buffer before sending JSON
    ob_end_clean();
    ob_start();
    
    header('Content-Type: application/json');

    if ($_POST['action'] === 'send_message') {
        try {
            $receiver_id = intval($_POST['receiver_id']);
            $is_voice = isset($_POST['is_voice']) ? intval($_POST['is_voice']) : 0;
            
            // For text messages, sanitize. For voice, keep raw data
            if ($is_voice) {
                // Get the raw POST data for large voice messages
                if (isset($_POST['message']) && !empty($_POST['message'])) {
                    $message = $_POST['message'];
                } else {
                    ob_end_clean();
                    echo json_encode(['success' => false, 'error' => 'Voice data is empty']);
                    exit();
                }
            } else {
                $message = sanitize_input($_POST['message']);
            }
            
            if (!empty($message) && $receiver_id > 0) {
                // Check message size (optional - adjust as needed)
                if (strlen($message) > 20000000) { // ~20MB limit
                    ob_end_clean();
                    echo json_encode(['success' => false, 'error' => 'Message too large']);
                    exit();
                }
                
                $stmt = mysqli_prepare($conn, "INSERT INTO messages (sender_id, receiver_id, message, is_voice) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iisi", $user_id, $receiver_id, $message, $is_voice);
                if (mysqli_stmt_execute($stmt)) {
                    ob_end_clean();
                    echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
                } else {
                    ob_end_clean();
                    echo json_encode(['success' => false, 'error' => 'Database error: ' . mysqli_error($conn)]);
                }
                mysqli_stmt_close($stmt);
            } else {
                ob_end_clean();
                echo json_encode(['success' => false, 'error' => 'Invalid data: message empty or no receiver']);
            }
        } catch (Exception $e) {
            ob_end_clean();
            echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
        }
        exit();
    }

    if ($_POST['action'] === 'get_messages') {
        $receiver_id = intval($_POST['receiver_id']);
        $last_id = intval($_POST['last_id']);
        $stmt = mysqli_prepare($conn, "
            SELECT m.id, m.sender_id, m.message, m.is_voice, m.created_at, u.name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)) AND m.id > ?
            ORDER BY m.created_at ASC
        ");
        mysqli_stmt_bind_param($stmt, "iiiii", $user_id, $receiver_id, $receiver_id, $user_id, $last_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $messages = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $messages[] = $row;
        }
        echo json_encode(['success' => true, 'messages' => $messages]);
        mysqli_stmt_close($stmt);
        exit();
    }

    // NEW: Mark messages as read
    if ($_POST['action'] === 'mark_as_read') {
        $sender_id = intval($_POST['sender_id']);
        
        // Mark all messages from sender_id to current user as read
        $stmt = mysqli_prepare($conn, "UPDATE messages SET read_status = 1 WHERE sender_id = ? AND receiver_id = ? AND read_status = 0");
        mysqli_stmt_bind_param($stmt, "ii", $sender_id, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
        }
        mysqli_stmt_close($stmt);
        exit();
    }

    if ($_POST['action'] === 'get_conversations') {
        $query = "
            SELECT 
                DISTINCT CASE 
                    WHEN m.sender_id = ? THEN m.receiver_id 
                    ELSE m.sender_id 
                END as contact_id
            FROM messages m
            WHERE m.sender_id = ? OR m.receiver_id = ?
        ";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iii", $user_id, $user_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $conversations = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $contact_id = $row['contact_id'];

            $user_stmt = mysqli_prepare($conn, "SELECT name FROM users WHERE id = ?");
            mysqli_stmt_bind_param($user_stmt, "i", $contact_id);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            $user_data = mysqli_fetch_assoc($user_result);
            mysqli_stmt_close($user_stmt);

            $msg_stmt = mysqli_prepare($conn, "
                SELECT message, is_voice
                FROM messages 
                WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            mysqli_stmt_bind_param($msg_stmt, "iiii", $user_id, $contact_id, $contact_id, $user_id);
            mysqli_stmt_execute($msg_stmt);
            $msg_result = mysqli_stmt_get_result($msg_stmt);
            $msg_data = mysqli_fetch_assoc($msg_result);
            mysqli_stmt_close($msg_stmt);

            $last_message = 'No messages';
            if ($msg_data) {
                $last_message = $msg_data['is_voice'] ? '🎤 Voice message' : $msg_data['message'];
            }

            $conversations[] = [
                'contact_id' => $contact_id,
                'contact_name' => $user_data['name'] ?? 'Unknown User',
                'last_message' => $last_message
            ];
        }

        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'conversations' => $conversations]);
        exit();
    }

    if ($_POST['action'] === 'get_contact_info') {
        $contact_id = intval($_POST['contact_id']);
        $stmt = mysqli_prepare($conn, "SELECT id, name FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $contact_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $contact = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($contact) {
            echo json_encode(['success' => true, 'contact' => $contact]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Contact not found']);
        }
        exit();
    }
}
$selected_contact = isset($_GET['user']) ? intval($_GET['user']) : 0;
include '../includes/header.php';
?>
<style>
    .messages-container {
        display: grid;
        grid-template-columns: 350px 1fr;
        height: calc(100vh - 150px);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        overflow: hidden
    }

    .conversations-panel {
        border-right: 1px solid #e0e0e0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .conversations-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
        flex-shrink: 0;
    }

    .conversations-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 1rem
    }

    .conversations-list {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .conversations-list::-webkit-scrollbar {
        width: 6px;
    }

    .conversations-list::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .conversations-list::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .conversations-list::-webkit-scrollbar-thumb:hover {
        background: #a1a1a1;
    }

    .conversation-item {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        gap: 1rem;
        align-items: center
    }

    .conversation-item:hover {
        background: #f9fafb
    }

    .conversation-item.active {
        background: #f5f5f5;
        border-left: 3px solid #1a1a1a
    }

    .conversation-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        flex-shrink: 0
    }

    .conversation-info {
        flex: 1;
        min-width: 0
    }

    .conversation-name {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem
    }

    .conversation-preview {
        font-size: 0.85rem;
        color: #666;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis
    }

    .chat-panel {
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .chat-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-shrink: 0;
    }

    .chat-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600
    }

    .chat-info {
        flex: 1
    }

    .chat-name {
        font-weight: 600;
        color: #1a1a1a
    }

    .chat-status {
        font-size: 0.85rem;
        color: #10b981
    }

    .chat-messages {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
        min-height: 0;
    }

    .chat-messages::-webkit-scrollbar {
        width: 8px;
    }

    .chat-messages::-webkit-scrollbar-track {
        background: #f9f9f9;
        border-radius: 4px;
    }

    .chat-messages::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 4px;
    }

    .chat-messages::-webkit-scrollbar-thumb:hover {
        background: #a1a1a1;
    }

    .message {
        display: flex;
        gap: 0.75rem;
        max-width: 70%;
        flex-shrink: 0;
    }

    .message.sent {
        align-self: flex-end;
        flex-direction: row-reverse
    }

    .message-avatar {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 600;
        flex-shrink: 0
    }

    .message-content {
        display: flex;
        flex-direction: column;
        gap: 0.25rem
    }

    .message-bubble {
        padding: 0.75rem 1rem;
        border-radius: 12px;
        background: #f5f5f5;
        color: #1a1a1a;
        word-wrap: break-word
    }

    .message.sent .message-bubble {
        background: #1a1a1a;
        color: #fff
    }

    .voice-message-player {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        background: #f5f5f5;
        min-width: 250px;
    }

    .message.sent .voice-message-player {
        background: #1a1a1a;
    }

    .voice-play-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
        transition: all 0.2s;
    }

    .message.sent .voice-play-btn {
        background: #fff;
        color: #1a1a1a;
    }

    .voice-play-btn:hover {
        transform: scale(1.05);
    }

    .voice-waveform {
        flex: 1;
        height: 28px;
        display: flex;
        align-items: center;
        gap: 2px;
    }

    .voice-bar {
        width: 3px;
        background: #666;
        border-radius: 2px;
        transition: all 0.1s;
    }

    .message.sent .voice-bar {
        background: #ccc;
    }

    .voice-duration {
        font-size: 0.75rem;
        color: #666;
        font-weight: 500;
        min-width: 35px;
    }

    .message.sent .voice-duration {
        color: #ccc;
    }

    .message-time {
        font-size: 0.75rem;
        color: #999;
        padding: 0 0.5rem
    }

    .chat-input {
        padding: 1.5rem;
        border-top: 1px solid #e0e0e0;
        display: flex;
        gap: 1rem;
        align-items: flex-end;
        background: #fff;
        flex-shrink: 0;
        position: relative;
    }

    .message-input {
        flex: 1;
        padding: 0.75rem 1rem;
        border: 1px solid #e0e0e0;
        border-radius: 24px;
        font-size: 0.95rem;
        resize: none;
        max-height: 100px;
        font-family: inherit
    }

    .message-input:focus {
        outline: none;
        border-color: #1a1a1a
    }

    .voice-button {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        border: 1px solid #e0e0e0;
        background: #fff;
        color: #1a1a1a;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
        transition: all 0.2s;
    }

    .voice-button:hover {
        background: #f5f5f5
    }

    .voice-button.recording {
        background: #ef4444;
        color: #fff;
        animation: pulse 1.5s infinite;
        border-color: #ef4444;
    }

    .send-button {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .send-button:hover {
        background: #333
    }

    .send-button:disabled {
        background: #ccc;
        cursor: not-allowed
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 1;
            transform: scale(1);
        }
        50% {
            opacity: 0.8;
            transform: scale(1.05);
        }
    }

    .no-messages {
        text-align: center;
        padding: 3rem;
        color: #999;
        font-size: 0.95rem
    }

    .recording-indicator {
        position: absolute;
        top: -45px;
        left: 50%;
        transform: translateX(-50%);
        background: #ef4444;
        color: #fff;
        padding: 0.65rem 1.25rem;
        border-radius: 24px;
        font-size: 0.9rem;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        display: none;
        align-items: center;
        gap: 0.65rem;
        z-index: 10;
    }

    .recording-indicator.active {
        display: flex;
    }

    .recording-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #fff;
        animation: pulse 1.5s infinite;
    }
</style>

<div class="container" style="max-width:1400px">
    <h1 style="font-size:2rem;font-weight:700;margin-bottom:2rem">Messages</h1>
    <div class="messages-container">
        <div class="conversations-panel">
            <div class="conversations-header">
                <div class="conversations-title">Conversations</div>
            </div>
            <div class="conversations-list" id="convList">
                <div class="no-messages">Loading...</div>
            </div>
        </div>
        <div class="chat-panel">
            <div class="chat-header" id="chatHead" style="display:none"></div>
            <div class="chat-messages" id="chatMsgs">
                <div class="no-messages">Select a conversation to start messaging</div>
            </div>
            <div class="chat-input" id="inputBox" style="<?php echo $selected_contact > 0 ? '' : 'display:none;'; ?>">
                <div class="recording-indicator" id="recIndicator">
                    <div class="recording-dot"></div>
                    <span>Recording...</span>
                </div>
                <textarea class="message-input" id="msgIn" placeholder="Type..." rows="1"></textarea>
                <button class="voice-button" id="voiceB">🎤</button>
                <button class="send-button" id="sendB">➤</button>
            </div>
        </div>
    </div>
</div>

<script>
    let curC = <?php echo $selected_contact; ?>,
        lastId = 0,
        msgInt, convInt, uid = <?php echo $user_id; ?>,
        curContactName = '';

    function loadC() {
        fetch('messages.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=get_conversations'
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    const l = document.getElementById('convList');
                    if (d.conversations.length === 0) {
                        l.innerHTML = '<div class="no-messages">No conversations yet</div>';
                        return;
                    }
                    l.innerHTML = d.conversations.map(c => `
                <div class="conversation-item ${c.contact_id==curC?'active':''}" onclick='openC(${c.contact_id},"${escapeHtml(c.contact_name)}")'>
                    <div class="conversation-avatar">${c.contact_name[0].toUpperCase()}</div>
                    <div class="conversation-info">
                        <div class="conversation-name">${escapeHtml(c.contact_name)}</div>
                        <div class="conversation-preview">${escapeHtml(c.last_message||'No messages')}</div>
                    </div>
                </div>
            `).join('');
                }
            })
            .catch(e => console.error('Error:', e));
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function markAsRead(contactId) {
        fetch('messages.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=mark_as_read&sender_id=${contactId}`
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                // Update the header badge count by triggering a reload or updating manually
                console.log('Messages marked as read');
            }
        })
        .catch(e => console.error('Mark as read error:', e));
    }

    function openC(id, name) {
        curC = id;
        curContactName = name;
        lastId = 0;

        window.history.pushState({}, '', '?user=' + id);

        // Mark messages from this contact as read
        markAsRead(id);

        document.getElementById('chatHead').style.display = 'flex';
        document.getElementById('chatHead').innerHTML = `
        <div class="chat-avatar">${name[0].toUpperCase()}</div>
        <div class="chat-info">
            <div class="chat-name">${escapeHtml(name)}</div>
            <div class="chat-status">● Online</div>
        </div>
    `;

        document.getElementById('inputBox').style.display = 'flex';

        fetch('messages.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=get_messages&receiver_id=${id}&last_id=0`
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    showM(d.messages, true);
                    if (d.messages.length > 0) lastId = d.messages[d.messages.length - 1].id;
                }
            });

        loadC();

        if (msgInt) clearInterval(msgInt);
        msgInt = setInterval(() => {
            fetch('messages.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=get_messages&receiver_id=${curC}&last_id=${lastId}`
                })
                .then(r => r.json())
                .then(d => {
                    if (d.success && d.messages.length > 0) {
                        showM(d.messages, false);
                        lastId = d.messages[d.messages.length - 1].id;
                        // Mark new messages as read
                        markAsRead(curC);
                    }
                });
        }, 2000);

        setTimeout(() => document.getElementById('msgIn').focus(), 100);
    }

    function createVoicePlayer(audioData) {
        const player = document.createElement('div');
        player.className = 'voice-message-player';
        
        const playBtn = document.createElement('button');
        playBtn.className = 'voice-play-btn';
        playBtn.innerHTML = '▶';
        
        const waveform = document.createElement('div');
        waveform.className = 'voice-waveform';
        
        for (let i = 0; i < 20; i++) {
            const bar = document.createElement('div');
            bar.className = 'voice-bar';
            bar.style.height = (Math.random() * 20 + 8) + 'px';
            waveform.appendChild(bar);
        }
        
        const durationSpan = document.createElement('span');
        durationSpan.className = 'voice-duration';
        durationSpan.textContent = '0:00';
        
        player.appendChild(playBtn);
        player.appendChild(waveform);
        player.appendChild(durationSpan);
        
        const audio = new Audio();
        let isPlaying = false;
        
        // Force load the audio immediately
        audio.src = audioData;
        audio.preload = 'metadata';
        audio.load();
        
        // Try to get duration as soon as possible
        const updateDuration = () => {
            if (audio.duration && !isNaN(audio.duration) && isFinite(audio.duration) && audio.duration > 0) {
                const mins = Math.floor(audio.duration / 60);
                const secs = Math.floor(audio.duration % 60);
                durationSpan.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
                return true;
            }
            return false;
        };
        
        // Multiple event listeners to catch duration ASAP
        audio.addEventListener('loadedmetadata', updateDuration);
        audio.addEventListener('loadeddata', updateDuration);
        audio.addEventListener('canplay', updateDuration);
        audio.addEventListener('durationchange', updateDuration);
        
        // Aggressive fallback - keep trying every 50ms for up to 3 seconds
        let attempts = 0;
        const maxAttempts = 60; // 3 seconds
        const checkDuration = setInterval(() => {
            attempts++;
            if (updateDuration() || attempts >= maxAttempts) {
                clearInterval(checkDuration);
            }
        }, 50);
        
        audio.addEventListener('ended', () => {
            playBtn.innerHTML = '▶';
            isPlaying = false;
            waveform.querySelectorAll('.voice-bar').forEach((bar, i) => {
                bar.style.height = (Math.random() * 20 + 8) + 'px';
                bar.style.opacity = '1';
            });
            updateDuration();
        });
        
        audio.addEventListener('timeupdate', () => {
            if (audio.duration && !isNaN(audio.duration) && isFinite(audio.duration)) {
                const progress = audio.currentTime / audio.duration;
                const bars = waveform.querySelectorAll('.voice-bar');
                bars.forEach((bar, i) => {
                    bar.style.opacity = (i / bars.length < progress) ? '0.5' : '1';
                });
                
                const remaining = audio.duration - audio.currentTime;
                if (!isNaN(remaining) && isFinite(remaining)) {
                    const mins = Math.floor(remaining / 60);
                    const secs = Math.floor(remaining % 60);
                    durationSpan.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
                }
            }
        });
        
        audio.addEventListener('error', (e) => {
            console.error('Audio error:', e);
            durationSpan.textContent = 'Error';
            playBtn.disabled = true;
        });
        
        playBtn.onclick = () => {
            if (isPlaying) {
                audio.pause();
                playBtn.innerHTML = '▶';
            } else {
                audio.play().catch(err => {
                    console.error('Play error:', err);
                    alert('Failed to play voice message');
                });
                playBtn.innerHTML = '⏸';
            }
            isPlaying = !isPlaying;
        };
        
        return player;
    }

    function showM(ms, cl) {
        const c = document.getElementById('chatMsgs');
        const shouldScroll = cl || (c.scrollHeight - c.scrollTop - c.clientHeight < 100);
        
        if (cl) c.innerHTML = '';

        if (ms.length === 0 && cl) {
            c.innerHTML = '<div class="no-messages">No messages yet. Start the conversation!</div>';
            return;
        }

        ms.forEach(m => {
            const s = m.sender_id == uid;
            const dv = document.createElement('div');
            dv.className = `message ${s?'sent':''}`;
            
            const avatar = document.createElement('div');
            avatar.className = 'message-avatar';
            avatar.textContent = m.sender_name[0].toUpperCase();
            
            const content = document.createElement('div');
            content.className = 'message-content';
            
            if (m.is_voice == 1) {
                const player = createVoicePlayer(m.message);
                content.appendChild(player);
            } else {
                const bubble = document.createElement('div');
                bubble.className = 'message-bubble';
                bubble.textContent = m.message;
                content.appendChild(bubble);
            }
            
            const time = document.createElement('div');
            time.className = 'message-time';
            time.textContent = timeA(m.created_at);
            content.appendChild(time);
            
            dv.appendChild(avatar);
            dv.appendChild(content);
            c.appendChild(dv);
        });

        if (shouldScroll) {
            setTimeout(() => c.scrollTop = c.scrollHeight, 10);
        }
    }

    function sendM() {
        const inp = document.getElementById('msgIn');
        const msg = inp.value.trim();

        if (!msg || curC === 0) return;

        const btn = document.getElementById('sendB');
        btn.disabled = true;

        const formData = new URLSearchParams();
        formData.append('action', 'send_message');
        formData.append('receiver_id', curC);
        formData.append('message', msg);
        formData.append('is_voice', '0');

        fetch('messages.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: formData.toString()
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    inp.value = '';
                    inp.style.height = 'auto';

                    setTimeout(() => {
                        fetch('messages.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded'
                                },
                                body: `action=get_messages&receiver_id=${curC}&last_id=0`
                            })
                            .then(r => r.json())
                            .then(d => {
                                if (d.success) {
                                    showM(d.messages, true);
                                    if (d.messages.length > 0) lastId = d.messages[d.messages.length - 1].id;
                                }
                            });
                    }, 100);

                    loadC();
                }
                btn.disabled = false;
                inp.focus();
            })
            .catch(err => {
                console.error('Send error:', err);
                btn.disabled = false;
            });
    }

    let isR = false, rec, chnk = [];

    function recV() {
        const btn = document.getElementById('voiceB');
        const indicator = document.getElementById('recIndicator');
        
        if (!isR) {
            navigator.mediaDevices.getUserMedia({ audio: true })
                .then(st => {
                    // Use lower bitrate for smaller file size
                    const options = {
                        mimeType: 'audio/webm;codecs=opus',
                        audioBitsPerSecond: 32000 // Lower bitrate = smaller file
                    };
                    
                    // Fallback if opus not supported
                    if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                        options.mimeType = 'audio/webm';
                    }
                    
                    rec = new MediaRecorder(st, options);
                    chnk = [];
                    
                    // Collect chunks as they become available
                    rec.ondataavailable = e => {
                        if (e.data.size > 0) {
                            chnk.push(e.data);
                        }
                    };
                    
                    rec.onstop = () => {
                        const bl = new Blob(chnk, { type: rec.mimeType });
                        
                        // Check blob size
                        console.log('Voice message size:', (bl.size / 1024 / 1024).toFixed(2), 'MB');
                        
                        if (bl.size > 15 * 1024 * 1024) { // 15MB limit
                            alert('Recording too long. Please keep it under 2 minutes.');
                            st.getTracks().forEach(t => t.stop());
                            return;
                        }
                        
                        const rd = new FileReader();
                        
                        rd.onloadend = () => {
                            const audioData = rd.result;
                            
                            console.log('Sending voice message...');
                            
                            // Send as FormData
                            const formData = new FormData();
                            formData.append('action', 'send_message');
                            formData.append('receiver_id', curC);
                            formData.append('message', audioData);
                            formData.append('is_voice', '1');
                            
                            fetch('messages.php', {
                                    method: 'POST',
                                    body: formData
                                })
                                .then(r => {
                                    console.log('Response status:', r.status);
                                    return r.text(); // Get as text first
                                })
                                .then(text => {
                                    console.log('Response:', text.substring(0, 200));
                                    try {
                                        const d = JSON.parse(text);
                                        if (d.success) {
                                            console.log('Voice message sent successfully!');
                                            setTimeout(() => {
                                                fetch('messages.php', {
                                                        method: 'POST',
                                                        headers: {
                                                            'Content-Type': 'application/x-www-form-urlencoded'
                                                        },
                                                        body: `action=get_messages&receiver_id=${curC}&last_id=0`
                                                    })
                                                    .then(r => r.json())
                                                    .then(d => {
                                                        if (d.success) {
                                                            showM(d.messages, true);
                                                            if (d.messages.length > 0) lastId = d.messages[d.messages.length - 1].id;
                                                        }
                                                    });
                                            }, 100);
                                            loadC();
                                        } else {
                                            console.error('Server error:', d.error);
                                            alert('Failed to send: ' + (d.error || 'Unknown error'));
                                        }
                                    } catch (e) {
                                        console.error('JSON parse error:', e);
                                        console.error('Response was:', text);
                                        alert('Server error. Check console for details.');
                                    }
                                })
                                .catch(err => {
                                    console.error('Network error:', err);
                                    alert('Failed to send voice message: ' + err.message);
                                });
                        };
                        
                        rd.onerror = () => {
                            console.error('FileReader error');
                            alert('Failed to process recording');
                        };
                        
                        rd.readAsDataURL(bl);
                        st.getTracks().forEach(t => t.stop());
                    };
                    
                    // Start recording with timeslice to get data chunks regularly
                    rec.start(1000); // Request data every 1 second
                    isR = true;
                    btn.classList.add('recording');
                    btn.textContent = '⏹️';
                    indicator.classList.add('active');
                })
                .catch(err => {
                    console.error('Microphone error:', err);
                    alert('Microphone access denied!');
                });
        } else {
            // Stop recording
            rec.stop();
            isR = false;
            btn.classList.remove('recording');
            btn.textContent = '🎤';
            indicator.classList.remove('active');
        }
    }

    function timeA(ts) {
        try {
            const d = new Date(ts);
            const now = new Date();
            const diff = now - d;
            if (diff < 60000) return 'Just now';
            if (diff < 3600000) return Math.floor(diff / 60000) + 'm ago';
            if (diff < 86400000) return d.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit'
            });
            return d.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric'
            });
        } catch (e) {
            return 'Just now';
        }
    }

    window.onload = () => {
        loadC();

        if (curC > 0) {
            fetch('messages.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=get_contact_info&contact_id=${curC}`
                })
                .then(r => r.json())
                .then(d => {
                    if (d.success && d.contact) {
                        openC(d.contact.id, d.contact.name);
                    }
                });
        }

        convInt = setInterval(loadC, 5000);

        const inp = document.getElementById('msgIn');
        inp.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });

        inp.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendM();
            }
        });

        document.getElementById('sendB').onclick = sendM;
        document.getElementById('voiceB').onclick = recV;
    };

    window.onbeforeunload = () => {
        if (msgInt) clearInterval(msgInt);
        if (convInt) clearInterval(convInt);
    };
</script>
<?php include '../includes/footer.php'; ?>