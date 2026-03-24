<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$currency = getCurrency($user['country']);
$coins = isset($user['coins']) ? $user['coins'] : 0;
$totalCoins = isset($user['total_coins']) ? $user['total_coins'] : 0;
$levelInfo = getUserLevel($totalCoins);

$pageTitle = 'Profile - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Profile</div>
    <div class="topbar-actions">
        <a href="logout.php"><i class="fas fa-arrow-right-from-bracket"></i></a>
    </div>
</div>

<div class="page-wrap">
    <div style="text-align:center;margin-bottom:24px;" class="anim">
        <div class="avatar-lg" style="background:var(--grad-cool);margin:0 auto 14px;">
            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
        </div>
        <h4 class="font-space" style="font-weight:700;margin-bottom:4px;"><?php echo htmlspecialchars($user['username']); ?></h4>
        <div class="rank-pill" style="color:<?php echo $levelInfo['color']; ?>;">
            <i class="<?php echo $levelInfo['icon']; ?>"></i> <?php echo $levelInfo['name']; ?>
        </div>
        <div style="font-size:0.72rem;color:var(--txt3);margin-top:8px;">Joined <?php echo date('F Y', strtotime($user['created_at'])); ?></div>
    </div>

    <div class="panel anim" style="animation-delay:0.06s;">
        <div class="info-line">
            <div class="ik">Email</div>
            <div class="iv"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>
        <div class="info-line">
            <div class="ik">Country</div>
            <div class="iv"><?php echo htmlspecialchars($user['country']); ?></div>
        </div>
        <div class="info-line">
            <div class="ik">WhatsApp</div>
            <div class="iv"><?php echo htmlspecialchars($user['whatsapp'] ?: 'Not provided'); ?></div>
        </div>
        <div class="info-line">
            <div class="ik">Referral Code</div>
            <div class="iv clr-coral" style="font-weight:700;letter-spacing:1px;font-family:'Space Grotesk',sans-serif;"><?php echo htmlspecialchars($user['referral_code']); ?></div>
        </div>
    </div>

    <div class="scroll-stats anim" style="animation-delay:0.1s;">
        <div class="stat-chip warm" style="flex:1;">
            <div class="sv"><?php echo number_format($coins); ?></div>
            <div class="sl">Balance</div>
        </div>
        <div class="stat-chip cool" style="flex:1;">
            <div class="sv"><?php echo number_format($totalCoins); ?></div>
            <div class="sl">Total Earned</div>
        </div>
    </div>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab active"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<?php require_once 'includes/footer.php'; ?>
