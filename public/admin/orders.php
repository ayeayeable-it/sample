<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_admin();
require_once __DIR__ . '/../../functions/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['confirmed', 'rejected'])) {
        $res = process_order_status($conn, $order_id, $status);
        if ($res['success']) {
            $msg = $status === 'confirmed' ? "Order #{$order_id} confirmed & stock updated!" : "Order #{$order_id} rejected.";
            set_flash('success', $msg);
        } else {
            set_flash('danger', $res['error']);
        }
    }
    header("Location: orders.php");
    exit;
}

$orders = get_all_orders_admin($conn);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="dark-admin">
    <aside class="sidebar">
        <h2 class="logo">ShopEase <span>Admin</span></h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php" class="active">Orders</a>
            <a href="payments.php">Payments</a>
            <a href="items.php">Items & Categories</a>
            <a href="users.php">Users</a>
            <a href="../index.php">Storefront</a>
            <a href="../logout.php" class="logout">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar"><h1>Manage Orders</h1></header>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="card">
            <table class="table">
                <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?><br><small class="muted"><?= date('Y-m-d H:i', strtotime($o['order_date'])) ?></small></td>
                            <td><strong><?= e($o['customer_name']) ?></strong><br><small class="muted"><?= e($o['customer_phone']) ?> | <?= e($o['shipping_address']) ?></small></td>
                            <td>
                                <?php foreach ($o['items'] as $oi): ?>
                                    <div><?= e($oi['item_name']) ?> × <strong><?= $oi['quantity'] ?></strong> <small class="muted">(Stock: <?= $oi['stock_qty'] ?>)</small></div>
                                <?php endforeach; ?>
                            </td>
                            <td><strong>$<?= number_format($o['total_amount'], 2) ?></strong></td>
                            <td>
                                <?php if ($o['payment_method']): ?>
                                    <?= e($o['payment_method']) ?> <span class="badge badge-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span>
                                <?php else: ?>
                                    <span class="muted">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-<?= e($o['status']) ?>"><?= ucfirst(e($o['status'])) ?></span></td>
                            <td>
                                <?php if ($o['status'] === 'pending'): ?>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <input type="hidden" name="status" value="confirmed">
                                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Confirm order & deduct stock?')">Confirm</button>
                                    </form>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Reject order?')">Reject</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">Processed</span>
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
