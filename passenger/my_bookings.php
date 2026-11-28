
<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION['role'] !== 'passenger') {
    header("Location: ../index.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

// Cancel a pending booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $bookingId = filter_input(
        INPUT_POST,
        'booking_id',
        FILTER_VALIDATE_INT
    );

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = "Invalid request. Please try again.";
        $messageType = 'error';

    } elseif (!$bookingId) {
        $message = "Invalid booking selected.";
        $messageType = 'error';

    } else {
        $cancel = $conn->prepare(
            "UPDATE bookings
             SET status = 'cancelled'
             WHERE id = ?
             AND user_id = ?
             AND status = 'pending'"
        );

        $cancel->execute([
            $bookingId,
            $_SESSION['user_id']
        ]);

        if ($cancel->rowCount() > 0) {
            $message = "Your booking has been cancelled.";
        } else {
            $message = "This booking cannot be cancelled.";
            $messageType = 'error';
        }
    }
}

// Retrieve bookings and their payment information
$stmt = $conn->prepare(
    "SELECT
        bookings.*,
        routes.origin,
        routes.destination,
        routes.transport_type,
        routes.departure_time,
        payments.payment_method,
        payments.payment_status,
        payments.transaction_reference
     FROM bookings
     INNER JOIN routes
        ON bookings.route_id = routes.id
     LEFT JOIN payments
        ON payments.booking_id = bookings.id
        AND payments.user_id = bookings.user_id
     WHERE bookings.user_id = ?
     ORDER BY bookings.created_at DESC"
);

$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | SaloneTransit</title>
    <link rel="stylesheet" href="../assets/style.css?v=14">
</head>
<body>

<header class="dashboard-header">
    <h2>Salone<span>Transit</span></h2>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="book.php">Book a Journey</a>
        <a href="my_bookings.php">My Bookings</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</header>

<main class="my-bookings-container">

    <div class="booking-heading">
        <h1>My Bookings</h1>
        <p>View your reservations and manage your payments.</p>
    </div>

    <?php if ($message): ?>
        <div class="booking-message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (count($bookings) > 0): ?>

        <div class="bookings-list">

        <?php foreach ($bookings as $booking): ?>

            <div class="booking-record">

                <div class="booking-record-top">
                    <div>
                        <span class="transport-label">
                            <?= strtoupper(htmlspecialchars($booking['transport_type'])) ?>
                        </span>

                        <h2>
                            <?= htmlspecialchars($booking['origin']) ?>
                            →
                            <?= htmlspecialchars($booking['destination']) ?>
                        </h2>
                    </div>

                    <span class="status <?= htmlspecialchars($booking['status']) ?>">
                        <?= ucfirst(htmlspecialchars($booking['status'])) ?>
                    </span>
                </div>

                <div class="booking-details">

                    <div>
                        <small>Travel Date</small>
                        <strong>
                            <?= htmlspecialchars($booking['travel_date']) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Departure / Pickup</small>
                        <strong>
                            <?= htmlspecialchars(
                                date('h:i A', strtotime($booking['travel_time']))
                            ) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Passengers</small>
                        <strong>
                            <?= (int)$booking['passengers'] ?>
                        </strong>
                    </div>

                    <div>
                        <small>Total Fare</small>
                        <strong>
                            SLE <?= number_format((float)$booking['total_fare'], 2) ?>
                        </strong>
                    </div>

                </div>

                <div class="payment-information">

                    <h3>Payment Information</h3>

                    <?php if (empty($booking['payment_status'])): ?>

                        <p>No payment submitted yet.</p>

                    <?php else: ?>

                        <p>
                            <strong>Method:</strong>
                            <?= htmlspecialchars(
                                ucwords(str_replace('_', ' ', $booking['payment_method']))
                            ) ?>
                        </p>

                        <p>
                            <strong>Payment Status:</strong>

                            <?php if ($booking['payment_status'] === 'paid'): ?>
                                <span class="payment-status paid">
                                    Payment Verified
                                </span>

                            <?php elseif ($booking['payment_status'] === 'pending'): ?>
                                <span class="payment-status pending">
                                    Awaiting Verification
                                </span>

                            <?php elseif ($booking['payment_status'] === 'failed'): ?>
                                <span class="payment-status failed">
                                    Payment Rejected
                                </span>

                            <?php elseif ($booking['payment_status'] === 'refunded'): ?>
                                <span class="payment-status refunded">
                                    Refunded
                                </span>
                            <?php endif; ?>
                        </p>

                        <?php if (!empty($booking['transaction_reference'])): ?>
                            <p>
                                <strong>Transaction Reference:</strong>
                                <?= htmlspecialchars($booking['transaction_reference']) ?>
                            </p>
                        <?php endif; ?>

                    <?php endif; ?>

                </div>

                <div class="booking-record-bottom">

                    <small>
                        Booking reference: ST-<?= (int)$booking['id'] ?>
                    </small>

                    <div class="booking-actions">

                        <?php if (
                            $booking['status'] !== 'cancelled'
                            && $booking['payment_status'] !== 'paid'
                            && $booking['payment_status'] !== 'refunded'
                        ): ?>

                            <a
                                href="payment.php?booking_id=<?= (int)$booking['id'] ?>"
                                class="payment-button"
                            >
                                <?= $booking['payment_status'] === 'pending'
                                    ? 'Update Payment'
                                    : ($booking['payment_status'] === 'failed'
                                        ? 'Resubmit Payment'
                                        : 'Make Payment') ?>
                            </a>

                        <?php endif; ?>

                        <?php if ($booking['status'] === 'pending'): ?>

                            <form method="POST"
                                onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="booking_id"
                                    value="<?= (int)$booking['id'] ?>">

                                <button type="submit" class="cancel-button">
                                    Cancel Booking
                                </button>
                            </form>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-bookings">
            <h2>No bookings yet</h2>
            <p>Your journey reservations will appear here.</p>
            <a href="book.php">Book Your First Journey</a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
