<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../functions/helpers.php';
require_login();
require_once __DIR__ . '/../functions/item_functions.php';
require_once __DIR__ . '/../functions/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'remove') {
        toggle_wishlist($conn, $_SESSION['user_id'], $item_id);
        set_flash('success', 'Removed from wishlist.');
    } elseif ($action === 'move_cart') {
        $res = add_to_cart($conn, $item_id, 1);
        if ($res['success']) {
            toggle_wishlist($conn, $_SESSION['user_id'], $item_id);
            set_flash('success', 'Moved item to cart!');
        } else {
            set_flash('danger', $res['error']);
        }
    }
    header("Location: wishlist.php");
    exit;
}

$items = get_wishlist_items($conn, $_SESSION['user_id']);
$page_title = 'My Wishlist';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<h2 class="page-title">My Wishlist</h2>
<?php if (empty($items)): ?>
    <div class="card"><p>Your wishlist is empty. <a href="index.php">Explore shop</a>.</p></div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($items as $item): ?>
            <div class="product-card">
                <div class="product-body">
                    <span class="badge-cat" style="position:static;"><?= e($item['type_name']) ?></span>
                    <h3 style="margin-top:8px;"><?= e($item['name']) ?></h3>
                    <p class="price">$<?= number_format($item['price'], 2) ?></p>
                    <div class="card-actions" style="margin-top:12px;">
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="action" value="move_cart">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-primary btn-block" <?= $item['stock_qty'] <= 0 ? 'disabled' : '' ?>>Move to Cart</button>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-danger">✕</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
