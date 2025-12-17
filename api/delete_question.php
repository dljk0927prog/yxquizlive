<?php
require_once '../config.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    exit;
}

$question_id = $_POST['question_id'] ?? 0;
$room_code = $_POST['room_code'] ?? '';

if (empty($question_id) || empty($room_code)) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=参数错误');
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

// 验证房间所有权和问题归属
$stmt = $conn->prepare("SELECT r.id, r.status FROM rooms r 
                        INNER JOIN questions q ON r.id = q.room_id 
                        WHERE r.room_code = ? AND r.owner_id = ? AND q.id = ?");
$stmt->bind_param("sii", $room_code, $user_id, $question_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$result) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=无权删除此问题');
    exit;
}

if ($result['status'] !== 'waiting') {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=游戏已开始，无法删除问题');
    exit;
}

// 删除问题
$stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
$stmt->bind_param("i", $question_id);

if ($stmt->execute()) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&success=问题删除成功');
} else {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=删除问题失败');
}

$stmt->close();
exit;

