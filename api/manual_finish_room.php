<?php
require_once '../config.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

$room_code = $_GET['code'] ?? '';

if (empty($room_code)) {
    header('Location: ../index.php?error=msg_invalid_room_code');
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
    header('Location: ../index.php?error=msg_room_not_found_or_denied');
    exit;
}

if ($room['status'] !== 'active') {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_not_active_cannot_finish');
    exit;
}

// 手动结束游戏
$stmt = $conn->prepare("UPDATE rooms SET status = 'finished' WHERE id = ?");
$stmt->bind_param("i", $room['id']);

if ($stmt->execute()) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&success=msg_game_manual_finished');
} else {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_finish_failed');
}

$stmt->close();
exit;

