<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth_functions.php';

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = register_user(
        $conn,
        $_POST['name'] ?? '',
        $_POST['email'] ?? '',
        $_POST['password'] ?? '',
        $_POST['confirm_password'] ?? '',
        $_POST['phone'] ?? '',
        $_POST['address'] ?? ''
    );
    if ($res['success']) {
        set_flash('success', 'Registration successful! Please login.');
        header("Location: login.php");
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
    <title>Register - ShopEase</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <h2>Create Account</h2>
        <p class="subtitle">Register as a customer</p>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group"><label>Full Name</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" required></div>
            <div class="form-group"><label>Shipping Address</label><textarea name="address" rows="2" required></textarea></div>
            <div class="form-group"><label>Password (min 8 chars)</label><input type="password" name="password" minlength="8" required></div>
            <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" minlength="8" required></div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>
        <p class="auth-footer">Already have an account? <a href="login.php">Login</a></p>
    </div>
</body>
</html>
