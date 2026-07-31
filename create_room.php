<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    
    if (empty($title)) {
        $error = __('error_enter_room_title');
    } else {
        $conn = getDBConnection();
        $room_code = generateRoomCode();
        $owner_id = getCurrentUserId();
        
        $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_code = ?");
        $stmt->bind_param("s", $room_code);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $room_code = generateRoomCode();
        }
        $stmt->close();
        
        $stmt = $conn->prepare("INSERT INTO rooms (room_code, owner_id, title) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $room_code, $owner_id, $title);
        
        if ($stmt->execute()) {
            header("Location: room.php?code=" . $room_code);
            exit;
        } else {
            $error = __('error_create_room_failed');
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('create_room_title')); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
</head>
<body>
    <div class="container">
        <h1>🎮 <?php echo htmlspecialchars(__('app_name')); ?></h1>
        
        <div class="navbar">
            <div>
                <strong><?php echo htmlspecialchars(__('welcome', $_SESSION['username'])); ?></strong>
            </div>
            <div>
                <?php echo lang_switcher_html(); ?>
                <a href="manual.php"><?php echo htmlspecialchars(__('nav_manual')); ?></a>
                <a href="index.php"><?php echo htmlspecialchars(__('nav_my_rooms')); ?></a>
                <a href="create_room.php"><?php echo htmlspecialchars(__('nav_create_room')); ?></a>
                <a href="javascript:void(0)" onclick="showJoinRoomModal()"><?php echo htmlspecialchars(__('nav_join_room')); ?></a>
                <a href="logout.php"><?php echo htmlspecialchars(__('nav_logout')); ?></a>
            </div>
        </div>
        
        <div class="card">
            <h2><?php echo htmlspecialchars(__('create_room_heading')); ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title"><?php echo htmlspecialchars(__('room_title_required')); ?></label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                           placeholder="<?php echo htmlspecialchars(__('room_title_placeholder')); ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars(__('nav_create_room')); ?></button>
                    <a href="index.php" class="btn btn-secondary"><?php echo htmlspecialchars(__('cancel')); ?></a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include __DIR__ . '/includes/join_modal.php'; ?>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
