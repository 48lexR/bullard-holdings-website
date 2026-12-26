<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/database.php';

// Where to send an administrator after a successful login.
const LOGIN_REDIRECT = '/admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login.php');
    exit;
}

function fail_login(): never {
    header('Location: /login.php?error=1');
    exit;
}

if (!csrf_check($_POST['csrf_token'] ?? null)) {
    fail_login();
}

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    fail_login();
}

$stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();

// Verify against a dummy hash when the user doesn't exist, so response time
// doesn't reveal which usernames are valid.
$hash = $user['password_hash'] ?? '$2y$10$wwQqy04zFayUE1eGeVb0NeZatQmhPGTpq7rdweaGT0eIBE4MMf3Ua';

if (!password_verify($password, $hash) || !$user) {
    fail_login();
}

// Upgrade the stored hash if PHP's default algorithm or cost has changed.
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}

// New session ID on login to prevent session fixation.
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
unset($_SESSION['csrf_token']);

header('Location: ' . LOGIN_REDIRECT);
exit;
