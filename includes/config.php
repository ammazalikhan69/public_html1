<?php
session_start();

define('DATA_DIR', __DIR__ . '/../data');
define('ADMIN_PASSWORD', 'admin123');

define('COIN_NAME', 'coins');
define('WELCOME_BONUS_COINS', 500);
define('REFERRAL_BONUS_COINS', 300);
define('DEFAULT_COIN_RATE', 100);
define('MIN_REDEEM_COINS', 50000);

$COUNTRIES = [
    'Pakistan' => ['currency' => 'Rs', 'rate' => 100],
    'India' => ['currency' => 'INR', 'rate' => 100],
    'Bangladesh' => ['currency' => 'BDT', 'rate' => 100],
    'Nepal' => ['currency' => 'NPR', 'rate' => 100],
    'Sri Lanka' => ['currency' => 'LKR', 'rate' => 100],
    'Afghanistan' => ['currency' => 'AFN', 'rate' => 100],
    'Other' => ['currency' => 'USD', 'rate' => 100]
];

$SOCIAL_ICONS = [
    'youtube' => ['icon' => 'fab fa-youtube', 'color' => '#FF0000'],
    'facebook' => ['icon' => 'fab fa-facebook', 'color' => '#1877F2'],
    'instagram' => ['icon' => 'fab fa-instagram', 'color' => '#E4405F'],
    'twitter' => ['icon' => 'fab fa-twitter', 'color' => '#1DA1F2'],
    'tiktok' => ['icon' => 'fab fa-tiktok', 'color' => '#ffffff'],
    'telegram' => ['icon' => 'fab fa-telegram', 'color' => '#0088cc'],
    'whatsapp' => ['icon' => 'fab fa-whatsapp', 'color' => '#25D366'],
    'website' => ['icon' => 'fas fa-globe', 'color' => '#3b82f6'],
    'link' => ['icon' => 'fas fa-link', 'color' => '#14b8a6']
];

if (!file_exists(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
if (!file_exists(DATA_DIR . '/users')) mkdir(DATA_DIR . '/users', 0755, true);
if (!file_exists(__DIR__ . '/../uploads')) mkdir(__DIR__ . '/../uploads', 0755, true);

function getUserDataPath($username) {
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $username);
    if (empty($safe)) return null;
    return DATA_DIR . '/users/' . $safe . '.json';
}

function getUserData($username) {
    $path = getUserDataPath($username);
    if ($path && file_exists($path)) {
        $content = file_get_contents($path);
        if ($content !== false) {
            return json_decode($content, true);
        }
    }
    return null;
}

function saveUserData($username, $data) {
    $path = getUserDataPath($username);
    if (!$path) return false;
    return file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

function loadJsonFile($filePath) {
    if (!file_exists($filePath)) return [];
    $content = file_get_contents($filePath);
    if ($content === false) return [];
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function saveJsonFile($filePath, $data) {
    return file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

function findUserByEmail($email) {
    $usersDir = DATA_DIR . '/users';
    $files = glob($usersDir . '/*.json');
    foreach ($files as $file) {
        $user = json_decode(file_get_contents($file), true);
        if (isset($user['email']) && strtolower($user['email']) === strtolower($email)) {
            return $user;
        }
    }
    return null;
}

function findUserByReferralCode($code) {
    $usersDir = DATA_DIR . '/users';
    $files = glob($usersDir . '/*.json');
    foreach ($files as $file) {
        $user = json_decode(file_get_contents($file), true);
        if (isset($user['referral_code']) && strtoupper($user['referral_code']) === strtoupper($code)) {
            return $user;
        }
    }
    return null;
}

function generateReferralCode() {
    return strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

function isLoggedIn() {
    return isset($_SESSION['username']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    $userData = getUserData($_SESSION['username']);
    if ($userData && !empty($userData['is_banned'])) {
        session_destroy();
        header('Location: login.php?banned=1');
        exit;
    }
}

function requireAdmin() {
    if (!isset($_SESSION['admin_authenticated']) || $_SESSION['admin_authenticated'] !== true) {
        header('Location: admin_login.php');
        exit;
    }
}

function getCurrency($country) {
    global $COUNTRIES;
    return isset($COUNTRIES[$country]) ? $COUNTRIES[$country]['currency'] : 'USD';
}

function getCoinRate() {
    $settings = loadJsonFile(DATA_DIR . '/settings.json');
    return isset($settings['coin_rate']) ? floatval($settings['coin_rate']) : DEFAULT_COIN_RATE;
}

function getReferralBonus() {
    $settings = loadJsonFile(DATA_DIR . '/settings.json');
    return isset($settings['referral_bonus']) ? intval($settings['referral_bonus']) : REFERRAL_BONUS_COINS;
}

function getWelcomeBonus() {
    $settings = loadJsonFile(DATA_DIR . '/settings.json');
    return isset($settings['welcome_bonus']) ? intval($settings['welcome_bonus']) : WELCOME_BONUS_COINS;
}

function coinsToMoney($coins, $country = 'Pakistan') {
    $rate = getCoinRate();
    return $rate > 0 ? $coins / $rate : 0;
}

function getAllUsers() {
    $usersDir = DATA_DIR . '/users';
    $files = glob($usersDir . '/*.json');
    $users = [];
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data) $users[] = $data;
    }
    return $users;
}

function getAllPendingWithdrawals() {
    $users = getAllUsers();
    $pending = [];
    foreach ($users as $user) {
        if (isset($user['withdrawals'])) {
            foreach ($user['withdrawals'] as $w) {
                if ($w['status'] === 'pending') {
                    $w['username'] = $user['username'];
                    $w['email'] = $user['email'];
                    $pending[] = $w;
                }
            }
        }
    }
    return $pending;
}

function processWithdrawal($username, $withdrawalId, $status) {
    $user = getUserData($username);
    if (!$user) return 0;
    $amount = 0;
    foreach ($user['withdrawals'] as &$w) {
        if ($w['id'] === $withdrawalId) {
            $w['status'] = $status;
            $w['processed_at'] = date('Y-m-d H:i:s');
            $amount = $w['amount'];
            if ($status === 'rejected') {
                $user['coins'] += $w['coins_used'];
            }
            break;
        }
    }
    saveUserData($username, $user);
    return $amount;
}

function addUserNotification($username, $title, $message) {
    $user = getUserData($username);
    if (!$user) return;
    if (!isset($user['notifications'])) $user['notifications'] = [];
    $user['notifications'][] = [
        'id' => uniqid(),
        'title' => $title,
        'message' => $message,
        'is_read' => false,
        'date' => date('Y-m-d H:i:s')
    ];
    saveUserData($username, $user);
}

function getUserLevel($coins) {
    if ($coins >= 100000) return ['level' => 5, 'name' => 'VIP', 'color' => '#f59e0b', 'icon' => 'fas fa-crown'];
    if ($coins >= 50000) return ['level' => 4, 'name' => 'Elite', 'color' => '#3b82f6', 'icon' => 'fas fa-gem'];
    if ($coins >= 20000) return ['level' => 3, 'name' => 'Pro', 'color' => '#10b981', 'icon' => 'fas fa-award'];
    if ($coins >= 5000) return ['level' => 2, 'name' => 'Member', 'color' => '#94a3b8', 'icon' => 'fas fa-shield-halved'];
    return ['level' => 1, 'name' => 'Starter', 'color' => '#78716c', 'icon' => 'fas fa-seedling'];
}

function getNextLevelThreshold($coins) {
    $thresholds = [5000, 20000, 50000, 100000];
    foreach ($thresholds as $t) {
        if ($coins < $t) return $t;
    }
    return 100000;
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCsrfToken()) . '">';
}

function blockDataAccess() {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('/\.(json|log)(\?|$)/i', $uri)) {
        http_response_code(403);
        echo 'Access denied';
        exit;
    }
}

blockDataAccess();
