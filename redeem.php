<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$currency = getCurrency($user['country']);
$coins = isset($user['coins']) ? $user['coins'] : 0;
$coinRate = getCoinRate();
$moneyValue = coinsToMoney($coins);
$error = '';

$tasksFile = DATA_DIR . '/tasks.json';
$allTasks = file_exists($tasksFile) ? json_decode(file_get_contents($tasksFile), true) : [];
$activeTasks = array_filter($allTasks, function($t) { return isset($t['is_active']) ? $t['is_active'] : true; });
$totalTasks = count($activeTasks);
$completedTasks = count(isset($user['completed_tasks']) ? $user['completed_tasks'] : []);
$pendingTasks = max(0, $totalTasks - $completedTasks);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    }
    $coinsToRedeem = isset($_POST['coins_amount']) ? intval($_POST['coins_amount']) : 0;
    $paymentMethod = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
    $accountNumber = isset($_POST['account_number']) ? trim($_POST['account_number']) : '';
    $bankName = isset($_POST['bank_name']) ? trim($_POST['bank_name']) : '';
    $iban = isset($_POST['iban']) ? trim($_POST['iban']) : '';

    if ($error) {
    } elseif ($pendingTasks > 0) {
        $error = 'You must complete all available tasks before withdrawing.';
    } elseif ($coinsToRedeem < MIN_REDEEM_COINS) {
        $error = 'Minimum withdrawal is ' . number_format(MIN_REDEEM_COINS) . ' coins';
    } elseif ($coinsToRedeem > $coins) {
        $error = 'Insufficient coins';
    } elseif (empty($paymentMethod)) {
        $error = 'Please select a payment method';
    } elseif (($paymentMethod === 'easypaisa' || $paymentMethod === 'jazzcash') && empty($accountNumber)) {
        $error = 'Please enter your mobile number';
    } elseif ($paymentMethod === 'bank' && (empty($bankName) || empty($iban))) {
        $error = 'Please enter bank name and IBAN';
    } else {
        $cashAmount = coinsToMoney($coinsToRedeem);
        $user['coins'] -= $coinsToRedeem;
        if (!isset($user['withdrawals'])) $user['withdrawals'] = [];

        $withdrawalData = [
            'id' => uniqid(),
            'coins_used' => $coinsToRedeem,
            'amount' => $cashAmount,
            'status' => 'pending',
            'payment_method' => $paymentMethod,
            'requested_at' => date('Y-m-d H:i:s'),
            'processed_at' => null
        ];

        if ($paymentMethod === 'easypaisa' || $paymentMethod === 'jazzcash') {
            $withdrawalData['account_number'] = $accountNumber;
        } else {
            $withdrawalData['bank_name'] = $bankName;
            $withdrawalData['iban'] = $iban;
        }

        $user['withdrawals'][] = $withdrawalData;
        if (!isset($user['transactions'])) $user['transactions'] = [];
        $user['transactions'][] = [
            'type' => 'withdrawal',
            'amount' => -$coinsToRedeem,
            'description' => 'Withdrawal via ' . ucfirst($paymentMethod),
            'date' => date('Y-m-d H:i:s')
        ];
        saveUserData($_SESSION['username'], $user);
        header('Location: redemption_tracking.php?success=1');
        exit;
    }
}

$pageTitle = 'Withdraw - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Withdraw</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <?php if ($error): ?>
        <div class="toast-err anim"><i class="fas fa-xmark me-2"></i><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="hero-balance anim" style="padding:24px;">
        <div class="mesh"></div>
        <div style="display:flex;align-items:center;gap:16px;">
            <div style="width:50px;height:50px;border-radius:14px;background:rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                <i class="fas fa-wallet"></i>
            </div>
            <div>
                <div style="font-size:0.65rem;color:rgba(255,255,255,0.4);text-transform:uppercase;letter-spacing:0.5px;">Available</div>
                <div class="font-space" style="font-size:1.8rem;font-weight:700;line-height:1;"><?php echo number_format($coins); ?></div>
                <div style="font-size:0.75rem;color:var(--mint);"><?php echo $currency; ?> <?php echo number_format($moneyValue, 2); ?></div>
            </div>
        </div>
    </div>

    <div class="toast-info anim" style="animation-delay:0.04s;">
        <i class="fas fa-info-circle me-2"></i>
        Rate: <strong><?php echo number_format($coinRate); ?> coins = <?php echo $currency; ?> 1</strong> &middot;
        Min: <strong><?php echo number_format(MIN_REDEEM_COINS); ?></strong>
    </div>

    <?php if ($pendingTasks > 0): ?>
    <div class="toast-warn anim" style="animation-delay:0.06s;">
        <i class="fas fa-triangle-exclamation me-2"></i>
        <?php echo $pendingTasks; ?> task(s) remaining. Complete all tasks first.
    </div>
    <?php endif; ?>

    <div class="panel anim" style="animation-delay:0.08s;">
        <div class="sec-label">Payment Method</div>
        <form method="POST" id="withdrawForm">
            <?php echo csrfField(); ?>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:20px;">
                <label class="pay-option" onclick="pickPay('easypaisa')">
                    <input type="radio" name="payment_method" value="easypaisa" required>
                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(76,175,80,0.12);display:flex;align-items:center;justify-content:center;margin:0 auto 6px;">
                        <i class="fas fa-mobile-screen" style="color:#4CAF50;"></i>
                    </div>
                    <div style="font-weight:600;font-size:0.72rem;">Easypaisa</div>
                </label>
                <label class="pay-option" onclick="pickPay('jazzcash')">
                    <input type="radio" name="payment_method" value="jazzcash" required>
                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(230,0,0,0.12);display:flex;align-items:center;justify-content:center;margin:0 auto 6px;">
                        <i class="fas fa-mobile-screen" style="color:#e60000;"></i>
                    </div>
                    <div style="font-weight:600;font-size:0.72rem;">JazzCash</div>
                </label>
                <label class="pay-option" onclick="pickPay('bank')">
                    <input type="radio" name="payment_method" value="bank" required>
                    <div style="width:36px;height:36px;border-radius:10px;background:rgba(56,189,248,0.12);display:flex;align-items:center;justify-content:center;margin:0 auto 6px;">
                        <i class="fas fa-building-columns" style="color:var(--sky);"></i>
                    </div>
                    <div style="font-weight:600;font-size:0.72rem;">Bank</div>
                </label>
            </div>

            <div id="mobileFields" class="pay-fields">
                <div class="mb-3">
                    <label class="field-label">Mobile Number</label>
                    <input type="tel" name="account_number" class="input-field" placeholder="03XX-XXXXXXX">
                </div>
            </div>

            <div id="bankFields" class="pay-fields">
                <div class="mb-3">
                    <label class="field-label">Bank Name</label>
                    <input type="text" name="bank_name" class="input-field" placeholder="Your bank name">
                </div>
                <div class="mb-3">
                    <label class="field-label">IBAN</label>
                    <input type="text" name="iban" class="input-field" placeholder="PKXX XXXX XXXX XXXX">
                </div>
            </div>

            <div class="mb-3">
                <label class="field-label">Quick Select</label>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:12px;">
                    <button type="button" class="btn-ghost quick-coin-btn" onclick="selectCoins(50000)" style="padding:12px 8px;text-align:center;border:1px solid rgba(255,107,53,0.2);">
                        <div class="font-space" style="font-weight:700;font-size:0.85rem;color:var(--coral);">50,000</div>
                        <div style="font-size:0.65rem;color:var(--txt3);margin-top:2px;"><?php echo $currency; ?> <?php echo number_format(coinsToMoney(50000), 2); ?></div>
                    </button>
                    <button type="button" class="btn-ghost quick-coin-btn" onclick="selectCoins(75000)" style="padding:12px 8px;text-align:center;border:1px solid rgba(255,107,53,0.2);">
                        <div class="font-space" style="font-weight:700;font-size:0.85rem;color:var(--coral);">75,000</div>
                        <div style="font-size:0.65rem;color:var(--txt3);margin-top:2px;"><?php echo $currency; ?> <?php echo number_format(coinsToMoney(75000), 2); ?></div>
                    </button>
                    <button type="button" class="btn-ghost quick-coin-btn" onclick="selectCoins(100000)" style="padding:12px 8px;text-align:center;border:1px solid rgba(255,107,53,0.2);">
                        <div class="font-space" style="font-weight:700;font-size:0.85rem;color:var(--coral);">100,000</div>
                        <div style="font-size:0.65rem;color:var(--txt3);margin-top:2px;"><?php echo $currency; ?> <?php echo number_format(coinsToMoney(100000), 2); ?></div>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label class="field-label">Coins to Withdraw</label>
                <input type="number" name="coins_amount" class="input-field" id="coinsInput"
                       min="<?php echo MIN_REDEEM_COINS; ?>" max="<?php echo $coins; ?>" step="1" required placeholder="Enter amount">
                <div style="margin-top:8px;font-size:0.75rem;color:var(--txt3);">
                    You'll receive: <strong class="clr-coral" id="cashPreview"><?php echo $currency; ?> 0.00</strong>
                </div>
                <div id="coinError" style="display:none;margin-top:8px;font-size:0.75rem;color:var(--red);">
                    <i class="fas fa-circle-exclamation me-1"></i><span id="coinErrorText"></span>
                </div>
            </div>

            <button type="submit" class="btn-warm w-100" <?php if ($coins < MIN_REDEEM_COINS || $pendingTasks > 0) echo 'disabled style="opacity:0.5;cursor:not-allowed;"'; ?>>
                <i class="fas fa-paper-plane me-2"></i>Submit Withdrawal
            </button>
        </form>
    </div>
</div>

<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <a href="home.php" class="nav-tab"><i class="fas fa-layer-group"></i> Home</a>
        <a href="tasks.php" class="nav-tab"><i class="fas fa-clipboard-check"></i> Tasks</a>
        <a href="redeem.php" class="nav-tab active"><i class="fas fa-wallet"></i> Wallet</a>
        <a href="profile.php" class="nav-tab"><i class="fas fa-user"></i> Profile</a>
    </div>
</nav>

<script>
function pickPay(method) {
    document.querySelectorAll('.pay-option').forEach(o => o.classList.remove('picked'));
    event.currentTarget.classList.add('picked');
    document.getElementById('mobileFields').classList.remove('show');
    document.getElementById('bankFields').classList.remove('show');
    if (method === 'easypaisa' || method === 'jazzcash') document.getElementById('mobileFields').classList.add('show');
    else if (method === 'bank') document.getElementById('bankFields').classList.add('show');
}

const coinsInput = document.getElementById('coinsInput');
const cashPreview = document.getElementById('cashPreview');
const coinError = document.getElementById('coinError');
const coinErrorText = document.getElementById('coinErrorText');
const rate = <?php echo $coinRate; ?>;
const curr = '<?php echo $currency; ?>';
const userCoins = <?php echo $coins; ?>;

function updatePreview() {
    const val = parseInt(coinsInput.value) || 0;
    cashPreview.textContent = curr + ' ' + (val / rate).toFixed(2);
    if (val > userCoins) {
        coinError.style.display = 'block';
        coinErrorText.textContent = 'Insufficient coins. You have ' + userCoins.toLocaleString() + ' coins.';
    } else {
        coinError.style.display = 'none';
    }
}

function selectCoins(amount) {
    coinsInput.value = amount;
    updatePreview();
    document.querySelectorAll('.quick-coin-btn').forEach(b => b.style.borderColor = 'rgba(255,107,53,0.2)');
    if (amount === 50000) document.querySelectorAll('.quick-coin-btn')[0].style.borderColor = 'var(--coral)';
    else if (amount === 75000) document.querySelectorAll('.quick-coin-btn')[1].style.borderColor = 'var(--coral)';
    else if (amount === 100000) document.querySelectorAll('.quick-coin-btn')[2].style.borderColor = 'var(--coral)';
}

coinsInput.addEventListener('input', function() {
    document.querySelectorAll('.quick-coin-btn').forEach(b => b.style.borderColor = 'rgba(255,107,53,0.2)');
    updatePreview();
});
</script>

<?php require_once 'includes/footer.php'; ?>
