<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = __('error_fill_required');
    } elseif (strlen($username) < 3) {
        $error = __('error_username_min');
    } elseif (strlen($password) < 6) {
        $error = __('error_password_min');
    } elseif ($password !== $confirm_password) {
        $error = __('error_password_mismatch');
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = __('error_username_exists');
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $username, $hashed_password);
            
            if ($stmt->execute()) {
                $success = __('success_register');
                header("refresh:2;url=login.php");
            } else {
                $error = __('error_register_failed');
            }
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
    <title><?php echo htmlspecialchars(__('register_title')); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
</head>
<body>
    <div class="container">
        <div style="text-align:right;margin-bottom:10px;"><?php echo lang_switcher_html(); ?></div>
        <h1>🎮 <?php echo htmlspecialchars(__('app_name')); ?></h1>
        <div class="card">
            <h2><?php echo htmlspecialchars(__('register_heading')); ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username"><?php echo htmlspecialchars(__('username')); ?> *</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           placeholder="<?php echo htmlspecialchars(__('username_min_placeholder')); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password"><?php echo htmlspecialchars(__('password')); ?> *</label>
                    <input type="password" id="password" name="password" required 
                           placeholder="<?php echo htmlspecialchars(__('password_min_placeholder')); ?>">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password"><?php echo htmlspecialchars(__('confirm_password')); ?> *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required 
                           placeholder="<?php echo htmlspecialchars(__('confirm_password_placeholder')); ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars(__('register')); ?></button>
                    <a href="login.php" class="btn btn-secondary"><?php echo htmlspecialchars(__('have_account_login')); ?></a>
                    <a href="manual.php" class="btn btn-secondary"><?php echo htmlspecialchars(__('nav_manual')); ?></a>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
