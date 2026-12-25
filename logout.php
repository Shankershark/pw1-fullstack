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

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$users = require BASE_PATH . '/data/users.php';

$emailInput = '';
$errorMessage = '';
$statusMessage = '';
$now = time();

if (isset($_GET['status']) && $_GET['status'] === 'timeout') {
    $statusMessage = 'Your session timed out due to inactivity. Please log in again.';
} elseif (isset($_GET['status']) && $_GET['status'] === 'logged_out') {
    $statusMessage = 'You have been logged out.';
}

$attempts = $_SESSION['loginAttempts'] ?? [
    'count' => 0,
    'lockUntil' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawEmail = filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW);
    $rawPassword = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    $emailInput = is_string($rawEmail) ? trim($rawEmail) : '';
    $passwordInput = is_string($rawPassword) ? $rawPassword : '';
    $emailKey = strtolower($emailInput);

    if ((int) $attempts['lockUntil'] > $now) {
        $remaining = (int) $attempts['lockUntil'] - $now;
        $minutes = intdiv($remaining, 60);
        $seconds = $remaining % 60;
        $errorMessage = sprintf(
            'Too many failed login attempts. Please wait %d min %02d sec before trying again.',
            $minutes,
            $seconds
        );
    } elseif ($emailInput === '' || $passwordInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $attempts['count'] = (int) $attempts['count'] + 1;
        if ($attempts['count'] >= MAX_FAILED_ATTEMPTS) {
            $attempts['lockUntil'] = $now + LOCKOUT_SECONDS;
            $attempts['count'] = 0;
            logAppError('Login lockout triggered (invalid input)', ['email' => $emailKey]);
        }
        $_SESSION['loginAttempts'] = $attempts;
        $errorMessage = 'Invalid email or password.';
    } else {
        $user = $users[$emailKey] ?? null;
        $isValid = is_array($user) && password_verify($passwordInput, (string) $user['passwordHash']);

        if ($isValid) {
            session_regenerate_id(true);
            unset($_SESSION['loginAttempts']);
            $_SESSION['user'] = [
                'email' => $user['email'],
                'name' => $user['name'],
            ];
            $_SESSION['lastActivity'] = time();

            header('Location: index.php');
            exit;
        }

        $attempts['count'] = (int) $attempts['count'] + 1;
        if ($attempts['count'] >= MAX_FAILED_ATTEMPTS) {
            $attempts['lockUntil'] = $now + LOCKOUT_SECONDS;
            $attempts['count'] = 0;
            logAppError('Login lockout triggered', ['email' => $emailKey]);
        }
        $_SESSION['loginAttempts'] = $attempts;
        $errorMessage = 'Invalid email or password.';
    }
}

$remainingLock = max(0, (int) ($attempts['lockUntil'] ?? 0) - $now);

require_once BASE_PATH . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">CourtBook Login</h1>

                <?php if ($statusMessage !== ''): ?>
                    <div class="alert alert-warning"><?= escape($statusMessage) ?></div>
                <?php endif; ?>

                <?php if ($remainingLock > 0): ?>
                    <?php
                    $lockMin = intdiv($remainingLock, 60);
                    $lockSec = $remainingLock % 60;
                    ?>
                    <div class="alert alert-danger">
                        Account temporarily locked. Try again in <?= $lockMin ?> min <?= sprintf('%02d', $lockSec) ?> sec.
                    </div>
                <?php elseif ($errorMessage !== ''): ?>
                    <div class="alert alert-danger"><?= escape($errorMessage) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="<?= escape($emailInput) ?>"
                            required
                        >
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            required
                        >
                    </div>
                    <button type="submit" class="btn btn-primary w-100" <?= $remainingLock > 0 ? 'disabled' : '' ?>>
                        Sign In
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>