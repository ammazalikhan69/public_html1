<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);

$chatsFile = DATA_DIR . '/chats.json';
$allChats = file_exists($chatsFile) ? json_decode(file_get_contents($chatsFile), true) : [];
$userChats = isset($allChats[$_SESSION['username']]) ? $allChats[$_SESSION['username']] : ['messages' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        if (!isset($allChats[$_SESSION['username']])) {
            $allChats[$_SESSION['username']] = [
                'username' => $_SESSION['username'],
                'email' => $user['email'],
                'messages' => [],
                'unread_admin' => 0,
                'unread_user' => 0,
                'last_activity' => date('Y-m-d H:i:s')
            ];
        }
        $allChats[$_SESSION['username']]['messages'][] = [
            'sender' => 'user',
            'message' => $message,
            'time' => date('Y-m-d H:i:s')
        ];
        $allChats[$_SESSION['username']]['unread_admin'] = ($allChats[$_SESSION['username']]['unread_admin'] ?? 0) + 1;
        $allChats[$_SESSION['username']]['last_activity'] = date('Y-m-d H:i:s');
        saveJsonFile($chatsFile, $allChats);
        header('Location: support.php');
        exit;
    }
}

if (isset($allChats[$_SESSION['username']])) {
    $allChats[$_SESSION['username']]['unread_user'] = 0;
    saveJsonFile($chatsFile, $allChats);
    $userChats = $allChats[$_SESSION['username']];
}

$pageTitle = 'Support - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Support</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap" style="padding-bottom:80px;">
    <div style="display:flex;align-items:center;gap:12px;padding:10px 0 16px;">
        <div style="width:40px;height:40px;border-radius:12px;background:var(--grad-warm);display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-headset" style="color:white;font-size:0.95rem;"></i>
        </div>
        <div>
            <div style="font-weight:600;font-size:0.88rem;">Support Team</div>
            <div style="font-size:0.62rem;color:var(--lime);"><i class="fas fa-circle" style="font-size:4px;vertical-align:middle;"></i> Online</div>
        </div>
    </div>

    <div class="panel" style="padding:0;min-height:400px;">
        <div id="chatBox" style="height:calc(100vh - 280px);overflow-y:auto;padding:16px;">
            <?php if (empty($userChats['messages'])): ?>
            <div class="empty-box">
                <i class="fas fa-comments"></i>
                <p>Start a conversation</p>
            </div>
            <?php else: ?>
                <?php foreach ($userChats['messages'] as $msg): ?>
                <div class="bubble <?php echo $msg['sender'] === 'user' ? 'me' : 'them'; ?>">
                    <div><?php echo htmlspecialchars($msg['message']); ?></div>
                    <div class="btime"><?php echo date('M d, h:i A', strtotime($msg['time'])); ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="chat-dock">
    <div style="max-width:520px;margin:0 auto;">
        <form method="POST" style="display:flex;gap:8px;">
            <input type="text" name="message" class="input-field" placeholder="Type a message..." required autocomplete="off" style="flex:1;">
            <button type="submit" class="btn-warm" style="padding:12px 18px;">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

<script>
const chatBox = document.getElementById('chatBox');
chatBox.scrollTop = chatBox.scrollHeight;
function pollMessages() {
    fetch('api/get_messages.php').then(r => r.json()).then(data => {
        if (data.success && data.messages.length > 0) {
            let html = '';
            data.messages.forEach(msg => {
                const date = new Date(msg.time);
                const ts = date.toLocaleDateString('en-US', {month: 'short', day: 'numeric'}) + ', ' + date.toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit'});
                const cls = msg.sender === 'user' ? 'me' : 'them';
                html += '<div class="bubble ' + cls + '"><div>' + msg.message.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div><div class="btime">' + ts + '</div></div>';
            });
            chatBox.innerHTML = html;
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    }).catch(() => {});
}
setInterval(pollMessages, 5000);
</script>

<?php require_once 'includes/footer.php'; ?>
