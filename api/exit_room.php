<?php
require_once '../config.php';

// 清除参与者会话
if (isset($_SESSION['participant_id'])) {
    unset($_SESSION['participant_id']);
    unset($_SESSION['participant_username']);
    unset($_SESSION['room_id']);
    unset($_SESSION['room_code']);
}

// 重定向到加入页面
header('Location: ../join.php?message=msg_exited_room');
exit;

