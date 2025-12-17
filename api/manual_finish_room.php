<?php
require_once '../config.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

$room_code = $_GET['code'] ?? '';

if (empty($room_code)) {
    header('Location: ../index.php?error=房间号无效');
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

// 验证房间所有权
$stmt = $conn->prepare("SELECT id, status FROM rooms WHERE room_code = ? AND owner_id = ?");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    header('Location: ../index.php?error=房间不存在或无权限');
    exit;
}

if ($room['status'] !== 'active') {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=房间状态不是进行中，无法结束');
    exit;
}

// 手动结束游戏
$stmt = $conn->prepare("UPDATE rooms SET status = 'finished' WHERE id = ?");
$stmt->bind_param("i", $room['id']);

if ($stmt->execute()) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&success=游戏已手动结束');
} else {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=结束游戏失败');
}

$stmt->close();
exit;

