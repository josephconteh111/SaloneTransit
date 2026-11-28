
<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../passenger/dashboard.php");
    exit;
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $paymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    $adminNote = trim($_POST['admin_note'] ?? '');

    if (!$paymentId || !in_array($action, ['approve', 'reject'], true)) {
        die("Invalid payment request.");
    }

    // Only pending payments can be reviewed
    $check = $conn->prepare(
        "SELECT id FROM payments
         WHERE id = ? AND payment_status = 'pending'"
    );
    $check->execute([$paymentId]);

    if ($check->fetch()) {

        if ($action === 'approve') {
            $update = $conn->prepare(
                "UPDATE payments
                 SET payment_status = 'paid',
                     verified_by = ?,
                     verified_at = NOW(),
                     admin_note = ?
                 WHERE id = ? AND payment_status = 'pending'"
            );

            $update->execute([
                $_SESSION['user_id'],
                $adminNote,
                $paymentId
            ]);

            $message = "Payment approved successfully.";

        } else {
            $update = $conn->prepare(
                "UPDATE payments
                 SET payment_status = 'failed',
                     verified_by = ?,
                     verified_at = NOW(),
                     admin_note = ?
                 WHERE id = ? AND payment_status = 'pending'"
            );

            $update->execute([
                $_SESSION['user_id'],
                $adminNote,
                $paymentId
            ]);

            $message = "Payment rejected successfully.";
        }

    } else {
        $message = "This payment has already been reviewed or does not exist.";
    }
}

// Payment statistics
$totalRevenue = $conn->query(
    "SELECT COALESCE(SUM(amount), 0)
     FROM payments
     WHERE payment_status = 'paid'"
)->fetchColumn();

$pendingCount = $conn->query(
    "SELECT COUNT(*) FROM payments
     WHERE payment_status = 'pending'"
)->fetchColumn();

$paidCount = $conn->query(
    "SELECT COUNT(*) FROM payments
     WHERE payment_status = 'paid'"
)->fetchColumn();

// Fetch all payments
$stmt = $conn->query(
    "SELECT
        p.id,
        p.booking_id,
        p.payment_method,
        p.amount,
        p.transaction_reference,
        p.payment_status,
        p.admin_note,
        p.created_at,
        u.full_name,
        r.origin,
        r.destination,
        b.travel_date
     FROM payments p
     INNER JOIN users u ON p.user_id = u.id
     INNER JOIN bookings b ON p.booking_id = b.id
     INNER JOIN routes r ON b.route_id = r.id
     ORDER BY p.created_at DESC"
);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments | SaloneTransit</title>

    <link rel="stylesheet" href="../assets/style.css?v=16">

    <style>
        .payments-container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 20px;
        }

        .payment-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin: 25px 0;
        }

        .payment-stat {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.07);
            border-left: 5px solid #0b8a50;
        }

        .payment-stat h2 {
            margin: 10px 0 0;
            color: #092b4c;
        }

        .payments-table-wrapper {
            overflow-x: auto;
            background: white;
            padding: 15px;
            border-radius: 12px;
        }

        .payments-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .payments-table th,
        .payments-table td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .payments-table th {
            background: #092b4c;
            color: white;
        }

        .payment-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .payment-badge.paid {
            background: #d9f5e5;
            color: #08743e;
        }

        .payment-badge.pending {
            background: #fff0c2;
            color: #805b00;
        }

        .payment-badge.failed {
            background: #ffe0e0;
            color: #a32020;
        }

        .payment-review-form {
            min-width: 170px;
        }

        .payment-review-form input {
            width: 100%;
            padding: 7px;
            margin-bottom: 7px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .payment-review-form button {
            padding: 7px 10px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            margin: 2px;
        }

        .approve-button {
            background: #0b8a50;
        }

        .reject-button {
            background: #c0392b;
        }

        .payment-message {
            background: #e1f5e8;
            color: #08743e;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        @media(max-width: 600px) {
            .payments-container {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<header class="admin-header">
    <h2>Salone<span>Transit</span> Admin</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="users.php">Passengers</a>
        <a href="routes.php">Routes</a>
        <a href="bookings.php">Bookings</a>
        <a href="payments.php">Payments</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</header>

<main class="payments-container">

    <h1>Payments Management</h1>
    <p>Review passenger transactions and monitor received revenue.</p>

    <?php if ($message !== ''): ?>
        <div class="payment-message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="payment-stats">

        <div class="payment-stat">
            <p>Total Revenue Received</p>
            <h2>SLE <?= number_format((float)$totalRevenue, 2) ?></h2>
        </div>

        <div class="payment-stat">
            <p>Verified Payments</p>
            <h2><?= (int)$paidCount ?></h2>
        </div>

        <div class="payment-stat">
            <p>Pending Payments</p>
            <h2><?= (int)$pendingCount ?></h2>
        </div>

    </section>

    <h2>Passenger Transactions</h2>

    <div class="payments-table-wrapper">

        <table class="payments-table">

            <thead>
                <tr>
                    <th>Passenger</th>
                    <th>Journey</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Reference</th>
                    <th>Status</th>
                    <th>Review Payment</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($payments): ?>

                    <?php foreach ($payments as $payment): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($payment['full_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment['origin']) ?>
                                →
                                <?= htmlspecialchars($payment['destination']) ?>
                                <br>
                                <small>
                                    <?= htmlspecialchars($payment['travel_date']) ?>
                                </small>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    ucwords(str_replace('_', ' ', $payment['payment_method']))
                                ) ?>
                            </td>

                            <td>
                                SLE <?= number_format((float)$payment['amount'], 2) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $payment['transaction_reference'] ?: 'N/A'
                                ) ?>
                            </td>

                            <td>
                                <span class="payment-badge <?= htmlspecialchars($payment['payment_status']) ?>">
                                    <?= htmlspecialchars(ucfirst($payment['payment_status'])) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($payment['payment_status'] === 'pending'): ?>

                                    <form method="POST" class="payment-review-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="payment_id"
                                            value="<?= (int)$payment['id'] ?>"
                                        >

                                        <input
                                            type="text"
                                            name="admin_note"
                                            placeholder="Optional admin note"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="approve"
                                            class="approve-button"
                                            onclick="return confirm('Confirm that you received this payment?')"
                                        >
                                            Approve
                                        </button>

                                        <button
                                            type="submit"
                                            name="action"
                                            value="reject"
                                            class="reject-button"
                                            onclick="return confirm('Are you sure you want to reject this payment?')"
                                        >
                                            Reject
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span>Reviewed</span>

                                    <?php if (!empty($payment['admin_note'])): ?>
                                        <br>
                                        <small>
                                            <?= htmlspecialchars($payment['admin_note']) ?>
                                        </small>
                                    <?php endif; ?>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No payment transactions found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
