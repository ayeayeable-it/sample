<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('danger', 'Please login first.');
        header("Location: /ecommerce-simple/public/login.php");
        exit;
    }
}

function require_admin() {
    if (!is_admin()) {
        set_flash('danger', 'Admin access required.');
        header("Location: /ecommerce-simple/public/login.php");
        exit;
    }
}

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function upload_image($file, $folder, $prefix = 'img') {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowed)) {
        return null;
    }

    $target_dir = __DIR__ . '/../public/uploads/' . trim($folder, '/') . '/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . time() . '_' . rand(100, 999) . '.' . $ext;

    if (move_uploaded_file($file['tmp_name'], $target_dir . $filename)) {
        return $filename;
    }
    return null;
}
