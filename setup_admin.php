<?php
/**
 * One-time script: set admin password to admin123.
 * Run once via browser: http://localhost/Online_Quiz/setup_admin.php
 * Delete this file after use.
 */
require_once 'config.php';

$conn = getDBConnection();
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$username = 'admin';

$stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($exists) {
    $stmt = $conn->prepare('UPDATE users SET password = ? WHERE username = ?');
    $stmt->bind_param('ss', $hash, $username);
    $stmt->execute();
    $msg = 'Admin password updated to admin123.';
} else {
    $stmt = $conn->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
    $stmt->bind_param('ss', $username, $hash);
    $stmt->execute();
    $msg = 'Admin user created with password admin123.';
}
$stmt->close();

header('Content-Type: text/plain; charset=utf-8');
echo $msg . "\nLogin: admin / admin123\nPlease delete setup_admin.php after use.\n";
