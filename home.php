<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$currency = getCurrency($user['country']);
$coins = isset($user['coins']) ? $user['coins'] : 0;
$totalCoins = isset($user['total_coins']) ? $user['total_coins'] : 0;
$moneyValue = coinsToMoney($coins);
$levelInfo = getUserLevel($totalCoins);
$nextThreshold = getNextLevelThreshold($totalCoins);
$progress = min(100, ($totalCoins / $nextThreshold) * 100);

$unreadCount = 0;
if (isset($user['notifications'])) {
    $unreadCount = count(array_filter($user['notifications'], function ($n) {
        return !$n['is_read'];
    }));
}

$chatsFile = DATA_DIR . '/chats.json';
$allChats = file_exists($chatsFile) ? json_decode(file_get_contents($chatsFile), true) : [];
$unreadMessages = isset($allChats[$_SESSION['username']]['unread_user']) ? $allChats[$_SESSION['username']]['unread_user'] : 0;

$pageTitle = 'Home - Secure Income';
require_once 'includes/header.php';

$popupFile = DATA_DIR . '/popup_settings.json';
$popupSettings = file_exists($popupFile) ? json_decode(file_get_contents($popupFile), true) : null;
?>

<?php
$userPopup = $user['pending_popup'] ?? null;
if ($userPopup) {
    $user2 = getUserData($_SESSION['username']);
    unset($user2['pending_popup']);
    saveUserData($_SESSION['username'], $user2);
}
?>

<?php if ($popupSettings && ($popupSettings['enabled'] ?? false)): ?>
<div class="popup-overlay" id="popupModal">
    <div class="popup-box">
        <div style="text-align:center;">
            <?php if (!empty($popupSettings['image_url'])): ?>
            <div class="mb-3">
                <img src="<?php echo htmlspecialchars($popupSettings['image_url']); ?>" alt="Notice" style="max-height:200px;border-radius:16px;max-width:100%;">
            </div>
            <?php else: ?>
            <div class="mb-3">
                <i class="fas fa-bullhorn fa-3x clr-coral"></i>
            </div>
            <?php endif; ?>
            <h5 class="font-space" style="font-weight:700;">Announcement</h5>
            <p style="color:var(--txt2);" class="mb-0"><?php echo nl2br(htmlspecialchars($popupSettings['text'])); ?></p>
        </div>
        <div style="display:flex;gap:10px;justify-content:center;margin-top:20px;">
            <?php if (!empty($popupSettings['button_link'])): ?>
            <a href="<?php echo htmlspecialchars($popupSettings['button_link']); ?>" class="btn-warm" style="padding:12px 24px;"><?php echo htmlspecialchars($popupSettings['button_text'] ?? 'Open'); ?></a>
            <?php endif; ?>
            <button class="btn-ghost" style="padding:12px 24px;" onclick="document.getElementById('popupModal').remove();">Dismiss</button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="topbar">
    <div>
        <div style="font-size:0.65rem;color:var(--txt3);text-transform:uppercase;letter-spacing:1px;font-weight:600;">Secure Income</div>
    </div>
    <div class="topbar-actions">
        <a href="notifications.php">
            <i class="fas fa-bell"></i>
            <?php if ($unreadCount > 0): ?>
            <span class="badge-count"><?php echo $unreadCount; ?></span>
            <?php endif; ?>
        </a>
        <a href="support.php">
            <i class="fas fa-headset"></i>
            <?php if ($unreadMessages > 0): ?>
            <span class="badge-count"><?php echo $unreadMessages; ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<div class="page-wrap">
    <div class="hero-balance anim">
        <div class="mesh"></div>
        <div class="greeting">Hello,</div>
        <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
        <div class="bal-row">
            <div>
                <div class="bal-num"><?php echo number_format($coins); ?></div>
                <div class="bal-unit">coins</div>
            </div>
            <div class="bal-cash">
                <div class="lbl">Cash Value</div>
                <div class="amount"><?php echo $currency; ?> <?php echo number_format($moneyValue, 2); ?></div>
            </div>
        </div>
        <div class="rank-pill" style="color: <?php echo $levelInfo['color']; ?>;">
            <i class="<?php echo $levelInfo['icon']; ?>"></i> <?php echo $levelInfo['name']; ?>
        </div>
        <div class="xp-track">
            <div class="xp-fill" style="width: <?php echo $progress; ?>%;"></div>
        </div>
        <div style="margin-top:6px;font-size:0.6rem;color:rgba(255,255,255,0.3);"><?php echo number_format($totalCoins); ?> / <?php echo number_format($nextThreshold); ?> XP</div>
    </div>

    <div class="scroll-stats anim" style="animation-delay:0.08s;">
        <div class="stat-chip warm">
            <div class="sv"><?php echo number_format($totalCoins); ?></div>
            <div class="sl">Total Earned</div>
        </div>
        <div class="stat-chip ocean">
            <div class="sv"><?php echo $currency; ?> <?php echo number_format(coinsToMoney($totalCoins), 0); ?></div>
            <div class="sl">Total Value</div>
        </div>
        <div class="stat-chip cool">
            <div class="sv"><?php echo $user['referral_count']; ?></div>
            <div class="sl">Referrals</div>
        </div>
    </div>

    <div class="sec-label anim" style="animation-delay:0.12s;">Actions</div>

    <div class="grid-actions anim" style="animation-delay:0.15s;">
        <a href="tasks.php" class="grid-card">
            <i class="fas fa-arrow-up-right gc-arrow"></i>
            <div class="gc-icon" style="background:rgba(255,107,53,0.12);color:var(--coral);">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="gc-title">Tasks</div>
            <div class="gc-sub">Complete & earn</div>
        </a>
        <a href="referral.php" class="grid-card">
            <i class="fas fa-arrow-up-right gc-arrow"></i>
            <div class="gc-icon" style="background:rgba(124,58,237,0.12);color:var(--violet);">
                <i class="fas fa-users"></i>
            </div>
            <div class="gc-title">Invite</div>
            <div class="gc-sub"><?php echo getReferralBonus(); ?> per friend</div>
        </a>
        <a href="promo.php" class="grid-card">
            <i class="fas fa-arrow-up-right gc-arrow"></i>
            <div class="gc-icon" style="background:rgba(45,212,191,0.12);color:var(--mint);">
                <i class="fas fa-ticket"></i>
            </div>
            <div class="gc-title">Promo</div>
            <div class="gc-sub">Redeem codes</div>
        </a>
        <a href="redeem.php" class="grid-card">
            <i class="fas fa-arrow-up-right gc-arrow"></i>
            <div class="gc-icon" style="background:rgba(132,204,22,0.12);color:var(--lime);">
                <i class="fas fa-arrow-right-from-bracket" style="transform:rotate(-90deg);"></i>
            </div>
            <div class="gc-title">Withdraw</div>
            <div class="gc-sub">Cash out coins</div>
        </a>
        <a href="support.php" class="grid-card">
            <i class="fas fa-arrow-up-right gc-arrow"></i>
            <div class="gc-icon" style="background:rgba(56,189,248,0.12);color:var(--sky);">
                <i class="fas fa-headset"></i>
            </div>
            <div class="gc-title">Support</div>
            <div class="gc-sub">Get help</div>
        </a>
    </div>

    <div class="sec-label anim" style="animation-delay:0.2s;">Quick Access</div>

    <div class="mini-links anim" style="animation-delay:0.22s;">
        <a href="redemption_tracking.php" class="mini-link">
            <div class="ml-icon" style="background:rgba(56,189,248,0.12);color:var(--sky);">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
            <div class="ml-text">Withdraw History</div>
        </a>
        <a href="transaction_history.php" class="mini-link">
            <div class="ml-icon" style="background:rgba(251,113,133,0.12);color:var(--rose);">
                <i class="fas fa-list-ol"></i>
            </div>
            <div class="ml-text">Transactions</div>
        </a>
        <a href="profile.php" class="mini-link">
            <div class="ml-icon" style="background:rgba(124,58,237,0.12);color:var(--violet);">
                <i class="fas fa-user"></i>
            </div>
            <div class="ml-text">Profile</div>
        </a>
        <a href="change_password.php" class="mini-link">
            <div class="ml-icon" style="background:rgba(247,147,30,0.12);color:var(--orange);">
                <i class="fas fa-fingerprint"></i>
            </div>
            <div class="ml-text">Security</div>
        </a>
    </div>

    <div style="height: 30px;"></div>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab active"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<?php require_once 'includes/footer.php'; ?>
