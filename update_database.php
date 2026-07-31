<?php
/**
 * 数据库更新工具
 * 自动更新数据库结构以支持动态选项功能
 */

require_once 'config.php';

$error = '';
$success = '';
$steps = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    try {
        $conn = getDBConnection();
        
        // 步骤1: 检查 options_json 字段是否存在
        $check_field = $conn->query("SHOW COLUMNS FROM questions LIKE 'options_json'");
        $has_options_json = $check_field && $check_field->num_rows > 0;
        
        if (!$has_options_json) {
            // 添加 options_json 字段
            $conn->query("ALTER TABLE questions ADD COLUMN options_json TEXT NULL AFTER question_text");
            $steps[] = ['step' => 1, 'message' => '✅ 已添加 options_json 字段', 'success' => true];
        } else {
            $steps[] = ['step' => 1, 'message' => '✅ options_json 字段已存在', 'success' => true];
        }
        
        // 步骤2: 修改 correct_answer 字段类型
        $check_correct = $conn->query("SHOW COLUMNS FROM questions WHERE Field = 'correct_answer'");
        if ($check_correct) {
            $field_info = $check_correct->fetch_assoc();
            if (strpos($field_info['Type'], 'enum') !== false || strpos($field_info['Type'], 'ENUM') !== false) {
                $conn->query("ALTER TABLE questions MODIFY COLUMN correct_answer VARCHAR(1) NOT NULL");
                $steps[] = ['step' => 2, 'message' => '✅ 已更新 correct_answer 字段类型', 'success' => true];
            } else {
                $steps[] = ['step' => 2, 'message' => '✅ correct_answer 字段类型已正确', 'success' => true];
            }
        }
        
        // 步骤3: 修改 answers 表的 answer 字段
        $check_answer = $conn->query("SHOW COLUMNS FROM answers WHERE Field = 'answer'");
        if ($check_answer) {
            $field_info = $check_answer->fetch_assoc();
            if (strpos($field_info['Type'], 'enum') !== false || strpos($field_info['Type'], 'ENUM') !== false) {
                $conn->query("ALTER TABLE answers MODIFY COLUMN answer VARCHAR(1) NOT NULL");
                $steps[] = ['step' => 3, 'message' => '✅ 已更新 answers.answer 字段类型', 'success' => true];
            } else {
                $steps[] = ['step' => 3, 'message' => '✅ answers.answer 字段类型已正确', 'success' => true];
            }
        }
        
        // 步骤4: 迁移现有数据（如果有）
        $result = $conn->query("SELECT COUNT(*) as count FROM questions WHERE options_json IS NULL AND option_a IS NOT NULL");
        if ($result) {
            $row = $result->fetch_assoc();
            if ($row['count'] > 0) {
                $conn->query("UPDATE questions SET options_json = CONCAT(
                    '{\"A\":\"', REPLACE(IFNULL(option_a, ''), '\"', '\\\\\"'), '\",',
                    '\"B\":\"', REPLACE(IFNULL(option_b, ''), '\"', '\\\\\"'), '\",',
                    '\"C\":\"', REPLACE(IFNULL(option_c, ''), '\"', '\\\\\"'), '\",',
                    '\"D\":\"', REPLACE(IFNULL(option_d, ''), '\"', '\\\\\"'), '\"}'
                ) WHERE options_json IS NULL AND option_a IS NOT NULL");
                $steps[] = ['step' => 4, 'message' => "✅ 已迁移 {$row['count']} 条现有问题数据", 'success' => true];
            } else {
                $steps[] = ['step' => 4, 'message' => '✅ 无需迁移数据', 'success' => true];
            }
        }
        
        $success = '数据库更新完成！';
        
    } catch (Exception $e) {
        $error = '更新失败: ' . $e->getMessage();
    }
}

// 检查当前数据库状态
$conn = getDBConnection();
$check_field = $conn->query("SHOW COLUMNS FROM questions LIKE 'options_json'");
$has_options_json = $check_field && $check_field->num_rows > 0;

$check_correct = $conn->query("SHOW COLUMNS FROM questions WHERE Field = 'correct_answer'");
$correct_answer_type = '';
if ($check_correct) {
    $field_info = $check_correct->fetch_assoc();
    $correct_answer_type = $field_info['Type'];
}

$needs_update = !$has_options_json || strpos($correct_answer_type, 'enum') !== false || strpos($correct_answer_type, 'ENUM') !== false;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库更新工具 - 问答游戏系统</title>
    <link rel="stylesheet" href="style.css?v=20260731h">
</head>
<body>
    <div class="container">
        <h1>🔧 数据库更新工具</h1>
        
        <div class="card">
            <h2>数据库状态检查</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                
                <?php if (!empty($steps)): ?>
                    <div style="margin-top: 20px;">
                        <h3>更新步骤：</h3>
                        <ul style="list-style: none; padding: 0;">
                            <?php foreach ($steps as $step): ?>
                                <li style="padding: 10px; margin: 5px 0; background: #f8f9fa; border-radius: 5px;">
                                    <?php echo htmlspecialchars($step['message']); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <div style="margin: 20px 0;">
                <h3>当前状态：</h3>
                <ul>
                    <li>options_json 字段: <?php echo $has_options_json ? '✅ 已存在' : '❌ 不存在'; ?></li>
                    <li>correct_answer 类型: <?php echo htmlspecialchars($correct_answer_type); ?></li>
                </ul>
            </div>
            
            <?php if ($needs_update || isset($_POST['update'])): ?>
                <?php if (!isset($_POST['update']) || !empty($steps)): ?>
                    <form method="POST">
                        <div class="alert alert-info">
                            <p><strong>注意：</strong>此操作将更新数据库结构以支持动态选项功能（2-10个选项）。</p>
                            <p>建议在更新前备份数据库。</p>
                        </div>
                        
                        <?php if (!$needs_update && !isset($_POST['update'])): ?>
                            <p>数据库已经是最新版本，无需更新。</p>
                        <?php else: ?>
                            <div class="form-actions">
                                <button type="submit" name="update" class="btn btn-primary" onclick="return confirm('确定要更新数据库吗？建议先备份数据库。');">
                                    开始更新数据库
                                </button>
                                <a href="index.php" class="btn btn-secondary">返回</a>
                            </div>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-success">
                    <p>✅ 数据库已经是最新版本，无需更新。</p>
                </div>
                <div class="form-actions">
                    <a href="index.php" class="btn btn-primary">返回首页</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

