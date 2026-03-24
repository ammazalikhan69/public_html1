<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$transactions = isset($user['transactions']) ? $user['transactions'] : [];

usort($transactions, function ($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

$pageTitle = 'Transactions - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Transactions</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <?php if (count($transactions) > 0): ?>
        <?php $delay = 0.04; foreach ($transactions as $t): ?>
        <div class="task-row anim" style="animation-delay:<?php echo $delay; ?>s;">
            <div class="t-icon" style="background:<?php echo $t['amount'] > 0 ? 'rgba(132,204,22,0.1)' : 'rgba(239,68,68,0.1)'; ?>;color:<?php echo $t['amount'] > 0 ? 'var(--lime)' : 'var(--red)'; ?>;">
                <i class="fas fa-<?php echo $t['amount'] > 0 ? 'arrow-down' : 'arrow-up'; ?>"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:0.85rem;"><?php echo htmlspecialchars($t['description']); ?></div>
                <div style="font-size:0.62rem;color:var(--txt3);"><?php echo date('d M Y, H:i', strtotime($t['date'])); ?></div>
            </div>
            <div class="font-space" style="font-weight:700;font-size:0.88rem;color:<?php echo $t['amount'] > 0 ? 'var(--lime)' : 'var(--red)'; ?>;">
                <?php echo $t['amount'] > 0 ? '+' : ''; ?><?php echo number_format($t['amount']); ?>
            </div>
        </div>
        <?php $delay += 0.03; endforeach; ?>
    <?php else: ?>
        <div class="empty-box anim">
            <i class="fas fa-receipt"></i>
            <p>No transactions yet</p>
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
