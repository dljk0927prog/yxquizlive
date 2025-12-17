<?php
// 数据库配置
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'yxquizlive');

// 会话配置
session_start();

// 数据库连接
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("连接失败: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// 检查用户是否已登录
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// 获取当前用户ID
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

// 生成随机房间号
function generateRoomCode() {
    return strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
}

// 获取站点URL（用于生成二维码）
function getSiteUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $path = dirname($_SERVER['PHP_SELF']);
    // 清理路径，避免双重斜杠
    $path = rtrim($path, '/') ?: '/';
    return $protocol . $_SERVER['HTTP_HOST'] . $path;
}
?>

