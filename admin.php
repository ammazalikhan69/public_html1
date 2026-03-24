<?php
require_once 'includes/config.php';
requireAdmin();

$promoFile = DATA_DIR . '/promo_codes.json';
$chatsFile = DATA_DIR . '/chats.json';
$settingsFile = DATA_DIR . '/settings.json';
$settings = loadJsonFile($settingsFile);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $tasksFile = DATA_DIR . '/tasks.json';

    if ($action === 'save_popup_settings') {
        $imageUrl = trim($_POST['image_url'] ?? '');
        if (isset($_FILES['popup_image']) && $_FILES['popup_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['popup_image']['tmp_name'];
            $fileName = $_FILES['popup_image']['name'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            $allowed = ['jpg', 'gif', 'png', 'jpeg', 'webp'];
            if (in_array($fileExtension, $allowed)) {
                $uploadDir = './uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $newFileName = 'popup_' . time() . '.' . $fileExtension;
                if (move_uploaded_file($fileTmpPath, $uploadDir . $newFileName)) {
                    $imageUrl = 'uploads/' . $newFileName;
                }
            }
        }
        $popupSettings = [
            'enabled' => isset($_POST['enabled']) && $_POST['enabled'] == '1',
            'text' => trim($_POST['text']),
            'image_url' => $imageUrl,
            'button_link' => trim($_POST['button_link'] ?? ''),
            'button_text' => trim($_POST['button_text'] ?? 'Open')
        ];
        saveJsonFile(DATA_DIR . '/popup_settings.json', $popupSettings);
        header('Location: admin.php?tab=settings&success=popup_saved');
        exit;
    }

    if ($action === 'save_promo_link') {
        $settings['promo_channel_link'] = trim($_POST['promo_channel_link']);
        saveJsonFile($settingsFile, $settings);
        header('Location: admin.php?tab=promo&success=link_saved');
        exit;
    }

    if ($action === 'save_coin_rate') {
        $settings['coin_rate'] = max(1, floatval($_POST['coin_rate']));
        saveJsonFile($settingsFile, $settings);
        header('Location: admin.php?tab=settings&success=rate_saved');
        exit;
    }

    if ($action === 'save_referral_bonus') {
        $settings['referral_bonus'] = max(0, intval($_POST['referral_bonus']));
        $settings['welcome_bonus'] = max(0, intval($_POST['welcome_bonus']));
        saveJsonFile($settingsFile, $settings);
        header('Location: admin.php?tab=settings&success=bonus_saved');
        exit;
    }

    if ($action === 'add_task') {
        $tasks = loadJsonFile($tasksFile);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $reward = floatval($_POST['reward'] ?? 0);
        $platform = $_POST['platform'] ?? 'link';
        $iconData = isset($SOCIAL_ICONS[$platform]) ? $SOCIAL_ICONS[$platform] : $SOCIAL_ICONS['link'];
        $maxId = 0;
        foreach ($tasks as $t) { if (($t['id'] ?? 0) > $maxId) $maxId = $t['id']; }
        $tasks[] = [
            'id' => $maxId + 1,
            'title' => $title,
            'description' => $description,
            'link' => $link,
            'reward' => $reward,
            'icon' => $iconData['icon'],
            'icon_color' => $iconData['color'],
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s')
        ];
        saveJsonFile($tasksFile, $tasks);
        header('Location: admin.php?success=task_added');
        exit;
    }

    if ($action === 'delete_task') {
        $taskId = intval($_POST['task_id'] ?? 0);
        $tasks = loadJsonFile($tasksFile);
        foreach ($tasks as &$task) {
            if ($task['id'] == $taskId) $task['is_active'] = false;
        }
        saveJsonFile($tasksFile, $tasks);
        header('Location: admin.php?success=task_deleted');
        exit;
    }

    if ($action === 'add_promo') {
        $promos = loadJsonFile($promoFile);
        $code = strtoupper(trim($_POST['code']));
        $reward = floatval($_POST['reward']);
        if ($code && $reward > 0) {
            $maxId = 0;
            foreach ($promos as $p) { if (($p['id'] ?? 0) > $maxId) $maxId = $p['id']; }
            $promos[] = [
                'id' => $maxId + 1,
                'code' => $code,
                'reward' => $reward,
                'is_active' => true,
                'created_at' => date('Y-m-d H:i:s')
            ];
            saveJsonFile($promoFile, $promos);
        }
        header('Location: admin.php?tab=promo&success=promo_added');
        exit;
    }

    if ($action === 'delete_promo') {
        $promoId = intval($_POST['promo_id']);
        $promos = loadJsonFile($promoFile);
        foreach ($promos as &$promo) {
            if ($promo['id'] == $promoId) $promo['is_active'] = false;
        }
        saveJsonFile($promoFile, $promos);
        header('Location: admin.php?tab=promo&success=promo_deleted');
        exit;
    }

    if ($action === 'save_reg_video') {
        $settings['reg_video_id'] = trim($_POST['reg_video_id']);
        saveJsonFile($settingsFile, $settings);
        header('Location: admin.php?tab=settings&success=video_saved');
        exit;
    }

    if ($action === 'delete_all_chats') {
        saveJsonFile($chatsFile, []);
        header('Location: admin.php?tab=support&success=all_chats_deleted');
        exit;
    }

    if ($action === 'delete_chat') {
        $username = $_POST['chat_user'];
        $allChats = loadJsonFile($chatsFile);
        if (isset($allChats[$username])) {
            unset($allChats[$username]);
            saveJsonFile($chatsFile, $allChats);
        }
        header('Location: admin.php?tab=support&success=chat_deleted');
        exit;
    }

    if ($action === 'modify_coins') {
        $targetUser = trim($_POST['target_user'] ?? '');
        $coinChange = intval($_POST['coin_change'] ?? 0);
        $coinAction = $_POST['coin_action'] ?? 'add';
        if ($targetUser && $coinChange > 0) {
            $userData = getUserData($targetUser);
            if ($userData) {
                if ($coinAction === 'add') {
                    $userData['coins'] += $coinChange;
                    $userData['total_coins'] += $coinChange;
                    $userData['transactions'][] = [
                        'type' => 'bonus',
                        'amount' => $coinChange,
                        'description' => 'Admin bonus',
                        'date' => date('Y-m-d H:i:s')
                    ];
                    $userData['notifications'][] = [
                        'id' => uniqid(),
                        'title' => 'Coins Added!',
                        'message' => 'You received ' . number_format($coinChange) . ' coins from admin.',
                        'is_read' => false,
                        'date' => date('Y-m-d H:i:s')
                    ];
                } else {
                    $deduct = min($coinChange, $userData['coins']);
                    $userData['coins'] -= $deduct;
                    $userData['transactions'][] = [
                        'type' => 'deduction',
                        'amount' => -$deduct,
                        'description' => 'Admin deduction',
                        'date' => date('Y-m-d H:i:s')
                    ];
                    $userData['notifications'][] = [
                        'id' => uniqid(),
                        'title' => 'Coins Deducted',
                        'message' => number_format($deduct) . ' coins were deducted by admin.',
                        'is_read' => false,
                        'date' => date('Y-m-d H:i:s')
                    ];
                }
                saveUserData($targetUser, $userData);
            }
        }
        header('Location: admin.php?tab=users&success=coins_modified');
        exit;
    }

    if ($action === 'ban_user') {
        $targetUser = trim($_POST['target_user'] ?? '');
        $banReason = trim($_POST['ban_reason'] ?? 'No reason provided');
        if ($targetUser) {
            $userData = getUserData($targetUser);
            if ($userData) {
                $userData['is_banned'] = true;
                $userData['ban_reason'] = $banReason;
                $userData['banned_at'] = date('Y-m-d H:i:s');
                saveUserData($targetUser, $userData);
            }
        }
        header('Location: admin.php?tab=users&view=' . urlencode($targetUser) . '&success=user_banned');
        exit;
    }

    if ($action === 'unban_user') {
        $targetUser = trim($_POST['target_user'] ?? '');
        if ($targetUser) {
            $userData = getUserData($targetUser);
            if ($userData) {
                $userData['is_banned'] = false;
                $userData['ban_reason'] = null;
                $userData['banned_at'] = null;
                saveUserData($targetUser, $userData);
            }
        }
        header('Location: admin.php?tab=users&view=' . urlencode($targetUser) . '&success=user_unbanned');
        exit;
    }

    if ($action === 'delete_user') {
        $targetUser = trim($_POST['target_user'] ?? '');
        if ($targetUser) {
            $path = getUserDataPath($targetUser);
            if ($path && file_exists($path)) {
                unlink($path);
                $allChats = loadJsonFile($chatsFile);
                if (isset($allChats[$targetUser])) {
                    unset($allChats[$targetUser]);
                    saveJsonFile($chatsFile, $allChats);
                }
            }
        }
        header('Location: admin.php?tab=users&success=user_deleted');
        exit;
    }

    if ($action === 'send_reply') {
        $username = $_POST['chat_user'];
        $message = trim($_POST['message']);
        $allChats = loadJsonFile($chatsFile);
        if (isset($allChats[$username]) && !empty($message)) {
            $allChats[$username]['messages'][] = [
                'sender' => 'admin',
                'message' => $message,
                'time' => date('Y-m-d H:i:s')
            ];
            $allChats[$username]['unread_user'] = ($allChats[$username]['unread_user'] ?? 0) + 1;
            $allChats[$username]['unread_admin'] = 0;
            saveJsonFile($chatsFile, $allChats);
        }
        header('Location: admin.php?tab=support&chat=' . urlencode($username));
        exit;
    }
}

$tasksFile = DATA_DIR . '/tasks.json';
$tasks = loadJsonFile($tasksFile);
$promos = loadJsonFile($promoFile);
$allChats = loadJsonFile($chatsFile);
$users = getAllUsers();
$pendingWithdrawals = getAllPendingWithdrawals();
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'tasks';
$selectedChat = isset($_GET['chat']) ? $_GET['chat'] : null;

$totalUnreadChats = 0;
foreach ($allChats as $chat) {
    $totalUnreadChats += $chat['unread_admin'] ?? 0;
}

if ($selectedChat && isset($allChats[$selectedChat])) {
    $allChats[$selectedChat]['unread_admin'] = 0;
    saveJsonFile($chatsFile, $allChats);
}

$pageTitle = 'Admin Panel - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <div class="font-space" style="font-weight:700;font-size:1rem;">
        <i class="fas fa-lock clr-violet me-1"></i> Admin
    </div>
    <div class="topbar-actions">
        <a href="admin_logout.php" style="color:var(--red);"><i class="fas fa-arrow-right-from-bracket"></i></a>
    </div>
</div>

<div class="page-wrap" style="max-width:900px;">
    <?php if (isset($_GET['success'])): ?>
    <div class="toast-ok anim">
        <i class="fas fa-check me-2"></i>
        <?php
        $msgs = [
            'task_added' => 'Task created!',
            'task_deleted' => 'Task removed!',
            'promo_added' => 'Promo code created!',
            'promo_deleted' => 'Promo code removed!',
            'popup_saved' => 'Popup settings saved!',
            'link_saved' => 'Channel link saved!',
            'video_saved' => 'Video updated!',
            'rate_saved' => 'Coin rate updated!',
            'bonus_saved' => 'Referral bonus updated!',
            'chat_deleted' => 'Chat removed!',
            'all_chats_deleted' => 'All chats cleared!',
            'withdrawal_processed' => 'Withdrawal processed!',
            'coins_modified' => 'User coins updated!',
            'user_banned' => 'User has been banned!',
            'user_unbanned' => 'User has been unbanned!',
            'user_deleted' => 'User account deleted!'
        ];
        echo $msgs[$_GET['success']] ?? 'Action completed!';
        ?>
    </div>
    <?php endif; ?>

    <div class="scroll-stats anim" style="margin-bottom:20px;">
        <div class="stat-chip cool" style="flex:1;">
            <div class="sv"><?php echo count($users); ?></div>
            <div class="sl">Users</div>
        </div>
        <div class="stat-chip warm" style="flex:1;">
            <div class="sv"><?php echo count(array_filter($tasks, function($t) { return $t['is_active'] ?? true; })); ?></div>
            <div class="sl">Tasks</div>
        </div>
        <div class="stat-chip ocean" style="flex:1;">
            <div class="sv"><?php echo count(array_filter($promos, function($p) { return $p['is_active'] ?? true; })); ?></div>
            <div class="sl">Promos</div>
        </div>
        <div class="stat-chip" style="flex:1;"><div class="sv clr-rose"><?php echo count($pendingWithdrawals); ?></div><div class="sl">Pending</div></div>
    </div>

    <div class="admin-tabs anim" style="animation-delay:0.05s;">
        <?php
        $tabs = [
            'tasks' => ['fas fa-clipboard-check', 'Tasks'],
            'promo' => ['fas fa-ticket', 'Promos'],
            'support' => ['fas fa-message', 'Chat'],
            'users' => ['fas fa-users', 'Users'],
            'withdrawals' => ['fas fa-wallet', 'Withdrawals'],
            'settings' => ['fas fa-gear', 'Config']
        ];
        foreach ($tabs as $key => $info): ?>
        <a class="admin-tab <?php echo $activeTab === $key ? 'on' : ''; ?>" href="?tab=<?php echo $key; ?>">
            <i class="<?php echo $info[0]; ?> me-1"></i><?php echo $info[1]; ?>
            <?php if ($key === 'support' && $totalUnreadChats > 0): ?>
            <span class="badge-count" style="position:relative;top:-1px;left:2px;"><?php echo $totalUnreadChats; ?></span>
            <?php elseif ($key === 'withdrawals' && count($pendingWithdrawals) > 0): ?>
            <span class="badge-count" style="position:relative;top:-1px;left:2px;"><?php echo count($pendingWithdrawals); ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($activeTab === 'settings'): ?>
    <div class="panel anim">
        <div class="sec-label"><i class="fas fa-coins me-1 clr-orange"></i> Coin Rate</div>
        <form method="POST">
            <input type="hidden" name="action" value="save_coin_rate">
            <div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end;">
                <div>
                    <label class="field-label">Coins per 1 unit of currency</label>
                    <input type="number" class="input-field" name="coin_rate" min="1" step="1" value="<?php echo htmlspecialchars($settings['coin_rate'] ?? DEFAULT_COIN_RATE); ?>" required>
                </div>
                <button type="submit" class="btn-warm" style="padding:14px 20px;"><i class="fas fa-floppy-disk"></i></button>
            </div>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.04s;">
        <div class="sec-label"><i class="fas fa-user-plus me-1 clr-mint"></i> Referral & Welcome Bonus</div>
        <form method="POST">
            <input type="hidden" name="action" value="save_referral_bonus">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:end;">
                <div>
                    <label class="field-label">Referral Bonus (coins)</label>
                    <input type="number" class="input-field" name="referral_bonus" min="0" step="1" value="<?php echo htmlspecialchars($settings['referral_bonus'] ?? REFERRAL_BONUS_COINS); ?>" required>
                </div>
                <div>
                    <label class="field-label">Welcome Bonus (coins)</label>
                    <input type="number" class="input-field" name="welcome_bonus" min="0" step="1" value="<?php echo htmlspecialchars($settings['welcome_bonus'] ?? WELCOME_BONUS_COINS); ?>" required>
                </div>
            </div>
            <div style="margin-top:12px;">
                <button type="submit" class="btn-cool"><i class="fas fa-floppy-disk me-1"></i>Save Bonus Settings</button>
            </div>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.08s;">
        <div class="sec-label"><i class="fas fa-bullhorn me-1 clr-violet"></i> Popup Notification</div>
        <?php
        $popupFile = DATA_DIR . '/popup_settings.json';
        $popupSettings = file_exists($popupFile) ? json_decode(file_get_contents($popupFile), true) : ['enabled' => false, 'text' => ''];
        ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_popup_settings">
            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="enabled" value="1" id="popupEnabled" <?php echo ($popupSettings['enabled'] ?? false) ? 'checked' : ''; ?>>
                    <label class="form-check-label field-label" for="popupEnabled" style="margin-bottom:0;">Active</label>
                </div>
            </div>
            <div class="mb-3">
                <label class="field-label">Message</label>
                <textarea class="input-field" name="text" rows="3" placeholder="Popup message..." required style="resize:vertical;"><?php echo htmlspecialchars($popupSettings['text'] ?? ''); ?></textarea>
            </div>
            <div class="mb-3">
                <label class="field-label">Image</label>
                <?php if (!empty($popupSettings['image_url'])): ?>
                <div class="mb-2"><img src="<?php echo htmlspecialchars($popupSettings['image_url']); ?>" alt="Current" style="max-height:60px;border-radius:10px;"></div>
                <?php endif; ?>
                <input type="file" class="input-field mb-2" name="popup_image" accept="image/*">
                <input type="url" class="input-field" name="image_url" placeholder="Or paste image URL" value="<?php echo htmlspecialchars($popupSettings['image_url'] ?? ''); ?>">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" class="mb-3">
                <div>
                    <label class="field-label">Button Link</label>
                    <input type="url" class="input-field" name="button_link" value="<?php echo htmlspecialchars($popupSettings['button_link'] ?? ''); ?>">
                </div>
                <div>
                    <label class="field-label">Button Text</label>
                    <input type="text" class="input-field" name="button_text" value="<?php echo htmlspecialchars($popupSettings['button_text'] ?? 'Open'); ?>">
                </div>
            </div>
            <button type="submit" class="btn-cool"><i class="fas fa-floppy-disk me-1"></i>Save Popup</button>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.08s;">
        <div class="sec-label"><i class="fas fa-play me-1 clr-mint"></i> Registration Video</div>
        <form method="POST">
            <input type="hidden" name="action" value="save_reg_video">
            <div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end;">
                <div>
                    <label class="field-label">YouTube Video ID</label>
                    <input type="text" class="input-field" name="reg_video_id" placeholder="dQw4w9WgXcQ" value="<?php echo htmlspecialchars($settings['reg_video_id'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn-warm" style="padding:14px 20px;"><i class="fas fa-floppy-disk"></i></button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($activeTab === 'tasks'): ?>
    <div class="panel anim">
        <div class="sec-label"><i class="fas fa-plus me-1 clr-coral"></i> New Task</div>
        <form method="POST">
            <input type="hidden" name="action" value="add_task">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" class="mb-3">
                <input type="text" class="input-field" name="title" placeholder="Task title" required>
                <select class="input-field" name="platform">
                    <?php foreach ($SOCIAL_ICONS as $key => $icon): ?>
                    <option value="<?php echo $key; ?>"><?php echo ucfirst($key); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <input type="text" class="input-field" name="description" placeholder="Description" required>
            </div>
            <div style="display:grid;grid-template-columns:2fr 1fr;gap:10px;" class="mb-3">
                <input type="url" class="input-field" name="link" placeholder="URL" required>
                <input type="number" step="1" class="input-field" name="reward" placeholder="Coins" required>
            </div>
            <button type="submit" class="btn-warm"><i class="fas fa-plus me-1"></i>Add Task</button>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.04s;">
        <div class="sec-label"><i class="fas fa-list me-1 clr-sky"></i> Active Tasks</div>
        <?php $activeTasks = array_filter($tasks, function($t) { return $t['is_active'] ?? true; });
        if (empty($activeTasks)): ?>
        <p style="color:var(--txt3);">No tasks yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-tbl">
                <thead><tr><th>#</th><th>Title</th><th>Type</th><th>Coins</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($activeTasks as $task): ?>
                    <tr>
                        <td><?php echo $task['id']; ?></td>
                        <td><?php echo htmlspecialchars($task['title']); ?></td>
                        <td><i class="<?php echo $task['icon']; ?>" style="color:<?php echo $task['icon_color']; ?>"></i></td>
                        <td><span class="clr-orange"><i class="fas fa-coins me-1"></i><?php echo number_format($task['reward']); ?></span></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="delete_task">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <button type="submit" class="btn-ghost" style="padding:6px 10px;color:var(--red);" onclick="return confirm('Remove?')"><i class="fas fa-trash-can"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($activeTab === 'promo'): ?>
    <div class="panel anim">
        <div class="sec-label"><i class="fas fa-plus me-1 clr-coral"></i> New Code</div>
        <form method="POST">
            <input type="hidden" name="action" value="add_promo">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" class="mb-3">
                <input type="text" class="input-field" name="code" placeholder="CODE (e.g. FREE100)" required style="text-transform:uppercase;">
                <input type="number" step="1" class="input-field" name="reward" placeholder="Coin reward" required>
            </div>
            <button type="submit" class="btn-warm"><i class="fas fa-plus me-1"></i>Add</button>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.04s;">
        <div class="sec-label"><i class="fas fa-ticket me-1 clr-orange"></i> Active Codes</div>
        <?php $activePromos = array_filter($promos, function($p) { return $p['is_active'] ?? true; });
        if (empty($activePromos)): ?>
        <p style="color:var(--txt3);">No promo codes.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-tbl">
                <thead><tr><th>Code</th><th>Coins</th><th>Created</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($activePromos as $promo): ?>
                    <tr>
                        <td><code style="background:rgba(255,107,53,0.1);padding:3px 8px;border-radius:6px;color:var(--coral);"><?php echo $promo['code']; ?></code></td>
                        <td><span class="clr-orange"><i class="fas fa-coins me-1"></i><?php echo number_format($promo['reward']); ?></span></td>
                        <td style="color:var(--txt3);"><?php echo date('M d, Y', strtotime($promo['created_at'])); ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="delete_promo">
                                <input type="hidden" name="promo_id" value="<?php echo $promo['id']; ?>">
                                <button type="submit" class="btn-ghost" style="padding:6px 10px;color:var(--red);" onclick="return confirm('Remove?')"><i class="fas fa-trash-can"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="panel anim" style="animation-delay:0.08s;">
        <div class="sec-label"><i class="fas fa-link me-1 clr-mint"></i> Promo Channel</div>
        <form method="POST">
            <input type="hidden" name="action" value="save_promo_link">
            <div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end;">
                <input type="url" class="input-field" name="promo_channel_link" placeholder="https://chat.whatsapp.com/..." value="<?php echo htmlspecialchars($settings['promo_channel_link'] ?? ''); ?>">
                <button type="submit" class="btn-warm" style="padding:14px 20px;"><i class="fas fa-floppy-disk"></i></button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($activeTab === 'support'): ?>
    <?php if ($selectedChat && isset($allChats[$selectedChat])): ?>
    <div class="panel anim">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <div>
                <div style="font-weight:700;"><?php echo htmlspecialchars($selectedChat); ?></div>
                <div style="font-size:0.68rem;color:var(--txt3);"><?php echo htmlspecialchars($allChats[$selectedChat]['email'] ?? ''); ?></div>
            </div>
            <a href="?tab=support" class="btn-ghost" style="padding:8px 14px;font-size:0.78rem;"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>
        <div style="max-height:380px;overflow-y:auto;padding:12px;background:var(--bg-base);border-radius:14px;" id="adminChat">
            <?php foreach ($allChats[$selectedChat]['messages'] as $msg): ?>
            <div class="bubble <?php echo $msg['sender'] === 'user' ? 'them' : 'me'; ?>">
                <div><?php echo htmlspecialchars($msg['message']); ?></div>
                <div class="btime"><?php echo date('M d, h:i A', strtotime($msg['time'])); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <form method="POST" style="display:flex;gap:8px;margin-top:12px;">
            <input type="hidden" name="action" value="send_reply">
            <input type="hidden" name="chat_user" value="<?php echo htmlspecialchars($selectedChat); ?>">
            <input type="text" name="message" class="input-field" placeholder="Type reply..." required style="flex:1;">
            <button type="submit" class="btn-warm" style="padding:12px 18px;"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
    <script>document.getElementById('adminChat').scrollTop = document.getElementById('adminChat').scrollHeight;</script>
    <?php else: ?>
    <div class="panel anim">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <div class="sec-label" style="margin-bottom:0;"><i class="fas fa-message me-1 clr-mint"></i> Conversations</div>
            <?php if (!empty($allChats)): ?>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete_all_chats">
                <button type="submit" class="btn-ghost" style="padding:6px 12px;font-size:0.68rem;color:var(--red);" onclick="return confirm('Clear all conversations?')">
                    <i class="fas fa-trash-can me-1"></i>Clear All
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php if (empty($allChats)): ?>
        <p style="color:var(--txt3);">No conversations yet.</p>
        <?php else: ?>
            <?php foreach ($allChats as $username => $chat): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px;margin-bottom:8px;background:var(--bg-base);border-radius:14px;">
                <a href="?tab=support&chat=<?php echo urlencode($username); ?>" style="display:flex;align-items:center;gap:12px;flex:1;color:var(--txt);">
                    <div style="width:36px;height:36px;border-radius:10px;background:var(--grad-cool);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.82rem;color:white;flex-shrink:0;">
                        <?php echo strtoupper(substr($username, 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:0.85rem;">
                            <?php echo htmlspecialchars($username); ?>
                            <?php if (($chat['unread_admin'] ?? 0) > 0): ?>
                            <span class="badge-count" style="position:relative;top:-1px;left:4px;"><?php echo $chat['unread_admin']; ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:0.62rem;color:var(--txt3);"><?php echo date('M d, H:i', strtotime($chat['last_activity'] ?? 'now')); ?></div>
                    </div>
                </a>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="delete_chat">
                    <input type="hidden" name="chat_user" value="<?php echo htmlspecialchars($username); ?>">
                    <button type="submit" class="btn-ghost" style="padding:6px 10px;color:var(--red);" onclick="return confirm('Remove?')"><i class="fas fa-trash-can"></i></button>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($activeTab === 'users'): ?>
    <?php
    $viewUser = isset($_GET['view']) ? trim($_GET['view']) : null;
    $viewUserData = $viewUser ? getUserData($viewUser) : null;
    ?>

    <?php if ($viewUserData): ?>
    <?php $lvl = getUserLevel($viewUserData['total_coins'] ?? 0); ?>
    <div class="panel anim">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <div class="sec-label" style="margin-bottom:0;"><i class="fas fa-user me-1 clr-sky"></i> User Details</div>
            <a href="?tab=users" class="btn-ghost" style="padding:8px 14px;font-size:0.78rem;"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>

        <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
            <div style="width:50px;height:50px;border-radius:14px;background:var(--grad-cool);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;color:white;flex-shrink:0;">
                <?php echo strtoupper(substr($viewUserData['username'], 0, 1)); ?>
            </div>
            <div>
                <div style="font-weight:700;font-size:1rem;">
                    <?php echo htmlspecialchars($viewUserData['username']); ?>
                    <?php if (!empty($viewUserData['is_banned'])): ?>
                    <span style="background:rgba(239,68,68,0.15);color:var(--red);padding:2px 8px;border-radius:6px;font-size:0.65rem;font-weight:600;margin-left:6px;">BANNED</span>
                    <?php endif; ?>
                </div>
                <div style="font-size:0.78rem;color:var(--txt3);"><?php echo htmlspecialchars($viewUserData['email']); ?></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:20px;">
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;text-align:center;">
                <div style="font-weight:700;font-size:1rem;color:var(--orange);"><i class="fas fa-coins me-1"></i><?php echo number_format($viewUserData['coins'] ?? 0); ?></div>
                <div style="font-size:0.65rem;color:var(--txt3);">Current Coins</div>
            </div>
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;text-align:center;">
                <div style="font-weight:700;font-size:1rem;color:var(--mint);"><?php echo number_format($viewUserData['total_coins'] ?? 0); ?></div>
                <div style="font-size:0.65rem;color:var(--txt3);">Total Earned</div>
            </div>
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;text-align:center;">
                <div style="font-weight:700;font-size:1rem;"><span style="color:<?php echo $lvl['color']; ?>;"><i class="<?php echo $lvl['icon']; ?> me-1"></i><?php echo $lvl['name']; ?></span></div>
                <div style="font-size:0.65rem;color:var(--txt3);">Rank</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;">
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;">
                <div style="font-size:0.7rem;color:var(--txt3);margin-bottom:4px;"><i class="fas fa-globe me-1"></i>Country</div>
                <div style="font-weight:600;font-size:0.85rem;"><?php echo htmlspecialchars($viewUserData['country'] ?? 'N/A'); ?></div>
            </div>
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;">
                <div style="font-size:0.7rem;color:var(--txt3);margin-bottom:4px;"><i class="fab fa-whatsapp me-1"></i>WhatsApp</div>
                <div style="font-weight:600;font-size:0.85rem;"><?php echo htmlspecialchars($viewUserData['whatsapp'] ?? 'N/A'); ?></div>
            </div>
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;">
                <div style="font-size:0.7rem;color:var(--txt3);margin-bottom:4px;"><i class="fas fa-users me-1"></i>Referrals</div>
                <div style="font-weight:600;font-size:0.85rem;"><?php echo $viewUserData['referral_count'] ?? 0; ?> (<?php echo number_format($viewUserData['referral_earnings'] ?? 0); ?> coins)</div>
            </div>
            <div style="background:var(--bg-base);border-radius:12px;padding:12px;">
                <div style="font-size:0.7rem;color:var(--txt3);margin-bottom:4px;"><i class="fas fa-calendar me-1"></i>Joined</div>
                <div style="font-weight:600;font-size:0.85rem;"><?php echo date('M d, Y', strtotime($viewUserData['created_at'])); ?></div>
            </div>
        </div>

        <?php if (!empty($viewUserData['referred_by'])): ?>
        <div style="background:var(--bg-base);border-radius:12px;padding:12px;margin-bottom:20px;">
            <div style="font-size:0.7rem;color:var(--txt3);margin-bottom:4px;"><i class="fas fa-link me-1"></i>Referred By</div>
            <div style="font-weight:600;font-size:0.85rem;"><?php echo htmlspecialchars($viewUserData['referred_by']); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($viewUserData['team_members'])): ?>
        <div style="background:var(--bg-base);border-radius:12px;padding:12px;margin-bottom:20px;">
            <div style="font-size:0.7rem;color:var(--txt3);margin-bottom:4px;"><i class="fas fa-people-group me-1"></i>Team Members</div>
            <div style="font-weight:600;font-size:0.85rem;"><?php echo htmlspecialchars(implode(', ', $viewUserData['team_members'])); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($viewUserData['is_banned'])): ?>
        <div style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:12px;padding:14px;margin-bottom:20px;">
            <div style="font-size:0.7rem;color:var(--red);margin-bottom:4px;font-weight:600;"><i class="fas fa-ban me-1"></i>Ban Reason</div>
            <div style="font-size:0.85rem;"><?php echo htmlspecialchars($viewUserData['ban_reason'] ?? 'No reason provided'); ?></div>
            <div style="font-size:0.65rem;color:var(--txt3);margin-top:4px;">Banned on <?php echo date('M d, Y H:i', strtotime($viewUserData['banned_at'] ?? 'now')); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($viewUserData['transactions'])): ?>
        <div style="margin-bottom:20px;">
            <div style="font-weight:600;font-size:0.82rem;margin-bottom:10px;"><i class="fas fa-clock-rotate-left me-1 clr-sky"></i> Recent Transactions</div>
            <?php $recentTx = array_slice(array_reverse($viewUserData['transactions']), 0, 10); ?>
            <?php foreach ($recentTx as $tx): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 12px;background:var(--bg-base);border-radius:10px;margin-bottom:4px;">
                <div>
                    <div style="font-size:0.78rem;font-weight:600;"><?php echo htmlspecialchars($tx['description']); ?></div>
                    <div style="font-size:0.62rem;color:var(--txt3);"><?php echo date('M d, Y H:i', strtotime($tx['date'])); ?></div>
                </div>
                <div style="font-weight:700;font-size:0.82rem;color:<?php echo $tx['amount'] >= 0 ? 'var(--mint)' : 'var(--red)'; ?>;">
                    <?php echo $tx['amount'] >= 0 ? '+' : ''; ?><?php echo number_format($tx['amount']); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="panel anim" style="animation-delay:0.04s;">
        <div class="sec-label"><i class="fas fa-coins me-1 clr-orange"></i> Manage Coins</div>
        <form method="POST">
            <input type="hidden" name="action" value="modify_coins">
            <input type="hidden" name="target_user" value="<?php echo htmlspecialchars($viewUser); ?>">
            <div style="display:grid;grid-template-columns:1fr auto auto;gap:10px;align-items:end;">
                <div>
                    <label class="field-label">Amount</label>
                    <input type="number" name="coin_change" class="input-field" min="1" required placeholder="Coins">
                </div>
                <button type="submit" name="coin_action" value="add" class="btn-warm" style="padding:14px 16px;"><i class="fas fa-plus"></i></button>
                <button type="submit" name="coin_action" value="remove" class="btn-ghost" style="padding:14px 16px;color:var(--red);border:1px solid rgba(239,68,68,0.2);"><i class="fas fa-minus"></i></button>
            </div>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.08s;">
        <?php if (empty($viewUserData['is_banned'])): ?>
        <div class="sec-label"><i class="fas fa-ban me-1" style="color:var(--red);"></i> Ban User</div>
        <form method="POST">
            <input type="hidden" name="action" value="ban_user">
            <input type="hidden" name="target_user" value="<?php echo htmlspecialchars($viewUser); ?>">
            <div class="mb-3">
                <label class="field-label">Ban Reason</label>
                <textarea class="input-field" name="ban_reason" rows="2" placeholder="Reason shown to the user..." required style="resize:vertical;"></textarea>
            </div>
            <button type="submit" class="btn-ghost" style="width:100%;color:var(--red);border:1px solid rgba(239,68,68,0.2);padding:12px;" onclick="return confirm('Ban this user? They will not be able to log in.')"><i class="fas fa-ban me-1"></i>Ban User</button>
        </form>
        <?php else: ?>
        <div class="sec-label"><i class="fas fa-unlock me-1 clr-mint"></i> Unban User</div>
        <form method="POST">
            <input type="hidden" name="action" value="unban_user">
            <input type="hidden" name="target_user" value="<?php echo htmlspecialchars($viewUser); ?>">
            <button type="submit" class="btn-cool" style="width:100%;padding:12px;" onclick="return confirm('Unban this user?')"><i class="fas fa-unlock me-1"></i>Unban User</button>
        </form>
        <?php endif; ?>
    </div>

    <div class="panel anim" style="animation-delay:0.12s;">
        <div class="sec-label"><i class="fas fa-trash-can me-1" style="color:var(--red);"></i> Delete Account</div>
        <p style="font-size:0.78rem;color:var(--txt3);margin-bottom:12px;">This will permanently delete this user's account and all their data. This action cannot be undone.</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="target_user" value="<?php echo htmlspecialchars($viewUser); ?>">
            <button type="submit" class="btn-ghost" style="width:100%;color:var(--red);border:1px solid rgba(239,68,68,0.2);padding:12px;" onclick="return confirm('PERMANENTLY DELETE this account? This cannot be undone!')"><i class="fas fa-trash-can me-1"></i>Delete Account</button>
        </form>
    </div>

    <?php else: ?>

    <div class="panel anim">
        <div class="sec-label"><i class="fas fa-magnifying-glass me-1 clr-sky"></i> Search Users</div>
        <input type="text" id="userSearchInput" class="input-field" placeholder="Search by username or email..." oninput="filterUsers()" style="margin-bottom:10px;">
    </div>

    <div class="panel anim" style="animation-delay:0.02s;">
        <div class="sec-label"><i class="fas fa-coins me-1 clr-orange"></i> Manage User Coins</div>
        <form method="POST">
            <input type="hidden" name="action" value="modify_coins">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" class="mb-3">
                <div>
                    <label class="field-label">Username</label>
                    <select name="target_user" class="input-field" required>
                        <option value="">Select user</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?php echo htmlspecialchars($u['username']); ?>"><?php echo htmlspecialchars($u['username']); ?> (<?php echo number_format($u['coins'] ?? 0); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="field-label">Amount</label>
                    <input type="number" name="coin_change" class="input-field" min="1" required placeholder="Coins">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <button type="submit" name="coin_action" value="add" class="btn-warm" style="width:100%;"><i class="fas fa-plus me-1"></i>Add Coins</button>
                <button type="submit" name="coin_action" value="remove" class="btn-ghost" style="width:100%;color:var(--red);border:1px solid rgba(239,68,68,0.2);"><i class="fas fa-minus me-1"></i>Remove Coins</button>
            </div>
        </form>
    </div>

    <div class="panel anim" style="animation-delay:0.04s;">
        <div class="sec-label"><i class="fas fa-users me-1 clr-sky"></i> All Users (<?php echo count($users); ?>)</div>
        <?php if (empty($users)): ?>
        <p style="color:var(--txt3);">No users registered.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-tbl" id="usersTable">
                <thead><tr><th>Username</th><th>Email</th><th>Coins</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u):
                        $lvl = getUserLevel($u['total_coins'] ?? 0);
                        $isBanned = !empty($u['is_banned']);
                    ?>
                    <tr>
                        <td style="font-weight:600;">
                            <?php echo htmlspecialchars($u['username']); ?>
                            <?php if ($isBanned): ?>
                            <span style="background:rgba(239,68,68,0.15);color:var(--red);padding:1px 6px;border-radius:4px;font-size:0.6rem;font-weight:600;margin-left:4px;">BAN</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:var(--txt3);"><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><span class="clr-orange"><i class="fas fa-coins me-1"></i><?php echo number_format($u['coins'] ?? 0); ?></span></td>
                        <td><span style="color:<?php echo $lvl['color']; ?>;font-weight:600;font-size:0.78rem;"><i class="<?php echo $lvl['icon']; ?> me-1"></i><?php echo $lvl['name']; ?></span></td>
                        <td>
                            <a href="?tab=users&view=<?php echo urlencode($u['username']); ?>" class="btn-ghost" style="padding:6px 10px;font-size:0.72rem;"><i class="fas fa-eye"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="noUserResults" style="display:none;text-align:center;padding:20px;color:var(--txt3);font-size:0.85rem;">
            <i class="fas fa-user-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>
            No users found
        </div>
        <?php endif; ?>
    </div>
    <script>
    function filterUsers() {
        const query = document.getElementById('userSearchInput').value.toLowerCase().trim();
        const table = document.getElementById('usersTable');
        if (!table) return;
        const rows = table.querySelectorAll('tbody tr');
        let visibleCount = 0;
        rows.forEach(row => {
            const username = row.cells[0].textContent.toLowerCase();
            const email = row.cells[1].textContent.toLowerCase();
            const match = !query || username.includes(query) || email.includes(query);
            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });
        const noResults = document.getElementById('noUserResults');
        if (noResults) noResults.style.display = visibleCount === 0 ? 'block' : 'none';
    }
    </script>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($activeTab === 'withdrawals'): ?>
    <div class="panel anim">
        <div class="sec-label"><i class="fas fa-wallet me-1 clr-orange"></i> Pending Withdrawals</div>
        <?php if (empty($pendingWithdrawals)): ?>
        <p style="color:var(--txt3);">No pending withdrawals.</p>
        <?php else: ?>
            <?php foreach ($pendingWithdrawals as $w): ?>
            <div style="background:var(--bg-base);border-radius:14px;padding:14px;margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <div>
                        <div style="font-weight:700;font-size:0.9rem;"><?php echo htmlspecialchars($w['username']); ?></div>
                        <div style="font-size:0.7rem;color:var(--txt3);"><?php echo ucfirst($w['payment_method']); ?> &bull; <?php
                            if (isset($w['account_number'])) echo htmlspecialchars($w['account_number']);
                            elseif (isset($w['bank_name'])) echo htmlspecialchars($w['bank_name']) . ' - ' . htmlspecialchars($w['iban'] ?? '');
                        ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:700;font-size:0.95rem;"><?php echo number_format($w['amount'], 2); ?></div>
                        <div style="font-size:0.65rem;color:var(--coral);"><i class="fas fa-coins me-1"></i><?php echo number_format($w['coins_used'] ?? 0); ?></div>
                    </div>
                </div>
                <form method="POST" action="process_withdrawal.php">
                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($w['username']); ?>">
                    <input type="hidden" name="withdrawal_id" value="<?php echo $w['id']; ?>">
                    <div class="mb-3">
                        <input type="text" name="admin_message" class="input-field" placeholder="Message for user (shown in withdraw history)" style="font-size:0.78rem;">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                        <button type="submit" name="action" value="approve" class="btn-warm" style="padding:10px;font-size:0.78rem;" onclick="return confirm('Approve this withdrawal?')"><i class="fas fa-check me-1"></i>Approve</button>
                        <button type="submit" name="action" value="hold" class="btn-ghost" style="padding:10px;font-size:0.78rem;color:var(--orange);border:1px solid rgba(247,147,30,0.2);" onclick="return confirm('Put this withdrawal on hold?')"><i class="fas fa-pause me-1"></i>Pending</button>
                        <button type="submit" name="action" value="reject" class="btn-ghost" style="padding:10px;font-size:0.78rem;color:var(--red);border:1px solid rgba(239,68,68,0.2);" onclick="return confirm('Reject this withdrawal?')"><i class="fas fa-xmark me-1"></i>Reject</button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<div style="height:40px;"></div>

<?php require_once 'includes/footer.php'; ?>
