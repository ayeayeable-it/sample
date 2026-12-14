<?php
require_once __DIR__ . '/order_functions.php';

function get_income_report($conn, $filter_type, $month = '', $year = '', $start_date = '', $end_date = '') {
    $sql = "SELECT COALESCE(SUM(total_amount), 0) AS total_income, COUNT(id) AS order_count FROM orders WHERE status = 'confirmed'";
    $params = [];
    $types = "";

    if ($filter_type === 'monthly' && !empty($month)) {
        $sql .= " AND DATE_FORMAT(order_date, '%Y-%m') = ?";
        $params[] = $month;
        $types .= "s";
    } elseif ($filter_type === 'yearly' && !empty($year)) {
        $sql .= " AND YEAR(order_date) = ?";
        $params[] = $year;
        $types .= "s";
    } elseif ($filter_type === 'custom' && !empty($start_date) && !empty($end_date)) {
        $sql .= " AND DATE(order_date) BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= "ss";
    }

    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $data;
}

function get_most_selling_items($conn, $limit = 5) {
    $stmt = mysqli_prepare($conn, "
        SELECT i.id, i.name, t.type_name, i.price, i.stock_qty,
               COALESCE(SUM(oi.quantity), 0) AS total_sold,
               COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
        FROM items i
        JOIN item_types t ON i.item_type_id = t.id
        LEFT JOIN order_items oi ON i.id = oi.item_id
        LEFT JOIN orders o ON oi.order_id = o.id AND o.status = 'confirmed'
        GROUP BY i.id
        ORDER BY total_sold DESC
        LIMIT ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $limit);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $items;
}

function get_all_orders_admin($conn) {
    $res = mysqli_query($conn, "
        SELECT o.*, u.name AS customer_name, u.phone AS customer_phone,
               p.payment_method, p.payment_status, p.transaction_ref
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN payments p ON o.id = p.order_id
        ORDER BY o.order_date DESC
    ");
    $orders = mysqli_fetch_all($res, MYSQLI_ASSOC);
    foreach ($orders as &$order) {
        $order['items'] = get_order_items($conn, $order['id']);
    }
    return $orders;
}

// Confirm or Reject Order & Update Stock Quantity when Confirmed
function process_order_status($conn, $order_id, $new_status) {
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "SELECT status FROM orders WHERE id = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $order = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$order || $order['status'] !== 'pending') {
            throw new Exception("Order cannot be modified.");
        }

        if ($new_status === 'confirmed') {
            $items = get_order_items($conn, $order_id);
            foreach ($items as $item) {
                $chk = mysqli_prepare($conn, "SELECT stock_qty, name FROM items WHERE id = ? FOR UPDATE");
                mysqli_stmt_bind_param($chk, "i", $item['item_id']);
                mysqli_stmt_execute($chk);
                $curr = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
                mysqli_stmt_close($chk);

                if ($curr['stock_qty'] < $item['quantity']) {
                    throw new Exception("Insufficient stock for '{$curr['name']}' (Available: {$curr['stock_qty']}).");
                }

                $upd = mysqli_prepare($conn, "UPDATE items SET stock_qty = stock_qty - ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, "ii", $item['quantity'], $item['item_id']);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }
        }

        $upd_order = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($upd_order, "si", $new_status, $order_id);
        mysqli_stmt_execute($upd_order);
        mysqli_stmt_close($upd_order);

        mysqli_commit($conn);
        return ['success' => true];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function get_all_payments_admin($conn) {
    $res = mysqli_query($conn, "
        SELECT p.*, u.name AS customer_name, u.email AS customer_email
        FROM payments p
        JOIN orders o ON p.order_id = o.id
        JOIN users u ON o.user_id = u.id
        ORDER BY p.paid_at DESC
    ");
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

function update_payment_status($conn, $payment_id, $status) {
    $stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $payment_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function add_category($conn, $type_name, $description) {
    $stmt = mysqli_prepare($conn, "INSERT INTO item_types (type_name, description) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $type_name, $description);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function add_item($conn, $type_id, $name, $desc, $price, $stock_qty, $file) {
    $img = upload_image($file, 'items', 'item');
    $stmt = mysqli_prepare($conn, "INSERT INTO items (item_type_id, name, description, price, stock_qty, image) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "issdis", $type_id, $name, $desc, $price, $stock_qty, $img);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function update_item_stock($conn, $item_id, $stock_qty) {
    $stmt = mysqli_prepare($conn, "UPDATE items SET stock_qty = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $stock_qty, $item_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function get_all_users_admin($conn) {
    $res = mysqli_query($conn, "SELECT id, name, email, phone, role, status, created_at FROM users ORDER BY created_at DESC");
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

function toggle_user_status($conn, $user_id, $status) {
    $stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE id = ? AND role != 'admin'");
    mysqli_stmt_bind_param($stmt, "si", $status, $user_id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}
