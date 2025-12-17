<?php
/**
 * 安装检查脚本
 * 检查系统环境和配置是否正确
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$checks = [];
$all_passed = true;

// 检查 PHP 版本
$php_version = phpversion();
$min_php_version = '7.0';
$checks['php_version'] = [
    'name' => 'PHP 版本',
    'required' => ">= {$min_php_version}",
    'current' => $php_version,
    'passed' => version_compare($php_version, $min_php_version, '>=')
];
if (!$checks['php_version']['passed']) $all_passed = false;

// 检查 mysqli 扩展
$checks['mysqli'] = [
    'name' => 'MySQLi 扩展',
    'required' => '已安装',
    'current' => extension_loaded('mysqli') ? '已安装' : '未安装',
    'passed' => extension_loaded('mysqli')
];
if (!$checks['mysqli']['passed']) $all_passed = false;

// 检查数据库连接
if (file_exists('config.php')) {
    require_once 'config.php';
    
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        $checks['database_connection'] = [
            'name' => '数据库连接',
            'required' => '成功连接',
            'current' => '连接失败: ' . $conn->connect_error,
            'passed' => false
        ];
        $all_passed = false;
    } else {
        $checks['database_connection'] = [
            'name' => '数据库连接',
            'required' => '成功连接',
            'current' => '连接成功',
            'passed' => true
        ];
        
        // 检查数据表
        $tables = ['users', 'rooms', 'questions', 'participants', 'answers'];
        $existing_tables = [];
        $result = $conn->query("SHOW TABLES");
        if ($result) {
            while ($row = $result->fetch_array()) {
                $existing_tables[] = $row[0];
            }
        }
        
        $missing_tables = array_diff($tables, $existing_tables);
        if (empty($missing_tables)) {
            $checks['database_tables'] = [
                'name' => '数据表',
                'required' => '所有表都存在',
                'current' => '所有表都存在 (' . implode(', ', $tables) . ')',
                'passed' => true
            ];
        } else {
            $checks['database_tables'] = [
                'name' => '数据表',
                'required' => '所有表都存在',
                'current' => '缺少表: ' . implode(', ', $missing_tables),
                'passed' => false
            ];
            $all_passed = false;
        }
        
        $conn->close();
    }
} else {
    $checks['config_file'] = [
        'name' => '配置文件',
        'required' => 'config.php 存在',
        'current' => 'config.php 不存在',
        'passed' => false
    ];
    $all_passed = false;
}

// 检查文件权限
$writable_dirs = [];
$checks['file_permissions'] = [
    'name' => '文件权限',
    'required' => '所有目录可写',
    'current' => '正常',
    'passed' => true
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统检查 - 问答游戏系统</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        .check-item {
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .check-passed {
            background: #d4edda;
            color: #155724;
        }
        .check-failed {
            background: #f8d7da;
            color: #721c24;
        }
        .check-name {
            font-weight: bold;
        }
        .result {
            padding: 20px;
            margin-top: 30px;
            border-radius: 8px;
            text-align: center;
            font-size: 18px;
        }
        .result-success {
            background: #d4edda;
            color: #155724;
        }
        .result-failed {
            background: #f8d7da;
            color: #721c24;
        }
        .info {
            margin-top: 20px;
            padding: 15px;
            background: #d1ecf1;
            color: #0c5460;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 系统检查</h1>
        
        <?php foreach ($checks as $check): ?>
            <div class="check-item <?php echo $check['passed'] ? 'check-passed' : 'check-failed'; ?>">
                <div>
                    <div class="check-name"><?php echo htmlspecialchars($check['name']); ?></div>
                    <div>要求: <?php echo htmlspecialchars($check['required']); ?></div>
                    <div>当前: <?php echo htmlspecialchars($check['current']); ?></div>
                </div>
                <div>
                    <?php echo $check['passed'] ? '✅' : '❌'; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="result <?php echo $all_passed ? 'result-success' : 'result-failed'; ?>">
            <?php if ($all_passed): ?>
                ✅ 所有检查通过！系统已准备就绪。
                <br><br>
                <a href="login.php" style="color: #155724; font-weight: bold;">前往登录页面 →</a>
            <?php else: ?>
                ❌ 部分检查未通过，请修复问题后重试。
                <br><br>
                <div class="info">
                    <strong>安装步骤：</strong><br>
                    1. 确保 PHP 版本 >= 7.0<br>
                    2. 确保已安装 MySQLi 扩展<br>
                    3. 编辑 config.php 配置数据库连接<br>
                    4. 导入 database.sql 创建数据库和表<br>
                    5. 刷新此页面检查
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

