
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

$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);

if (!$bookingId) {
    header("Location: my_bookings.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT b.*, r.origin, r.destination, r.transport_type
    FROM bookings b
    JOIN routes r ON b.route_id = r.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header("Location: my_bookings.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT * FROM payments
    WHERE booking_id = ? AND user_id = ?
");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['payment_method'] ?? '';
    $reference = trim($_POST['transaction_reference'] ?? '');

    $allowedMethods = [
        'orange_money',
        'afrimoney',
        'pay_on_pickup',
        'pay_at_terminal'
    ];

    if (!in_array($method, $allowedMethods, true)) {
        $message = "Please select a valid payment method.";
    } elseif (
        in_array($method, ['orange_money', 'afrimoney'], true)
        && $reference === ''
    ) {
        $message = "Please enter your transaction reference.";
    } elseif (strlen($reference) > 100) {
        $message = "Transaction reference is too long.";
    } elseif ($payment && $payment['payment_status'] === 'paid') {
        $message = "This booking has already been paid.";
    } else {
        try {
            if ($payment) {
                $stmt = $conn->prepare("
                    UPDATE payments
                    SET payment_method = ?,
                        transaction_reference = ?,
                        payment_status = 'pending',
                        admin_note = NULL,
                        verified_by = NULL,
                        verified_at = NULL
                    WHERE id = ? AND user_id = ?
                ");

                $stmt->execute([
                    $method,
                    $reference ?: null,
                    $payment['id'],
                    $_SESSION['user_id']
                ]);
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO payments
                    (booking_id, user_id, payment_method, amount,
                     transaction_reference, payment_status)
                    VALUES (?, ?, ?, ?, ?, 'pending')
                ");

                $stmt->execute([
                    $bookingId,
                    $_SESSION['user_id'],
                    $method,
                    $booking['total_fare'],
                    $reference ?: null
                ]);
            }

          $_SESSION['success_message'] = "Your payment details have been submitted successfully! Awaiting admin verification.";

session_write_close();

header("Location: dashboard.php", true, 303);
exit;

        } catch (PDOException $e) {
            $message = "Unable to submit payment. Please try again.";
        }
    }
}

$stmt = $conn->prepare("
    SELECT * FROM payments
    WHERE booking_id = ? AND user_id = ?
");
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment | SaloneTransit</title>
    <link rel="stylesheet" href="../assets/style.css?v=13">
</head>
<body>

<header class="dashboard-header">
    <h2>Salone<span>Transit</span></h2>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="my_bookings.php">My Bookings</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</header>

<main class="booking-container">

    <div class="booking-heading">
        <h1>Complete Your Payment</h1>
        <p>Choose a payment method for your journey.</p>
    </div>

    <?php if (isset($_GET['submitted'])): ?>
        <div class="success-message">
            Payment details submitted. Awaiting administrator verification.
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="booking-message error">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="booking-card">
        <h2>Journey Details</h2>

        <p>
            <strong>Route:</strong>
            <?= htmlspecialchars($booking['origin']) ?>
            to
            <?= htmlspecialchars($booking['destination']) ?>
        </p>

        <p>
            <strong>Travel Date:</strong>
            <?= htmlspecialchars($booking['travel_date']) ?>
        </p>

        <p>
            <strong>Amount:</strong>
            SLE <?= number_format((float)$booking['total_fare'], 2) ?>
        </p>

        <?php if ($payment): ?>
            <p>
                <strong>Payment Status:</strong>
                <?= htmlspecialchars(ucfirst($payment['payment_status'])) ?>
            </p>

            <?php if ($payment['payment_status'] === 'paid'): ?>
                <p>Your payment has already been verified.</p>
            <?php else: ?>
                <p>Your payment submission is awaiting verification or can be updated below.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$payment || $payment['payment_status'] !== 'paid'): ?>

        <form method="POST">

            <label for="payment_method">Choose Payment Method</label>

            <select name="payment_method" id="payment_method" required>
                <option value="">Select payment method</option>
                <option value="orange_money">Orange Money</option>
                <option value="afrimoney">Afrimoney</option>
                <option value="pay_on_pickup">Pay on Pickup</option>
                <option value="pay_at_terminal">Pay at Terminal</option>
            </select>

            <div id="mobile-payment">
                <label for="transaction_reference">
                    Mobile Money Transaction Reference
                </label>
                <input
                    type="text"
                    name="transaction_reference"
                    id="transaction_reference"
                    maxlength="100"
                    placeholder="Enter your transaction reference"
                >
            </div>

            <button type="submit">Submit Payment Details</button>

        </form>

        <?php endif; ?>

    </div>

</main>

<script>
const paymentMethod = document.getElementById('payment_method');
const mobilePayment = document.getElementById('mobile-payment');
const referenceInput = document.getElementById('transaction_reference');

function updatePaymentFields() {
    if (!paymentMethod) return;

    const isMobile = ['orange_money', 'afrimoney'].includes(paymentMethod.value);

    mobilePayment.hidden = !isMobile;
    referenceInput.required = isMobile;
}

if (paymentMethod) {
    paymentMethod.addEventListener('change', updatePaymentFields);
    updatePaymentFields();
}
</script>

</body>
</html>
