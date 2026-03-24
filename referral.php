<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$referralLink = $protocol . '://' . $host . '/register.php?ref=' . $user['referral_code'];

$pageTitle = 'Invite Friends - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Invite Friends</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <div class="hero-balance anim" style="text-align:center;">
        <div class="mesh" style="background:radial-gradient(ellipse at 30% 20%,rgba(124,58,237,0.4) 0%,transparent 55%),radial-gradient(ellipse at 70% 80%,rgba(45,212,191,0.3) 0%,transparent 55%),var(--bg-elevated);"></div>
        <i class="fas fa-users fa-2x" style="margin-bottom:14px;color:var(--mint);"></i>
        <h4 class="font-space" style="font-weight:700;margin-bottom:6px;">Invite & Earn</h4>
        <p style="color:rgba(255,255,255,0.6);font-size:0.85rem;margin:0;">Get <strong class="clr-coral"><?php echo getReferralBonus(); ?> coins</strong> for each friend</p>
    </div>

    <div class="scroll-stats anim" style="animation-delay:0.06s;">
        <div class="stat-chip cool" style="flex:1;">
            <div class="sv"><?php echo $user['referral_count']; ?></div>
            <div class="sl">Friends Joined</div>
        </div>
        <div class="stat-chip warm" style="flex:1;">
            <div class="sv"><?php echo number_format($user['referral_earnings']); ?></div>
            <div class="sl">Coins Earned</div>
        </div>
    </div>

    <div class="panel anim" style="animation-delay:0.1s;">
        <div class="sec-label" style="margin-bottom:10px;">Your Invite Link</div>
        <div style="position:relative;margin-bottom:12px;">
            <input type="text" class="input-field" id="ref-link" value="<?php echo htmlspecialchars($referralLink); ?>" readonly style="padding-right:44px;font-size:0.78rem;">
            <button onclick="copyLink()" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--coral);cursor:pointer;">
                <i class="far fa-copy"></i>
            </button>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <button class="btn-ghost" onclick="copyLink()" style="width:100%;"><i class="far fa-copy me-1"></i>Copy</button>
            <button class="btn-warm" onclick="shareLink()" style="width:100%;padding:12px;"><i class="fas fa-share-nodes me-1"></i>Share</button>
        </div>
    </div>

    <div class="sec-label anim" style="animation-delay:0.14s;">How It Works</div>

    <div class="panel anim" style="animation-delay:0.16s;">
        <div style="display:flex;gap:14px;align-items:flex-start;margin-bottom:20px;">
            <div style="width:32px;height:32px;min-width:32px;border-radius:10px;background:var(--grad-warm);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.75rem;font-family:'Space Grotesk',sans-serif;color:white;">1</div>
            <div>
                <div style="font-weight:600;font-size:0.85rem;">Share Your Link</div>
                <div style="font-size:0.72rem;color:var(--txt3);">Send your unique invite link to friends</div>
            </div>
        </div>
        <div style="display:flex;gap:14px;align-items:flex-start;margin-bottom:20px;">
            <div style="width:32px;height:32px;min-width:32px;border-radius:10px;background:var(--grad-cool);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.75rem;font-family:'Space Grotesk',sans-serif;color:white;">2</div>
            <div>
                <div style="font-weight:600;font-size:0.85rem;">Friend Signs Up</div>
                <div style="font-size:0.72rem;color:var(--txt3);">They register through your link</div>
            </div>
        </div>
        <div style="display:flex;gap:14px;align-items:flex-start;">
            <div style="width:32px;height:32px;min-width:32px;border-radius:10px;background:var(--grad-ocean);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.75rem;font-family:'Space Grotesk',sans-serif;color:white;">3</div>
            <div>
                <div style="font-weight:600;font-size:0.85rem;">You Get Coins</div>
                <div style="font-size:0.72rem;color:var(--txt3);"><?php echo getReferralBonus(); ?> coins credited to your account</div>
            </div>
        </div>
    </div>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<script>
function copyLink() {
    const input = document.getElementById('ref-link');
    navigator.clipboard.writeText(input.value).then(() => {
        alert('Link copied!');
    }).catch(() => {
        input.select();
        document.execCommand('copy');
        alert('Link copied!');
    });
}
function shareLink() {
    const link = document.getElementById('ref-link').value;
    if (navigator.share) {
        navigator.share({ title: 'Join Secure Income', text: 'Join Secure Income and start earning! Use my invite link:', url: link });
    } else { copyLink(); }
}
</script>

<?php require_once 'includes/footer.php'; ?>
