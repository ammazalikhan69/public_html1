<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header('Location: home.php');
    exit;
}

$error = '';
$referralCode = isset($_GET['ref']) ? $_GET['ref'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    }
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $country = isset($_POST['country']) ? $_POST['country'] : '';
    $whatsapp = isset($_POST['whatsapp']) ? trim($_POST['whatsapp']) : '';
    $referredByCode = isset($_POST['referral_code']) ? strtoupper(trim($_POST['referral_code'])) : '';

    if ($error) {
    } elseif (empty($username) || empty($email) || empty($country) || empty($password)) {
        $error = 'All fields are required';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'Username can only contain letters, numbers, and underscores';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (file_exists(getUserDataPath($username))) {
        $error = 'Username already taken';
    } elseif (findUserByEmail($email)) {
        $error = 'Email already registered';
    } else {
        $referrer = null;
        if (!empty($referredByCode)) {
            $referrer = findUserByReferralCode($referredByCode);
            if (!$referrer) {
                $error = 'Invalid referral code';
            }
        }

        if (empty($error)) {
            $userReferralCode = generateReferralCode();
            $welcomeBonus = getWelcomeBonus();
            $referralBonus = getReferralBonus();

            $userData = [
                'username' => $username,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'country' => $country,
                'whatsapp' => $whatsapp,
                'coins' => $welcomeBonus,
                'total_coins' => $welcomeBonus,
                'balance' => 0,
                'total_earned' => 0,
                'referral_code' => $userReferralCode,
                'referred_by' => $referrer ? $referrer['username'] : null,
                'referral_count' => 0,
                'referral_earnings' => 0,
                'team_members' => [],
                'notifications' => [
                    [
                        'id' => uniqid(),
                        'title' => 'Welcome Bonus!',
                        'message' => 'You received ' . $welcomeBonus . ' coins as a signup bonus. Start completing tasks to earn more!',
                        'is_read' => false,
                        'date' => date('Y-m-d H:i:s')
                    ]
                ],
                'transactions' => [
                    [
                        'type' => 'bonus',
                        'amount' => $welcomeBonus,
                        'description' => 'Signup Bonus',
                        'date' => date('Y-m-d H:i:s')
                    ]
                ],
                'completed_tasks' => [],
                'used_promo_codes' => [],
                'withdrawals' => [],
                'created_at' => date('Y-m-d H:i:s')
            ];

            saveUserData($username, $userData);

            if ($referrer) {
                $referrerData = getUserData($referrer['username']);
                $referrerData['coins'] += $referralBonus;
                $referrerData['total_coins'] += $referralBonus;
                $referrerData['referral_count'] += 1;
                $referrerData['referral_earnings'] += $referralBonus;
                $referrerData['team_members'][] = $username;
                $referrerData['transactions'][] = [
                    'type' => 'referral',
                    'amount' => $referralBonus,
                    'description' => "Referral reward - $username joined",
                    'date' => date('Y-m-d H:i:s')
                ];
                $referrerData['notifications'][] = [
                    'id' => uniqid(),
                    'title' => 'Referral Reward!',
                    'message' => "You earned " . $referralBonus . " coins! $username signed up using your link.",
                    'is_read' => false,
                    'date' => date('Y-m-d H:i:s')
                ];
                saveUserData($referrer['username'], $referrerData);
            }

            $_SESSION['user_id'] = $username;
            $_SESSION['username'] = $username;
            header('Location: home.php');
            exit;
        }
    }
}

$pageTitle = 'Create Account - Secure Income';
require_once 'includes/header.php';
?>

<div class="auth-page" style="align-items: flex-start; padding-top: 40px;">
    <div class="auth-panel anim">
        <div class="auth-header">
            <div class="auth-logo" style="background: var(--grad-cool);">
                <i class="fas fa-user-plus" style="color: white;"></i>
            </div>
            <h1>Join Secure Income</h1>
            <p>Create your account and earn <span class="clr-coral" style="font-weight:700;"><?php echo getWelcomeBonus(); ?> coins</span> instantly</p>
        </div>

        <?php
        $settingsFile = DATA_DIR . '/settings.json';
        $settings = file_exists($settingsFile) ? json_decode(file_get_contents($settingsFile), true) : [];
        $regVideoId = !empty($settings['reg_video_id']) ? $settings['reg_video_id'] : '';
        ?>
        <?php if ($regVideoId): ?>
        <div style="background: var(--bg-elevated); border-radius: 20px; padding: 10px; margin-bottom: 20px;">
            <div class="ratio ratio-16x9">
                <iframe src="https://www.youtube.com/embed/<?php echo htmlspecialchars($regVideoId); ?>" title="Guide" allowfullscreen style="border-radius: 14px;"></iframe>
            </div>
        </div>
        <?php endif; ?>

        <div class="auth-form">
            <?php if ($error): ?>
                <div class="toast-err"><i class="fas fa-xmark me-2"></i><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <?php echo csrfField(); ?>
                <div class="mb-3">
                    <label class="field-label">Username</label>
                    <input type="text" name="username" class="input-field" required placeholder="Pick a username" value="<?php echo htmlspecialchars(isset($_POST['username']) ? $_POST['username'] : ''); ?>">
                </div>
                <div class="mb-3">
                    <label class="field-label">Email</label>
                    <input type="email" name="email" class="input-field" required placeholder="you@example.com" value="<?php echo htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : ''); ?>">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;" class="mb-3">
                    <div>
                        <label class="field-label">Country</label>
                        <select name="country" class="input-field" required>
                            <option value="">Select</option>
                            <?php foreach ($COUNTRIES as $name => $data): ?>
                            <option value="<?php echo $name; ?>" <?php echo ((isset($_POST['country']) ? $_POST['country'] : '') === $name) ? 'selected' : ''; ?>><?php echo $name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="field-label">WhatsApp</label>
                        <input type="tel" name="whatsapp" class="input-field" placeholder="03XX XXXXXXX" value="<?php echo htmlspecialchars(isset($_POST['whatsapp']) ? $_POST['whatsapp'] : ''); ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="field-label">Password</label>
                    <input type="password" name="password" class="input-field" required placeholder="Min 6 characters">
                </div>
                <div class="mb-4">
                    <label class="field-label">Referral Code <span style="color:var(--txt3);font-weight:400;">(optional)</span></label>
                    <input type="text" name="referral_code" class="input-field" placeholder="Enter code" value="<?php echo htmlspecialchars($referralCode ?: (isset($_POST['referral_code']) ? $_POST['referral_code'] : '')); ?>">
                </div>
                <button type="submit" class="btn-cool w-100">Create Account <i class="fas fa-arrow-right ms-2"></i></button>
            </form>
        </div>

        <div class="auth-link">
            Already have an account? <a href="login.php">Sign in</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
