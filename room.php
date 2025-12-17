<?php
require_once 'config.php';

// 检查登录状态
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$room_code = $_GET['code'] ?? '';
if (empty($room_code)) {
    header('Location: index.php');
    exit;
}

$conn = getDBConnection();
$user_id = getCurrentUserId();

// 获取房间信息
$stmt = $conn->prepare("SELECT * FROM rooms WHERE room_code = ? AND owner_id = ?");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    header('Location: index.php');
    exit;
}

// 获取房间的问题列表
$stmt = $conn->prepare("SELECT * FROM questions WHERE room_id = ? ORDER BY question_order");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 获取参与者列表
$stmt = $conn->prepare("SELECT * FROM participants WHERE room_id = ? ORDER BY score DESC, joined_at");
$stmt->bind_param("i", $room['id']);
$stmt->execute();
$participants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 生成二维码URL
$join_url = getSiteUrl() . '/join.php?code=' . $room_code;
$qr_api_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($join_url);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>房间管理 - <?php echo htmlspecialchars($room['title']); ?></title>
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
            <h2><?php echo htmlspecialchars($room['title']); ?></h2>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            
            <div class="room-code">房间号: <?php echo htmlspecialchars($room['room_code']); ?></div>
            
            <?php if ($room['status'] === 'waiting'): ?>
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 15px 0;">
                    <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 1.2em;">⚙️ 房间设置</h3>
                    <form method="POST" action="api/update_room_settings.php" id="roomSettingsForm" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <input type="hidden" name="room_code" value="<?php echo htmlspecialchars($room_code); ?>">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 600;">
                            <span>⏱️</span>
                            <span>每题时间限制：</span>
                            <input type="number" name="question_time_limit" 
                                   value="<?php echo isset($room['question_time_limit']) && $room['question_time_limit'] > 0 ? (int)$room['question_time_limit'] : 30; ?>" 
                                   min="5" max="300" 
                                   style="width: 80px; padding: 8px; border: 2px solid #ddd; border-radius: 6px; text-align: center;"
                                   required>
                            <span>秒</span>
                        </label>
                        <button type="submit" class="btn btn-primary" style="font-size: 14px; padding: 8px 20px;">
                            💾 保存设置
                        </button>
                    </form>
                    <p style="margin-top: 10px; color: #666; font-size: 0.9em;">
                        💡 提示：时间限制范围 5-300 秒，默认 30 秒。越快回答正确的玩家将获得更多分数。
                    </p>
                </div>
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin: 15px 0;">
                    <p style="margin: 0; color: #666;">
                        <strong>⏱️ 每题时间限制：</strong>
                        <?php echo isset($room['question_time_limit']) && $room['question_time_limit'] > 0 ? (int)$room['question_time_limit'] : 30; ?> 秒
                    </p>
                </div>
            <?php endif; ?>
            
            <div style="display: flex; align-items: center; gap: 15px; margin: 15px 0; flex-wrap: wrap;">
                <span class="room-status status-<?php echo $room['status']; ?>">
                    <?php 
                    $status_text = [
                        'waiting' => '等待中',
                        'active' => '进行中',
                        'finished' => '已结束'
                    ];
                    echo $status_text[$room['status']];
                    ?>
                </span>
                <a href="api/dissolve_room.php?code=<?php echo urlencode($room_code); ?>" 
                   class="btn btn-danger" 
                   onclick="return confirmDissolveRoom();"
                   style="font-size: 14px; padding: 8px 15px;">
                    🗑️ 解散房间
                </a>
                <?php if ($room['status'] === 'active'): ?>
                    <a href="api/manual_finish_room.php?code=<?php echo urlencode($room_code); ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm('确定要手动结束游戏吗？');"
                       style="font-size: 14px; padding: 8px 15px;">
                        🏁 手动结束游戏
                    </a>
                    <?php 
                    // 显示答题进度信息
                    $total_questions = count($questions);
                    if ($total_questions > 0) {
                        $completion_info = [];
                        foreach ($participants as $p) {
                            $stmt = $conn->prepare("SELECT COUNT(*) as answered FROM answers WHERE participant_id = ?");
                            $stmt->bind_param("i", $p['id']);
                            $stmt->execute();
                            $result = $stmt->get_result()->fetch_assoc();
                            $stmt->close();
                            $answered = (int)($result['answered'] ?? 0);
                            $completion_info[] = [
                                'name' => $p['username'],
                                'answered' => $answered,
                                'total' => $total_questions,
                                'completed' => ($answered >= $total_questions)
                            ];
                        }
                        
                        $all_done = true;
                        foreach ($completion_info as $info) {
                            if (!$info['completed']) {
                                $all_done = false;
                                break;
                            }
                        }
                    ?>
                        <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 8px; font-size: 14px;">
                            <strong>答题进度：</strong>
                            <?php foreach ($completion_info as $info): ?>
                                <span style="margin-right: 15px;">
                                    <?php echo htmlspecialchars($info['name']); ?>: 
                                    <?php echo $info['answered']; ?>/<?php echo $info['total']; ?>
                                    <?php if ($info['completed']): ?>
                                        <span style="color: #28a745;">✓</span>
                                    <?php endif; ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if ($all_done): ?>
                                <div style="margin-top: 5px; color: #28a745; font-weight: bold;">
                                    ✓ 所有参与者已完成！游戏应自动结束，如未结束请手动结束。
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php } ?>
                <?php endif; ?>
            </div>
            
            <div class="qr-code">
                <h3>分享二维码邀请参与者</h3>
                <img src="<?php echo $qr_api_url; ?>" alt="二维码">
                <p>房间号: <strong><?php echo htmlspecialchars($room['room_code']); ?></strong></p>
                <p>加入链接: <a href="<?php echo htmlspecialchars($join_url); ?>" target="_blank"><?php echo htmlspecialchars($join_url); ?></a></p>
            </div>
            
            <?php if ($room['status'] === 'finished'): ?>
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; margin-bottom: 20px;">
                    <h2 style="color: white; text-align: center;">🏆 游戏已结束</h2>
                    <p style="text-align: center; font-size: 1.1em; margin-top: 10px;">所有参与者已完成答题</p>
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="button" onclick="showResetOptions()" class="btn" style="background: white; color: #667eea; border: none; padding: 12px 30px; font-size: 16px; border-radius: 8px; cursor: pointer; font-weight: bold;">
                            🔄 重置房间
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- 重置选项对话框（始终存在，便于JavaScript访问） -->
            <div id="resetModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div class="card" style="max-width: 500px; margin: auto; position: relative; top: 50%; transform: translateY(-50%);">
                    <h3>重置房间选项</h3>
                    <p>请选择重置方式：</p>
                    <div style="margin: 20px 0;">
                        <div style="margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">
                                <input type="radio" name="resetType" value="soft" checked style="margin-right: 8px;">
                                仅重置状态（推荐）
                            </label>
                            <p style="margin: 5px 0 0 25px; color: #666; font-size: 0.9em;">
                                保持参与者数据和分数，只将房间状态重置为"等待中"，可以修改问题后重新开始
                            </p>
                        </div>
                        <div style="padding: 15px; border: 2px solid #ddd; border-radius: 8px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">
                                <input type="radio" name="resetType" value="full" style="margin-right: 8px;">
                                完全重置
                            </label>
                            <p style="margin: 5px 0 0 25px; color: #666; font-size: 0.9em;">
                                清空所有参与者的答案和分数，房间重置为初始状态
                            </p>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button onclick="hideResetOptions()" class="btn btn-secondary">取消</button>
                        <button onclick="confirmReset()" class="btn btn-primary">确认重置</button>
                    </div>
                </div>
            </div>
            
            <div class="participants-list" id="participantsList">
                <h3>
                    <?php if ($room['status'] === 'finished'): ?>
                        🏆 最终排名 (<span id="participantCount"><?php echo count($participants); ?></span>)
                    <?php else: ?>
                        参与者列表 (<span id="participantCount"><?php echo count($participants); ?></span>)
                    <?php endif; ?>
                    <span id="updateIndicator" style="font-size: 0.6em; color: #999; margin-left: 10px;"></span>
                </h3>
                <div id="participantsContent">
                    <?php if (empty($participants)): ?>
                        <p>暂无参与者</p>
                    <?php else: ?>
                        <?php 
                        $rank = 0;
                        $last_score = -1;
                        foreach ($participants as $index => $participant): 
                            if ($participant['score'] != $last_score) {
                                $rank = $index + 1;
                                $last_score = $participant['score'];
                            }
                        ?>
                            <div class="participant-item <?php echo $room['status'] === 'finished' && $rank <= 3 ? 'top-' . $rank : ''; ?>" data-participant-id="<?php echo $participant['id']; ?>">
                                <?php if ($room['status'] === 'finished'): ?>
                                    <span class="rank-badge">
                                        <?php 
                                        if ($rank === 1) echo '🥇';
                                        elseif ($rank === 2) echo '🥈';
                                        elseif ($rank === 3) echo '🥉';
                                        else echo '#' . $rank;
                                        ?>
                                    </span>
                                <?php endif; ?>
                                <span class="participant-name"><?php echo htmlspecialchars($participant['username']); ?></span>
                                <span class="participant-score">得分: <strong><?php echo $participant['score']; ?></strong></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>问题管理</h2>
            
            <?php if ($room['status'] !== 'waiting'): ?>
                <div class="alert alert-warning" style="margin-bottom: 20px; background: #fff3cd; border-color: #ffc107; color: #856404;">
                    <p style="margin-bottom: 10px;"><strong>⚠️ 无法管理问题</strong></p>
                    <p>当前房间状态为 <strong>"<?php 
                        $status_text = [
                            'active' => '进行中',
                            'finished' => '已结束'
                        ];
                        echo $status_text[$room['status']] ?? $room['status'];
                    ?>"</strong>，只有在 <strong>"等待中"</strong> 状态下才能添加、修改或删除问题。</p>
                    <?php if ($room['status'] === 'finished'): ?>
                        <p style="margin-top: 10px;">
                            <strong>解决方案：</strong>请点击上方紫色横幅中的 
                            <strong>"🔄 重置房间"</strong> 
                            按钮，将房间重置为"等待中"状态后即可管理问题。
                        </p>
                    <?php else: ?>
                        <p style="margin-top: 10px;">请等待游戏结束后再重置房间进行管理。</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($room['status'] === 'waiting'): ?>
                <div class="question-form-container">
                    <form method="POST" action="api/add_question.php" class="question-form" id="questionForm">
                        <input type="hidden" name="room_code" value="<?php echo htmlspecialchars($room_code); ?>">
                        <input type="hidden" name="options_json" id="optionsJson">
                        <input type="hidden" name="correct_answer" id="correctAnswerInput">
                        
                        <div class="question-form-header">
                            <h3>➕ 添加新问题</h3>
                        </div>
                        
                        <div class="question-form-body">
                            <div class="question-form-group">
                                <label>
                                    <span class="label-icon">❓</span>
                                    问题文本
                                </label>
                                <textarea name="question_text" id="questionText" rows="4" required placeholder="请输入您的问题..."></textarea>
                            </div>
                            
                            <div class="options-container">
                                <div class="options-header">
                                    <label>
                                        <span class="label-icon">📋</span>
                                        选项设置
                                    </label>
                                    <button type="button" class="btn-add-option" id="addOptionBtn" onclick="addOption()">
                                        <span>➕</span> 添加选项
                                    </button>
                                </div>
                                <div id="optionsList" class="options-list">
                                    <!-- 选项将动态添加到这里，默认2个 -->
                                </div>
                            </div>
                            
                            <div class="question-form-group">
                                <label>
                                    <span class="label-icon">✅</span>
                                    正确答案
                                </label>
                                <select id="correctAnswerSelect" required onchange="updateCorrectAnswer()">
                                    <option value="">请选择正确答案</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="question-form-footer">
                            <button type="button" class="btn btn-secondary" onclick="resetQuestionForm()">重置</button>
                            <button type="submit" class="btn btn-primary">
                                <span>💾</span> 保存问题
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            
            <?php if ($room['status'] === 'waiting'): ?>
                <div class="questions-header">
                    <h3>📝 问题列表 (<span id="questionsCount"><?php echo count($questions); ?></span>)</h3>
                </div>
                <?php if (empty($questions)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📚</div>
                        <p>还没有添加问题</p>
                        <p class="empty-hint">请在游戏开始前添加问题</p>
                    </div>
                <?php else: ?>
                    <div class="questions-grid">
                        <?php foreach ($questions as $index => $question): ?>
                            <?php
                            // 获取选项（优先使用JSON，否则使用旧格式）
                            $options = [];
                            if (!empty($question['options_json'])) {
                                $options = json_decode($question['options_json'], true);
                                if (!$options) $options = [];
                            }
                            // 向后兼容旧格式
                            if (empty($options)) {
                                if (!empty($question['option_a'])) $options['A'] = $question['option_a'];
                                if (!empty($question['option_b'])) $options['B'] = $question['option_b'];
                                if (!empty($question['option_c'])) $options['C'] = $question['option_c'];
                                if (!empty($question['option_d'])) $options['D'] = $question['option_d'];
                            }
                            ?>
                            <div class="question-card-display">
                                <div class="question-card-header">
                                    <div class="question-badge">问题 #<?php echo $index + 1; ?></div>
                                    <form method="POST" action="api/delete_question.php" class="delete-form" onsubmit="return confirm('确定要删除这个问题吗？');">
                                        <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                                        <input type="hidden" name="room_code" value="<?php echo htmlspecialchars($room_code); ?>">
                                        <button type="submit" class="btn-delete" title="删除问题">🗑️</button>
                                    </form>
                                </div>
                                <div class="question-content">
                                    <div class="question-text-display">
                                        <?php echo htmlspecialchars($question['question_text']); ?>
                                    </div>
                                    <div class="options-display">
                                        <?php foreach ($options as $key => $option_text): ?>
                                            <?php if (!empty($option_text)): ?>
                                                <div class="option-display <?php echo $question['correct_answer'] === $key ? 'option-correct' : ''; ?>">
                                                    <span class="option-label"><?php echo $key; ?>.</span>
                                                    <span class="option-text"><?php echo htmlspecialchars($option_text); ?></span>
                                                    <?php if ($question['correct_answer'] === $key): ?>
                                                        <span class="correct-badge">✓ 正确答案</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php elseif ($room['status'] === 'active' || $room['status'] === 'finished'): ?>
                <!-- 游戏进行中/结束时的题目和选项显示 -->
                <div class="questions-header">
                    <h3>📋 题目和选项 (<span id="questionsCount"><?php echo count($questions); ?></span>)</h3>
                </div>
                <?php if (empty($questions)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📚</div>
                        <p>暂无题目</p>
                    </div>
                <?php else: ?>
                    <div class="questions-grid">
                        <?php foreach ($questions as $index => $question): ?>
                            <?php
                            // 获取选项
                            $options = [];
                            if (!empty($question['options_json'])) {
                                $options = json_decode($question['options_json'], true);
                                if (!$options) $options = [];
                            }
                            if (empty($options)) {
                                if (!empty($question['option_a'])) $options['A'] = $question['option_a'];
                                if (!empty($question['option_b'])) $options['B'] = $question['option_b'];
                                if (!empty($question['option_c'])) $options['C'] = $question['option_c'];
                                if (!empty($question['option_d'])) $options['D'] = $question['option_d'];
                            }
                            ?>
                            <div class="question-card-display">
                                <div class="question-card-header">
                                    <div class="question-badge">问题 #<?php echo $index + 1; ?></div>
                                    <span class="correct-answer-badge">答案: <?php echo $question['correct_answer']; ?></span>
                                </div>
                                <div class="question-content">
                                    <div class="question-text-display">
                                        <?php echo htmlspecialchars($question['question_text']); ?>
                                    </div>
                                    <div class="options-display">
                                        <?php foreach ($options as $key => $option_text): ?>
                                            <?php if (!empty($option_text)): ?>
                                                <div class="option-display <?php echo $question['correct_answer'] === $key ? 'option-correct' : ''; ?>">
                                                    <span class="option-label"><?php echo $key; ?>.</span>
                                                    <span class="option-text"><?php echo htmlspecialchars($option_text); ?></span>
                                                    <?php if ($question['correct_answer'] === $key): ?>
                                                        <span class="correct-badge">✓ 正确答案</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($room['status'] === 'waiting' && !empty($questions)): ?>
                <div class="form-actions" style="margin-top: 30px;">
                    <a href="api/start_room.php?code=<?php echo $room_code; ?>" class="btn btn-success">开始游戏</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // 动态选项管理
        let optionCounter = 0;
        const optionLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        const MAX_OPTIONS = 10;
        const MIN_OPTIONS = 2;
        
        // 初始化表单（默认2个选项）
        document.addEventListener('DOMContentLoaded', function() {
            initializeQuestionForm();
        });
        
        function initializeQuestionForm() {
            // 添加默认的2个选项
            for (let i = 0; i < MIN_OPTIONS; i++) {
                addOption();
            }
        }
        
        function addOption() {
            if (optionCounter >= MAX_OPTIONS) {
                alert('最多只能添加 ' + MAX_OPTIONS + ' 个选项');
                return;
            }
            
            const optionsList = document.getElementById('optionsList');
            const optionLetter = optionLetters[optionCounter];
            
            const optionDiv = document.createElement('div');
            optionDiv.className = 'option-item';
            optionDiv.dataset.optionKey = optionLetter;
            optionDiv.innerHTML = `
                <div class="option-input-wrapper">
                    <span class="option-label-badge">${optionLetter}</span>
                    <input type="text" class="option-input" placeholder="请输入选项 ${optionLetter}" required>
                    ${optionCounter >= MIN_OPTIONS ? '<button type="button" class="btn-remove-option" onclick="removeOption(this)" title="删除选项">✕</button>' : ''}
                </div>
            `;
            
            optionsList.appendChild(optionDiv);
            optionCounter++;
            updateCorrectAnswerOptions();
        }
        
        function removeOption(btn) {
            if (optionCounter <= MIN_OPTIONS) {
                alert('至少需要 ' + MIN_OPTIONS + ' 个选项');
                return;
            }
            
            btn.closest('.option-item').remove();
            optionCounter--;
            updateCorrectAnswerOptions();
            updateOptionLabels();
        }
        
        function updateOptionLabels() {
            const optionItems = document.querySelectorAll('.option-item');
            optionItems.forEach((item, index) => {
                const label = item.querySelector('.option-label-badge');
                const input = item.querySelector('.option-input');
                const optionLetter = optionLetters[index];
                label.textContent = optionLetter;
                input.placeholder = `请输入选项 ${optionLetter}`;
                item.dataset.optionKey = optionLetter;
            });
        }
        
        function updateCorrectAnswerOptions() {
            const select = document.getElementById('correctAnswerSelect');
            select.innerHTML = '<option value="">请选择正确答案</option>';
            
            const optionItems = document.querySelectorAll('.option-item');
            optionItems.forEach(item => {
                const optionLetter = item.dataset.optionKey;
                const option = document.createElement('option');
                option.value = optionLetter;
                option.textContent = '选项 ' + optionLetter;
                select.appendChild(option);
            });
        }
        
        function updateCorrectAnswer() {
            document.getElementById('correctAnswerInput').value = 
                document.getElementById('correctAnswerSelect').value;
        }
        
        function resetQuestionForm() {
            if (confirm('确定要重置表单吗？所有输入的内容将被清空。')) {
                document.getElementById('questionForm').reset();
                document.getElementById('optionsList').innerHTML = '';
                optionCounter = 0;
                initializeQuestionForm();
            }
        }
        
        // 表单提交前处理
        document.getElementById('questionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const questionText = document.getElementById('questionText').value.trim();
            const correctAnswer = document.getElementById('correctAnswerSelect').value;
            
            if (!questionText) {
                alert('请输入问题文本');
                return;
            }
            
            if (!correctAnswer) {
                alert('请选择正确答案');
                return;
            }
            
            // 收集所有选项
            const options = {};
            const optionItems = document.querySelectorAll('.option-item');
            let hasEmptyOption = false;
            
            optionItems.forEach(item => {
                const optionKey = item.dataset.optionKey;
                const input = item.querySelector('.option-input');
                const value = input.value.trim();
                
                if (!value) {
                    hasEmptyOption = true;
                    input.style.borderColor = '#dc3545';
                } else {
                    input.style.borderColor = '';
                    options[optionKey] = value;
                }
            });
            
            if (hasEmptyOption) {
                alert('请填写所有选项');
                return;
            }
            
            if (Object.keys(options).length < MIN_OPTIONS) {
                alert('至少需要 ' + MIN_OPTIONS + ' 个选项');
                return;
            }
            
            // 设置隐藏字段
            document.getElementById('optionsJson').value = JSON.stringify(options);
            document.getElementById('correctAnswerInput').value = correctAnswer;
            
            // 提交表单
            this.submit();
        });
        
        // 实时更新参与者列表
        const roomCode = '<?php echo htmlspecialchars($room_code); ?>';
        let updateInterval;
        
        function updateParticipants() {
            const indicator = document.getElementById('updateIndicator');
            if (indicator) {
                indicator.textContent = '🔄 更新中...';
            }
            
            fetch('api/get_participants.php?code=' + encodeURIComponent(roomCode))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const countElement = document.getElementById('participantCount');
                        const contentElement = document.getElementById('participantsContent');
                        
                        // 更新参与者数量和标题
                        if (countElement) {
                            countElement.textContent = data.count;
                        }
                        
                        // 检查是否游戏结束并更新标题
                        const participantsHeader = document.querySelector('#participantsList h3');
                        if (participantsHeader && data.game_finished) {
                            participantsHeader.innerHTML = '🏆 最终排名 (<span id="participantCount">' + data.count + '</span>)';
                        }
                        
                        // 更新参与者列表
                        if (contentElement) {
                            if (data.participants.length === 0) {
                                contentElement.innerHTML = '<p>暂无参与者</p>';
                            } else {
                                // 保存旧的分数数据以便比较
                                const oldScores = {};
                                contentElement.querySelectorAll('.participant-item').forEach(item => {
                                    const id = item.dataset.participantId;
                                    const scoreText = item.querySelector('.participant-score strong')?.textContent;
                                    if (id && scoreText) {
                                        oldScores[id] = parseInt(scoreText) || 0;
                                    }
                                });
                                
                                let html = '';
                                let lastScore = -1;
                                let currentRank = 0;
                                const gameFinished = <?php echo $room['status'] === 'finished' ? 'true' : 'false'; ?>;
                                
                                data.participants.forEach((participant, index) => {
                                    // 计算排名（相同分数相同排名）
                                    if (participant.score !== lastScore) {
                                        currentRank = index + 1;
                                        lastScore = participant.score;
                                    }
                                    
                                    const hasScoreChanged = oldScores[participant.id] !== undefined && 
                                                           oldScores[participant.id] !== participant.score;
                                    const highlightClass = hasScoreChanged ? ' score-updated' : '';
                                    const topClass = gameFinished && currentRank <= 3 ? ' top-' + currentRank : '';
                                    
                                    let rankBadge = '';
                                    if (gameFinished) {
                                        if (currentRank === 1) rankBadge = '<span class="rank-badge">🥇</span>';
                                        else if (currentRank === 2) rankBadge = '<span class="rank-badge">🥈</span>';
                                        else if (currentRank === 3) rankBadge = '<span class="rank-badge">🥉</span>';
                                        else rankBadge = '<span class="rank-badge">#' + currentRank + '</span>';
                                    }
                                    
                                    html += '<div class="participant-item' + highlightClass + topClass + '" data-participant-id="' + participant.id + '">' +
                                            rankBadge +
                                            '<span class="participant-name">' + escapeHtml(participant.username) + '</span>' +
                                            '<span class="participant-score">得分: <strong>' + participant.score + '</strong></span>' +
                                            '</div>';
                                });
                                
                                contentElement.innerHTML = html;
                                
                                // 如果有分数变化，添加闪烁效果
                                contentElement.querySelectorAll('.score-updated').forEach(item => {
                                    setTimeout(() => {
                                        item.classList.remove('score-updated');
                                    }, 500);
                                });
                            }
                        }
                        
                        // 更新指示器
                        if (indicator) {
                            const now = new Date();
                            indicator.textContent = '✓ ' + now.toLocaleTimeString();
                            setTimeout(() => {
                                if (indicator) indicator.textContent = '';
                            }, 1000);
                        }
                    }
                })
                .catch(error => {
                    console.error('获取参与者列表失败:', error);
                    if (indicator) {
                        indicator.textContent = '✗ 更新失败';
                        setTimeout(() => {
                            if (indicator) indicator.textContent = '';
                        }, 2000);
                    }
                });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // 检查游戏是否完成并自动结算
        function checkGameCompletion() {
            if (roomCode) {
                fetch('api/check_game_completion.php?code=' + encodeURIComponent(roomCode))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (data.finished) {
                                // 游戏已结束，刷新页面显示最终结果
                                if (data.auto_finished) {
                                    alert('所有参与者已完成答题，游戏已自动结束！');
                                }
                                location.reload();
                            } else if (data.all_completed && data.completion_details) {
                                // 所有人都答完了，但状态还没更新，强制刷新
                                console.log('检测到所有人已完成，刷新页面...');
                                location.reload();
                            }
                        }
                    })
                    .catch(error => {
                        console.error('检查游戏完成状态失败:', error);
                    });
            }
        }
        
        // 每2秒更新一次参与者列表
        updateInterval = setInterval(updateParticipants, 2000);
        
        // 每2秒检查一次游戏完成状态（仅在游戏进行中时）
        let gameStatus = '<?php echo $room['status']; ?>';
        let completionCheckInterval = null;
        if (gameStatus === 'active') {
            completionCheckInterval = setInterval(checkGameCompletion, 2000);
            // 立即检查一次
            checkGameCompletion();
        }
        
        // 页面加载时立即更新一次
        updateParticipants();
        if (gameStatus === 'active') {
            checkGameCompletion();
        }
        
        // 页面卸载时清除定时器
        window.addEventListener('beforeunload', function() {
            if (updateInterval) {
                clearInterval(updateInterval);
            }
            if (completionCheckInterval) {
                clearInterval(completionCheckInterval);
            }
        });
        
        // 重置房间功能 - 确保函数在全局作用域
        function showResetOptions() {
            console.log('showResetOptions 被调用');
            const modal = document.getElementById('resetModal');
            if (modal) {
                modal.style.display = 'flex';
                console.log('模态框已显示');
            } else {
                console.error('找不到重置模态框元素');
                alert('错误：找不到重置对话框。请刷新页面重试。');
            }
        }
        
        function hideResetOptions() {
            const modal = document.getElementById('resetModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }
        
        function confirmReset() {
            const resetTypeRadio = document.querySelector('input[name="resetType"]:checked');
            if (!resetTypeRadio) {
                alert('请选择重置方式');
                return false;
            }
            
            const resetType = resetTypeRadio.value;
            const roomCodeValue = '<?php echo htmlspecialchars($room_code, ENT_QUOTES); ?>';
            
            if (!roomCodeValue) {
                alert('错误：无法获取房间号，请刷新页面重试');
                return false;
            }
            
            const confirmText = resetType === 'full' 
                ? '确定要完全重置房间吗？这将清空所有参与者的答案和分数，此操作不可撤销！'
                : '确定要重置房间状态吗？参与者数据将保留。';
            
            if (confirm(confirmText)) {
                window.location.href = 'api/reset_room.php?code=' + encodeURIComponent(roomCodeValue) + '&type=' + resetType;
                return true;
            }
            return false;
        }
        
        // 点击模态框外部关闭
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('click', function(e) {
                const modal = document.getElementById('resetModal');
                if (modal && e.target === modal) {
                    hideResetOptions();
                }
            });
        });
        
        // 确保函数在全局作用域可用
        window.showResetOptions = showResetOptions;
        window.hideResetOptions = hideResetOptions;
        window.confirmReset = confirmReset;
        
        // 解散房间确认函数
        function confirmDissolveRoom() {
            return confirm('⚠️ 警告：确定要解散房间吗？\n\n此操作将永久删除：\n- 房间信息\n- 所有问题\n- 所有参与者数据\n- 所有答题记录\n\n此操作不可撤销！');
        }
        window.confirmDissolveRoom = confirmDissolveRoom;
        
        // 房间设置表单提交
        const roomSettingsForm = document.getElementById('roomSettingsForm');
        if (roomSettingsForm) {
            roomSettingsForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const timeLimit = parseInt(formData.get('question_time_limit'));
                
                if (timeLimit < 5 || timeLimit > 300) {
                    alert('时间限制必须在5-300秒之间');
                    return;
                }
                
                fetch('api/update_room_settings.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.redirected) {
                        window.location.href = response.url;
                    }
                })
                .catch(error => {
                    console.error('更新设置失败:', error);
                    alert('更新设置失败，请稍后再试');
                });
            });
        }
    </script>
</body>
</html>

