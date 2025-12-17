<?php
require_once 'config.php';

$error = '';
$room_code = $_GET['code'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_code = strtoupper(trim($_POST['room_code'] ?? ''));
    $username = trim($_POST['username'] ?? '');
    
    if (empty($room_code) || empty($username)) {
        $error = '请填写房间号和用户名';
    } else {
        $conn = getDBConnection();
        
        // 检查房间是否存在
        $stmt = $conn->prepare("SELECT * FROM rooms WHERE room_code = ?");
        $stmt->bind_param("s", $room_code);
        $stmt->execute();
        $room = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$room) {
            $error = '房间不存在';
        } elseif ($room['status'] === 'finished') {
            $error = '房间已结束';
        } else {
            // 检查用户名是否已在房间中
            $stmt = $conn->prepare("SELECT id FROM participants WHERE room_id = ? AND username = ?");
            $stmt->bind_param("is", $room['id'], $username);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($existing) {
                // 如果已存在，直接进入游戏
                $_SESSION['participant_id'] = $existing['id'];
                $_SESSION['participant_username'] = $username;
                $_SESSION['room_id'] = $room['id'];
                $_SESSION['room_code'] = $room_code;
                header('Location: quiz.php');
                exit;
            } else {
                // 添加新参与者
                $stmt = $conn->prepare("INSERT INTO participants (room_id, username) VALUES (?, ?)");
                $stmt->bind_param("is", $room['id'], $username);
                
                if ($stmt->execute()) {
                    $_SESSION['participant_id'] = $stmt->insert_id;
                    $_SESSION['participant_username'] = $username;
                    $_SESSION['room_id'] = $room['id'];
                    $_SESSION['room_code'] = $room_code;
                    $stmt->close();
                    header('Location: quiz.php');
                    exit;
                } else {
                    $error = '加入房间失败，请稍后再试';
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>加入房间 - 问答游戏系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>🎮 问答游戏系统</h1>
        
        <div class="card join-form">
            <h2>加入房间</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="room_code">房间号</label>
                    <input type="text" id="room_code" name="room_code" required 
                           value="<?php echo htmlspecialchars($room_code); ?>"
                           class="join-code-input"
                           placeholder="XXXXXX" 
                           maxlength="6"
                           style="text-transform: uppercase;">
                </div>
                
                <div class="form-group">
                    <label for="username">您的昵称</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           placeholder="请输入您的昵称">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">加入房间</button>
                    <?php if (isLoggedIn()): ?>
                        <a href="index.php" class="btn btn-secondary">返回</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

