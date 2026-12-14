<?php
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
$flash = get_flash();
?>
<nav class="navbar">
    <div class="container nav-flex">
        <a href="/ecommerce-simple/public/index.php" class="brand">ShopEase</a>
        <div class="nav-links">
            <a href="/ecommerce-simple/public/index.php">Shop</a>
            <?php if (is_logged_in()): ?>
                <a href="/ecommerce-simple/public/wishlist.php">Wishlist</a>
                <a href="/ecommerce-simple/public/my_orders.php">My Orders</a>
            <?php endif; ?>
            <a href="/ecommerce-simple/public/cart.php" class="cart-pill">Cart (<?= $cart_count ?>)</a>
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a href="/ecommerce-simple/public/admin/dashboard.php">Admin Panel</a>
                <?php endif; ?>
                <a href="/ecommerce-simple/public/logout.php" class="btn-outline">Logout (<?= e($_SESSION['user_name']) ?>)</a>
            <?php else: ?>
                <a href="/ecommerce-simple/public/login.php" class="btn btn-primary btn-sm">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
