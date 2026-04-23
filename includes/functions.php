<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        $isAdminDir = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
        $loginUrl = $isAdminDir ? '../login.php' : 'login.php';
        redirect($loginUrl . '?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        if (!isLoggedIn()) {
            requireLogin();
        }
        $isAdminDir = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
        $target = $isAdminDir ? '../index.php' : 'index.php';
        redirect($target);
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function getCartCount() {
    return isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
}

function getSettings() {
    $db = getDB();
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

function getSetting($key, $default = null) {
    static $settings = null;
    if ($settings === null) {
        $settings = getSettings();
    }
    return $settings[$key] ?? $default;
}
?>
