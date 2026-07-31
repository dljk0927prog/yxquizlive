<?php
require_once '../config.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

$room_code = $_GET['code'] ?? '';
$reset_type = $_GET['type'] ?? 'soft'; // 'soft' = 只重置状态, 'full' = 重置状态+清空数据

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

// 重置房间状态为 waiting
$stmt = $conn->prepare("UPDATE rooms SET status = 'waiting' WHERE id = ?");
$stmt->bind_param("i", $room['id']);

if ($stmt->execute()) {
    // 如果是完全重置，清空所有答案和分数
    if ($reset_type === 'full') {
        // 获取所有参与者ID
        $stmt = $conn->prepare("SELECT id FROM participants WHERE room_id = ?");
        $stmt->bind_param("i", $room['id']);
        $stmt->execute();
        $participants_result = $stmt->get_result();
        $participant_ids = [];
        while ($row = $participants_result->fetch_assoc()) {
            $participant_ids[] = $row['id'];
        }
        $stmt->close();
        
        // 删除所有答案记录
        if (!empty($participant_ids)) {
            $placeholders = str_repeat('?,', count($participant_ids) - 1) . '?';
            $stmt = $conn->prepare("DELETE FROM answers WHERE participant_id IN ($placeholders)");
            $stmt->bind_param(str_repeat('i', count($participant_ids)), ...$participant_ids);
            $stmt->execute();
            $stmt->close();
            
            // 重置所有参与者分数
            $stmt = $conn->prepare("UPDATE participants SET score = 0 WHERE room_id = ?");
            $stmt->bind_param("i", $room['id']);
            $stmt->execute();
            $stmt->close();
        }
        
        header('Location: ../room.php?code=' . urlencode($room_code) . '&success=msg_room_reset_full');
    } else {
        header('Location: ../room.php?code=' . urlencode($room_code) . '&success=msg_room_reset_soft');
    }
} else {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=msg_reset_failed');
}

$stmt->close();
exit;

