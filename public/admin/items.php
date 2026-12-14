<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_admin();
require_once __DIR__ . '/../../functions/item_functions.php';
require_once __DIR__ . '/../../functions/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_category') {
        $name = trim($_POST['type_name'] ?? '');
        if (!empty($name)) {
            add_category($conn, $name, trim($_POST['description'] ?? ''));
            set_flash('success', 'Category added.');
        }
    } elseif ($action === 'add_item') {
        $ok = add_item(
            $conn,
            (int)$_POST['item_type_id'],
            trim($_POST['name']),
            trim($_POST['description']),
            (float)$_POST['price'],
            (int)$_POST['stock_qty'],
            $_FILES['image'] ?? null
        );
        set_flash($ok ? 'success' : 'danger', $ok ? 'Item added!' : 'Failed to add item.');
    } elseif ($action === 'update_stock') {
        update_item_stock($conn, (int)$_POST['item_id'], max(0, (int)$_POST['stock_qty']));
        set_flash('success', 'Stock updated.');
    }
    header("Location: items.php");
    exit;
}

$types = get_all_categories($conn);
$items = search_items($conn);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Items - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="dark-admin">
    <aside class="sidebar">
        <h2 class="logo">ShopEase <span>Admin</span></h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">Orders</a>
            <a href="payments.php">Payments</a>
            <a href="items.php" class="active">Items & Categories</a>
            <a href="users.php">Users</a>
            <a href="../index.php">Storefront</a>
            <a href="../logout.php" class="logout">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar"><h1>Items & Categories Management</h1></header>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="two-col">
            <div class="card">
                <h3>Add Category</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_category">
                    <div class="form-group"><label>Category Name</label><input type="text" name="type_name" required></div>
                    <div class="form-group"><label>Description</label><input type="text" name="description"></div>
                    <button type="submit" class="btn btn-primary">Add Category</button>
                </form>
            </div>

            <div class="card">
                <h3>Add New Item</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_item">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="item_type_id" required>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= e($t['type_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Item Name</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Description</label><textarea name="description" rows="2"></textarea></div>
                    <div class="form-row">
                        <div class="form-group"><label>Price ($)</label><input type="number" step="0.01" name="price" required></div>
                        <div class="form-group"><label>Stock Qty</label><input type="number" name="stock_qty" required></div>
                    </div>
                    <div class="form-group"><label>Image</label><input type="file" name="image" accept="image/*"></div>
                    <button type="submit" class="btn btn-primary">Save Item</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h3>Inventory Stock</h3>
            <table class="table">
                <thead><tr><th>ID</th><th>Item</th><th>Category</th><th>Price</th><th>Stock Quantity</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>#<?= $item['id'] ?></td>
                            <td><strong><?= e($item['name']) ?></strong></td>
                            <td><?= e($item['type_name']) ?></td>
                            <td>$<?= number_format($item['price'], 2) ?></td>
                            <td>
                                <form method="POST" style="display:flex; gap:8px;">
                                    <input type="hidden" name="action" value="update_stock">
                                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                    <input type="number" name="stock_qty" value="<?= $item['stock_qty'] ?>" min="0" style="width:80px;">
                                    <button type="submit" class="btn btn-secondary btn-sm">Update</button>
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
