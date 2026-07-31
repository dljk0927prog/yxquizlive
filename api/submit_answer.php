<?php
require_once '../config.php';

if (!isset($_SESSION['participant_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    exit;
}

$participant_id = $_POST['participant_id'] ?? 0;
$question_id = $_POST['question_id'] ?? 0;
$answer = $_POST['answer'] ?? '';
$room_code = $_POST['room_code'] ?? '';
$current_index = $_POST['current_index'] ?? 0;
$answer_time = isset($_POST['answer_time']) ? (float)$_POST['answer_time'] : null;

if (empty($participant_id) || empty($question_id) || empty($room_code)) {
    header('Location: ../quiz.php?error=msg_invalid_params');
    exit;
}

// 如果答案为空，表示超时未回答，使用特殊标记
if (empty($answer)) {
    $answer = 'TIMEOUT'; // 使用特殊标记表示超时
}

// 验证participant_id是否匹配session
if ($_SESSION['participant_id'] != $participant_id) {
    header('Location: ../join.php?error=msg_invalid_session');
    exit;
}

$conn = getDBConnection();

// 检查是否已回答过
$stmt = $conn->prepare("SELECT id FROM answers WHERE participant_id = ? AND question_id = ?");
$stmt->bind_param("ii", $participant_id, $question_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    // 已回答过，直接跳转
    header('Location: ../quiz.php?q=' . ($current_index + 1));
    exit;
}

// 获取正确答案
$stmt = $conn->prepare("SELECT correct_answer FROM questions WHERE id = ?");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$question = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$question) {
    header('Location: ../quiz.php?error=msg_question_not_found');
    exit;
}

// 如果是超时标记，则答案错误
$is_correct = ($answer !== 'TIMEOUT' && $answer === $question['correct_answer']);

// 获取房间信息以获取时间限制
$stmt = $conn->prepare("SELECT r.question_time_limit FROM rooms r INNER JOIN questions q ON r.id = q.room_id WHERE q.id = ?");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$room_info = $stmt->get_result()->fetch_assoc();
$stmt->close();

$time_limit = $room_info['question_time_limit'] ?? 30; // 默认30秒

// 保存答案（包含回答时间）
if ($answer_time !== null) {
    $stmt = $conn->prepare("INSERT INTO answers (participant_id, question_id, answer, is_correct, answer_time) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisid", $participant_id, $question_id, $answer, $is_correct, $answer_time);
} else {
    $stmt = $conn->prepare("INSERT INTO answers (participant_id, question_id, answer, is_correct) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iisi", $participant_id, $question_id, $answer, $is_correct);
}
$stmt->execute();
$stmt->close();

// 如果回答正确，根据回答时间计算得分
if ($is_correct && $answer_time !== null && $answer_time > 0) {
    // 得分计算：基础分1分 + 时间奖励分
    // 时间奖励：在时间限制内，越快回答得分越多
    // 公式：基础分 + (时间限制 - 回答时间) / 时间限制 * 奖励系数
    // 奖励系数设为1，即最快回答可获得额外1分，最慢回答获得基础1分
    $base_score = 1;
    $time_bonus = 0;
    
    if ($answer_time <= $time_limit) {
        // 在时间限制内，根据速度给予奖励
        $time_bonus = (($time_limit - $answer_time) / $time_limit) * 1.0; // 最多1分奖励
        $total_score = $base_score + $time_bonus;
    } else {
        // 超时但答对，只给基础分
        $total_score = $base_score;
    }
    
    // 更新得分（使用小数，但显示时四舍五入）
    $stmt = $conn->prepare("UPDATE participants SET score = score + ? WHERE id = ?");
    $stmt->bind_param("di", $total_score, $participant_id);
    $stmt->execute();
    $stmt->close();
} elseif ($is_correct) {
    // 没有时间信息，只给基础分
    $stmt = $conn->prepare("UPDATE participants SET score = score + 1 WHERE id = ?");
    $stmt->bind_param("i", $participant_id);
    $stmt->execute();
    $stmt->close();
}

// 获取房间ID
$stmt = $conn->prepare("SELECT room_id FROM questions WHERE id = ?");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$question_result = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($question_result) {
    $room_id = $question_result['room_id'];
    
    // 检查游戏完成状态
    // 获取总问题数
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM questions WHERE room_id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $total_result = $stmt->get_result()->fetch_assoc();
    $total_questions = (int)($total_result['total'] ?? 0);
    $stmt->close();
    
    if ($total_questions > 0) {
        // 获取所有参与者
        $stmt = $conn->prepare("SELECT id FROM participants WHERE room_id = ?");
        $stmt->bind_param("i", $room_id);
        $stmt->execute();
        $participants_result = $stmt->get_result();
        $participants = [];
        while ($row = $participants_result->fetch_assoc()) {
            $participants[] = $row['id'];
        }
        $stmt->close();
        
        // 检查是否所有人都答完了所有问题
        $all_completed = true;
        $room_status_check = $conn->prepare("SELECT status FROM rooms WHERE id = ?");
        $room_status_check->bind_param("i", $room_id);
        $room_status_check->execute();
        $room_status_result = $room_status_check->get_result()->fetch_assoc();
        $room_status_check->close();
        
        if ($room_status_result && $room_status_result['status'] === 'active') {
            foreach ($participants as $pid) {
                $stmt = $conn->prepare("SELECT COUNT(*) as answered FROM answers WHERE participant_id = ?");
                $stmt->bind_param("i", $pid);
                $stmt->execute();
                $answer_result = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                $answered_count = (int)($answer_result['answered'] ?? 0);
                if ($answered_count < $total_questions) {
                    $all_completed = false;
                    break;
                }
            }
            
            // 如果所有人都答完了，自动结束游戏
            if ($all_completed && !empty($participants)) {
                $stmt = $conn->prepare("UPDATE rooms SET status = 'finished' WHERE id = ? AND status = 'active'");
                $stmt->bind_param("i", $room_id);
                $stmt->execute();
                $updated = ($stmt->affected_rows > 0);
                $stmt->close();
                
                // 如果成功更新，设置一个标记
                if ($updated) {
                    $_SESSION['game_just_finished'] = true;
                }
            }
        }
    }
}

// 跳转到当前问题页面查看结果
header('Location: ../quiz.php?q=' . $current_index);
exit;

