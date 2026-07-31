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
<html lang="<?php echo html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('quiz_title', $room['title'])); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
</head>
<body>
    <div class="container">
        <h1>🎮 <?php echo htmlspecialchars(__('app_name_game')); ?></h1>
        
        <div class="navbar">
            <div>
                <strong><?php echo htmlspecialchars($room['title']); ?></strong> - 
                <strong><?php echo htmlspecialchars($_SESSION['participant_username']); ?></strong>
            </div>
            <div>
                <?php echo __('score', '<strong>' . htmlspecialchars((string)$score) . '</strong>'); ?>
                <?php echo lang_switcher_html(); ?>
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
            <?php
            $stmt = $conn->prepare("SELECT id, username, joined_at FROM participants WHERE room_id = ? ORDER BY joined_at ASC, id ASC");
            $stmt->bind_param("i", $room_id);
            $stmt->execute();
            $waiting_participants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            ?>
            <div class="card waiting-room">
                <h2><?php echo htmlspecialchars(__('waiting_start')); ?></h2>
                <div class="spinner"></div>
                <p><?php echo htmlspecialchars(__('host_preparing')); ?></p>
                <p class="waiting-joined-as"><?php echo htmlspecialchars(__('joined_as', $_SESSION['participant_username'])); ?></p>

                <div class="waiting-players" id="waitingPlayersPanel">
                    <div class="waiting-players-header">
                        <strong><?php echo htmlspecialchars(__('waiting_players')); ?></strong>
                        <span id="waitingPlayerCount"><?php echo htmlspecialchars(__('players_online', count($waiting_participants))); ?></span>
                    </div>
                    <div class="waiting-players-list" id="waitingPlayersList">
                        <?php foreach ($waiting_participants as $i => $p): ?>
                            <?php $is_self = ((int)$p['id'] === (int)$participant_id); ?>
                            <div class="waiting-player-item<?php echo $is_self ? ' is-self' : ''; ?>" data-id="<?php echo (int)$p['id']; ?>">
                                <div class="waiting-player-left">
                                    <span class="waiting-player-index">#<?php echo $i + 1; ?></span>
                                    <span class="waiting-player-name"><?php echo htmlspecialchars($p['username']); ?></span>
                                    <?php if ($is_self): ?>
                                        <span class="waiting-you-badge"><?php echo htmlspecialchars(__('you_badge')); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="waiting-player-status"><?php echo htmlspecialchars(__('player_status_waiting')); ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($waiting_participants)): ?>
                            <p class="waiting-empty"><?php echo htmlspecialchars(__('no_participants')); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions" style="margin-top: 24px; justify-content: center;">
                    <a href="api/exit_room.php" class="btn btn-secondary" onclick="return confirm(<?php echo htmlspecialchars(json_encode(__('confirm_exit_room')), ENT_QUOTES); ?>);">
                        🚪 <?php echo htmlspecialchars(__('exit_room')); ?>
                    </a>
                </div>
            </div>
            <script>
            (function () {
                const I18N_WAIT = {
                    playersOnline: <?php echo json_encode(__('players_online')); ?>,
                    youBadge: <?php echo json_encode(__('you_badge')); ?>,
                    statusWaiting: <?php echo json_encode(__('player_status_waiting')); ?>,
                    noParticipants: <?php echo json_encode(__('no_participants')); ?>
                };
                const selfId = <?php echo (int)$participant_id; ?>;

                function formatOnline(n) {
                    return String(I18N_WAIT.playersOnline).replace('%d', n);
                }

                function escapeHtml(text) {
                    const div = document.createElement('div');
                    div.textContent = text;
                    return div.innerHTML;
                }

                function renderPlayers(participants) {
                    const list = document.getElementById('waitingPlayersList');
                    const countEl = document.getElementById('waitingPlayerCount');
                    if (!list || !countEl) return;

                    countEl.textContent = formatOnline(participants.length);

                    if (!participants.length) {
                        list.innerHTML = '<p class="waiting-empty">' + escapeHtml(I18N_WAIT.noParticipants) + '</p>';
                        return;
                    }

                    list.innerHTML = participants.map(function (p, i) {
                        const isSelf = p.id === selfId || p.is_self;
                        return (
                            '<div class="waiting-player-item' + (isSelf ? ' is-self' : '') + '" data-id="' + p.id + '">' +
                                '<div class="waiting-player-left">' +
                                    '<span class="waiting-player-index">#' + (i + 1) + '</span>' +
                                    '<span class="waiting-player-name">' + escapeHtml(p.username) + '</span>' +
                                    (isSelf ? '<span class="waiting-you-badge">' + escapeHtml(I18N_WAIT.youBadge) + '</span>' : '') +
                                '</div>' +
                                '<span class="waiting-player-status">' + escapeHtml(I18N_WAIT.statusWaiting) + '</span>' +
                            '</div>'
                        );
                    }).join('');
                }

                function pollWaitingRoom() {
                    fetch('api/get_waiting_participants.php')
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (!data.success) return;
                            if (data.room_status !== 'waiting') {
                                location.reload();
                                return;
                            }
                            renderPlayers(data.participants || []);
                        })
                        .catch(function () { /* ignore transient errors */ });
                }

                pollWaitingRoom();
                setInterval(pollWaitingRoom, 2000);
            })();
            </script>
        <?php elseif ($room['status'] === 'finished' || ($all_questions_answered && count($all_questions) > 0)): ?>
            <div class="card">
                <h2><?php echo htmlspecialchars(__('game_over')); ?></h2>
                <div class="score-board">
                    <h3><?php echo htmlspecialchars(__('final_score', $score)); ?></h3>
                    <p><?php echo htmlspecialchars(__('total_questions', count($all_questions))); ?></p>
                    <p><?php echo htmlspecialchars(__('accuracy', count($all_questions) > 0 ? round(($score / count($all_questions)) * 100, 2) : 0)); ?></p>
                    <?php if ($all_questions_answered && $room['status'] !== 'finished'): ?>
                        <div class="alert alert-info" style="margin-top: 15px;">
                            <p><?php echo htmlspecialchars(__('you_finished_waiting')); ?></p>
                        </div>
                        <script>
                            // 每2秒检查一次游戏状态
                            setInterval(function() {
                                location.reload();
                            }, 2000);
                        </script>
                    <?php endif; ?>
                    
                    <div class="form-actions" style="margin-top: 20px; justify-content: center;">
                        <a href="api/exit_room.php" class="btn btn-secondary" onclick="return confirm(I18N.confirmExitRoom);">
                            🚪 <?php echo htmlspecialchars(__('exit_room')); ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php elseif ($current_question): ?>
            <div class="quiz-container">
                <div class="question-card">
                    <div class="question-number">
                        <?php echo htmlspecialchars(__('question_of', $current_question_index + 1, count($all_questions))); ?>
                    </div>
                    
                    <?php if (!$answered): ?>
                        <div id="timerContainer" style="text-align: center; margin: 20px 0;">
                            <div id="timer" style="font-size: 2.5em; font-weight: bold; color: #ff6b9d; margin-bottom: 10px;">
                                <span id="timerValue"><?php echo $time_limit; ?></span>
                                <span style="font-size: 0.5em;"><?php echo htmlspecialchars(__('sec')); ?></span>
                            </div>
                            <div id="timerBar" style="width: 100%; height: 8px; background: #e0e0e0; border-radius: 4px; overflow: hidden;">
                                <div id="timerBarFill" style="width: 100%; height: 100%; background: linear-gradient(90deg, #ff6b9d 0%, #4a9fe8 100%); transition: width 0.1s linear;"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="question-text">
                        <?php echo htmlspecialchars($current_question['question_text']); ?>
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
                                <button type="submit" class="btn btn-success" id="submitBtn" style="display:none;"><?php echo htmlspecialchars(__('submit_answer')); ?></button>
                            </div>
                        </form>
                    <?php else: ?>
                        <!-- 显示排行榜 -->
                        <div id="leaderboardContainer" style="margin-top: 30px;">
                            <h3 style="text-align: center; margin-bottom: 20px; color: #ff6b9d;">📊 <?php echo htmlspecialchars(__('current_leaderboard')); ?></h3>
                            <div id="leaderboard" style="background: #f8f9fa; border-radius: 10px; padding: 20px; max-height: 400px; overflow-y: auto;">
                                <div style="text-align: center; padding: 20px;">
                                    <div class="spinner"></div>
                                    <p><?php echo htmlspecialchars(__('loading')); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert <?php echo $is_correct ? 'alert-success' : 'alert-error'; ?>" style="margin-top: 20px;">
                            <?php if ($user_answer === 'TIMEOUT'): ?>
                                <strong>⏰ <?php echo htmlspecialchars(__('timeout_no_answer', $current_question['correct_answer'])); ?></strong>
                            <?php elseif ($is_correct): ?>
                                <strong>✓ <?php echo htmlspecialchars(__('answer_correct')); ?></strong>
                                <?php
                                // 获取回答时间
                                $stmt = $conn->prepare("SELECT answer_time FROM answers WHERE participant_id = ? AND question_id = ?");
                                $stmt->bind_param("ii", $participant_id, $current_question['id']);
                                $stmt->execute();
                                $time_result = $stmt->get_result()->fetch_assoc();
                                $stmt->close();
                                $user_answer_time = $time_result['answer_time'] ?? null;
                                if ($user_answer_time !== null) {
                                    echo '<br>' . htmlspecialchars(__('time_used', number_format($user_answer_time, 2)));
                                }
                                ?>
                            <?php else: ?>
                                <strong>✗ <?php echo htmlspecialchars(__('answer_wrong', $current_question['correct_answer'])); ?></strong>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions" style="margin-top: 20px; justify-content: center;">
                            <?php if ($current_question_index < count($all_questions) - 1): ?>
                                <button type="button" id="nextQuestionBtn" class="btn btn-primary" onclick="goToNextQuestion()" style="display: none;">
                                    <?php echo str_replace('%s', '<span id="nextCountdown">5</span>', __('next_question')); ?>
                                </button>
                            <?php else: ?>
                                <div class="alert alert-success">
                                    <p><strong>✅ <?php echo htmlspecialchars(__('you_completed_all')); ?></strong></p>
                                    <p><?php echo htmlspecialchars(__('waiting_others_end')); ?></p>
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
                                            .catch(error => console.error('Check failed:', error));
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
        const I18N = {
            confirmExitRoom: <?php echo json_encode(__('confirm_exit_room')); ?>,
            submitting: <?php echo json_encode(__('submitting')); ?>,
            timeUp: <?php echo json_encode(__('time_up')); ?>,
            timeUpNoAnswer: <?php echo json_encode(__('time_up_no_answer')); ?>,
            thisQuestionStats: <?php echo json_encode(__('this_question_stats')); ?>,
            notAnswered: <?php echo json_encode(__('not_answered')); ?>,
            overallLeaderboard: <?php echo json_encode(__('overall_leaderboard')); ?>,
            points: <?php echo json_encode(__('points')); ?>,
            loadLeaderboardFailed: <?php echo json_encode(__('load_leaderboard_failed')); ?>,
            sec: <?php echo json_encode(__('sec')); ?>
        };

        function i18nFormat(template, value) {
            return String(template).replace('%d', value).replace('%s', value);
        }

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
                        timerBarFill.style.background = 'linear-gradient(90deg, #ff6b9d 0%, #4a9fe8 100%)';
                        timerValue.style.color = '#ff6b9d';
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
                    submitBtn.textContent = I18N.submitting;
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
                    timerContainer.innerHTML = '<div style="text-align: center; padding: 20px; background: #f8d7da; border-radius: 10px; color: #721c24;"><strong>⏰ ' + I18N.timeUp + '</strong><br>' + I18N.timeUpNoAnswer + '</div>';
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
                    submitBtn.textContent = I18N.submitting;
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
            
            fetch('api/get_leaderboard.php?code=<?php echo urlencode($room_code); ?>&question_id=<?php echo $current_question ? (int)$current_question['id'] : 0; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '';
                        
                        if (data.question_stats && data.question_stats.length > 0) {
                            html += '<div style="margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #ddd;">';
                            html += '<strong>' + I18N.thisQuestionStats + '</strong>';
                            html += '</div>';
                            
                            data.question_stats.forEach((stat, index) => {
                                const isCurrentUser = stat.participant_id == <?php echo $participant_id; ?>;
                                let rowClass = isCurrentUser ? 'background: #e8f4ff;' : '';
                                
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
                                        html += '<span style="color: #666; font-size: 0.9em;">(' + stat.answer_time.toFixed(2) + I18N.sec + ')</span>';
                                    }
                                } else {
                                    html += '<span style="color: #999;">⏳ ' + escapeHtml(stat.username) + ' (' + I18N.notAnswered + ')</span>';
                                }
                                
                                html += '</div>';
                                html += '</div>';
                            });
                        }
                        
                        html += '<div style="margin-top: 20px; padding-top: 15px; border-top: 2px solid #ddd;">';
                        html += '<strong>' + I18N.overallLeaderboard + '</strong>';
                        html += '</div>';
                        
                        data.participants.forEach((participant, index) => {
                            const isCurrentUser = participant.id == <?php echo $participant_id; ?>;
                            let rankIcon = '';
                            if (participant.rank === 1) rankIcon = '🥇';
                            else if (participant.rank === 2) rankIcon = '🥈';
                            else if (participant.rank === 3) rankIcon = '🥉';
                            else rankIcon = '#' + participant.rank;
                            
                            let rowClass = isCurrentUser ? 'background: linear-gradient(135deg, #e8f4ff 0%, #b8dcff 100%); font-weight: bold;' : '';
                            
                            html += '<div style="padding: 12px; margin-bottom: 8px; border-radius: 8px; ' + rowClass + ' display: flex; justify-content: space-between; align-items: center;">';
                            html += '<div style="display: flex; align-items: center; gap: 10px;">';
                            html += '<span style="font-size: 1.2em; min-width: 40px;">' + rankIcon + '</span>';
                            html += '<span>' + escapeHtml(participant.username) + '</span>';
                            html += '</div>';
                            html += '<span style="font-weight: 600; color: #ff6b9d;">' + i18nFormat(I18N.points, participant.score.toFixed(1)) + '</span>';
                            html += '</div>';
                        });
                        
                        leaderboardDiv.innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Failed to load leaderboard:', error);
                    leaderboardDiv.innerHTML = '<div style="text-align: center; color: #dc3545;">' + I18N.loadLeaderboardFailed + '</div>';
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
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
