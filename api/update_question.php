<?php
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => __('error_not_logged_in')]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => __('error_method_not_allowed')]);
    exit;
}

$room_code = sanitizeRoomCode($_POST['room_code'] ?? '');
$question_id = (int)($_POST['question_id'] ?? 0);
$question_text = trim($_POST['question_text'] ?? '');
$options_json = $_POST['options_json'] ?? '';
$correct_answer = strtoupper(trim($_POST['correct_answer'] ?? ''));

if ($room_code === '' || $question_id <= 0 || $question_text === '' || $options_json === '' || $correct_answer === '') {
    echo json_encode(['success' => false, 'error' => __('msg_fill_all_fields')]);
    exit;
}

$options = json_decode($options_json, true);
if (!$options || !is_array($options) || empty($options)) {
    echo json_encode(['success' => false, 'error' => __('msg_options_format_error')]);
    exit;
}

if (count($options) < 2) {
    echo json_encode(['success' => false, 'error' => __('msg_min_2_options')]);
    exit;
}

if (count($options) > 10) {
    echo json_encode(['success' => false, 'error' => __('msg_max_10_options')]);
    exit;
}

if (!isset($options[$correct_answer])) {
    echo json_encode(['success' => false, 'error' => __('msg_correct_not_exist')]);
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

$stmt = $conn->prepare("SELECT r.id, r.status FROM rooms r
                        INNER JOIN questions q ON r.id = q.room_id
                        WHERE r.room_code = ? AND r.owner_id = ? AND q.id = ?");
$stmt->bind_param("sii", $room_code, $user_id, $question_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => __('msg_no_permission_delete')]);
    exit;
}

if ($room['status'] !== 'waiting') {
    echo json_encode(['success' => false, 'error' => __('msg_game_started_cannot_edit')]);
    exit;
}

$option_a = $options['A'] ?? '';
$option_b = $options['B'] ?? '';
$option_c = $options['C'] ?? '';
$option_d = $options['D'] ?? '';
$options_json_store = json_encode($options, JSON_UNESCAPED_UNICODE);

$check_field = $conn->query("SHOW COLUMNS FROM questions LIKE 'options_json'");
$has_options_json = $check_field && $check_field->num_rows > 0;

if ($has_options_json) {
    $stmt = $conn->prepare("UPDATE questions SET question_text = ?, options_json = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ? WHERE id = ? AND room_id = ?");
    $stmt->bind_param("sssssssii", $question_text, $options_json_store, $option_a, $option_b, $option_c, $option_d, $correct_answer, $question_id, $room['id']);
} else {
    if (count($options) > 4) {
        echo json_encode(['success' => false, 'error' => __('msg_db_not_updated')]);
        exit;
    }
    $stmt = $conn->prepare("UPDATE questions SET question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ? WHERE id = ? AND room_id = ?");
    $stmt->bind_param("ssssssii", $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $question_id, $room['id']);
}

if ($stmt->execute()) {
    $stmt->close();
    echo json_encode([
        'success' => true,
        'message' => __('msg_question_updated'),
        'question_id' => $question_id
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt->close();
echo json_encode(['success' => false, 'error' => __('msg_update_question_failed')]);
exit;
