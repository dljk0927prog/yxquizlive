<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => __('error_not_logged_in')]);
    exit;
}

$room_code = $_GET['code'] ?? '';

if (empty($room_code)) {
    echo json_encode(['error' => __('msg_room_code_required')]);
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
    echo json_encode(['error' => __('msg_room_not_found_or_denied')]);
    exit;
}

// 获取房间状态
$stmt = $conn->prepare("SELECT status FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$room_status_result = $stmt->get_result()->fetch_assoc();
$stmt->close();
$room_status = $room_status_result['status'] ?? 'waiting';

// 获取参与者列表（按得分降序，得分相同按加入时间排序）
$stmt = $conn->prepare("SELECT id, username, score, joined_at FROM participants WHERE room_id = ? ORDER BY score DESC, joined_at");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$result = $stmt->get_result();
$participants = [];
while ($row = $result->fetch_assoc()) {
    $participants[] = [
        'id' => $row['id'],
        'username' => $row['username'],
        'score' => (int)$row['score'],
        'joined_at' => $row['joined_at']
    ];
}
$stmt->close();

echo json_encode([
    'success' => true,
    'count' => count($participants),
    'participants' => $participants,
    'game_finished' => ($room_status === 'finished')
], JSON_UNESCAPED_UNICODE);
exit;

