<?php
require_once 'includes/config.php';
requireLogin();

$user = getUserData($_SESSION['username']);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    }
    $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if ($error) {
    } elseif (!password_verify($currentPassword, $user['password_hash'])) {
        $error = 'Current password is incorrect';
    } elseif (strlen($newPassword) < 6) {
        $error = 'New password must be at least 6 characters';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match';
    } else {
        $user['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        saveUserData($_SESSION['username'], $user);
        $success = 'Password updated successfully!';
    }
}

$pageTitle = 'Security - Secure Income';
require_once 'includes/header.php';
?>

<div class="topbar">
    <a href="home.php" class="topbar-back"><i class="fas fa-chevron-left"></i></a>
    <div class="topbar-title">Security</div>
    <div style="width:40px;"></div>
</div>

<div class="page-wrap">
    <?php if ($error): ?>
        <div class="toast-err anim"><i class="fas fa-xmark me-2"></i><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="toast-ok anim"><i class="fas fa-check me-2"></i><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="panel anim">
        <div style="text-align:center;margin-bottom:20px;">
            <div style="width:50px;height:50px;border-radius:14px;background:rgba(247,147,30,0.12);display:inline-flex;align-items:center;justify-content:center;margin-bottom:10px;">
                <i class="fas fa-fingerprint clr-orange" style="font-size:1.3rem;"></i>
            </div>
            <h6 class="font-space" style="font-weight:700;">Change Password</h6>
        </div>
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="mb-3">
                <label class="field-label">Current Password</label>
                <input type="password" name="current_password" class="input-field" required>
            </div>
            <div class="mb-3">
                <label class="field-label">New Password</label>
                <input type="password" name="new_password" class="input-field" required>
            </div>
            <div class="mb-4">
                <label class="field-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="input-field" required>
            </div>
            <button type="submit" class="btn-warm w-100">
                <i class="fas fa-check me-2"></i>Update Password
            </button>
        </form>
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
