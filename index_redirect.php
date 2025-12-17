<?php
// 入口重定向文件
require_once 'config.php';

if (isLoggedIn()) {
    // 如果已登录，重定向到房间列表
    header('Location: index.php');
} else {
    // 如果未登录，重定向到登录页面
    header('Location: login.php');
}
exit;

