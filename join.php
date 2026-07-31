<?php
/**
 * Join entry for QR / deep links.
 * Logged-in users → dashboard with join modal.
 * Guests → lightweight page with join modal only.
 */
require_once 'config.php';

$code = sanitizeRoomCode($_GET['code'] ?? '');
$message = isset($_GET['message']) ? flash_msg($_GET['message']) : '';
$error = isset($_GET['error']) ? flash_msg($_GET['error']) : '';

if (isLoggedIn()) {
    $q = ['join' => '1'];
    if ($code !== '') {
        $q['code'] = $code;
    }
    if (isset($_GET['message'])) {
        $q['message'] = $_GET['message'];
    }
    if (isset($_GET['error'])) {
        $q['error'] = $_GET['error'];
    }
    header('Location: index.php?' . http_build_query($q));
    exit;
}

$join_modal_prefill_code = $code;
?>
<!DOCTYPE html>
<html lang="<?php echo html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('join_title')); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
</head>
<body data-auto-join="1">
    <div class="container">
        <div style="text-align:right;margin-bottom:10px;"><?php echo lang_switcher_html(); ?></div>
        <h1>🎮 <?php echo htmlspecialchars(__('app_name')); ?></h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/includes/join_modal.php'; ?>
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof showJoinRoomModal === 'function') {
                showJoinRoomModal(<?php echo json_encode($code); ?>);
            }
        });
    </script>
</body>
</html>
