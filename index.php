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

$courts = require BASE_PATH . '/data/courts.php';
$calculator = new FeeCalculator($courts);

$previewCourtId = (string) (filter_input(INPUT_GET, 'courtId', FILTER_UNSAFE_RAW) ?? 'C01');
$previewStart = (string) (filter_input(INPUT_GET, 'startTime', FILTER_UNSAFE_RAW) ?? '16:00');
$previewHours = (int) (filter_input(INPUT_GET, 'hours', FILTER_VALIDATE_INT) ?: 3);

$previewFee = null;
$previewError = '';

try {
    $previewFee = $calculator->calculateBookingFee($previewCourtId, $previewStart, $previewHours);
} catch (InvalidArgumentException $exception) {
    $previewError = $exception->getMessage();
    logAppError('Fee preview error: ' . $exception->getMessage(), [
        'courtId' => $previewCourtId,
        'startTime' => $previewStart,
        'hours' => $previewHours,
    ]);
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center my-4">
    <div>
        <h1 class="h3 mb-1">CourtBook — Available Courts</h1>
        <p class="text-muted mb-0">Peak hours: 17:00–22:00 | 3+ hours gets a 10% discount</p>
    </div>
    <div>
        <?php if (isLoggedIn()): ?>
            <a href="booking_form.php" class="btn btn-primary">Book a Court</a>
            <a href="cart.php" class="btn btn-outline-secondary">Cart (<?= count($_SESSION['cart'] ?? []) ?>)</a>
            <a href="logout.php" class="btn btn-outline-danger">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary">Login to Book</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($courts as $court): ?>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 card-title"><?= escape((string) $court['name']) ?></h2>
                    <p class="text-muted small mb-2">ID: <?= escape((string) $court['id']) ?> | Type: <?= escape((string) $court['type']) ?></p>
                    <p class="mb-1">Normal Rate: <strong>RM <?= number_format((float) $court['normalRate'], 2) ?>/hr</strong></p>
                    <p class="mb-0">Peak Rate: <strong>RM <?= number_format((float) $court['peakRate'], 2) ?>/hr</strong></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 mb-3">Quick Fee Estimator</h2>
        <form method="get" action="index.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="courtId" class="form-label">Court</label>
                <select name="courtId" id="courtId" class="form-select">
                    <?php foreach ($courts as $court): ?>
                        <?php $cid = (string) $court['id']; ?>
                        <option value="<?= escape($cid) ?>" <?= $cid === $previewCourtId ? 'selected' : '' ?>>
                            <?= escape((string) $court['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="startTime" class="form-label">Start Time</label>
                <input type="time" name="startTime" id="startTime" class="form-control" value="<?= escape($previewStart) ?>">
            </div>
            <div class="col-md-2">
                <label for="hours" class="form-label">Hours (1–4)</label>
                <input type="number" name="hours" id="hours" min="1" max="4" class="form-control" value="<?= $previewHours ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100">Calculate Fee</button>
            </div>
        </form>

        <?php if ($previewError !== ''): ?>
            <div class="alert alert-danger mt-3 mb-0"><?= escape($previewError) ?></div>
        <?php elseif ($previewFee !== null): ?>
            <div class="alert alert-info mt-3 mb-0">
                Estimated Fee: <strong>RM <?= number_format($previewFee, 2) ?></strong>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>