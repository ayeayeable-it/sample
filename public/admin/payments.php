<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_admin();
require_once __DIR__ . '/../../functions/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $status = $_POST['payment_status'] ?? '';
    if (in_array($status, ['verified', 'failed'])) {
        update_payment_status($conn, $payment_id, $status);
        set_flash('success', "Payment #{$payment_id} updated to {$status}.");
    }
    header("Location: payments.php");
    exit;
}

$payments = get_all_payments_admin($conn);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Payments - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="dark-admin">
    <aside class="sidebar">
        <h2 class="logo">ShopEase <span>Admin</span></h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">Orders</a>
            <a href="payments.php" class="active">Payments</a>
            <a href="items.php">Items & Categories</a>
            <a href="users.php">Users</a>
            <a href="../index.php">Storefront</a>
            <a href="../logout.php" class="logout">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar"><h1>Payment Check & Verification</h1></header>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="card">
            <table class="table">
                <thead><tr><th>ID</th><th>Order #</th><th>Customer</th><th>Method & Ref</th><th>Amount</th><th>Receipt</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td>#<?= $p['id'] ?></td>
                            <td>#<?= $p['order_id'] ?></td>
                            <td><?= e($p['customer_name']) ?><br><small class="muted"><?= e($p['customer_email']) ?></small></td>
                            <td><strong><?= e($p['payment_method']) ?></strong><br><small>Ref: <?= e($p['transaction_ref']) ?></small></td>
                            <td>$<?= number_format($p['amount'], 2) ?></td>
                            <td>
                                <?php if ($p['receipt_image']): ?>
                                    <a href="../uploads/receipts/<?= e($p['receipt_image']) ?>" target="_blank" class="link">View Receipt</a>
                                <?php else: ?>
                                    <span class="muted">None</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-<?= e($p['payment_status']) ?>"><?= ucfirst(e($p['payment_status'])) ?></span></td>
                            <td>
                                <form method="POST" style="display:inline-block;">
                                    <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="payment_status" value="verified">
                                    <button type="submit" class="btn btn-success btn-sm">Verify</button>
                                </form>
                                <form method="POST" style="display:inline-block;">
                                    <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="payment_status" value="failed">
                                    <button type="submit" class="btn btn-danger btn-sm">Fail</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
