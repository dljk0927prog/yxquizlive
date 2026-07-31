<?php
require_once '../config.php';

function addQuestionRespond($ok, $payload, $room_code, $redirectKey) {
    $wantsJson = !empty($_POST['ajax'])
        || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        if (!$ok) {
            http_response_code(isset($payload['http']) ? (int)$payload['http'] : 400);
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $type = $ok ? 'success' : 'error';
    $target = empty($room_code) ? '../index.php' : ('../room.php?code=' . urlencode($room_code));
    header('Location: ' . $target . (strpos($target, '?') !== false ? '&' : '?') . $type . '=' . urlencode($redirectKey));
    exit;
}

if (!isLoggedIn()) {
    addQuestionRespond(false, ['success' => false, 'error' => __('error_not_logged_in'), 'http' => 401], '', 'msg_room_not_found_or_denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    addQuestionRespond(false, ['success' => false, 'error' => __('error_method_not_allowed'), 'http' => 405], '', 'msg_invalid_params');
}

$room_code = sanitizeRoomCode($_POST['room_code'] ?? '');
$question_text = trim($_POST['question_text'] ?? '');
$options_json = $_POST['options_json'] ?? '';
$correct_answer = strtoupper(trim($_POST['correct_answer'] ?? ''));

if ($room_code === '' || $question_text === '' || $options_json === '' || $correct_answer === '') {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_fill_all_fields')], $room_code, 'msg_fill_all_fields');
}

$options = json_decode($options_json, true);
if (!$options || !is_array($options) || empty($options)) {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_options_format_error')], $room_code, 'msg_options_format_error');
}

if (count($options) < 2) {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_min_2_options')], $room_code, 'msg_min_2_options');
}

if (count($options) > 10) {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_max_10_options')], $room_code, 'msg_max_10_options');
}

if (!isset($options[$correct_answer])) {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_correct_not_exist')], $room_code, 'msg_correct_not_exist');
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

$stmt = $conn->prepare("SELECT id, status FROM rooms WHERE room_code = ? AND owner_id = ?");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_room_not_found_or_denied'), 'http' => 403], '', 'msg_room_not_found_or_denied');
}

if ($room['status'] !== 'waiting') {
    addQuestionRespond(false, ['success' => false, 'error' => __('msg_game_started_cannot_add')], $room_code, 'msg_game_started_cannot_add');
}

$stmt = $conn->prepare("SELECT MAX(question_order) as max_order FROM questions WHERE room_id = ?");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

$next_order = ($result['max_order'] ?? 0) + 1;

$option_a = $options['A'] ?? '';
$option_b = $options['B'] ?? '';
$option_c = $options['C'] ?? '';
$option_d = $options['D'] ?? '';

$check_field = $conn->query("SHOW COLUMNS FROM questions LIKE 'options_json'");
$has_options_json = $check_field && $check_field->num_rows > 0;

// Keep original JSON string for storage (do not double-escape with real_escape_string + prepared stmt)
$options_json_store = json_encode($options, JSON_UNESCAPED_UNICODE);

if ($has_options_json) {
    $stmt = $conn->prepare("INSERT INTO questions (room_id, question_text, options_json, option_a, option_b, option_c, option_d, correct_answer, question_order) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssssi", $room['id'], $question_text, $options_json_store, $option_a, $option_b, $option_c, $option_d, $correct_answer, $next_order);
} else {
    if (count($options) > 4) {
        addQuestionRespond(false, ['success' => false, 'error' => __('msg_db_not_updated')], $room_code, 'msg_db_not_updated');
    }
    $stmt = $conn->prepare("INSERT INTO questions (room_id, question_text, option_a, option_b, option_c, option_d, correct_answer, question_order) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssssi", $room['id'], $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $next_order);
}

if ($stmt->execute()) {
    $newId = (int)$stmt->insert_id;
    $stmt->close();
    addQuestionRespond(true, [
        'success' => true,
        'message' => __('msg_question_added'),
        'question_id' => $newId,
        'room_code' => $room_code
    ], $room_code, 'msg_question_added');
}

$stmt->close();
addQuestionRespond(false, ['success' => false, 'error' => __('msg_add_question_failed')], $room_code, 'msg_add_question_failed');
