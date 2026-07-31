<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'yxquizlive'); // Keep existing DB name; app folder is Online_Quiz

// Session
session_start();

// Multilingual (default: English)
require_once __DIR__ . '/lang/i18n.php';
initLanguage();

// 数据库连接
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Database connection failed: " . $conn->connect_error);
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

/**
 * Normalize room code to 6 alphanumeric characters (A-Z, 0-9).
 * Strips labels / pasted UI text like "参与者列表 (0)".
 */
function sanitizeRoomCode($code) {
    $code = strtoupper(trim((string)$code));
    $code = preg_replace('/[^A-Z0-9]/', '', $code);
    return substr($code, 0, 6);
}

// Site base URL for QR / join links (always project root: /Online_Quiz)
function getSiteUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF']));
    // If called from /api/*, resolve to parent folder
    if (substr($scriptDir, -4) === '/api') {
        $scriptDir = dirname($scriptDir);
    }
    $path = rtrim($scriptDir, '/');
    return $protocol . $_SERVER['HTTP_HOST'] . $path;
}
?>

