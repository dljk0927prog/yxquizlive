<?php
require_once '../config.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    exit;
}

$room_code = $_POST['room_code'] ?? '';
$question_time_limit = isset($_POST['question_time_limit']) ? (int)$_POST['question_time_limit'] : 30;

if (empty($room_code)) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_invalid_room_code');
    exit;
}

// 验证时间限制范围
if ($question_time_limit < 5 || $question_time_limit > 300) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_time_limit_range');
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

// 只有在等待状态下才能修改设置
if ($room['status'] !== 'waiting') {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_only_waiting_can_edit');
    exit;
}

// 更新房间设置
$stmt = $conn->prepare("UPDATE rooms SET question_time_limit = ? WHERE id = ?");
$stmt->bind_param("ii", $question_time_limit, $room['id']);

if ($stmt->execute()) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&success=msg_settings_updated');
} else {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_settings_failed');
}

$stmt->close();
exit;

