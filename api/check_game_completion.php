<?php
require_once '../config.php';

header('Content-Type: application/json');

$room_code = $_GET['code'] ?? '';

if (empty($room_code)) {
    echo json_encode(['error' => __('msg_room_code_required')]);
    exit;
}

$conn = getDBConnection();

// 获取房间信息
$stmt = $conn->prepare("SELECT id, status, owner_id FROM rooms WHERE room_code = ?");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    echo json_encode(['error' => __('error_room_not_found')]);
    exit;
}

// 如果游戏已经结束，直接返回
if ($room['status'] === 'finished') {
    echo json_encode([
        'success' => true,
        'finished' => true,
        'message' => __('game_ended')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取所有问题数量
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM questions WHERE room_id = ?");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$total_questions = (int)($result['total'] ?? 0);
$stmt->close();

if ($total_questions === 0) {
    echo json_encode([
        'success' => true,
        'finished' => false,
        'message' => __('msg_no_questions')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取所有参与者
$stmt = $conn->prepare("SELECT id, username FROM participants WHERE room_id = ?");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$participants_result = $stmt->get_result();
$participants = [];
while ($row = $participants_result->fetch_assoc()) {
    $participants[] = $row;
}
$stmt->close();

if (empty($participants)) {
    echo json_encode([
        'success' => true,
        'finished' => false,
        'message' => __('msg_no_participants')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 检查每个参与者是否都答完了所有问题
$all_completed = true;
$completion_details = [];

foreach ($participants as $participant) {
    $stmt = $conn->prepare("SELECT COUNT(*) as answered FROM answers WHERE participant_id = ?");
    $stmt->bind_param("i", $participant['id']);
    $stmt->execute();
    $answer_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $answered_count = (int)($answer_result['answered'] ?? 0);
    $completion_details[] = [
        'username' => $participant['username'],
        'answered' => $answered_count,
        'total' => $total_questions,
        'completed' => ($answered_count >= $total_questions)
    ];
    
    if ($answered_count < $total_questions) {
        $all_completed = false;
    }
}

// 如果所有人都答完了，自动结束游戏
if ($all_completed && $room['status'] === 'active' && !empty($participants) && $total_questions > 0) {
    $stmt = $conn->prepare("UPDATE rooms SET status = 'finished' WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $room['id']);
    $stmt->execute();
    $updated = ($stmt->affected_rows > 0);
    $stmt->close();
    
    if ($updated) {
        echo json_encode([
            'success' => true,
            'finished' => true,
            'auto_finished' => true,
            'message' => __('msg_game_auto_finished'),
            'completion_details' => $completion_details
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// 返回当前状态
$completion_info = [];
foreach ($participants as $participant) {
    $stmt = $conn->prepare("SELECT COUNT(*) as answered FROM answers WHERE participant_id = ?");
    $stmt->bind_param("i", $participant['id']);
    $stmt->execute();
    $answer_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $completion_info[] = [
        'username' => $participant['username'],
        'answered' => (int)($answer_result['answered'] ?? 0),
        'total' => $total_questions
    ];
}

echo json_encode([
    'success' => true,
    'finished' => false,
    'total_questions' => $total_questions,
    'completion' => $completion_info,
    'completion_details' => $completion_details,
    'all_completed' => $all_completed
], JSON_UNESCAPED_UNICODE);
exit;

