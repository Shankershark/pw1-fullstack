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

requireAuth();

$_SESSION['cart'] ??= [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $removeIndex = filter_input(INPUT_POST, 'removeIndex', FILTER_VALIDATE_INT);
    if ($removeIndex !== false && $removeIndex !== null && isset($_SESSION['cart'][$removeIndex])) {
        unset($_SESSION['cart'][$removeIndex]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        header('Location: cart.php');
        exit;
    }
}

$totalFee = 0.0;
foreach ($_SESSION['cart'] as $item) {
    $totalFee += (float) ($item['fee'] ?? 0.0);
}

require_once BASE_PATH . '/includes/header.php';
?>

<div class="my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Booking Cart</h1>
        <div class="d-flex gap-2">
            <a href="booking_form.php" class="btn btn-primary">Add Another Booking</a>
            <a href="logout.php" class="btn btn-outline-danger">Logout</a>
        </div>
    </div>

    <?php if ($_SESSION['cart'] === []): ?>
        <div class="alert alert-info">Your cart is currently empty.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Court</th>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>Hours</th>
                        <th class="text-end">Fee (RM)</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= escape((string) $item['courtName']) ?> (<?= escape((string) $item['courtId']) ?>)</td>
                            <td><?= escape((string) $item['date']) ?></td>
                            <td><?= escape((string) $item['startTime']) ?></td>
                            <td><?= (int) $item['hours'] ?></td>
                            <td class="text-end"><?= number_format((float) $item['fee'], 2) ?></td>
                            <td class="text-center">
                                <form method="post" action="cart.php" class="d-inline">
                                    <input type="hidden" name="removeIndex" value="<?= $index ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">Total Fee (RM)</th>
                        <th class="text-end"><?= number_format($totalFee, 2) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once BASE_PATH . '/includes/footer.php'; ?>