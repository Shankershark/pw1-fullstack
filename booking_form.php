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

use App\Booking\FeeCalculator;

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

requireAuth();

$courts = require BASE_PATH . '/data/courts.php';
$calculator = new FeeCalculator($courts);

$cookieCourt = (string) (filter_input(INPUT_COOKIE, 'preferred_court', FILTER_UNSAFE_RAW) ?? '');
$selectedCourtId = $cookieCourt !== '' ? $cookieCourt : (string) array_key_first($courts);
$bookingDate = date('Y-m-d');
$startTime = '16:00';
$hours = 3;

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawCourtId = filter_input(INPUT_POST, 'courtId', FILTER_UNSAFE_RAW);
    $rawDate = filter_input(INPUT_POST, 'bookingDate', FILTER_UNSAFE_RAW);
    $rawStartTime = filter_input(INPUT_POST, 'startTime', FILTER_UNSAFE_RAW);
    $rawHours = filter_input(INPUT_POST, 'hours', FILTER_VALIDATE_INT);

    $selectedCourtId = is_string($rawCourtId) ? trim($rawCourtId) : '';
    $bookingDate = is_string($rawDate) ? trim($rawDate) : '';
    $startTime = is_string($rawStartTime) ? trim($rawStartTime) : '';
    $hours = $rawHours === false || $rawHours === null ? 0 : $rawHours;

    if ($selectedCourtId === '' || !isset($courts[$selectedCourtId])) {
        $errors[] = 'Please select a valid court.';
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $bookingDate);
    $today = new DateTimeImmutable('today');
    if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $bookingDate) {
        $errors[] = 'Please enter a valid booking date (YYYY-MM-DD).';
    } elseif ($parsedDate < $today) {
        $errors[] = 'Booking date cannot be in the past.';
    }

    if ($hours < 1 || $hours > 4) {
        $errors[] = 'Duration must be between 1 and 4 hours.';
    }

    $fee = null;
    if ($errors === []) {
        try {
            $fee = $calculator->calculateBookingFee($selectedCourtId, $startTime, $hours);
        } catch (InvalidArgumentException $exception) {
            $errors[] = $exception->getMessage();
            logAppError('Booking validation failed: ' . $exception->getMessage(), [
                'user' => $_SESSION['user']['email'] ?? 'unknown',
                'courtId' => $selectedCourtId,
                'date' => $bookingDate,
                'startTime' => $startTime,
                'hours' => $hours,
            ]);
        }
    }

    if ($errors === [] && $fee !== null) {
        $_SESSION['cart'] ??= [];
        $_SESSION['cart'][] = [
            'courtId' => $selectedCourtId,
            'courtName' => (string) $courts[$selectedCourtId]['name'],
            'date' => $bookingDate,
            'startTime' => $startTime,
            'hours' => $hours,
            'fee' => $fee,
        ];

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('preferred_court', $selectedCourtId, [
            'expires' => time() + (86400 * 30),
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $successMessage = 'Booking added to your cart.';
    }
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Book a Court</h1>

                <?php if ($successMessage !== ''): ?>
                    <div class="alert alert-success">
                        <?= escape($successMessage) ?> <a href="cart.php" class="alert-link">View Cart</a>
                    </div>
                <?php endif; ?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= escape($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="booking_form.php" novalidate>
                    <div class="mb-3">
                        <label for="courtId" class="form-label">Court</label>
                        <select name="courtId" id="courtId" class="form-select" required>
                            <?php foreach ($courts as $court): ?>
                                <?php $cid = (string) $court['id']; ?>
                                <option value="<?= escape($cid) ?>" <?= $cid === $selectedCourtId ? 'selected' : '' ?>>
                                    <?= escape((string) $court['name']) ?> (<?= escape((string) $court['type']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="bookingDate" class="form-label">Date</label>
                        <input
                            type="date"
                            name="bookingDate"
                            id="bookingDate"
                            class="form-control"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= escape($bookingDate) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="startTime" class="form-label">Start Time (08:00–21:00)</label>
                        <input
                            type="time"
                            name="startTime"
                            id="startTime"
                            class="form-control"
                            value="<?= escape($startTime) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="hours" class="form-label">Number of Hours (1–4)</label>
                        <input
                            type="number"
                            name="hours"
                            id="hours"
                            min="1"
                            max="4"
                            class="form-control"
                            value="<?= $hours ?>"
                            required
                        >
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Add to Cart</button>
                        <a href="cart.php" class="btn btn-outline-secondary">Go to Cart</a>
                        <a href="index.php" class="btn btn-link">Back to Courts</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>