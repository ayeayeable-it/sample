<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_admin();
require_once __DIR__ . '/../../functions/admin_functions.php';

$filter_type = $_GET['filter'] ?? 'monthly';
$month = $_GET['month'] ?? date('Y-m');
$year = $_GET['year'] ?? date('Y');
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$income = get_income_report($conn, $filter_type, $month, $year, $start_date, $end_date);
$most_selling = get_most_selling_items($conn, 5);
$all_orders = get_all_orders_admin($conn);
$pending_count = count(array_filter($all_orders, fn($o) => $o['status'] === 'pending'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - ShopEase</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="dark-admin">
    <aside class="sidebar">
        <h2 class="logo">ShopEase <span>Admin</span></h2>
        <nav>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="orders.php">Orders (<?= $pending_count ?>)</a>
            <a href="payments.php">Payments</a>
            <a href="items.php">Items & Categories</a>
            <a href="users.php">Users</a>
            <a href="../index.php">Storefront</a>
            <a href="../logout.php" class="logout">Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <h1>Dashboard & Income Analytics</h1>
            <span><?= e($_SESSION['user_name']) ?></span>
        </header>

        <section class="card">
            <h3>Income Report (Confirmed Orders)</h3>
            <form method="GET" class="filter-grid">
                <div>
                    <label>Duration Type</label>
                    <select name="filter" id="filterType" onchange="toggleInputs()">
                        <option value="monthly" <?= $filter_type === 'monthly' ? 'selected' : '' ?>>Monthly Income</option>
                        <option value="yearly" <?= $filter_type === 'yearly' ? 'selected' : '' ?>>Yearly Income</option>
                        <option value="custom" <?= $filter_type === 'custom' ? 'selected' : '' ?>>Specified Duration</option>
                    </select>
                </div>
                <div id="monthInput" style="<?= $filter_type === 'monthly' ? '' : 'display:none;' ?>">
                    <label>Month</label><input type="month" name="month" value="<?= e($month) ?>">
                </div>
                <div id="yearInput" style="<?= $filter_type === 'yearly' ? '' : 'display:none;' ?>">
                    <label>Year</label><input type="number" name="year" value="<?= e($year) ?>" min="2020" max="2035">
                </div>
                <div id="customInput" style="<?= $filter_type === 'custom' ? 'display:flex; gap:10px;' : 'display:none;' ?>">
                    <div><label>From</label><input type="date" name="start_date" value="<?= e($start_date) ?>"></div>
                    <div><label>To</label><input type="date" name="end_date" value="<?= e($end_date) ?>"></div>
                </div>
                <div style="align-self:end;"><button type="submit" class="btn btn-primary">Filter Income</button></div>
            </form>

            <div class="stats-grid" style="margin-top:20px;">
                <div class="stat-box">
                    <span class="stat-label">Total Income (<?= ucfirst(e($filter_type)) ?>)</span>
                    <h2 class="stat-val accent-green">$<?= number_format($income['total_income'], 2) ?></h2>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Confirmed Orders</span>
                    <h2 class="stat-val"><?= (int)$income['order_count'] ?></h2>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Pending Orders</span>
                    <h2 class="stat-val accent-amber"><?= $pending_count ?></h2>
                </div>
            </div>
        </section>

        <section class="card">
            <h3>Most Selling Items</h3>
            <table class="table">
                <thead><tr><th>#</th><th>Item Name</th><th>Category</th><th>Price</th><th>Sold Qty</th><th>Revenue</th><th>Current Stock</th></tr></thead>
                <tbody>
                    <?php foreach ($most_selling as $idx => $item): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><strong><?= e($item['name']) ?></strong></td>
                            <td><?= e($item['type_name']) ?></td>
                            <td>$<?= number_format($item['price'], 2) ?></td>
                            <td><span class="badge badge-info"><?= (int)$item['total_sold'] ?> sold</span></td>
                            <td class="accent-green">$<?= number_format($item['revenue'], 2) ?></td>
                            <td><?= (int)$item['stock_qty'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <script>
        function toggleInputs() {
            const val = document.getElementById('filterType').value;
            document.getElementById('monthInput').style.display = val === 'monthly' ? 'block' : 'none';
            document.getElementById('yearInput').style.display = val === 'yearly' ? 'block' : 'none';
            document.getElementById('customInput').style.display = val === 'custom' ? 'flex' : 'none';
        }
    </script>
</body>
</html>
