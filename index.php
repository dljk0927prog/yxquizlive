<?php
require_once 'config.php';

// 检查登录状态
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

// 获取用户创建的所有房间
$stmt = $conn->prepare("SELECT r.*, COUNT(DISTINCT p.id) as participant_count 
                        FROM rooms r 
                        LEFT JOIN participants p ON r.id = p.room_id 
                        WHERE r.owner_id = ? 
                        GROUP BY r.id 
                        ORDER BY r.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<?php
// 计算统计信息
$total_rooms = count($rooms);
$waiting_rooms = count(array_filter($rooms, fn($r) => $r['status'] === 'waiting'));
$active_rooms = count(array_filter($rooms, fn($r) => $r['status'] === 'active'));
$finished_rooms = count(array_filter($rooms, fn($r) => $r['status'] === 'finished'));
$total_participants = array_sum(array_column($rooms, 'participant_count'));
?>
<!DOCTYPE html>
<html lang="<?php echo html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('index_title')); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.9) 100%);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .dashboard-welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .welcome-text h1 {
            font-size: 2.2em;
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }
        
        .welcome-text p {
            color: #666;
            font-size: 1.1em;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(255, 107, 157, 0.3);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 30px 30px;
            animation: float 15s linear infinite;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(255, 107, 157, 0.4);
        }
        
        .stat-card.waiting {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        }
        
        .stat-card.active {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .stat-card.finished {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
        }
        
        .stat-card.participants {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        
        .stat-icon {
            font-size: 2.5em;
            margin-bottom: 10px;
            display: block;
        }
        
        .stat-value {
            font-size: 2.2em;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.95em;
            opacity: 0.9;
        }
        
        .dashboard-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 12px 25px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: none;
            cursor: pointer;
            font-size: 1em;
            font-family: inherit;
        }
        
        .action-btn.primary {
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            color: white;
        }
        
        .action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 157, 0.4);
        }
        
        .action-btn.secondary {
            background: white;
            color: #4a9fe8;
            border: 2px solid #4a9fe8;
        }
        
        .action-btn.secondary:hover {
            background: #4a9fe8;
            color: white;
        }
        
        .rooms-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .rooms-section h2 {
            font-size: 1.8em;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .empty-state-enhanced {
            text-align: center;
            padding: 80px 40px;
            background: linear-gradient(135deg, #fff5f8 0%, #e8f4ff 100%);
            border-radius: 20px;
            margin: 20px 0;
        }
        
        .empty-icon-large {
            font-size: 6em;
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
        }
        
        .empty-state-enhanced h3 {
            font-size: 1.8em;
            color: #333;
            margin-bottom: 15px;
        }
        
        .empty-state-enhanced p {
            font-size: 1.1em;
            color: #666;
            margin-bottom: 30px;
        }
        
        .room-card-enhanced {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .room-card-enhanced::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            transition: width 0.3s;
            pointer-events: none;
            z-index: 0;
        }
        
        .room-card-enhanced:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border-color: #ff6b9d;
        }
        
        .room-card-enhanced:hover::before {
            width: 100%;
            opacity: 0.05;
        }
        
        .room-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .room-title {
            font-size: 1.4em;
            font-weight: 700;
            color: #333;
            margin: 0;
            flex: 1;
        }
        
        .room-code-badge {
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
            letter-spacing: 1px;
        }
        
        .room-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            position: relative;
            z-index: 1;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #555;
            font-size: 0.95em;
        }
        
        .room-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
            position: relative;
            z-index: 1;
        }
        
        .room-actions .btn {
            flex: 1;
            min-width: 140px;
            text-align: center;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            position: relative;
            z-index: 2;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .welcome-text h1 {
                font-size: 1.8em;
            }
        }
        
        /* 创建房间弹窗样式 */
        .create-room-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(45, 74, 110, 0.5);
            backdrop-filter: blur(6px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }
        
        .create-room-modal.show {
            display: flex;
        }
        
        .create-room-modal-content {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
            position: relative;
        }
        
        .create-room-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .create-room-modal-header h2 {
            margin: 0;
            font-size: 1.8em;
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .close-modal-btn {
            background: none;
            border: none;
            font-size: 2em;
            color: #999;
            cursor: pointer;
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }
        
        .close-modal-btn:hover {
            background: #f0f0f0;
            color: #333;
            transform: rotate(90deg);
        }
        
        .create-room-form .form-group {
            margin-bottom: 25px;
        }
        
        .create-room-form label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            color: #333;
            font-weight: 600;
            font-size: 0.95em;
        }
        
        .create-room-form input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        
        .create-room-form input:focus {
            outline: none;
            border-color: #ff6b9d;
            background: white;
            box-shadow: 0 0 0 4px rgba(255, 107, 157, 0.1);
            transform: translateY(-2px);
        }
        
        .create-room-form .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }
        
        .create-room-form .btn {
            flex: 1;
            padding: 15px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .create-room-form .btn-primary {
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 157, 0.4);
        }
        
        .create-room-form .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 157, 0.5);
        }
        
        .create-room-form .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .create-room-form .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }
        
        .create-room-form .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .modal-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            display: none;
        }
        
        .modal-error.show {
            display: block;
            animation: shake 0.5s;
        }
        
        .modal-success {
            background: #d4edda;
            color: #155724;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            display: none;
        }
        
        .modal-success.show {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <div>
                <strong><?php echo htmlspecialchars(__('welcome', $_SESSION['username'])); ?></strong>
            </div>
            <div>
                <?php echo lang_switcher_html(); ?>
                <a href="manual.php"><?php echo htmlspecialchars(__('nav_manual')); ?></a>
                <a href="index.php"><?php echo htmlspecialchars(__('nav_my_rooms')); ?></a>
                <a href="javascript:void(0)" onclick="showCreateRoomModal()"><?php echo htmlspecialchars(__('nav_create_room')); ?></a>
                <a href="javascript:void(0)" onclick="showJoinRoomModal()"><?php echo htmlspecialchars(__('nav_join_room')); ?></a>
                <a href="logout.php"><?php echo htmlspecialchars(__('nav_logout')); ?></a>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars(flash_msg($_GET['success'])); ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars(flash_msg($_GET['error'])); ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars(flash_msg($_GET['message'])); ?></div>
        <?php endif; ?>
        
        <div class="dashboard-header">
            <div class="dashboard-welcome">
                <div class="welcome-text">
                    <h1>🎮 <?php echo htmlspecialchars(__('app_name')); ?></h1>
                    <p><?php echo htmlspecialchars(__('welcome_back', $_SESSION['username'])); ?></p>
                </div>
                <div class="dashboard-actions">
                    <button type="button" onclick="showCreateRoomModal()" class="action-btn primary">
                        <span>➕</span> <?php echo htmlspecialchars(__('nav_create_room')); ?>
                    </button>
                    <button type="button" onclick="showJoinRoomModal()" class="action-btn secondary">
                        <span>🔗</span> <?php echo htmlspecialchars(__('nav_join_room')); ?>
                    </button>
                </div>
            </div>
            
            <?php if ($total_rooms > 0): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-icon">📊</span>
                    <div class="stat-value"><?php echo $total_rooms; ?></div>
                    <div class="stat-label"><?php echo htmlspecialchars(__('stat_total_rooms')); ?></div>
                </div>
                <div class="stat-card waiting">
                    <span class="stat-icon">⏳</span>
                    <div class="stat-value"><?php echo $waiting_rooms; ?></div>
                    <div class="stat-label"><?php echo htmlspecialchars(__('stat_waiting')); ?></div>
                </div>
                <div class="stat-card active">
                    <span class="stat-icon">▶️</span>
                    <div class="stat-value"><?php echo $active_rooms; ?></div>
                    <div class="stat-label"><?php echo htmlspecialchars(__('stat_active')); ?></div>
                </div>
                <div class="stat-card finished">
                    <span class="stat-icon">✅</span>
                    <div class="stat-value"><?php echo $finished_rooms; ?></div>
                    <div class="stat-label"><?php echo htmlspecialchars(__('stat_finished')); ?></div>
                </div>
                <div class="stat-card participants">
                    <span class="stat-icon">👥</span>
                    <div class="stat-value"><?php echo $total_participants; ?></div>
                    <div class="stat-label"><?php echo htmlspecialchars(__('stat_participants')); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="rooms-section">
            <h2>
                <span>🏠</span>
                <span><?php echo htmlspecialchars(__('my_rooms_list')); ?></span>
            </h2>
            
            <?php if (empty($rooms)): ?>
                <div class="empty-state-enhanced">
                    <div class="empty-icon-large">🏠</div>
                    <h3><?php echo htmlspecialchars(__('no_rooms_yet')); ?></h3>
                    <p><?php echo htmlspecialchars(__('no_rooms_hint')); ?></p>
                    <button type="button" onclick="showCreateRoomModal()" class="action-btn primary">
                        <span>➕</span> <?php echo htmlspecialchars(__('create_room_now')); ?>
                    </button>
                </div>
            <?php else: ?>
                <div class="room-list">
                    <?php foreach ($rooms as $room): ?>
                        <div class="room-card-enhanced">
                            <div class="room-card-header">
                                <h3 class="room-title"><?php echo htmlspecialchars($room['title']); ?></h3>
                                <div class="room-code-badge"><?php echo htmlspecialchars($room['room_code']); ?></div>
                            </div>
                            
                            <div class="room-info">
                                <div class="info-item">
                                    <span>📊</span>
                                    <span>
                                        <strong><?php echo htmlspecialchars(__('status_label')); ?></strong>
                                        <span class="room-status status-<?php echo $room['status']; ?>">
                                            <?php 
                                            $status_text = [
                                                'waiting' => __('status_waiting'),
                                                'active' => __('status_active'),
                                                'finished' => __('status_finished')
                                            ];
                                            echo htmlspecialchars($status_text[$room['status']]);
                                            ?>
                                        </span>
                                    </span>
                                </div>
                                <div class="info-item">
                                    <span>👥</span>
                                    <span><strong><?php echo htmlspecialchars(__('participants_label')); ?></strong><?php echo htmlspecialchars(__('participants_count', (int)$room['participant_count'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <span>📅</span>
                                    <span><strong><?php echo htmlspecialchars(__('created_label')); ?></strong><?php echo date('Y-m-d H:i', strtotime($room['created_at'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="room-actions">
                                <a href="room.php?code=<?php echo $room['room_code']; ?>" class="btn btn-primary">
                                    <span>⚙️</span> <?php echo htmlspecialchars(__('manage_room')); ?>
                                </a>
                                <?php if ($room['status'] === 'waiting'): ?>
                                    <a href="api/start_room.php?code=<?php echo $room['room_code']; ?>" class="btn btn-success">
                                        <span>▶️</span> <?php echo htmlspecialchars(__('start_game')); ?>
                                    </a>
                                <?php elseif ($room['status'] === 'active'): ?>
                                    <span class="btn btn-secondary" style="cursor: default;">
                                        <span>⏳</span> <?php echo htmlspecialchars(__('in_progress')); ?>
                                    </span>
                                <?php elseif ($room['status'] === 'finished'): ?>
                                    <a href="room.php?code=<?php echo $room['room_code']; ?>" class="btn btn-secondary">
                                        <span>📊</span> <?php echo htmlspecialchars(__('view_results')); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- 创建房间弹窗 -->
    <div id="createRoomModal" class="create-room-modal">
        <div class="create-room-modal-content">
            <div class="create-room-modal-header">
                <h2>
                    <span>➕</span>
                    <span><?php echo htmlspecialchars(__('create_new_room')); ?></span>
                </h2>
                <button type="button" class="close-modal-btn" onclick="closeCreateRoomModal()">×</button>
            </div>
            
            <div id="modalError" class="modal-error"></div>
            <div id="modalSuccess" class="modal-success"></div>
            
            <form id="createRoomForm" class="create-room-form" onsubmit="handleCreateRoom(event)">
                <div class="form-group">
                    <label for="roomTitle">
                        <span>📝</span>
                        <span><?php echo htmlspecialchars(__('room_title')); ?></span>
                    </label>
                    <input type="text" id="roomTitle" name="title" required 
                           placeholder="<?php echo htmlspecialchars(__('room_title_placeholder')); ?>"
                           autocomplete="off">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeCreateRoomModal()">
                        <?php echo htmlspecialchars(__('cancel')); ?>
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span>✨</span> <?php echo htmlspecialchars(__('nav_create_room')); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        const I18N = {
            creating: <?php echo json_encode(__('creating')); ?>,
            errorEnterRoomTitle: <?php echo json_encode(__('error_enter_room_title')); ?>,
            errorCreateRoomFailed: <?php echo json_encode(__('error_create_room_failed')); ?>,
            errorNetwork: <?php echo json_encode(__('error_network')); ?>,
            createRoom: <?php echo json_encode(__('nav_create_room')); ?>
        };

        function showCreateRoomModal() {
            const modal = document.getElementById('createRoomModal');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            // 聚焦到输入框
            setTimeout(() => {
                document.getElementById('roomTitle').focus();
            }, 100);
        }
        
        function closeCreateRoomModal() {
            const modal = document.getElementById('createRoomModal');
            modal.classList.remove('show');
            document.body.style.overflow = '';
            // 重置表单
            document.getElementById('createRoomForm').reset();
            document.getElementById('modalError').classList.remove('show');
            document.getElementById('modalSuccess').classList.remove('show');
            document.getElementById('submitBtn').disabled = false;
            document.getElementById('submitBtn').innerHTML = '<span>✨</span> ' + I18N.createRoom;
        }
        
        async function handleCreateRoom(event) {
            event.preventDefault();
            
            const form = event.target;
            const submitBtn = document.getElementById('submitBtn');
            const errorDiv = document.getElementById('modalError');
            const successDiv = document.getElementById('modalSuccess');
            const title = document.getElementById('roomTitle').value.trim();
            
            // 隐藏之前的消息
            errorDiv.classList.remove('show');
            successDiv.classList.remove('show');
            
            if (!title) {
                errorDiv.textContent = I18N.errorEnterRoomTitle;
                errorDiv.classList.add('show');
                return;
            }
            
            // 禁用提交按钮
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>⏳</span> ' + I18N.creating;
            
            try {
                const formData = new FormData();
                formData.append('title', title);
                
                const response = await fetch('api/create_room_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successDiv.textContent = '✓ ' + data.message;
                    successDiv.classList.add('show');
                    
                    // 延迟跳转到房间管理页面
                    setTimeout(() => {
                        window.location.href = 'room.php?code=' + data.room_code;
                    }, 1000);
                } else {
                    errorDiv.textContent = '✗ ' + (data.error || I18N.errorCreateRoomFailed);
                    errorDiv.classList.add('show');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<span>✨</span> ' + I18N.createRoom;
                }
            } catch (error) {
                errorDiv.textContent = '✗ ' + I18N.errorNetwork;
                errorDiv.classList.add('show');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>✨</span> ' + I18N.createRoom;
            }
        }
        
        // 点击弹窗外部关闭
        document.getElementById('createRoomModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCreateRoomModal();
            }
        });
        
        // ESC键关闭弹窗
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreateRoomModal();
            }
        });
    </script>
    <?php include __DIR__ . '/includes/join_modal.php'; ?>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>

