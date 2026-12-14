<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth_functions.php';

if (is_logged_in()) {
    header("Location: " . (is_admin() ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = login_user($conn, $_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($res['success']) {
        header("Location: " . ($res['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php'));
        exit;
    } else {
        set_flash('danger', $res['error']);
    }
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - ShopEase</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <h2>Welcome Back</h2>
        <p class="subtitle">Login to your account</p>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        <p class="auth-footer">New here? <a href="register.php">Create an account</a> | <a href="index.php">Shop</a></p>
    </div>
</body>
</html>
