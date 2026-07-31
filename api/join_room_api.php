<?php
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => __('error_method_not_allowed')]);
    exit;
}

$room_code = sanitizeRoomCode($_POST['room_code'] ?? '');
$username = trim($_POST['username'] ?? '');

if ($room_code === '' || $username === '') {
    echo json_encode(['success' => false, 'error' => __('error_fill_room_and_name')]);
    exit;
}

$conn = getDBConnection();

$stmt = $conn->prepare("SELECT * FROM rooms WHERE room_code = ?");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    echo json_encode(['success' => false, 'error' => __('error_room_not_found')]);
    exit;
}

if ($room['status'] === 'finished') {
    echo json_encode(['success' => false, 'error' => __('error_room_finished')]);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM participants WHERE room_id = ? AND username = ?");
$stmt->bind_param("is", $room['id'], $username);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    $_SESSION['participant_id'] = $existing['id'];
    $_SESSION['participant_username'] = $username;
    $_SESSION['room_id'] = $room['id'];
    $_SESSION['room_code'] = $room_code;
    echo json_encode([
        'success' => true,
        'room_code' => $room_code,
        'message' => __('success_joined_room')
    ]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO participants (room_id, username) VALUES (?, ?)");
$stmt->bind_param("is", $room['id'], $username);

if ($stmt->execute()) {
    $_SESSION['participant_id'] = $stmt->insert_id;
    $_SESSION['participant_username'] = $username;
    $_SESSION['room_id'] = $room['id'];
    $_SESSION['room_code'] = $room_code;
    $stmt->close();
    echo json_encode([
        'success' => true,
        'room_code' => $room_code,
        'message' => __('success_joined_room')
    ]);
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'error' => __('error_join_failed')]);
}
exit;
