<?php
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => __('error_not_logged_in')]);
    exit;
}

$room_code = sanitizeRoomCode($_GET['code'] ?? $_POST['room_code'] ?? '');
if ($room_code === '') {
    echo json_encode(['success' => false, 'error' => __('msg_invalid_room_code')]);
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

$stmt = $conn->prepare("SELECT id, status FROM rooms WHERE room_code = ? AND owner_id = ?");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    echo json_encode(['success' => false, 'error' => __('msg_room_not_found_or_denied')]);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM questions WHERE room_id = ? ORDER BY question_order ASC, id ASC");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$result = $stmt->get_result();

$questions = [];
while ($row = $result->fetch_assoc()) {
    $options = [];
    if (!empty($row['options_json'])) {
        $decoded = json_decode($row['options_json'], true);
        if (is_array($decoded)) {
            $options = $decoded;
        }
    }
    if (empty($options)) {
        if (!empty($row['option_a'])) $options['A'] = $row['option_a'];
        if (!empty($row['option_b'])) $options['B'] = $row['option_b'];
        if (!empty($row['option_c'])) $options['C'] = $row['option_c'];
        if (!empty($row['option_d'])) $options['D'] = $row['option_d'];
    }

    $questions[] = [
        'id' => (int)$row['id'],
        'question_text' => $row['question_text'],
        'correct_answer' => $row['correct_answer'],
        'question_order' => (int)$row['question_order'],
        'options' => $options
    ];
}
$stmt->close();

echo json_encode([
    'success' => true,
    'room_status' => $room['status'],
    'count' => count($questions),
    'questions' => $questions
], JSON_UNESCAPED_UNICODE);
exit;
