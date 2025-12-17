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

$room_code = $_POST['room_code'] ?? '';
$question_text = trim($_POST['question_text'] ?? '');
$options_json = $_POST['options_json'] ?? '';
$correct_answer = $_POST['correct_answer'] ?? '';

if (empty($room_code) || empty($question_text) || empty($options_json) || empty($correct_answer)) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=请填写所有字段');
    exit;
}

// 验证JSON格式
$options = json_decode($options_json, true);
if (!$options || !is_array($options) || empty($options)) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=选项数据格式错误');
    exit;
}

// 验证选项数量
if (count($options) < 2) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=至少需要2个选项');
    exit;
}

if (count($options) > 10) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=最多只能有10个选项');
    exit;
}

// 验证正确答案是否存在
if (!isset($options[$correct_answer])) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=正确答案不存在');
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

// 验证房间所有权
$stmt = $conn->prepare("SELECT id, status FROM rooms WHERE room_code = ? AND owner_id = ?");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    header('Location: ../index.php?error=房间不存在或无权限');
    exit;
}

if ($room['status'] !== 'waiting') {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=游戏已开始，无法添加问题');
    exit;
}

// 获取当前问题的最大顺序号
$stmt = $conn->prepare("SELECT MAX(question_order) as max_order FROM questions WHERE room_id = ?");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

$next_order = ($result['max_order'] ?? 0) + 1;

// 为了向后兼容，保留旧的字段（从选项中选择前4个）
$option_a = $options['A'] ?? '';
$option_b = $options['B'] ?? '';
$option_c = $options['C'] ?? '';
$option_d = $options['D'] ?? '';

// 检查 options_json 字段是否存在
$check_field = $conn->query("SHOW COLUMNS FROM questions LIKE 'options_json'");
$has_options_json = $check_field && $check_field->num_rows > 0;

if ($has_options_json) {
    // 转义JSON字符串
    $options_json_escaped = $conn->real_escape_string($options_json);
    
    // 插入问题（新格式）
    $stmt = $conn->prepare("INSERT INTO questions (room_id, question_text, options_json, option_a, option_b, option_c, option_d, correct_answer, question_order) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssssi", $room['id'], $question_text, $options_json_escaped, $option_a, $option_b, $option_c, $option_d, $correct_answer, $next_order);
} else {
    // 插入问题（旧格式，只支持4个选项）
    if (count($options) > 4) {
        header('Location: ../room.php?code=' . urlencode($room_code) . '&error=数据库尚未更新，当前仅支持最多4个选项。请先运行数据库更新脚本。');
        exit;
    }
    
    $stmt = $conn->prepare("INSERT INTO questions (room_id, question_text, option_a, option_b, option_c, option_d, correct_answer, question_order) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssssi", $room['id'], $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $next_order);
}

if ($stmt->execute()) {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&success=问题添加成功');
} else {
    header('Location: ../room.php?code=' . urlencode($room_code) . '&error=添加问题失败');
}

$stmt->close();
exit;
