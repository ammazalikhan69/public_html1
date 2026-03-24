<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$currency = getCurrency($user['country']);
$withdrawals = isset($user['withdrawals']) ? $user['withdrawals'] : [];

usort($withdrawals, function ($a, $b) {
    return strtotime($b['requested_at']) - strtotime($a['requested_at']);
});

$pageTitle = 'Withdrawal History - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Withdraw History</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <?php if (isset($_GET['success'])): ?>
        <div class="toast-ok anim"><i class="fas fa-check me-2"></i>Withdrawal request submitted!</div>
    <?php endif; ?>

    <?php if (count($withdrawals) > 0): ?>
        <?php $delay = 0.04; foreach ($withdrawals as $w): ?>
        <div class="task-row anim" style="animation-delay:<?php echo $delay; ?>s;">
            <div class="t-icon" style="background:<?php
                if ($w['status'] === 'approved') echo 'rgba(132,204,22,0.1)';
                elseif ($w['status'] === 'rejected') echo 'rgba(239,68,68,0.1)';
                else echo 'rgba(247,147,30,0.1)';
            ?>;color:<?php
                if ($w['status'] === 'approved') echo 'var(--lime)';
                elseif ($w['status'] === 'rejected') echo 'var(--red)';
                else echo 'var(--orange)';
            ?>;">
                <i class="fas fa-<?php
                    if ($w['status'] === 'approved') echo 'check';
                    elseif ($w['status'] === 'rejected') echo 'xmark';
                    else echo 'clock';
                ?>"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div class="font-space" style="font-weight:700;font-size:0.92rem;"><?php echo $currency; ?> <?php echo number_format($w['amount'], 2); ?></div>
                <div style="font-size:0.68rem;color:var(--txt3);"><?php echo isset($w['coins_used']) ? number_format($w['coins_used']) . ' coins' : ''; ?></div>
                <div style="font-size:0.62rem;color:var(--txt3);"><?php echo date('d M Y, H:i', strtotime($w['requested_at'])); ?></div>
                <?php if (!empty($w['admin_message'])): ?>
                <div style="margin-top:6px;padding:8px 10px;background:<?php
                    if ($w['status'] === 'approved') echo 'rgba(132,204,22,0.08)';
                    elseif ($w['status'] === 'rejected') echo 'rgba(239,68,68,0.08)';
                    else echo 'rgba(247,147,30,0.08)';
                ?>;border-radius:8px;font-size:0.72rem;color:var(--txt2);">
                    <i class="fas fa-comment-dots me-1" style="color:<?php
                        if ($w['status'] === 'approved') echo 'var(--lime)';
                        elseif ($w['status'] === 'rejected') echo 'var(--red)';
                        else echo 'var(--orange)';
                    ?>;"></i>
                    <?php echo htmlspecialchars($w['admin_message']); ?>
                </div>
                <?php endif; ?>
            </div>
            <span class="<?php
                if ($w['status'] === 'approved') echo 'tag-done';
                elseif ($w['status'] === 'rejected') echo 'tag-fail';
                else echo 'tag-wait';
            ?>"><?php echo ucfirst($w['status']); ?></span>
        </div>
        <?php $delay += 0.04; endforeach; ?>
    <?php else: ?>
        <div class="empty-box anim">
            <i class="fas fa-clock-rotate-left"></i>
            <p>No withdrawals yet</p>
        </div>
    <?php endif; ?>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab active"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<?php require_once 'includes/footer.php'; ?>
