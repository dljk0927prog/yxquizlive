<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '方法不允许']);
    exit;
}

$title = trim($_POST['title'] ?? '');

if (empty($title)) {
    echo json_encode(['success' => false, 'error' => '请输入房间标题']);
    exit;
}

$conn = getDBConnection();
$room_code = generateRoomCode();
$owner_id = getCurrentUserId();

// 确保房间号唯一
$max_attempts = 10;
$attempts = 0;
do {
    $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ?");
    $stmt->bind_param("s", $room_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    
    if ($exists) {
        $room_code = generateRoomCode();
        $attempts++;
    }
} while ($exists && $attempts < $max_attempts);

if ($attempts >= $max_attempts) {
    echo json_encode(['success' => false, 'error' => '生成房间号失败，请稍后再试']);
    exit;
}

// 创建房间
$stmt = $conn->prepare("INSERT INTO rooms (room_code, owner_id, title) VALUES (?, ?, ?)");
$stmt->bind_param("sis", $room_code, $owner_id, $title);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'room_code' => $room_code,
        'message' => '房间创建成功'
    ]);
} else {
    echo json_encode(['success' => false, 'error' => '创建房间失败，请稍后再试']);
}

$stmt->close();
exit;

