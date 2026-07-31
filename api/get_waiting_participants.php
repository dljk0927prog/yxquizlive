<?php
/**
 * Participant-facing waiting room roster.
 * Auth: participant session (not host login).
 */
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['participant_id']) || !isset($_SESSION['room_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => __('msg_invalid_session')]);
    exit;
}

$conn = getDBConnection();
$room_id = (int)$_SESSION['room_id'];
$self_id = (int)$_SESSION['participant_id'];

$stmt = $conn->prepare("SELECT id, room_code, title, status FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    echo json_encode(['success' => false, 'error' => __('error_room_not_found')]);
    exit;
}

// Ensure this participant still belongs to the room
$stmt = $conn->prepare("SELECT id FROM participants WHERE id = ? AND room_id = ?");
$stmt->bind_param("ii", $self_id, $room_id);
$stmt->execute();
$self = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$self) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => __('msg_invalid_session')]);
    exit;
}

$stmt = $conn->prepare("SELECT id, username, score, joined_at FROM participants WHERE room_id = ? ORDER BY joined_at ASC, id ASC");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$result = $stmt->get_result();

$participants = [];
$index = 0;
while ($row = $result->fetch_assoc()) {
    $index++;
    $participants[] = [
        'id' => (int)$row['id'],
        'username' => $row['username'],
        'score' => (float)$row['score'],
        'joined_at' => $row['joined_at'],
        'is_self' => ((int)$row['id'] === $self_id),
        'order' => $index,
        'status' => $room['status'] === 'waiting' ? 'waiting' : $room['status']
    ];
}
$stmt->close();

echo json_encode([
    'success' => true,
    'room_status' => $room['status'],
    'room_title' => $room['title'],
    'room_code' => $room['room_code'],
    'count' => count($participants),
    'self_id' => $self_id,
    'participants' => $participants
], JSON_UNESCAPED_UNICODE);
exit;
