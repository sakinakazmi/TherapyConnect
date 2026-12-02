<?php
/**
 * Video Call Page
 * WebRTC-based video calling system
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in
if (!is_logged_in()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = "Video Call";

// Get appointment details
$appointment_id = isset($_GET['appointment']) ? intval($_GET['appointment']) : 0;
$appointment = null;

if ($appointment_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT a.*, 
               p.name as patient_name, 
               t.name as therapist_name
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        JOIN users t ON a.therapist_id = t.id
        WHERE a.id = ? AND (a.patient_id = ? OR a.therapist_id = ?)
    ");
    mysqli_stmt_bind_param($stmt, "iii", $appointment_id, $user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $appointment = mysqli_fetch_assoc($result);
    
    if (!$appointment) {
        header("Location: appointments.php");
        exit();
    }
}

$is_therapist = $_SESSION['role'] === 'therapist';
$other_user = $is_therapist ? $appointment['patient_name'] : $appointment['therapist_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Call - TherapyConnect</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #0a0a0a;
            color: #fff;
            overflow: hidden;
            height: 100vh;
        }

        .video-container {
            position: relative;
            width: 100%;
            height: 100vh;
            background: #000;
        }

        /* Video Elements */
        #remoteVideo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            background: #1a1a1a;
        }

        #localVideo {
            position: absolute;
            bottom: 80px;
            right: 20px;
            width: 250px;
            height: 180px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid #333;
            background: #1a1a1a;
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
            z-index: 10;
        }

        /* Call Info */
        .call-info {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(0,0,0,0.7);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            z-index: 10;
        }

        .call-status {
            font-size: 0.9rem;
            color: #10b981;
            margin-bottom: 0.5rem;
        }

        .call-participant {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .call-duration {
            font-size: 0.9rem;
            color: #999;
            margin-top: 0.5rem;
        }

        /* Controls */
        .call-controls {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 2rem;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            z-index: 10;
        }

        .control-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: none;
            background: rgba(255,255,255,0.1);
            color: #fff;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }

        .control-btn:hover {
            background: rgba(255,255,255,0.2);
            transform: scale(1.1);
        }

        .control-btn.active {
            background: #10b981;
        }

        .control-btn.muted {
            background: #ef4444;
        }

        .control-btn.end-call {
            background: #ef4444;
            width: 70px;
            height: 70px;
        }

        .control-btn.end-call:hover {
            background: #dc2626;
        }

        /* Waiting State */
        .waiting-state {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #1a1a1a;
            z-index: 5;
        }

        .waiting-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #333;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 600;
            margin-bottom: 2rem;
        }

        .waiting-text {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .waiting-subtext {
            color: #999;
            font-size: 1rem;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Connection Status */
        .connection-status {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(10px);
            font-size: 0.85rem;
            z-index: 10;
        }

        .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }

        .status-connected {
            background: #10b981;
        }

        .status-connecting {
            background: #f59e0b;
        }

        .status-disconnected {
            background: #ef4444;
        }

        /* Chat Sidebar */
        .chat-sidebar {
            position: absolute;
            right: -350px;
            top: 0;
            bottom: 0;
            width: 350px;
            background: rgba(0,0,0,0.95);
            backdrop-filter: blur(10px);
            transition: right 0.3s;
            z-index: 15;
            display: flex;
            flex-direction: column;
        }

        .chat-sidebar.open {
            right: 0;
        }

        .chat-header {
            padding: 1.5rem;
            border-bottom: 1px solid #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }

        .chat-message {
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .chat-input-area {
            padding: 1rem;
            border-top: 1px solid #333;
            display: flex;
            gap: 0.5rem;
        }

        .chat-input {
            flex: 1;
            padding: 0.75rem;
            background: rgba(255,255,255,0.1);
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-size: 0.9rem;
        }

        .chat-send {
            padding: 0.75rem 1.5rem;
            background: #10b981;
            border: none;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            #localVideo {
                width: 150px;
                height: 110px;
                bottom: 100px;
                right: 10px;
            }

            .call-controls {
                padding: 1rem;
            }

            .control-btn {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }

            .control-btn.end-call {
                width: 60px;
                height: 60px;
            }

            .chat-sidebar {
                width: 100%;
                right: -100%;
            }
        }
    </style>
</head>
<body>
    <div class="video-container">
        <!-- Remote Video -->
        <video id="remoteVideo" autoplay playsinline></video>
        
        <!-- Local Video -->
        <video id="localVideo" autoplay playsinline muted></video>

        <!-- Waiting State -->
        <div class="waiting-state" id="waitingState">
            <div class="waiting-avatar pulse">
                <?php echo strtoupper(substr($other_user, 0, 1)); ?>
            </div>
            <div class="waiting-text">Connecting to call...</div>
            <div class="waiting-subtext">Please wait while we establish the connection</div>
        </div>

        <!-- Call Info -->
        <div class="call-info">
            <div class="call-status" id="callStatus">● Connected</div>
            <div class="call-participant"><?php echo htmlspecialchars($other_user); ?></div>
            <div class="call-duration" id="callDuration">00:00</div>
        </div>

        <!-- Connection Status -->
        <div class="connection-status">
            <span class="status-dot status-connecting" id="statusDot"></span>
            <span id="statusText">Connecting...</span>
        </div>

        <!-- Call Controls -->
        <div class="call-controls">
            <button class="control-btn active" id="videoBtn" onclick="toggleVideo()">
                🎥
            </button>
            <button class="control-btn active" id="audioBtn" onclick="toggleAudio()">
                🎤
            </button>
            <button class="control-btn end-call" onclick="endCall()">
                📞
            </button>
            <button class="control-btn" id="chatBtn" onclick="toggleChat()">
                💬
            </button>
            <button class="control-btn" onclick="toggleFullscreen()">
                ⛶
            </button>
        </div>

        <!-- Chat Sidebar -->
        <div class="chat-sidebar" id="chatSidebar">
            <div class="chat-header">
                <span style="font-weight: 600;">In-Call Chat</span>
                <button style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;" onclick="toggleChat()">×</button>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="chat-message">
                    <strong>System:</strong> Chat is ready. Send messages during the call.
                </div>
            </div>
            <div class="chat-input-area">
                <input type="text" class="chat-input" id="chatInput" placeholder="Type a message...">
                <button class="chat-send" onclick="sendChatMessage()">Send</button>
            </div>
        </div>
    </div>

    <script>
        let localStream;
        let remoteStream;
        let peerConnection;
        let isVideoEnabled = true;
        let isAudioEnabled = true;
        let callStartTime;
        let durationInterval;

        const configuration = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' }
            ]
        };

        // Initialize call
        async function initializeCall() {
            try {
                // Get user media
                localStream = await navigator.mediaDevices.getUserMedia({
                    video: { 
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    },
                    audio: {
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true
                    }
                });

                document.getElementById('localVideo').srcObject = localStream;

                // Simulate connection (in production, use WebRTC signaling)
                setTimeout(() => {
                    connectCall();
                }, 2000);

            } catch (error) {
                console.error('Error accessing media devices:', error);
                alert('Could not access camera/microphone. Please check permissions.');
                updateStatus('disconnected', 'Error');
            }
        }

        // Simulate call connection
        function connectCall() {
            // Hide waiting state
            document.getElementById('waitingState').style.display = 'none';
            
            // Update status
            updateStatus('connected', 'Connected');
            
            // Start call duration timer
            startCallDuration();
            
            // In production, establish WebRTC peer connection here
            setupPeerConnection();
        }

        // Setup WebRTC peer connection
        function setupPeerConnection() {
            peerConnection = new RTCPeerConnection(configuration);

            // Add local stream tracks
            localStream.getTracks().forEach(track => {
                peerConnection.addTrack(track, localStream);
            });

            // Handle incoming streams
            peerConnection.ontrack = (event) => {
                if (!remoteStream) {
                    remoteStream = new MediaStream();
                    document.getElementById('remoteVideo').srcObject = remoteStream;
                }
                remoteStream.addTrack(event.track);
            };

            // Handle ICE candidates
            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    // Send candidate to remote peer (via signaling server)
                    console.log('ICE candidate:', event.candidate);
                }
            };

            // Monitor connection state
            peerConnection.onconnectionstatechange = () => {
                console.log('Connection state:', peerConnection.connectionState);
                
                if (peerConnection.connectionState === 'connected') {
                    updateStatus('connected', 'Connected');
                } else if (peerConnection.connectionState === 'disconnected') {
                    updateStatus('disconnected', 'Disconnected');
                } else if (peerConnection.connectionState === 'failed') {
                    updateStatus('disconnected', 'Connection Failed');
                }
            };
        }

        // Toggle video
        function toggleVideo() {
            isVideoEnabled = !isVideoEnabled;
            const videoTrack = localStream.getVideoTracks()[0];
            videoTrack.enabled = isVideoEnabled;
            
            const videoBtn = document.getElementById('videoBtn');
            if (isVideoEnabled) {
                videoBtn.classList.add('active');
                videoBtn.classList.remove('muted');
                videoBtn.textContent = '🎥';
            } else {
                videoBtn.classList.remove('active');
                videoBtn.classList.add('muted');
                videoBtn.textContent = '📹';
            }
        }

        // Toggle audio
        function toggleAudio() {
            isAudioEnabled = !isAudioEnabled;
            const audioTrack = localStream.getAudioTracks()[0];
            audioTrack.enabled = isAudioEnabled;
            
            const audioBtn = document.getElementById('audioBtn');
            if (isAudioEnabled) {
                audioBtn.classList.add('active');
                audioBtn.classList.remove('muted');
                audioBtn.textContent = '🎤';
            } else {
                audioBtn.classList.remove('active');
                audioBtn.classList.add('muted');
                audioBtn.textContent = '🎙️';
            }
        }

        // Toggle chat
        function toggleChat() {
            const chatSidebar = document.getElementById('chatSidebar');
            chatSidebar.classList.toggle('open');
        }

        // Send chat message
        function sendChatMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (message) {
                const messagesDiv = document.getElementById('chatMessages');
                const messageEl = document.createElement('div');
                messageEl.className = 'chat-message';
                messageEl.innerHTML = `<strong>You:</strong> ${message}`;
                messagesDiv.appendChild(messageEl);
                messagesDiv.scrollTop = messagesDiv.scrollHeight;
                
                input.value = '';
                
                // In production, send via data channel or signaling
            }
        }

        // Enter key to send
        document.getElementById('chatInput')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendChatMessage();
        });

        // End call
        function endCall() {
            if (confirm('Are you sure you want to end the call?')) {
                // Stop all tracks
                if (localStream) {
                    localStream.getTracks().forEach(track => track.stop());
                }
                
                // Close peer connection
                if (peerConnection) {
                    peerConnection.close();
                }
                
                // Clear duration interval
                if (durationInterval) {
                    clearInterval(durationInterval);
                }
                
                // Redirect back
                window.location.href = 'appointments.php';
            }
        }

        // Toggle fullscreen
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        }

        // Update connection status
        function updateStatus(status, text) {
            const dot = document.getElementById('statusDot');
            const statusText = document.getElementById('statusText');
            
            dot.className = 'status-dot status-' + status;
            statusText.textContent = text;
            
            document.getElementById('callStatus').textContent = status === 'connected' ? '● Connected' : '● ' + text;
        }

        // Start call duration timer
        function startCallDuration() {
            callStartTime = Date.now();
            
            durationInterval = setInterval(() => {
                const elapsed = Math.floor((Date.now() - callStartTime) / 1000);
                const minutes = Math.floor(elapsed / 60).toString().padStart(2, '0');
                const seconds = (elapsed % 60).toString().padStart(2, '0');
                document.getElementById('callDuration').textContent = `${minutes}:${seconds}`;
            }, 1000);
        }

        // Initialize on load
        window.addEventListener('load', () => {
            initializeCall();
        });

        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }
            if (peerConnection) {
                peerConnection.close();
            }
        });
    </script>
</body>
</html>