<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/auth_functions.php';
require_once __DIR__ . '/../functions/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $item_id = (int)($_POST['item_id'] ?? 0);

    if ($action === 'update') {
        $qty = (int)($_POST['qty'] ?? 0);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$item_id]);
        } else {
            $item = get_item_by_id($conn, $item_id);
            if ($item && $qty <= $item['stock_qty']) {
                $_SESSION['cart'][$item_id] = $qty;
                set_flash('success', 'Cart updated.');
            } else {
                set_flash('danger', 'Quantity exceeds available stock.');
            }
        }
        header("Location: cart.php");
        exit;
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$item_id]);
        set_flash('success', 'Item removed.');
        header("Location: cart.php");
        exit;
    } elseif ($action === 'checkout') {
        require_login();
        $res = place_order($conn, $_SESSION['user_id'], $_POST['shipping_address'] ?? '');
        if ($res['success']) {
            set_flash('success', "Order #{$res['order_id']} placed! Please submit your payment below.");
            header("Location: my_orders.php");
            exit;
        } else {
            set_flash('danger', $res['error']);
            header("Location: cart.php");
            exit;
        }
    }
}

$cart = get_cart_details($conn);
$current_user = is_logged_in() ? get_user_by_id($conn, $_SESSION['user_id']) : null;

$page_title = 'Shopping Cart';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<h2 class="page-title">Shopping Cart</h2>
<?php if (empty($cart['items'])): ?>
    <div class="card"><p>Your cart is empty. <a href="index.php">Start shopping</a>.</p></div>
<?php else: ?>
    <div class="cart-layout">
        <div class="card">
            <table class="table">
                <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Subtotal</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($cart['items'] as $item): ?>
                        <tr>
                            <td><strong><?= e($item['name']) ?></strong></td>
                            <td>$<?= number_format($item['price'], 2) ?></td>
                            <td>
                                <form method="POST" style="display:flex; gap:6px;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                    <input type="number" name="qty" value="<?= $item['qty'] ?>" min="1" max="<?= $item['stock_qty'] ?>" style="width:65px;">
                                    <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                </form>
                            </td>
                            <td>$<?= number_format($item['subtotal'], 2) ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Order Summary</h3>
            <p class="total-line">Total: <strong>$<?= number_format($cart['total'], 2) ?></strong></p>
            <?php if (is_logged_in()): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="checkout">
                    <div class="form-group">
                        <label>Shipping Address</label>
                        <textarea name="shipping_address" rows="3" required><?= e($current_user['address'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Place Order</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary btn-block">Login to Checkout</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
