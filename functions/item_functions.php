<?php
function get_all_categories($conn) {
    $res = mysqli_query($conn, "SELECT * FROM item_types ORDER BY type_name ASC");
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

function search_items($conn, $keyword = '', $category_id = 0) {
    $sql = "SELECT i.*, t.type_name FROM items i JOIN item_types t ON i.item_type_id = t.id WHERE 1=1";
    $params = [];
    $types = "";

    if (!empty($keyword)) {
        $sql .= " AND (i.name LIKE ? OR i.description LIKE ?)";
        $like = "%" . $keyword . "%";
        $params[] = $like;
        $params[] = $like;
        $types .= "ss";
    }

    if ($category_id > 0) {
        $sql .= " AND i.item_type_id = ?";
        $params[] = $category_id;
        $types .= "i";
    }

    $sql .= " ORDER BY i.created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $items;
}

function get_item_by_id($conn, $id) {
    $stmt = mysqli_prepare($conn, "SELECT i.*, t.type_name FROM items i JOIN item_types t ON i.item_type_id = t.id WHERE i.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $item;
}

// Wishlist Functions
function toggle_wishlist($conn, $user_id, $item_id) {
    $stmt = mysqli_prepare($conn, "SELECT id FROM wishlists WHERE user_id = ? AND item_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $item_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if ($exists) {
        $del = mysqli_prepare($conn, "DELETE FROM wishlists WHERE user_id = ? AND item_id = ?");
        mysqli_stmt_bind_param($del, "ii", $user_id, $item_id);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
        return 'removed';
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO wishlists (user_id, item_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($ins, "ii", $user_id, $item_id);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);
        return 'added';
    }
}

function get_wishlist_ids($conn, $user_id) {
    $stmt = mysqli_prepare($conn, "SELECT item_id FROM wishlists WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return array_column($rows, 'item_id');
}

function get_wishlist_items($conn, $user_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT i.*, t.type_name 
        FROM wishlists w 
        JOIN items i ON w.item_id = i.id 
        JOIN item_types t ON i.item_type_id = t.id 
        WHERE w.user_id = ? 
        ORDER BY w.created_at DESC
    ");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $items;
}
