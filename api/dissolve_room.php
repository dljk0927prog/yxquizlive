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
$stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ? AND owner_id = ?");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    header('Location: ../index.php?error=msg_room_not_found_or_denied');
    exit;
}

// 删除房间（由于外键约束 ON DELETE CASCADE，会自动删除相关问题、参与者、答案等）
$stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room['id']);

if ($stmt->execute()) {
    $stmt->close();
    header('Location: ../index.php?success=msg_room_dissolved');
} else {
    $stmt->close();
    header('Location: ../index.php?error=msg_dissolve_failed');
}

exit;

