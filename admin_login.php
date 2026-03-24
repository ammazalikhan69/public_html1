<?php
require_once 'includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if ($password === ADMIN_PASSWORD) {
        $_SESSION['admin_authenticated'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Invalid password';
    }
}

$pageTitle = 'Admin - Secure Income';
require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-panel anim">
        <div class="auth-header">
            <div class="auth-logo" style="background: var(--grad-cool);">
                <i class="fas fa-lock" style="color: white;"></i>
            </div>
            <h1>Admin Panel</h1>
            <p>Enter password to access controls</p>
        </div>

        <div class="auth-form">
            <?php if ($error): ?>
                <div class="toast-err"><i class="fas fa-xmark me-2"></i><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <label class="field-label">Password</label>
                    <input type="password" name="password" class="input-field" required placeholder="Admin password">
                </div>
                <button type="submit" class="btn-cool w-100"><i class="fas fa-key me-2"></i>Enter</button>
            </form>
        </div>

        <div class="auth-link">
            <a href="login.php" style="color:var(--txt3);">Back to Sign In</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
