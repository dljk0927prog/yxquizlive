<?php
require_once 'config.php';

// 检查登录状态
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    
    if (empty($title)) {
        $error = '请输入房间标题';
    } else {
        $conn = getDBConnection();
        $room_code = generateRoomCode();
        $owner_id = getCurrentUserId();
        
        // 确保房间号唯一
        $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ?");
        $stmt->bind_param("s", $room_code);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $room_code = generateRoomCode(); // 重新生成
        }
        $stmt->close();
        
        // 创建房间
        $stmt = $conn->prepare("INSERT INTO rooms (room_code, owner_id, title) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $room_code, $owner_id, $title);
        
        if ($stmt->execute()) {
            header("Location: room.php?code=" . $room_code);
            exit;
        } else {
            $error = '创建房间失败，请稍后再试';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>创建房间 - 问答游戏系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>🎮 问答游戏系统</h1>
        
        <div class="navbar">
            <div>
                <strong>欢迎，<?php echo htmlspecialchars($_SESSION['username']); ?>！</strong>
            </div>
            <div>
                <a href="index.php">我的房间</a>
                <a href="create_room.php">创建房间</a>
                <a href="join.php">加入房间</a>
                <a href="logout.php">退出登录</a>
            </div>
        </div>
        
        <div class="card">
            <h2>创建新房间</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title">房间标题 *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                           placeholder="请输入房间标题，例如：每日问答挑战">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">创建房间</button>
                    <a href="index.php" class="btn btn-secondary">取消</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

