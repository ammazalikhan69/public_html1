<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header('Location: home.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    }
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $user = empty($error) ? findUserByEmail($email) : null;

    if ($user && password_verify($password, $user['password_hash'])) {
        if (!empty($user['is_banned'])) {
            $banReason = $user['ban_reason'] ?? 'No reason provided';
            $error = 'Your account has been banned. Reason: ' . $banReason;
        } else {
            $_SESSION['user_id'] = $user['username'];
            $_SESSION['username'] = $user['username'];
            header('Location: home.php');
            exit;
        }
    } else {
        $error = 'Invalid email or password';
    }
}

$pageTitle = 'Sign In - Secure Income';
require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-panel anim">
        <div class="auth-header">
            <div class="auth-logo" style="background: var(--grad-warm);">
                <i class="fas fa-bolt" style="color: white;"></i>
            </div>
            <h1>Secure Income</h1>
            <p>Welcome back. Sign in to continue.</p>
        </div>

        <div class="auth-form">
            <?php if ($error): ?>
                <div class="toast-err"><i class="fas fa-xmark me-2"></i><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <?php echo csrfField(); ?>
                <div class="mb-3">
                    <label class="field-label">Email</label>
                    <input type="email" name="email" class="input-field" required placeholder="you@example.com" autocomplete="email">
                </div>
                <div class="mb-4">
                    <label class="field-label">Password</label>
                    <input type="password" name="password" class="input-field" required placeholder="Your password" autocomplete="current-password">
                </div>
                <button type="submit" class="btn-warm w-100">Sign In <i class="fas fa-arrow-right ms-2"></i></button>
            </form>
        </div>

        <div class="auth-link">
            New here? <a href="register.php">Create account</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
