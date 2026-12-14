<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/item_functions.php';
require_once __DIR__ . '/../functions/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $item_id = (int)($_POST['item_id'] ?? 0);

    if ($action === 'add_cart') {
        $res = add_to_cart($conn, $item_id, 1);
        set_flash($res['success'] ? 'success' : 'danger', $res['success'] ? 'Item added to cart!' : $res['error']);
    } elseif ($action === 'toggle_wishlist') {
        require_login();
        $state = toggle_wishlist($conn, $_SESSION['user_id'], $item_id);
        set_flash('success', $state === 'added' ? 'Added to wishlist!' : 'Removed from wishlist.');
    }
    header("Location: index.php?" . $_SERVER['QUERY_STRING']);
    exit;
}

$keyword = trim($_GET['q'] ?? '');
$category_id = (int)($_GET['category'] ?? 0);

$categories = get_all_categories($conn);
$items = search_items($conn, $keyword, $category_id);
$wishlist_ids = is_logged_in() ? get_wishlist_ids($conn, $_SESSION['user_id']) : [];

$page_title = 'ShopEase - Storefront';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<form method="GET" action="index.php" class="filter-bar">
    <input type="text" name="q" placeholder="Search items by keyword..." value="<?= e($keyword) ?>">
    <select name="category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $category_id === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['type_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($keyword !== '' || $category_id > 0): ?>
        <a href="index.php" class="btn btn-secondary">Reset</a>
    <?php endif; ?>
</form>

<div class="product-grid">
    <?php if (empty($items)): ?>
        <p class="muted">No products found.</p>
    <?php else: ?>
        <?php foreach ($items as $item): ?>
            <div class="product-card">
                <div class="product-img">
                    <?php if (!empty($item['image'])): ?>
                        <img src="uploads/items/<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>">
                    <?php else: ?>
                        <div class="img-placeholder"><?= e($item['type_name']) ?></div>
                    <?php endif; ?>
                    <span class="badge-cat"><?= e($item['type_name']) ?></span>
                </div>
                <div class="product-body">
                    <h3><?= e($item['name']) ?></h3>
                    <p class="desc"><?= e($item['description']) ?></p>
                    <div class="price-row">
                        <span class="price">$<?= number_format($item['price'], 2) ?></span>
                        <span class="stock <?= $item['stock_qty'] > 0 ? 'in-stock' : 'out-stock' ?>">
                            <?= $item['stock_qty'] > 0 ? $item['stock_qty'] . ' in stock' : 'Out of stock' ?>
                        </span>
                    </div>
                    <div class="card-actions">
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="action" value="add_cart">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-primary btn-block" <?= $item['stock_qty'] <= 0 ? 'disabled' : '' ?>>Add to Cart</button>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="action" value="toggle_wishlist">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <?php $saved = in_array($item['id'], $wishlist_ids); ?>
                            <button type="submit" class="btn btn-wish <?= $saved ? 'saved' : '' ?>"><?= $saved ? '♥' : '♡' ?></button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
