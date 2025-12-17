<?php
require_once 'config.php';

// 检查参与者会话
if (!isset($_SESSION['participant_id']) || !isset($_SESSION['room_id'])) {
    header('Location: join.php');
    exit;
}

$conn = getDBConnection();
$participant_id = $_SESSION['participant_id'];
$room_id = $_SESSION['room_id'];
$room_code = $_SESSION['room_code'];

// 获取房间信息
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 获取时间限制（默认30秒）
$time_limit = isset($room['question_time_limit']) && $room['question_time_limit'] > 0 
    ? (int)$room['question_time_limit'] 
    : 30;

if (!$room) {
    session_destroy();
    header('Location: join.php');
    exit;
}

// 获取所有问题
$stmt = $conn->prepare("SELECT * FROM questions WHERE room_id = ? ORDER BY question_order");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$all_questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 获取当前问题索引
$current_question_index = $_GET['q'] ?? 0;
$current_question_index = (int)$current_question_index;

if ($current_question_index >= count($all_questions)) {
    $current_question_index = count($all_questions) - 1;
}

$current_question = $all_questions[$current_question_index] ?? null;

// 检查是否已回答
$answered = false;
$user_answer = null;
$is_correct = false;

if ($current_question) {
    $stmt = $conn->prepare("SELECT * FROM answers WHERE participant_id = ? AND question_id = ?");
    $stmt->bind_param("ii", $participant_id, $current_question['id']);
    $stmt->execute();
    $answer_record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($answer_record) {
        $answered = true;
        $user_answer = $answer_record['answer'];
        $is_correct = $answer_record['is_correct'];
    }
}

// 获取参与者得分
$stmt = $conn->prepare("SELECT score FROM participants WHERE id = ?");
$stmt->bind_param("i", $participant_id);
$stmt->execute();
$participant = $stmt->get_result()->fetch_assoc();
$stmt->close();

$score = $participant['score'] ?? 0;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>答题 - <?php echo htmlspecialchars($room['title']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>🎮 问答游戏</h1>
        
        <div class="navbar">
            <div>
                <strong><?php echo htmlspecialchars($room['title']); ?></strong> - 
                <strong><?php echo htmlspecialchars($_SESSION['participant_username']); ?></strong>
            </div>
            <div>
                得分: <strong><?php echo $score; ?></strong>
            </div>
        </div>
        
        <?php 
        // 检查是否所有人都答完了所有问题
        $all_questions_answered = false;
        if (!empty($all_questions)) {
            $stmt = $conn->prepare("SELECT COUNT(*) as answered FROM answers WHERE participant_id = ?");
            $stmt->bind_param("i", $participant_id);
            $stmt->execute();
            $answer_count_result = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $answered_count = (int)($answer_count_result['answered'] ?? 0);
            $all_questions_answered = ($answered_count >= count($all_questions));
        }
        ?>
        
        <?php if ($room['status'] === 'waiting'): ?>
            <div class="card waiting-room">
                <h2>等待游戏开始...</h2>
                <div class="spinner"></div>
                <p>房主正在准备问题，请稍候</p>
                <script>
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                </script>
            </div>
        <?php elseif ($room['status'] === 'finished' || ($all_questions_answered && count($all_questions) > 0)): ?>
            <div class="card">
                <h2>游戏结束！</h2>
                <div class="score-board">
                    <h3>您的最终得分: <?php echo $score; ?> 分</h3>
                    <p>总共 <?php echo count($all_questions); ?> 道题</p>
                    <p>正确率: <?php echo count($all_questions) > 0 ? round(($score / count($all_questions)) * 100, 2) : 0; ?>%</p>
                    <?php if ($all_questions_answered && $room['status'] !== 'finished'): ?>
                        <div class="alert alert-info" style="margin-top: 15px;">
                            <p>您已完成所有题目！等待其他参与者完成后游戏将自动结束。</p>
                        </div>
                        <script>
                            // 每2秒检查一次游戏状态
                            setInterval(function() {
                                location.reload();
                            }, 2000);
                        </script>
                    <?php endif; ?>
                    
                    <div class="form-actions" style="margin-top: 20px; justify-content: center;">
                        <a href="api/exit_room.php" class="btn btn-secondary" onclick="return confirm('确定要退出房间吗？');">
                            🚪 退出房间
                        </a>
                    </div>
                </div>
            </div>
        <?php elseif ($current_question): ?>
            <div class="quiz-container">
                <div class="question-card">
                    <div class="question-number">
                        问题 <?php echo $current_question_index + 1; ?> / <?php echo count($all_questions); ?>
                    </div>
                    
                    <?php if (!$answered): ?>
                        <div id="timerContainer" style="text-align: center; margin: 20px 0;">
                            <div id="timer" style="font-size: 2.5em; font-weight: bold; color: #667eea; margin-bottom: 10px;">
                                <span id="timerValue"><?php echo $time_limit; ?></span>
                                <span style="font-size: 0.5em;">秒</span>
                            </div>
                            <div id="timerBar" style="width: 100%; height: 8px; background: #e0e0e0; border-radius: 4px; overflow: hidden;">
                                <div id="timerBarFill" style="width: 100%; height: 100%; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); transition: width 0.1s linear;"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <!-- 回答者不显示题目文本，只显示选项 -->
                    <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px; margin-bottom: 20px; color: #856404;">
                        <strong>📋 请从下方选项中选择您的答案</strong>
                    </div>
                    
                    <div class="options">
                        <?php 
                        // 获取选项（优先使用JSON，否则使用旧格式）
                        $options = [];
                        if (!empty($current_question['options_json'])) {
                            $options = json_decode($current_question['options_json'], true);
                            if (!$options) $options = [];
                        }
                        // 向后兼容旧格式
                        if (empty($options)) {
                            if (!empty($current_question['option_a'])) $options['A'] = $current_question['option_a'];
                            if (!empty($current_question['option_b'])) $options['B'] = $current_question['option_b'];
                            if (!empty($current_question['option_c'])) $options['C'] = $current_question['option_c'];
                            if (!empty($current_question['option_d'])) $options['D'] = $current_question['option_d'];
                        }
                        
                        foreach ($options as $key => $option_text):
                            if (empty($option_text)) continue;
                            
                            $option_class = '';
                            if ($answered && $user_answer !== 'TIMEOUT') {
                                if ($key === $current_question['correct_answer']) {
                                    $option_class = 'correct';
                                } elseif ($key === $user_answer && !$is_correct) {
                                    $option_class = 'incorrect';
                                }
                            }
                        ?>
                            <div class="option <?php echo $option_class; ?> <?php echo ($answered && $user_answer !== 'TIMEOUT' && $key === $user_answer) ? 'selected' : ''; ?>" 
                                 data-option="<?php echo $key; ?>"
                                 <?php if (!$answered): ?>onclick="selectOption('<?php echo $key; ?>')" style="cursor: pointer;"<?php endif; ?>>
                                <span class="option-key"><?php echo $key; ?>.</span>
                                <span class="option-content"><?php echo htmlspecialchars($option_text); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (!$answered): ?>
                        <form method="POST" action="api/submit_answer.php" id="answerForm">
                            <input type="hidden" name="question_id" value="<?php echo $current_question['id']; ?>">
                            <input type="hidden" name="participant_id" value="<?php echo $participant_id; ?>">
                            <input type="hidden" name="room_code" value="<?php echo htmlspecialchars($room_code); ?>">
                            <input type="hidden" name="answer" id="selectedAnswer">
                            <input type="hidden" name="current_index" value="<?php echo $current_question_index; ?>">
                            <input type="hidden" name="answer_time" id="answerTime">
                            
                            <div class="form-actions" style="margin-top: 30px;">
                                <?php foreach ($options as $key => $option_text): ?>
                                    <?php if (!empty($option_text)): ?>
                                        <button type="button" class="btn btn-primary" onclick="selectOption('<?php echo $key; ?>')">
                                            选择 <?php echo $key; ?>
                                        </button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <button type="submit" class="btn btn-success" id="submitBtn" style="display:none;">提交答案</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <!-- 显示排行榜 -->
                        <div id="leaderboardContainer" style="margin-top: 30px;">
                            <h3 style="text-align: center; margin-bottom: 20px; color: #667eea;">📊 当前排行榜</h3>
                            <div id="leaderboard" style="background: #f8f9fa; border-radius: 10px; padding: 20px; max-height: 400px; overflow-y: auto;">
                                <div style="text-align: center; padding: 20px;">
                                    <div class="spinner"></div>
                                    <p>加载中...</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert <?php echo $is_correct ? 'alert-success' : 'alert-error'; ?>" style="margin-top: 20px;">
                            <?php if ($user_answer === 'TIMEOUT'): ?>
                                <strong>⏰ 超时未回答</strong>。正确答案是 <strong><?php echo $current_question['correct_answer']; ?></strong>
                            <?php elseif ($is_correct): ?>
                                <strong>✓ 回答正确！</strong>
                                <?php
                                // 获取回答时间
                                $stmt = $conn->prepare("SELECT answer_time FROM answers WHERE participant_id = ? AND question_id = ?");
                                $stmt->bind_param("ii", $participant_id, $current_question['id']);
                                $stmt->execute();
                                $time_result = $stmt->get_result()->fetch_assoc();
                                $stmt->close();
                                $user_answer_time = $time_result['answer_time'] ?? null;
                                if ($user_answer_time !== null) {
                                    echo "<br>用时: " . number_format($user_answer_time, 2) . " 秒";
                                }
                                ?>
                            <?php else: ?>
                                <strong>✗ 回答错误</strong>。正确答案是 <strong><?php echo $current_question['correct_answer']; ?></strong>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions" style="margin-top: 20px; justify-content: center;">
                            <?php if ($current_question_index < count($all_questions) - 1): ?>
                                <button type="button" id="nextQuestionBtn" class="btn btn-primary" onclick="goToNextQuestion()" style="display: none;">
                                    下一题 (<span id="nextCountdown">5</span>)
                                </button>
                            <?php else: ?>
                                <div class="alert alert-success">
                                    <p><strong>✅ 您已完成所有题目！</strong></p>
                                    <p>等待其他参与者完成后，游戏将自动结束...</p>
                                </div>
                                <script>
                                    // 如果答完最后一题，每2秒检查一次游戏状态
                                    setInterval(function() {
                                        fetch('api/check_game_completion.php?code=<?php echo urlencode($room_code); ?>')
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data.success && data.finished) {
                                                    location.reload();
                                                }
                                            })
                                            .catch(error => console.error('检查失败:', error));
                                    }, 2000);
                                </script>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        let timerInterval = null;
        let startTime = null;
        let timeRemaining = <?php echo $answered ? 0 : $time_limit; ?>;
        const timeLimit = <?php echo $time_limit; ?>;
        let timerExpired = false;
        
        function selectOption(option) {
            document.getElementById('selectedAnswer').value = option;
            const submitBtn = document.getElementById('submitBtn');
            if (submitBtn) {
                submitBtn.style.display = 'inline-block';
            }
            
            // 移除之前的选中状态
            document.querySelectorAll('.option').forEach(el => {
                el.classList.remove('selected');
            });
            
            // 添加选中状态
            const selectedOption = document.querySelector(`.option[data-option="${option}"]`);
            if (selectedOption) {
                selectedOption.classList.add('selected');
            }
        }
        
        // 兼容旧函数名
        function selectAnswer(option) {
            selectOption(option);
        }
        
        // 倒计时功能
        <?php if (!$answered): ?>
        function startTimer() {
            startTime = Date.now();
            timeRemaining = timeLimit;
            timerExpired = false;
            
            const timerValue = document.getElementById('timerValue');
            const timerBarFill = document.getElementById('timerBarFill');
            
            timerInterval = setInterval(function() {
                const elapsed = (Date.now() - startTime) / 1000;
                timeRemaining = Math.max(0, timeLimit - elapsed);
                
                if (timerValue) {
                    timerValue.textContent = Math.ceil(timeRemaining);
                }
                
                if (timerBarFill) {
                    const percentage = (timeRemaining / timeLimit) * 100;
                    timerBarFill.style.width = percentage + '%';
                    
                    // 根据剩余时间改变颜色
                    if (timeRemaining <= 5) {
                        timerBarFill.style.background = '#dc3545';
                        timerValue.style.color = '#dc3545';
                    } else if (timeRemaining <= 10) {
                        timerBarFill.style.background = '#ffc107';
                        timerValue.style.color = '#ffc107';
                    } else {
                        timerBarFill.style.background = 'linear-gradient(90deg, #667eea 0%, #764ba2 100%)';
                        timerValue.style.color = '#667eea';
                    }
                }
                
                if (timeRemaining <= 0 && !timerExpired) {
                    timerExpired = true;
                    clearInterval(timerInterval);
                    handleTimeUp();
                }
            }, 100);
        }
        
        function handleTimeUp() {
            // 防止重复执行
            if (timerExpired) return;
            timerExpired = true;
            
            // 停止计时器
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }
            
            // 记录时间（使用时间限制作为超时时间）
            const elapsed = timeLimit;
            const answerTimeInput = document.getElementById('answerTime');
            if (answerTimeInput) {
                answerTimeInput.value = elapsed;
            }
            
            const selectedAnswer = document.getElementById('selectedAnswer').value;
            
            // 如果有选择答案，自动提交
            if (selectedAnswer) {
                // 禁用表单提交按钮，防止重复提交
                const submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = '提交中...';
                }
                
                // 提交表单
                const answerForm = document.getElementById('answerForm');
                if (answerForm) {
                    answerForm.submit();
                }
            } else {
                // 没有选择答案，提交超时标记
                const answerInput = document.getElementById('selectedAnswer');
                if (answerInput) {
                    answerInput.value = ''; // 空值，后端会处理为TIMEOUT
                }
                
                // 显示提示信息
                const timerContainer = document.getElementById('timerContainer');
                if (timerContainer) {
                    timerContainer.innerHTML = '<div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 10px; color: #721c24;"><strong>⏰ 时间到！</strong><br>未能在规定时间内回答此题，将标记为未回答。</div>';
                }
                
                // 禁用所有选项按钮
                document.querySelectorAll('.option').forEach(option => {
                    option.style.pointerEvents = 'none';
                    option.style.opacity = '0.6';
                });
                
                // 禁用提交按钮
                const submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.style.display = 'none';
                }
                
                // 提交表单（标记为超时）
                const answerForm = document.getElementById('answerForm');
                if (answerForm) {
                    // 标记为已提交，防止重复
                    answerForm.dataset.submitted = 'true';
                    answerForm.submit();
                }
            }
        }
        
        // 页面加载时启动计时器
        document.addEventListener('DOMContentLoaded', function() {
            startTimer();
        });
        <?php endif; ?>
        
        // 提交答案时记录时间
        const answerForm = document.getElementById('answerForm');
        if (answerForm) {
            answerForm.addEventListener('submit', function(e) {
                // 防止重复提交
                if (this.dataset.submitted === 'true') {
                    e.preventDefault();
                    return false;
                }
                
                // 标记为已提交
                this.dataset.submitted = 'true';
                
                // 记录时间
                if (startTime && !timerExpired) {
                    const elapsed = (Date.now() - startTime) / 1000;
                    const answerTimeInput = document.getElementById('answerTime');
                    if (answerTimeInput) {
                        answerTimeInput.value = elapsed;
                    }
                    
                    // 停止计时器
                    if (timerInterval) {
                        clearInterval(timerInterval);
                        timerInterval = null;
                    }
                }
                
                // 禁用提交按钮
                const submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = '提交中...';
                }
                
                // 禁用所有选项，防止再次选择
                document.querySelectorAll('.option').forEach(option => {
                    option.style.pointerEvents = 'none';
                });
            });
        }
        
        // 加载排行榜
        function loadLeaderboard() {
            const leaderboardDiv = document.getElementById('leaderboard');
            if (!leaderboardDiv) return;
            
            fetch('api/get_leaderboard.php?code=<?php echo urlencode($room_code); ?>&question_id=<?php echo $current_question['id']; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '';
                        
                        if (data.question_stats && data.question_stats.length > 0) {
                            html += '<div style="margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #ddd;">';
                            html += '<strong>本题回答情况：</strong>';
                            html += '</div>';
                            
                            data.question_stats.forEach((stat, index) => {
                                const isCurrentUser = stat.participant_id == <?php echo $participant_id; ?>;
                                let rowClass = isCurrentUser ? 'background: #e3f2fd;' : '';
                                
                                html += '<div style="padding: 12px; margin-bottom: 8px; border-radius: 8px; ' + rowClass + ' display: flex; justify-content: space-between; align-items: center;">';
                                html += '<div style="display: flex; align-items: center; gap: 10px;">';
                                
                                if (stat.answered) {
                                    if (stat.is_correct) {
                                        html += '<span style="color: #28a745; font-weight: bold;">✓</span>';
                                    } else {
                                        html += '<span style="color: #dc3545; font-weight: bold;">✗</span>';
                                    }
                                    if (stat.answer_time !== null) {
                                        html += '<span style="font-weight: 600;">' + escapeHtml(stat.username) + '</span>';
                                        html += '<span style="color: #666; font-size: 0.9em;">(' + stat.answer_time.toFixed(2) + '秒)</span>';
                                    }
                                } else {
                                    html += '<span style="color: #999;">⏳ ' + escapeHtml(stat.username) + ' (未回答)</span>';
                                }
                                
                                html += '</div>';
                                html += '</div>';
                            });
                        }
                        
                        html += '<div style="margin-top: 20px; padding-top: 15px; border-top: 2px solid #ddd;">';
                        html += '<strong>总排行榜：</strong>';
                        html += '</div>';
                        
                        data.participants.forEach((participant, index) => {
                            const isCurrentUser = participant.id == <?php echo $participant_id; ?>;
                            let rankIcon = '';
                            if (participant.rank === 1) rankIcon = '🥇';
                            else if (participant.rank === 2) rankIcon = '🥈';
                            else if (participant.rank === 3) rankIcon = '🥉';
                            else rankIcon = '#' + participant.rank;
                            
                            let rowClass = isCurrentUser ? 'background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); font-weight: bold;' : '';
                            
                            html += '<div style="padding: 12px; margin-bottom: 8px; border-radius: 8px; ' + rowClass + ' display: flex; justify-content: space-between; align-items: center;">';
                            html += '<div style="display: flex; align-items: center; gap: 10px;">';
                            html += '<span style="font-size: 1.2em; min-width: 40px;">' + rankIcon + '</span>';
                            html += '<span>' + escapeHtml(participant.username) + '</span>';
                            html += '</div>';
                            html += '<span style="font-weight: 600; color: #667eea;">' + participant.score.toFixed(1) + ' 分</span>';
                            html += '</div>';
                        });
                        
                        leaderboardDiv.innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('加载排行榜失败:', error);
                    leaderboardDiv.innerHTML = '<div style="text-align: center; color: #dc3545;">加载排行榜失败</div>';
                });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // 跳转到下一题
        function goToNextQuestion() {
            window.location.href = 'quiz.php?q=<?php echo $current_question_index + 1; ?>';
        }
        
        // 如果已回答，加载排行榜并显示倒计时
        <?php if ($answered): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // 加载排行榜
            loadLeaderboard();
            
            // 检查是否是最后一题
            const isLastQuestion = <?php echo $current_question_index; ?> >= <?php echo count($all_questions) - 1; ?>;
            
            if (!isLastQuestion) {
                // 不是最后一题，显示倒计时并自动跳转
                let countdown = 5; // 增加到5秒，给用户更多时间查看排行榜
                const nextBtn = document.getElementById('nextQuestionBtn');
                const countdownSpan = document.getElementById('nextCountdown');
                
                if (nextBtn) {
                    nextBtn.style.display = 'inline-block';
                    
                    // 更新倒计时显示
                    if (countdownSpan) {
                        countdownSpan.textContent = countdown;
                    }
                    
                    const countdownInterval = setInterval(function() {
                        countdown--;
                        if (countdownSpan) {
                            countdownSpan.textContent = countdown;
                        }
                        
                        if (countdown <= 0) {
                            clearInterval(countdownInterval);
                            goToNextQuestion();
                        }
                    }, 1000);
                }
            }
            // 如果是最后一题，不自动跳转，等待游戏结束
        });
        <?php endif; ?>
    </script>
</body>
</html>

