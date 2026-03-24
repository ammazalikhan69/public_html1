<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$notifications = (isset($user['notifications']) && is_array($user['notifications'])) ? $user['notifications'] : [];

foreach ($notifications as &$n) {
    $n['is_read'] = true;
}
saveUserData($_SESSION['username'], $user);

$pageTitle = 'Notifications - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Notifications</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <?php if (count($notifications) > 0): ?>
        <?php $delay = 0.04; foreach (array_reverse($notifications) as $notif): ?>
        <div class="task-row anim" style="animation-delay:<?php echo $delay; ?>s;">
            <div class="t-icon" style="background:rgba(255,107,53,0.1);color:var(--coral);">
                <i class="fas fa-bell"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:0.85rem;margin-bottom:2px;"><?php echo htmlspecialchars($notif['title']); ?></div>
                <div style="font-size:0.75rem;color:var(--txt2);margin-bottom:2px;"><?php echo htmlspecialchars($notif['message']); ?></div>
                <div style="font-size:0.62rem;color:var(--txt3);"><?php echo date('d M Y, H:i', strtotime($notif['date'])); ?></div>
            </div>
        </div>
        <?php $delay += 0.03; endforeach; ?>
    <?php else: ?>
        <div class="empty-box anim">
            <i class="fas fa-bell-slash"></i>
            <p>No notifications yet</p>
        </div>
    <?php endif; ?>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<?php require_once 'includes/footer.php'; ?>
