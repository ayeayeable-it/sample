<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../functions/helpers.php';
require_login();
require_once __DIR__ . '/../functions/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay') {
    $res = submit_payment(
        $conn,
        (int)$_POST['order_id'],
        $_POST['payment_method'] ?? '',
        $_POST['transaction_ref'] ?? '',
        (float)$_POST['amount'],
        $_FILES['receipt_image'] ?? null
    );
    set_flash($res['success'] ? 'success' : 'danger', $res['success'] ? 'Payment submitted for verification.' : $res['error']);
    header("Location: my_orders.php");
    exit;
}

$orders = get_user_orders($conn, $_SESSION['user_id']);
$page_title = 'My Order History';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<h2 class="page-title">My Order History</h2>
<?php if (empty($orders)): ?>
    <div class="card"><p>No orders placed yet.</p></div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="card">
            <div class="order-header">
                <div>
                    <strong>Order #<?= $order['id'] ?></strong>
                    <span class="muted"> • <?= date('M d, Y H:i', strtotime($order['order_date'])) ?></span>
                </div>
                <div>
                    <span class="status-badge status-<?= e($order['status']) ?>">Order: <?= ucfirst(e($order['status'])) ?></span>
                    <span class="status-badge status-<?= e($order['payment_status'] ?? 'unpaid') ?>">
                        Payment: <?= ucfirst(e($order['payment_status'] ?? 'Unpaid')) ?>
                    </span>
                </div>
            </div>
            <ul class="order-items-list">
                <?php foreach ($order['items'] as $oi): ?>
                    <li><?= e($oi['item_name']) ?> × <?= $oi['quantity'] ?> — $<?= number_format($oi['unit_price'] * $oi['quantity'], 2) ?></li>
                <?php endforeach; ?>
            </ul>
            <p><strong>Total: $<?= number_format($order['total_amount'], 2) ?></strong> | Address: <?= e($order['shipping_address']) ?></p>

            <?php if ($order['status'] !== 'rejected' && ($order['payment_status'] === null || $order['payment_status'] === 'failed')): ?>
                <form method="POST" enctype="multipart/form-data" class="payment-form">
                    <h4>Make Payment</h4>
                    <input type="hidden" name="action" value="pay">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <input type="hidden" name="amount" value="<?= $order['total_amount'] ?>">
                    <div class="form-row">
                        <select name="payment_method" required>
                            <option value="">Payment Method</option>
                            <option value="KBZPay">KBZPay</option>
                            <option value="WavePay">WavePay</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                        <input type="text" name="transaction_ref" placeholder="Transaction Ref ID" required>
                        <input type="file" name="receipt_image" accept="image/*">
                        <button type="submit" class="btn btn-primary">Submit Payment</button>
                    </div>
                </form>
            <?php elseif ($order['payment_method']): ?>
                <p class="muted" style="margin-top:8px;">Paid via <strong><?= e($order['payment_method']) ?></strong> (Ref: <?= e($order['transaction_ref']) ?>)</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
