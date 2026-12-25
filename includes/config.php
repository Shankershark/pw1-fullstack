<?php
/*
Full Name: SHANKER A/L LECHUMANAN
Student Reg. Number: 18DIT24F1132
Class: DIT4A
Track & Group: Software and Application Development
Course: DFP40443 - Full Stack Web Development
Assessment: Practical Work 1
Academic Session: Session II: 2026/2027
*/

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('LOG_FILE_PATH', BASE_PATH . '/logs/app.log');
define('IDLE_TIMEOUT_SECONDS', 600); // 10 minutes
define('LOCKOUT_SECONDS', 300); // 5 minutes
define('MAX_FAILED_ATTEMPTS', 3);

spl_autoload_register(static function (string $className): void {
    $prefix = 'App\\';
    if (!str_starts_with($className, $prefix)) {
        return;
    }

    $relativeClass = substr($className, strlen($prefix));
    $filePath = BASE_PATH . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($filePath)) {
        require_once $filePath;
    }
});

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function logAppError(string $message, array $context = []): void
{
    $logDir = dirname(LOG_FILE_PATH);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0775, true);
    }

    $contextJson = $context === [] ? '' : ' ' . json_encode($context, JSON_UNESCAPED_SLASHES);
    $entry = sprintf('[%s] %s%s%s', date('Y-m-d H:i:s'), $message, $contextJson, PHP_EOL);
    error_log($entry, 3, LOG_FILE_PATH);
}