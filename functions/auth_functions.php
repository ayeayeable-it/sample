<?php
function register_user($conn, $name, $email, $password, $confirm_password, $phone, $address) {
    $name = trim($name);
    $email = trim($email);
    $phone = trim($phone);
    $address = trim($address);

    if (strlen($name) < 2) {
        return ['success' => false, 'error' => 'Name must be at least 2 characters.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Invalid email format.'];
    }
    if (strlen($password) < 8) {
        return ['success' => false, 'error' => 'Password must be at least 8 characters.'];
    }
    if ($password !== $confirm_password) {
        return ['success' => false, 'error' => 'Passwords do not match.'];
    }
    if (empty($phone) || empty($address)) {
        return ['success' => false, 'error' => 'Phone and shipping address are required.'];
    }

    // Check existing email
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        return ['success' => false, 'error' => 'Email is already registered.'];
    }
    mysqli_stmt_close($stmt);

    // Hash password & insert
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, 'customer')");
    mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $hashed_password, $phone, $address);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok ? ['success' => true] : ['success' => false, 'error' => 'Registration failed.'];
}

function login_user($conn, $email, $password) {
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
        return ['success' => false, 'error' => 'Please enter valid email and password.'];
    }

    $stmt = mysqli_prepare($conn, "SELECT id, name, password, role, status FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Invalid email or password.'];
    }

    if ($user['status'] === 'suspended') {
        return ['success' => false, 'error' => 'Your account is suspended. Contact admin.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['role'] = $user['role'];

    return ['success' => true, 'role' => $user['role']];
}

function get_user_by_id($conn, $user_id) {
    $stmt = mysqli_prepare($conn, "SELECT id, name, email, phone, address, role, status FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $user;
}
