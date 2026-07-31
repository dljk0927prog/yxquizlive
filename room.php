<?php
require_once 'config.php';

// 检查登录状态
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$room_code = sanitizeRoomCode($_GET['code'] ?? '');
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

// 生成二维码URL（只使用干净的 6 位房间号）
$join_url = getSiteUrl() . '/join.php?code=' . urlencode($room['room_code']);
$qr_api_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($join_url);

$status_text = [
    'waiting' => __('status_waiting'),
    'active' => __('status_active'),
    'finished' => __('status_finished')
];
?>
<!DOCTYPE html>
<html lang="<?php echo html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('room_manage_title', $room['title'])); ?></title>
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
                <a href="index.php"><?php echo htmlspecialchars(__('nav_my_rooms')); ?></a>
                <a href="create_room.php"><?php echo htmlspecialchars(__('nav_create_room')); ?></a>
                <a href="javascript:void(0)" onclick="showJoinRoomModal()"><?php echo htmlspecialchars(__('nav_join_room')); ?></a>
                <a href="manual.php"><?php echo htmlspecialchars(__('nav_manual')); ?></a>
                <?php echo lang_switcher_html(); ?>
                <a href="logout.php"><?php echo htmlspecialchars(__('nav_logout')); ?></a>
            </div>
        </div>
        
        <div class="card">
            <h2><?php echo htmlspecialchars($room['title']); ?></h2>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars(flash_msg($_GET['success'])); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars(flash_msg($_GET['error'])); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars(flash_msg($_GET['message'])); ?></div>
            <?php endif; ?>
            
            <div class="room-code">
                <div class="room-code-caption"><?php echo htmlspecialchars(__('room_code')); ?></div>
                <div class="room-code-value" id="roomCodeValue"><?php echo htmlspecialchars($room['room_code']); ?></div>
            </div>
            
            <?php if ($room['status'] === 'waiting'): ?>
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 15px 0;">
                    <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 1.2em;">⚙️ <?php echo htmlspecialchars(__('room_settings')); ?></h3>
                    <form method="POST" action="api/update_room_settings.php" id="roomSettingsForm" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <input type="hidden" name="room_code" value="<?php echo htmlspecialchars($room_code); ?>">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 600;">
                            <span>⏱️</span>
                            <span><?php echo htmlspecialchars(__('time_limit_per_question')); ?></span>
                            <input type="number" name="question_time_limit" 
                                   value="<?php echo isset($room['question_time_limit']) && $room['question_time_limit'] > 0 ? (int)$room['question_time_limit'] : 30; ?>" 
                                   min="5" max="300" 
                                   style="width: 80px; padding: 8px; border: 2px solid #ddd; border-radius: 6px; text-align: center;"
                                   required>
                            <span><?php echo htmlspecialchars(__('seconds')); ?></span>
                        </label>
                        <button type="submit" class="btn btn-primary" style="font-size: 14px; padding: 8px 20px;">
                            💾 <?php echo htmlspecialchars(__('save_settings')); ?>
                        </button>
                    </form>
                    <p style="margin-top: 10px; color: #666; font-size: 0.9em;">
                        💡 <?php echo htmlspecialchars(__('time_limit_hint')); ?>
                    </p>
                </div>
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin: 15px 0;">
                    <p style="margin: 0; color: #666;">
                        <strong>⏱️ <?php echo htmlspecialchars(__('time_limit_display', isset($room['question_time_limit']) && $room['question_time_limit'] > 0 ? (int)$room['question_time_limit'] : 30)); ?></strong>
                    </p>
                </div>
            <?php endif; ?>
            
            <div style="display: flex; align-items: center; gap: 15px; margin: 15px 0; flex-wrap: wrap;">
                <span class="room-status status-<?php echo $room['status']; ?>">
                    <?php echo htmlspecialchars($status_text[$room['status']] ?? $room['status']); ?>
                </span>
                <a href="api/dissolve_room.php?code=<?php echo urlencode($room_code); ?>" 
                   class="btn btn-danger" 
                   onclick="return confirmDissolveRoom();"
                   style="font-size: 14px; padding: 8px 15px;">
                    🗑️ <?php echo htmlspecialchars(__('dissolve_room')); ?>
                </a>
                <?php if ($room['status'] === 'active'): ?>
                    <a href="api/manual_finish_room.php?code=<?php echo urlencode($room_code); ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm(I18N.confirmManualFinish);"
                       style="font-size: 14px; padding: 8px 15px;">
                        🏁 <?php echo htmlspecialchars(__('manual_finish')); ?>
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
                            <strong><?php echo htmlspecialchars(__('answer_progress')); ?></strong>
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
                                    ✓ <?php echo htmlspecialchars(__('all_completed_hint')); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php } ?>
                <?php endif; ?>
            </div>
            
            <div class="qr-code">
                <h3><?php echo htmlspecialchars(__('share_qr')); ?></h3>
                <img src="<?php echo $qr_api_url; ?>" alt="<?php echo htmlspecialchars(__('qr_alt')); ?>">
                <p><?php echo htmlspecialchars(__('room_code')); ?>: <strong id="shareRoomCode"><?php echo htmlspecialchars($room['room_code']); ?></strong></p>
                <p><?php echo htmlspecialchars(__('join_link')); ?> <a href="<?php echo htmlspecialchars($join_url); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($join_url); ?></a></p>
            </div>
            
            <?php if ($room['status'] === 'finished'): ?>
                <div class="card" style="background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%); color: white; margin-bottom: 20px;">
                    <h2 style="color: white; text-align: center;">🏆 <?php echo htmlspecialchars(__('game_ended')); ?></h2>
                    <p style="text-align: center; font-size: 1.1em; margin-top: 10px;"><?php echo htmlspecialchars(__('all_participants_done')); ?></p>
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="button" onclick="showResetOptions()" class="btn" style="background: white; color: #ff6b9d; border: none; padding: 12px 30px; font-size: 16px; border-radius: 8px; cursor: pointer; font-weight: bold;">
                            🔄 <?php echo htmlspecialchars(__('reset_room')); ?>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- 重置选项对话框（始终存在，便于JavaScript访问） -->
            <div id="resetModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div class="card" style="max-width: 500px; margin: auto; position: relative; top: 50%; transform: translateY(-50%);">
                    <h3><?php echo htmlspecialchars(__('reset_options')); ?></h3>
                    <p><?php echo htmlspecialchars(__('reset_choose')); ?></p>
                    <div style="margin: 20px 0;">
                        <div style="margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">
                                <input type="radio" name="resetType" value="soft" checked style="margin-right: 8px;">
                                <?php echo htmlspecialchars(__('reset_soft')); ?>
                            </label>
                            <p style="margin: 5px 0 0 25px; color: #666; font-size: 0.9em;">
                                <?php echo htmlspecialchars(__('reset_soft_desc')); ?>
                            </p>
                        </div>
                        <div style="padding: 15px; border: 2px solid #ddd; border-radius: 8px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: bold;">
                                <input type="radio" name="resetType" value="full" style="margin-right: 8px;">
                                <?php echo htmlspecialchars(__('reset_full')); ?>
                            </label>
                            <p style="margin: 5px 0 0 25px; color: #666; font-size: 0.9em;">
                                <?php echo htmlspecialchars(__('reset_full_desc')); ?>
                            </p>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button onclick="hideResetOptions()" class="btn btn-secondary"><?php echo htmlspecialchars(__('cancel')); ?></button>
                        <button onclick="confirmReset()" class="btn btn-primary"><?php echo htmlspecialchars(__('confirm_reset')); ?></button>
                    </div>
                </div>
            </div>
            
            <div class="participants-list" id="participantsList">
                <h3>
                    <?php if ($room['status'] === 'finished'): ?>
                        🏆 <?php echo htmlspecialchars(__('final_ranking')); ?> (<span id="participantCount"><?php echo count($participants); ?></span>)
                    <?php else: ?>
                        <?php echo htmlspecialchars(__('participants_list')); ?> (<span id="participantCount"><?php echo count($participants); ?></span>)
                    <?php endif; ?>
                    <span id="updateIndicator" style="font-size: 0.6em; color: #999; margin-left: 10px;"></span>
                </h3>
                <div id="participantsContent">
                    <?php if (empty($participants)): ?>
                        <p><?php echo htmlspecialchars(__('no_participants')); ?></p>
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
                                <span class="participant-score"><?php echo __('score_label', '<strong>' . htmlspecialchars((string)$participant['score']) . '</strong>'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2><?php echo htmlspecialchars(__('question_management')); ?></h2>
            
            <?php if ($room['status'] !== 'waiting'): ?>
                <div class="alert alert-warning" style="margin-bottom: 20px; background: #fff3cd; border-color: #ffc107; color: #856404;">
                    <p style="margin-bottom: 10px;"><strong>⚠️ <?php echo htmlspecialchars(__('cannot_manage_questions')); ?></strong></p>
                    <p><?php echo htmlspecialchars(__('cannot_manage_questions_desc', $status_text[$room['status']] ?? $room['status'])); ?></p>
                    <?php if ($room['status'] === 'finished'): ?>
                        <p style="margin-top: 10px;">
                            <strong><?php echo htmlspecialchars(__('solution_reset')); ?></strong>
                        </p>
                    <?php else: ?>
                        <p style="margin-top: 10px;"><?php echo htmlspecialchars(__('wait_then_reset')); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($room['status'] === 'waiting'): ?>
                <div class="question-form-container">
                    <form method="POST" action="api/add_question.php" class="question-form" id="questionForm">
                        <input type="hidden" name="room_code" value="<?php echo htmlspecialchars($room_code); ?>">
                        <input type="hidden" name="options_json" id="optionsJson">
                        <input type="hidden" name="correct_answer" id="correctAnswerInput">
                        <input type="hidden" name="question_id" id="editingQuestionId" value="">
                        
                        <div class="question-form-header">
                            <h3 id="questionFormTitle">➕ <?php echo htmlspecialchars(__('add_new_question')); ?></h3>
                        </div>
                        
                        <div class="question-form-body">
                            <div class="question-form-group">
                                <label>
                                    <span class="label-icon">❓</span>
                                    <?php echo htmlspecialchars(__('question_text')); ?>
                                </label>
                                <textarea name="question_text" id="questionText" rows="4" required placeholder="<?php echo htmlspecialchars(__('question_text_placeholder')); ?>"></textarea>
                            </div>
                            
                            <div class="options-container">
                                <div class="options-header">
                                    <label>
                                        <span class="label-icon">📋</span>
                                        <?php echo htmlspecialchars(__('option_settings')); ?>
                                    </label>
                                    <button type="button" class="btn-add-option" id="addOptionBtn" onclick="addOption()">
                                        <span>➕</span> <?php echo htmlspecialchars(__('add_option')); ?>
                                    </button>
                                </div>
                                <p class="options-hint"><?php echo htmlspecialchars(__('click_option_as_correct')); ?></p>
                                <div id="optionsList" class="options-list">
                                    <!-- Options added dynamically (default 2) -->
                                </div>
                            </div>
                        </div>
                        
                        <div class="question-form-footer">
                            <button type="button" class="btn btn-secondary" id="cancelEditBtn" hidden onclick="cancelEditQuestion()"><?php echo htmlspecialchars(__('cancel_edit')); ?></button>
                            <button type="button" class="btn btn-secondary" id="resetFormBtn" onclick="resetQuestionForm()"><?php echo htmlspecialchars(__('reset')); ?></button>
                            <button type="submit" class="btn btn-primary" id="saveQuestionBtn">
                                <span>💾</span> <span id="saveQuestionBtnLabel"><?php echo htmlspecialchars(__('save_question')); ?></span>
                            </button>
                        </div>
                        <div id="questionFormFeedback" class="question-form-feedback" hidden></div>
                    </form>
                </div>
            <?php endif; ?>
            
            <?php if ($room['status'] === 'waiting'): ?>
                <div id="questionsSection">
                    <div class="questions-header">
                        <h3>📝 <?php echo htmlspecialchars(__('question_list')); ?> (<span id="questionsCount"><?php echo count($questions); ?></span>)</h3>
                    </div>
                    <div id="questionsListContainer">
                        <?php if (empty($questions)): ?>
                            <div class="empty-state">
                                <div class="empty-icon">📚</div>
                                <p><?php echo htmlspecialchars(__('no_questions_yet')); ?></p>
                                <p class="empty-hint"><?php echo htmlspecialchars(__('add_questions_before_start')); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="questions-grid">
                                <?php foreach ($questions as $index => $question): ?>
                                    <?php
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
                                    <div class="question-card-display" data-question-id="<?php echo (int)$question['id']; ?>">
                                        <div class="question-card-header">
                                            <div class="question-badge"><?php echo htmlspecialchars(__('question_n', $index + 1)); ?></div>
                                            <div class="question-card-actions">
                                                <button type="button" class="btn-edit" title="<?php echo htmlspecialchars(__('edit')); ?>" onclick="editQuestion(<?php echo (int)$question['id']; ?>)">✏️</button>
                                                <button type="button" class="btn-delete" title="<?php echo htmlspecialchars(__('delete_question')); ?>" onclick="deleteQuestionAjax(<?php echo (int)$question['id']; ?>)">🗑️</button>
                                            </div>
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
                                                                <span class="correct-badge"><?php echo htmlspecialchars(__('correct_answer_badge')); ?></span>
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
                    </div>
                    <div class="form-actions" id="startGameActions" style="margin-top: 30px;<?php echo empty($questions) ? ' display:none;' : ''; ?>">
                        <a href="api/start_room.php?code=<?php echo urlencode($room_code); ?>" class="btn btn-success"><?php echo htmlspecialchars(__('start_game')); ?></a>
                    </div>
                </div>
            <?php elseif ($room['status'] === 'active' || $room['status'] === 'finished'): ?>
                <!-- 游戏进行中/结束时的题目和选项显示 -->
                <div class="questions-header">
                    <h3>📋 <?php echo htmlspecialchars(__('questions_and_options')); ?> (<span id="questionsCount"><?php echo count($questions); ?></span>)</h3>
                </div>
                <?php if (empty($questions)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📚</div>
                        <p><?php echo htmlspecialchars(__('no_questions')); ?></p>
                    </div>
                <?php else: ?>
                    <div class="questions-grid">
                        <?php foreach ($questions as $index => $question): ?>
                            <?php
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
                                    <div class="question-badge"><?php echo htmlspecialchars(__('question_n', $index + 1)); ?></div>
                                    <span class="correct-answer-badge"><?php echo htmlspecialchars(__('answer_colon', $question['correct_answer'])); ?></span>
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
                                                        <span class="correct-badge"><?php echo htmlspecialchars(__('correct_answer_badge')); ?></span>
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
        </div>
    </div>
    
    <script>
        const I18N = {
            alertMaxOptions: <?php echo json_encode(__('alert_max_options')); ?>,
            enterOptionN: <?php echo json_encode(__('enter_option_n')); ?>,
            alertMinOptions: <?php echo json_encode(__('alert_min_options')); ?>,
            correctMark: <?php echo json_encode(__('correct_mark_short')); ?>,
            optionN: <?php echo json_encode(__('option_n')); ?>,
            confirmResetForm: <?php echo json_encode(__('confirm_reset_form')); ?>,
            alertEnterQuestion: <?php echo json_encode(__('alert_enter_question')); ?>,
            alertSelectCorrect: <?php echo json_encode(__('alert_select_correct')); ?>,
            alertFillAllOptions: <?php echo json_encode(__('alert_fill_all_options')); ?>,
            updating: <?php echo json_encode(__('updating')); ?>,
            finalRanking: <?php echo json_encode(__('final_ranking')); ?>,
            noParticipants: <?php echo json_encode(__('no_participants')); ?>,
            scoreLabel: <?php echo json_encode(__('score_label')); ?>,
            updatedAt: <?php echo json_encode(__('updated_at')); ?>,
            updateFailed: <?php echo json_encode(__('update_failed')); ?>,
            allParticipantsDone: <?php echo json_encode(__('all_participants_done')); ?>,
            pleaseSelectResetType: <?php echo json_encode(__('please_select_reset_type')); ?>,
            confirmFullReset: <?php echo json_encode(__('confirm_full_reset')); ?>,
            confirmSoftReset: <?php echo json_encode(__('confirm_soft_reset')); ?>,
            confirmDissolve: <?php echo json_encode(__('confirm_dissolve')); ?>,
            confirmManualFinish: <?php echo json_encode(__('confirm_manual_finish')); ?>,
            confirmDeleteQuestion: <?php echo json_encode(__('confirm_delete_question')); ?>,
            msgTimeLimitRange: <?php echo json_encode(__('msg_time_limit_range')); ?>,
            msgSettingsFailed: <?php echo json_encode(__('msg_settings_failed')); ?>,
            saveQuestion: <?php echo json_encode(__('save_question')); ?>,
            saving: <?php echo json_encode(__('saving')); ?>,
            updateQuestion: <?php echo json_encode(__('update_question')); ?>,
            addNewQuestion: <?php echo json_encode(__('add_new_question')); ?>,
            editQuestionTitle: <?php echo json_encode(__('edit_question')); ?>,
            edit: <?php echo json_encode(__('edit')); ?>,
            questionN: <?php echo json_encode(__('question_n')); ?>,
            noQuestionsYet: <?php echo json_encode(__('no_questions_yet')); ?>,
            addQuestionsBeforeStart: <?php echo json_encode(__('add_questions_before_start')); ?>,
            correctAnswerBadge: <?php echo json_encode(__('correct_answer_badge')); ?>,
            deleteQuestion: <?php echo json_encode(__('delete_question')); ?>,
            errorNetwork: <?php echo json_encode(__('error_network')); ?>
        };

        const ROOM_CODE = <?php echo json_encode($room_code); ?>;
        let questionsCache = [];
        let editingQuestionId = null;

        function i18nFormat(template, value) {
            return String(template).replace('%d', value).replace('%s', value);
        }

        // Dynamic options + click-to-set correct answer
        let optionCounter = 0;
        let selectedCorrectKey = '';
        const optionLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        const MAX_OPTIONS = 10;
        const MIN_OPTIONS = 2;
        
        document.addEventListener('DOMContentLoaded', function() {
            initializeQuestionForm();
            if (document.getElementById('questionsListContainer')) {
                refreshQuestionsList().catch(function () {});
            }
        });
        
        function initializeQuestionForm() {
            if (!document.getElementById('optionsList')) return;
            selectedCorrectKey = '';
            const correctInput = document.getElementById('correctAnswerInput');
            if (correctInput) correctInput.value = '';
            for (let i = 0; i < MIN_OPTIONS; i++) {
                addOption();
            }
        }
        
        function addOption(initialValue, markCorrect) {
            const optionsList = document.getElementById('optionsList');
            if (!optionsList) return;

            if (optionCounter >= MAX_OPTIONS) {
                alert(i18nFormat(I18N.alertMaxOptions, MAX_OPTIONS));
                return;
            }
            
            const optionLetter = optionLetters[optionCounter];
            const optionDiv = document.createElement('div');
            optionDiv.className = 'option-item';
            optionDiv.dataset.optionKey = optionLetter;
            optionDiv.setAttribute('role', 'button');
            optionDiv.setAttribute('tabindex', '0');
            optionDiv.title = I18N.alertSelectCorrect;
            const safeValue = initialValue == null ? '' : String(initialValue);
            optionDiv.innerHTML = `
                <div class="option-input-wrapper">
                    <span class="option-label-badge">${optionLetter}</span>
                    <input type="text" class="option-input" placeholder="${i18nFormat(I18N.enterOptionN, optionLetter)}" required value="">
                    <span class="option-correct-tag" hidden>✓ ${I18N.correctMark}</span>
                    ${optionCounter >= MIN_OPTIONS ? '<button type="button" class="btn-remove-option" onclick="removeOption(this)" title="✕">✕</button>' : ''}
                </div>
            `;
            const input = optionDiv.querySelector('.option-input');
            input.value = safeValue;

            optionDiv.addEventListener('click', function (e) {
                if (e.target.closest('.btn-remove-option')) return;
                if (e.target.closest('.option-input')) return;
                selectCorrectOption(optionDiv.dataset.optionKey, true);
            });
            optionDiv.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    if (e.target.classList.contains('option-input')) return;
                    e.preventDefault();
                    selectCorrectOption(optionDiv.dataset.optionKey, true);
                }
            });
            input.addEventListener('focus', function () {
                if (selectedCorrectKey !== optionDiv.dataset.optionKey) {
                    selectCorrectOption(optionDiv.dataset.optionKey, false);
                }
            });
            
            optionsList.appendChild(optionDiv);
            optionCounter++;

            if (markCorrect) {
                selectCorrectOption(optionLetter, false);
            }
        }

        function selectCorrectOption(optionKey, allowToggle) {
            if (allowToggle && optionKey && selectedCorrectKey === optionKey) {
                selectedCorrectKey = '';
            } else {
                selectedCorrectKey = optionKey || '';
            }

            const correctInput = document.getElementById('correctAnswerInput');
            if (correctInput) correctInput.value = selectedCorrectKey;

            document.querySelectorAll('.option-item').forEach(function (item) {
                const isCorrect = item.dataset.optionKey === selectedCorrectKey && selectedCorrectKey !== '';
                item.classList.toggle('is-correct', isCorrect);
                const tag = item.querySelector('.option-correct-tag');
                if (tag) tag.hidden = !isCorrect;
            });
        }
        
        function removeOption(btn) {
            if (optionCounter <= MIN_OPTIONS) {
                alert(i18nFormat(I18N.alertMinOptions, MIN_OPTIONS));
                return;
            }

            const item = btn.closest('.option-item');
            const removedKey = item ? item.dataset.optionKey : '';
            item.remove();
            optionCounter--;
            updateOptionLabels();

            if (removedKey && selectedCorrectKey === removedKey) {
                selectedCorrectKey = '';
                const correctInput = document.getElementById('correctAnswerInput');
                if (correctInput) correctInput.value = '';
            } else if (selectedCorrectKey) {
                // Keep highlight after relabel (keys may have shifted)
                const stillExists = Array.from(document.querySelectorAll('.option-item'))
                    .some(function (el) { return el.dataset.optionKey === selectedCorrectKey; });
                if (!stillExists) {
                    selectedCorrectKey = '';
                    const correctInput = document.getElementById('correctAnswerInput');
                    if (correctInput) correctInput.value = '';
                }
            }
            selectCorrectOption(selectedCorrectKey);
        }
        
        function updateOptionLabels() {
            const optionItems = document.querySelectorAll('.option-item');
            const oldCorrect = selectedCorrectKey;
            let mappedCorrect = '';

            optionItems.forEach((item, index) => {
                const oldKey = item.dataset.optionKey;
                const optionLetter = optionLetters[index];
                const label = item.querySelector('.option-label-badge');
                const input = item.querySelector('.option-input');
                label.textContent = optionLetter;
                input.placeholder = i18nFormat(I18N.enterOptionN, optionLetter);
                item.dataset.optionKey = optionLetter;
                if (oldKey === oldCorrect) {
                    mappedCorrect = optionLetter;
                }
            });

            if (oldCorrect) {
                selectedCorrectKey = mappedCorrect;
            }
        }
        
        function setQuestionFormMode(isEdit) {
            const title = document.getElementById('questionFormTitle');
            const saveLabel = document.getElementById('saveQuestionBtnLabel');
            const cancelBtn = document.getElementById('cancelEditBtn');
            const resetBtn = document.getElementById('resetFormBtn');
            const form = document.getElementById('questionForm');

            if (isEdit) {
                if (title) title.textContent = '✏️ ' + I18N.editQuestionTitle;
                if (saveLabel) saveLabel.textContent = I18N.updateQuestion;
                if (cancelBtn) cancelBtn.hidden = false;
                if (resetBtn) resetBtn.hidden = true;
                if (form) form.classList.add('is-editing');
            } else {
                if (title) title.textContent = '➕ ' + I18N.addNewQuestion;
                if (saveLabel) saveLabel.textContent = I18N.saveQuestion;
                if (cancelBtn) cancelBtn.hidden = true;
                if (resetBtn) resetBtn.hidden = false;
                if (form) form.classList.remove('is-editing');
                editingQuestionId = null;
                const idInput = document.getElementById('editingQuestionId');
                if (idInput) idInput.value = '';
            }
        }

        function cancelEditQuestion() {
            setQuestionFormMode(false);
            resetQuestionForm(true);
            showQuestionFeedback('', false);
            const box = document.getElementById('questionFormFeedback');
            if (box) box.hidden = true;
        }

        function resetQuestionForm(skipConfirm) {
            if (!skipConfirm && !confirm(I18N.confirmResetForm)) {
                return;
            }
            document.getElementById('questionForm').reset();
            document.getElementById('optionsList').innerHTML = '';
            optionCounter = 0;
            selectedCorrectKey = '';
            document.getElementById('correctAnswerInput').value = '';
            document.getElementById('optionsJson').value = '';
            if (!editingQuestionId) {
                setQuestionFormMode(false);
            }
            initializeQuestionForm();
        }

        async function editQuestion(questionId) {
            let question = questionsCache.find(function (q) { return Number(q.id) === Number(questionId); });
            if (!question) {
                try {
                    const data = await refreshQuestionsList();
                    question = (data.questions || []).find(function (q) { return Number(q.id) === Number(questionId); });
                } catch (e) {
                    showQuestionFeedback(I18N.errorNetwork, true);
                    return;
                }
            }
            if (!question) {
                showQuestionFeedback(I18N.errorNetwork, true);
                return;
            }

            editingQuestionId = Number(question.id);
            document.getElementById('editingQuestionId').value = String(editingQuestionId);
            setQuestionFormMode(true);

            document.getElementById('questionText').value = question.question_text || '';
            document.getElementById('optionsList').innerHTML = '';
            optionCounter = 0;
            selectedCorrectKey = '';
            document.getElementById('correctAnswerInput').value = '';

            const options = question.options || {};
            const keys = Object.keys(options).filter(function (k) { return options[k]; });
            if (keys.length < MIN_OPTIONS) {
                while (keys.length < MIN_OPTIONS) {
                    keys.push(optionLetters[keys.length]);
                    if (!options[keys[keys.length - 1]]) options[keys[keys.length - 1]] = '';
                }
            }

            keys.forEach(function (key) {
                const isCorrect = question.correct_answer === key;
                addOption(options[key] || '', isCorrect);
            });

            if (question.correct_answer) {
                selectCorrectOption(question.correct_answer, false);
            }

            const formCard = document.querySelector('.question-form-container');
            if (formCard) {
                formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            document.getElementById('questionText').focus();
        }

        function showQuestionFeedback(message, isError) {
            const box = document.getElementById('questionFormFeedback');
            if (!box) return;
            if (!message) {
                box.hidden = true;
                return;
            }
            box.hidden = false;
            box.className = 'question-form-feedback ' + (isError ? 'is-error' : 'is-success');
            box.textContent = message;
            clearTimeout(showQuestionFeedback._timer);
            showQuestionFeedback._timer = setTimeout(function () {
                box.hidden = true;
            }, 2800);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text == null ? '' : String(text);
            return div.innerHTML;
        }

        function renderQuestionsList(questions) {
            const container = document.getElementById('questionsListContainer');
            const countEl = document.getElementById('questionsCount');
            const startActions = document.getElementById('startGameActions');
            if (!container) return;

            questionsCache = questions || [];
            if (countEl) countEl.textContent = questionsCache.length;
            if (startActions) startActions.style.display = questionsCache.length ? '' : 'none';

            if (!questionsCache.length) {
                container.innerHTML =
                    '<div class="empty-state">' +
                        '<div class="empty-icon">📚</div>' +
                        '<p>' + escapeHtml(I18N.noQuestionsYet) + '</p>' +
                        '<p class="empty-hint">' + escapeHtml(I18N.addQuestionsBeforeStart) + '</p>' +
                    '</div>';
                return;
            }

            const cards = questionsCache.map(function (q, index) {
                const options = q.options || {};
                const optionHtml = Object.keys(options).map(function (key) {
                    const text = options[key];
                    if (!text) return '';
                    const isCorrect = q.correct_answer === key;
                    return (
                        '<div class="option-display' + (isCorrect ? ' option-correct' : '') + '">' +
                            '<span class="option-label">' + escapeHtml(key) + '.</span>' +
                            '<span class="option-text">' + escapeHtml(text) + '</span>' +
                            (isCorrect ? '<span class="correct-badge">' + escapeHtml(I18N.correctAnswerBadge) + '</span>' : '') +
                        '</div>'
                    );
                }).join('');

                return (
                    '<div class="question-card-display" data-question-id="' + q.id + '">' +
                        '<div class="question-card-header">' +
                            '<div class="question-badge">' + escapeHtml(i18nFormat(I18N.questionN, index + 1)) + '</div>' +
                            '<div class="question-card-actions">' +
                                '<button type="button" class="btn-edit" title="' + escapeHtml(I18N.edit) + '" onclick="editQuestion(' + q.id + ')">✏️</button>' +
                                '<button type="button" class="btn-delete" title="' + escapeHtml(I18N.deleteQuestion) + '" onclick="deleteQuestionAjax(' + q.id + ')">🗑️</button>' +
                            '</div>' +
                        '</div>' +
                        '<div class="question-content">' +
                            '<div class="question-text-display">' + escapeHtml(q.question_text) + '</div>' +
                            '<div class="options-display">' + optionHtml + '</div>' +
                        '</div>' +
                    '</div>'
                );
            }).join('');

            container.innerHTML = '<div class="questions-grid">' + cards + '</div>';
        }

        async function refreshQuestionsList() {
            const response = await fetch('api/get_room_questions.php?code=' + encodeURIComponent(ROOM_CODE), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();
            if (!data.success) {
                throw new Error(data.error || I18N.errorNetwork);
            }
            renderQuestionsList(data.questions || []);
            return data;
        }

        async function deleteQuestionAjax(questionId) {
            if (!confirm(I18N.confirmDeleteQuestion)) return;
            try {
                const formData = new FormData();
                formData.append('question_id', questionId);
                formData.append('room_code', ROOM_CODE);
                formData.append('ajax', '1');

                const response = await fetch('api/delete_question.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const data = await response.json();
                if (!data.success) {
                    showQuestionFeedback(data.error || I18N.errorNetwork, true);
                    return;
                }
                if (editingQuestionId && Number(editingQuestionId) === Number(questionId)) {
                    cancelEditQuestion();
                }
                showQuestionFeedback(data.message || '', false);
                await refreshQuestionsList();
            } catch (err) {
                showQuestionFeedback(I18N.errorNetwork, true);
            }
        }
        
        // AJAX save — update list + reset form, no full page reload
        const questionFormEl = document.getElementById('questionForm');
        if (questionFormEl) {
            questionFormEl.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const questionText = document.getElementById('questionText').value.trim();
                const correctAnswer = selectedCorrectKey || document.getElementById('correctAnswerInput').value;
                const saveBtn = document.getElementById('saveQuestionBtn');
                
                if (!questionText) {
                    alert(I18N.alertEnterQuestion);
                    return;
                }
                
                if (!correctAnswer) {
                    alert(I18N.alertSelectCorrect);
                    return;
                }
                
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
                    alert(I18N.alertFillAllOptions);
                    return;
                }
                
                if (Object.keys(options).length < MIN_OPTIONS) {
                    alert(i18nFormat(I18N.alertMinOptions, MIN_OPTIONS));
                    return;
                }

                if (!options[correctAnswer]) {
                    alert(I18N.alertSelectCorrect);
                    return;
                }

                const optionsJson = JSON.stringify(options);
                document.getElementById('optionsJson').value = optionsJson;
                document.getElementById('correctAnswerInput').value = correctAnswer;

                if (saveBtn) {
                    saveBtn.disabled = true;
                    saveBtn.innerHTML = '<span>⏳</span> ' + I18N.saving;
                }

                const isEditing = !!editingQuestionId;
                const endpoint = isEditing ? 'api/update_question.php' : 'api/add_question.php';

                try {
                    const formData = new FormData();
                    formData.append('room_code', ROOM_CODE);
                    formData.append('question_text', questionText);
                    formData.append('options_json', optionsJson);
                    formData.append('correct_answer', correctAnswer);
                    formData.append('ajax', '1');
                    if (isEditing) {
                        formData.append('question_id', String(editingQuestionId));
                    }

                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    });
                    const data = await response.json();

                    if (!data.success) {
                        showQuestionFeedback(data.error || I18N.errorNetwork, true);
                        return;
                    }

                    showQuestionFeedback(data.message || '', false);
                    setQuestionFormMode(false);
                    resetQuestionForm(true);
                    await refreshQuestionsList();

                    const list = document.getElementById('questionsListContainer');
                    if (list) {
                        list.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } catch (err) {
                    showQuestionFeedback(I18N.errorNetwork, true);
                } finally {
                    if (saveBtn) {
                        saveBtn.disabled = false;
                        const label = editingQuestionId ? I18N.updateQuestion : I18N.saveQuestion;
                        saveBtn.innerHTML = '<span>💾</span> <span id="saveQuestionBtnLabel">' + label + '</span>';
                    }
                }
            });
        }
        // 实时更新参与者列表
        const roomCode = '<?php echo htmlspecialchars($room_code); ?>';
        let updateInterval;
        
        function updateParticipants() {
            const indicator = document.getElementById('updateIndicator');
            if (indicator) {
                indicator.textContent = '🔄 ' + I18N.updating;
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
                            participantsHeader.innerHTML = '🏆 ' + I18N.finalRanking + ' (<span id="participantCount">' + data.count + '</span>)';
                        }
                        
                        // 更新参与者列表
                        if (contentElement) {
                            if (data.participants.length === 0) {
                                contentElement.innerHTML = '<p>' + I18N.noParticipants + '</p>';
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
                                            '<span class="participant-score">' + i18nFormat(I18N.scoreLabel, '<strong>' + participant.score + '</strong>') + '</span>' +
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
                            indicator.textContent = i18nFormat(I18N.updatedAt, now.toLocaleTimeString());
                            setTimeout(() => {
                                if (indicator) indicator.textContent = '';
                            }, 1000);
                        }
                    }
                })
                .catch(error => {
                    console.error('Failed to get participants:', error);
                    if (indicator) {
                        indicator.textContent = '✗ ' + I18N.updateFailed;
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
                                    alert(I18N.allParticipantsDone);
                                }
                                location.reload();
                            } else if (data.all_completed && data.completion_details) {
                                // 所有人都答完了，但状态还没更新，强制刷新
                                console.log('All participants completed, reloading...');
                                location.reload();
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Failed to check game completion:', error);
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
            console.log('showResetOptions called');
            const modal = document.getElementById('resetModal');
            if (modal) {
                modal.style.display = 'flex';
                console.log('Modal displayed');
            } else {
                console.error('Reset modal not found');
                alert(I18N.msgSettingsFailed);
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
                alert(I18N.pleaseSelectResetType);
                return false;
            }
            
            const resetType = resetTypeRadio.value;
            const roomCodeValue = '<?php echo htmlspecialchars($room_code, ENT_QUOTES); ?>';
            
            if (!roomCodeValue) {
                alert(I18N.msgSettingsFailed);
                return false;
            }
            
            const confirmText = resetType === 'full' 
                ? I18N.confirmFullReset
                : I18N.confirmSoftReset;
            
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
            return confirm(I18N.confirmDissolve);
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
                    alert(I18N.msgTimeLimitRange);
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
                    console.error('Failed to update settings:', error);
                    alert(I18N.msgSettingsFailed);
                });
            });
        }
    </script>
    <?php include __DIR__ . '/includes/join_modal.php'; ?>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
