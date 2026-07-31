<?php
require_once '../config.php';

function deleteQuestionRespond($ok, $payload, $room_code, $redirectKey) {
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
    deleteQuestionRespond(false, ['success' => false, 'error' => __('error_not_logged_in'), 'http' => 401], '', 'msg_no_permission_delete');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    deleteQuestionRespond(false, ['success' => false, 'error' => __('error_method_not_allowed'), 'http' => 405], '', 'msg_invalid_params');
}

$question_id = (int)($_POST['question_id'] ?? 0);
$room_code = sanitizeRoomCode($_POST['room_code'] ?? '');

if ($question_id <= 0 || $room_code === '') {
    deleteQuestionRespond(false, ['success' => false, 'error' => __('msg_invalid_params')], $room_code, 'msg_invalid_params');
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

$stmt = $conn->prepare("SELECT r.id, r.status FROM rooms r 
                        INNER JOIN questions q ON r.id = q.room_id 
                        WHERE r.room_code = ? AND r.owner_id = ? AND q.id = ?");
$stmt->bind_param("sii", $room_code, $user_id, $question_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$result) {
    deleteQuestionRespond(false, ['success' => false, 'error' => __('msg_no_permission_delete'), 'http' => 403], $room_code, 'msg_no_permission_delete');
}

if ($result['status'] !== 'waiting') {
    deleteQuestionRespond(false, ['success' => false, 'error' => __('msg_game_started_cannot_delete')], $room_code, 'msg_game_started_cannot_delete');
}

$stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
$stmt->bind_param("i", $question_id);

if ($stmt->execute()) {
    $stmt->close();
    deleteQuestionRespond(true, [
        'success' => true,
        'message' => __('msg_question_deleted'),
        'question_id' => $question_id
    ], $room_code, 'msg_question_deleted');
}

$stmt->close();
deleteQuestionRespond(false, ['success' => false, 'error' => __('msg_delete_failed')], $room_code, 'msg_delete_failed');
