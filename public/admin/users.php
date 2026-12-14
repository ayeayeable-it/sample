<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_admin();
require_once __DIR__ . '/../../functions/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['active', 'suspended'])) {
        toggle_user_status($conn, $user_id, $status);
        set_flash('success', "User status updated to {$status}.");
    }
    header("Location: users.php");
    exit;
}

$users = get_all_users_admin($conn);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="dark-admin">
    <aside class="sidebar">
        <h2 class="logo">ShopEase <span>Admin</span></h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">Orders</a>
            <a href="payments.php">Payments</a>
            <a href="items.php">Items & Categories</a>
            <a href="users.php" class="active">Users</a>
            <a href="../index.php">Storefront</a>
            <a href="../logout.php" class="logout">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar"><h1>User Account Management</h1></header>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="card">
            <table class="table">
                <thead><tr><th>ID</th><th>Name</th><th>Email & Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= $u['id'] ?></td>
                            <td><strong><?= e($u['name']) ?></strong></td>
                            <td><?= e($u['email']) ?><br><small class="muted"><?= e($u['phone']) ?></small></td>
                            <td><span class="badge badge-info"><?= strtoupper(e($u['role'])) ?></span></td>
                            <td><span class="badge badge-<?= $u['status'] === 'active' ? 'confirmed' : 'rejected' ?>"><?= ucfirst(e($u['status'])) ?></span></td>
                            <td><?= date('Y-m-d', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['role'] !== 'admin'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                                        <button type="submit" class="btn btn-<?= $u['status'] === 'active' ? 'danger' : 'success' ?> btn-sm">
                                            <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
