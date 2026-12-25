<?php
use function Dfp40443\load_users;

require_once __DIR__ . '/session_guard.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Validasi input pada pelayan
$email = (string) filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$password = (string) filter_input(INPUT_POST, 'password');

try {
    $users = load_users(__DIR__ . '/users.php');
} catch (\RuntimeException $ex) {
    // Butiran untuk pembangun sahaja
    error_log($ex->getMessage());
    header('Location: login.php?error=system');
    exit;
}

$user = $users[$email] ?? null;
if ($user && password_verify($password, $user['hash'])) {
    session_regenerate_id(true); // ID sesi baharu selepas log masuk
    $_SESSION['authenticated'] = true;
    $_SESSION['name'] = $user['name'];
    $_SESSION['last_activity'] = time();
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php?error=invalid');
exit;
