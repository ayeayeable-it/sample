<?php
require_once __DIR__ . '/item_functions.php';

function add_to_cart($conn, $item_id, $qty = 1) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $item = get_item_by_id($conn, $item_id);
    if (!$item) {
        return ['success' => false, 'error' => 'Item not found.'];
    }
    $current_qty = $_SESSION['cart'][$item_id] ?? 0;
    if (($current_qty + $qty) > $item['stock_qty']) {
        return ['success' => false, 'error' => 'Not enough stock available.'];
    }
    $_SESSION['cart'][$item_id] = $current_qty + $qty;
    return ['success' => true];
}

function get_cart_details($conn) {
    if (empty($_SESSION['cart'])) {
        return ['items' => [], 'total' => 0];
    }
    $cart_items = [];
    $total = 0;

    foreach ($_SESSION['cart'] as $item_id => $qty) {
        $item = get_item_by_id($conn, (int)$item_id);
        if ($item) {
            $subtotal = $item['price'] * $qty;
            $total += $subtotal;
            $cart_items[] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'stock_qty' => $item['stock_qty'],
                'qty' => $qty,
                'subtotal' => $subtotal
            ];
        }
    }
    return ['items' => $cart_items, 'total' => $total];
}

function place_order($conn, $user_id, $shipping_address) {
    $shipping_address = trim($shipping_address);
    if (empty($shipping_address)) {
        return ['success' => false, 'error' => 'Shipping address is required.'];
    }

    $cart = get_cart_details($conn);
    if (empty($cart['items'])) {
        return ['success' => false, 'error' => 'Your cart is empty.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, "ids", $user_id, $cart['total'], $shipping_address);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $item_stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        foreach ($cart['items'] as $item) {
            mysqli_stmt_bind_param($item_stmt, "iiid", $order_id, $item['id'], $item['qty'], $item['price']);
            mysqli_stmt_execute($item_stmt);
        }
        mysqli_stmt_close($item_stmt);

        mysqli_commit($conn);
        $_SESSION['cart'] = [];
        return ['success' => true, 'order_id' => $order_id];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return ['success' => false, 'error' => 'Failed to create order.'];
    }
}

function get_user_orders($conn, $user_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT o.*, p.payment_method, p.payment_status, p.transaction_ref 
        FROM orders o 
        LEFT JOIN payments p ON o.id = p.order_id 
        WHERE o.user_id = ? 
        ORDER BY o.order_date DESC
    ");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $orders = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    foreach ($orders as &$order) {
        $order['items'] = get_order_items($conn, $order['id']);
    }
    return $orders;
}

function get_order_items($conn, $order_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT oi.*, i.name AS item_name, i.stock_qty 
        FROM order_items oi 
        JOIN items i ON oi.item_id = i.id 
        WHERE oi.order_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $items;
}

function submit_payment($conn, $order_id, $method, $ref, $amount, $receipt_file) {
    $method = trim($method);
    $ref = trim($ref);
    if (empty($method) || empty($ref)) {
        return ['success' => false, 'error' => 'Payment method and transaction ref are required.'];
    }

    $receipt_img = upload_image($receipt_file, 'receipts', 'rcpt_' . $order_id);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO payments (order_id, payment_method, transaction_ref, receipt_image, amount, payment_status) 
        VALUES (?, ?, ?, ?, ?, 'pending')
        ON DUPLICATE KEY UPDATE 
            payment_method = VALUES(payment_method),
            transaction_ref = VALUES(transaction_ref),
            receipt_image = COALESCE(VALUES(receipt_image), receipt_image),
            payment_status = 'pending',
            paid_at = CURRENT_TIMESTAMP
    ");
    mysqli_stmt_bind_param($stmt, "isssd", $order_id, $method, $ref, $receipt_img, $amount);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok ? ['success' => true] : ['success' => false, 'error' => 'Failed to save payment.'];
}
