<?php
require_once '../config.php';

header('Content-Type: application/json');

$room_code = $_GET['code'] ?? '';
$question_id = $_GET['question_id'] ?? 0;

if (empty($room_code)) {
    echo json_encode(['success' => false, 'error' => __('msg_invalid_room_code')]);
    exit;
}

$conn = getDBConnection();

// 获取房间信息
$stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ?");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    echo json_encode(['success' => false, 'error' => __('error_room_not_found')]);
    exit;
}

$room_id = $room['id'];

// 获取所有参与者及其得分
$stmt = $conn->prepare("SELECT id, username, score FROM participants WHERE room_id = ? ORDER BY score DESC, joined_at ASC");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$participants_result = $stmt->get_result();
$participants = [];
$rank = 0;
$last_score = -1;

while ($row = $participants_result->fetch_assoc()) {
    if ($row['score'] != $last_score) {
        $rank++;
        $last_score = $row['score'];
    }
    $participants[] = [
        'id' => $row['id'],
        'username' => $row['username'],
        'score' => (int)$row['score'],
        'rank' => $rank
    ];
}
$stmt->close();

// 如果指定了问题ID，获取该问题的回答情况
$question_stats = null;
if ($question_id > 0) {
    $stmt = $conn->prepare("
        SELECT 
            p.id,
            p.username,
            a.answer,
            a.is_correct,
            a.answer_time,
            a.answered_at
        FROM participants p
        LEFT JOIN answers a ON p.id = a.participant_id AND a.question_id = ?
        WHERE p.room_id = ?
        ORDER BY a.answer_time ASC, a.answered_at ASC
    ");
    $stmt->bind_param("ii", $question_id, $room_id);
    $stmt->execute();
    $stats_result = $stmt->get_result();
    $question_stats = [];
    while ($row = $stats_result->fetch_assoc()) {
        $question_stats[] = [
            'participant_id' => $row['id'],
            'username' => $row['username'],
            'answered' => !empty($row['answer']),
            'answer' => $row['answer'] ?? null,
            'is_correct' => (bool)($row['is_correct'] ?? false),
            'answer_time' => $row['answer_time'] ? (float)$row['answer_time'] : null,
            'answered_at' => $row['answered_at'] ?? null
        ];
    }
    $stmt->close();
}

echo json_encode([
    'success' => true,
    'participants' => $participants,
    'question_stats' => $question_stats
]);
exit;

