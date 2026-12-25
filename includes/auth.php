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

require_once __DIR__ . '/config.php';

function isLoggedIn(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && isset($_SESSION['user']['email']);
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function requireAuth(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    $now = time();
    $lastActivity = (int) ($_SESSION['lastActivity'] ?? $now);

    if (($now - $lastActivity) > IDLE_TIMEOUT_SECONDS) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?? '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
        header('Location: login.php?status=timeout');
        exit;
    }

    $_SESSION['lastActivity'] = $now;
}