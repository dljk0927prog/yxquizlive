<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = __('error_fill_credentials');
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                header('Location: index.php');
                exit;
            } else {
                $error = __('error_invalid_credentials');
            }
        } else {
            $error = __('error_invalid_credentials');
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
    <title><?php echo htmlspecialchars(__('login_title')); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
    <style>
        .login-container {
            min-height: calc(100vh - 72px);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(160deg, #ffb6d0 0%, #fff7fb 42%, #e8f5ff 72%, #7ec4ff 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            z-index: 0;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .login-background::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: float 20s linear infinite;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }
        
        .login-card {
            position: relative;
            z-index: 1;
            max-width: 450px;
            width: 100%;
            margin: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 50px 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.6s ease-out;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .login-header { text-align: center; margin-bottom: 40px; }
        
        .login-logo {
            font-size: 4em;
            margin-bottom: 15px;
            display: inline-block;
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .login-title {
            font-size: 2em;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }
        
        .login-subtitle { color: #666; font-size: 0.95em; }
        
        .login-form .form-group { margin-bottom: 25px; }
        
        .login-form label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            color: #333;
            font-weight: 600;
            font-size: 0.95em;
        }
        
        .login-form input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        
        .login-form input:focus {
            outline: none;
            border-color: #ff6b9d;
            background: white;
            box-shadow: 0 0 0 4px rgba(255, 107, 157, 0.1);
            transform: translateY(-2px);
        }
        
        .login-form .form-actions {
            margin-top: 30px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .login-form .btn {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s;
        }
        
        .login-form .btn-primary {
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            box-shadow: 0 4px 15px rgba(255, 107, 157, 0.4);
        }
        
        .login-form .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 157, 0.5);
        }
        
        .login-form .btn-secondary {
            background: white;
            color: #ff6b9d;
            border: 2px solid #ff6b9d;
        }
        
        .login-form .btn-secondary:hover {
            background: #ff6b9d;
            color: white;
        }
        
        .login-divider {
            text-align: center;
            margin: 25px 0;
            position: relative;
            color: #999;
            font-size: 0.9em;
        }
        
        .login-divider::before,
        .login-divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: #e0e0e0;
        }
        
        .login-divider::before { left: 0; }
        .login-divider::after { right: 0; }
        
        .login-lang {
            text-align: center;
            margin-bottom: 20px;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
    </style>
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-background"></div>
        <div class="login-card">
            <div class="login-lang"><?php echo lang_switcher_html(); ?></div>
            <div class="login-header">
                <div class="login-logo">🎮</div>
                <h1 class="login-title"><?php echo htmlspecialchars(__('login_heading')); ?></h1>
                <p class="login-subtitle"><?php echo htmlspecialchars(__('login_subtitle')); ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error" style="animation: shake 0.5s;">
                    <strong>⚠️</strong> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="username">
                        <span>👤</span>
                        <span><?php echo htmlspecialchars(__('username')); ?></span>
                    </label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? 'admin'); ?>"
                           placeholder="<?php echo htmlspecialchars(__('username_placeholder')); ?>"
                           autocomplete="username">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <span>🔒</span>
                        <span><?php echo htmlspecialchars(__('password')); ?></span>
                    </label>
                    <input type="password" id="password" name="password" required 
                           value="admin123"
                           placeholder="<?php echo htmlspecialchars(__('password_placeholder')); ?>"
                           autocomplete="current-password">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <span>🚀</span> <?php echo htmlspecialchars(__('login_now')); ?>
                    </button>
                    <div class="login-divider"><?php echo htmlspecialchars(__('or')); ?></div>
                    <a href="register.php" class="btn btn-secondary">
                        <span>✨</span> <?php echo htmlspecialchars(__('create_account')); ?>
                    </a>
                    <a href="manual.php" class="btn btn-secondary" style="margin-top:4px;">
                        <span>📖</span> <?php echo htmlspecialchars(__('nav_manual')); ?>
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
