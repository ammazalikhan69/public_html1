<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$currency = getCurrency($user['country']);
$success = '';
$error = '';

$promoFile = DATA_DIR . '/promo_codes.json';
$promoCodes = file_exists($promoFile) ? json_decode(file_get_contents($promoFile), true) : [];

$settingsFile = DATA_DIR . '/settings.json';
$settings = file_exists($settingsFile) ? json_decode(file_get_contents($settingsFile), true) : [];
$promoChannelLink = isset($settings['promo_channel_link']) ? $settings['promo_channel_link'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    }
    $code = isset($_POST['code']) ? strtoupper(trim($_POST['code'])) : '';

    if ($error) {
    } elseif (empty($code)) {
        $error = 'Please enter a promo code';
    } else {
        $foundCode = null;
        foreach ($promoCodes as $promo) {
            if ($promo['code'] === $code && $promo['is_active']) {
                $foundCode = $promo;
                break;
            }
        }

        if (!$foundCode) {
            $error = 'Invalid or expired promo code';
        } else {
            $usedCodes = isset($user['used_promo_codes']) ? $user['used_promo_codes'] : [];
            if (in_array($code, $usedCodes)) {
                $error = 'You have already used this code';
            } else {
                $user['coins'] += $foundCode['reward'];
                $user['total_coins'] += $foundCode['reward'];
                if (!isset($user['used_promo_codes'])) $user['used_promo_codes'] = [];
                $user['used_promo_codes'][] = $code;
                if (!isset($user['transactions'])) $user['transactions'] = [];
                $user['transactions'][] = [
                    'type' => 'promo',
                    'amount' => $foundCode['reward'],
                    'description' => 'Promo: ' . $code,
                    'date' => date('Y-m-d H:i:s')
                ];
                saveUserData($_SESSION['username'], $user);
                $success = 'You received ' . number_format($foundCode['reward']) . ' coins!';
            }
        }
    }
}

$pageTitle = 'Promo Code - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Promo Code</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <?php if ($success): ?>
    <div class="toast-ok anim"><i class="fas fa-check me-2"></i><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="toast-err anim"><i class="fas fa-xmark me-2"></i><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="panel anim" style="text-align:center;">
        <div style="width:60px;height:60px;border-radius:18px;background:var(--grad-ocean);display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
            <i class="fas fa-ticket fa-lg" style="color:white;"></i>
        </div>
        <h5 class="font-space" style="font-weight:700;margin-bottom:4px;">Redeem a Code</h5>
        <p style="color:var(--txt3);font-size:0.82rem;margin-bottom:20px;">Enter your promo code to claim bonus coins</p>

        <form method="POST">
            <?php echo csrfField(); ?>
            <input type="text" name="code" class="input-field" required
                   placeholder="ENTER CODE" style="text-align:center;text-transform:uppercase;letter-spacing:4px;font-weight:700;font-family:'Space Grotesk',sans-serif;font-size:1.1rem;margin-bottom:14px;">
            <button type="submit" class="btn-warm w-100">
                <i class="fas fa-check-circle me-2"></i>Apply Code
            </button>
        </form>
    </div>

    <?php if (!empty($promoChannelLink)): ?>
    <div class="panel anim" style="animation-delay:0.08s;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
            <div style="width:42px;height:42px;border-radius:12px;background:rgba(37,211,102,0.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fab fa-whatsapp" style="color:#25D366;font-size:1.1rem;"></i>
            </div>
            <div>
                <div style="font-weight:600;font-size:0.88rem;">Get Free Codes</div>
                <div style="font-size:0.72rem;color:var(--txt3);">Join our channel for exclusive promos</div>
            </div>
        </div>
        <a href="<?php echo htmlspecialchars($promoChannelLink); ?>" target="_blank" class="btn-warm w-100" style="background:linear-gradient(135deg,#25D366,#128C7E);display:block;text-align:center;">
            <i class="fab fa-whatsapp me-2"></i>Join Channel
        </a>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" class="anim" style="animation-delay:0.12s;">
        <div class="panel" style="text-align:center;">
            <i class="fas fa-bolt clr-coral" style="font-size:1.2rem;margin-bottom:6px;"></i>
            <div style="font-weight:700;font-size:0.82rem;">Instant</div>
            <div style="font-size:0.65rem;color:var(--txt3);">Coin Rewards</div>
        </div>
        <div class="panel" style="text-align:center;">
            <i class="fas fa-infinity clr-mint" style="font-size:1.2rem;margin-bottom:6px;"></i>
            <div style="font-weight:700;font-size:0.82rem;">Unlimited</div>
            <div style="font-size:0.65rem;color:var(--txt3);">Use Anytime</div>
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

<?php require_once 'includes/footer.php'; ?>
