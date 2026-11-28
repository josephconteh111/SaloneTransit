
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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid security token.");
    }

    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    $allowedTransitions = [
        'confirmed' => ['pending'],
        'cancelled' => ['pending', 'confirmed'],
        'completed' => ['confirmed']
    ];

    if (!isset($allowedTransitions[$newStatus])) {
        $message = "Invalid booking action.";
    } else {
        $allowedPrevious = $allowedTransitions[$newStatus];
        $placeholders = implode(',', array_fill(0, count($allowedPrevious), '?'));

        $stmt = $conn->prepare(
            "UPDATE bookings
             SET status = ?
             WHERE id = ?
             AND status IN ($placeholders)"
        );

        $stmt->execute(array_merge(
            [$newStatus, $bookingId],
            $allowedPrevious
        ));

        $message = $stmt->rowCount() > 0
            ? "Booking status updated successfully."
            : "Booking was not updated. It may already have changed.";
    }
}

$stmt = $conn->query(
    "SELECT
        bookings.id,
        bookings.travel_date,
        bookings.travel_time,
        bookings.passengers,
        bookings.total_fare,
        bookings.status,
        bookings.created_at,
        users.full_name,
        users.email,
        users.phone,
        routes.origin,
        routes.destination,
        routes.transport_type
     FROM bookings
     INNER JOIN users ON bookings.user_id = users.id
     INNER JOIN routes ON bookings.route_id = routes.id
     ORDER BY bookings.created_at DESC"
);

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Management | SaloneTransit</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .admin-nav {
            background: #102a43;
            padding: 18px 4%;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .admin-nav a {
            color: white;
            text-decoration: none;
            margin-right: 18px;
        }

        .booking-container {
            width: 94%;
            max-width: 1400px;
            margin: 40px auto;
        }

        .booking-container h1 {
            color: #102a43;
        }

        .booking-table-wrapper {
            overflow-x: auto;
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.06);
        }

        .booking-table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
        }

        .booking-table th,
        .booking-table td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .booking-table th {
            background: #f2f6fa;
            color: #102a43;
        }

        .status {
            font-weight: bold;
            text-transform: capitalize;
        }

        .pending { color: #b7791f; }
        .confirmed { color: #16803c; }
        .cancelled { color: #c0392b; }
        .completed { color: #0878d1; }

        .action-form {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .action-form button {
            border: none;
            border-radius: 5px;
            padding: 8px 10px;
            color: white;
            cursor: pointer;
        }

        .confirm-btn { background: #16803c; }
        .cancel-btn { background: #c0392b; }
        .complete-btn { background: #0878d1; }

        .message {
            background: #e8f5e9;
            padding: 12px;
            border-radius: 6px;
            margin: 20px 0;
        }

        .booking-count {
            color: #526477;
            margin-bottom: 18px;
        }

        @media(max-width: 650px) {
            .admin-nav {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<nav class="admin-nav">
    <strong style="color:white;">SaloneTransit Admin</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="users.php">Passengers</a>
        <a href="routes.php">Routes</a>
        <a href="bookings.php">Bookings</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<main class="booking-container">

    <h1>Booking Management</h1>
    <p>Review and manage all passenger transportation bookings.</p>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <p class="booking-count">
        Total bookings: <strong><?= count($bookings) ?></strong>
    </p>

    <div class="booking-table-wrapper">

        <table class="booking-table">

            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Passenger</th>
                    <th>Contact</th>
                    <th>Journey</th>
                    <th>Transport</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Passengers</th>
                    <th>Total Fare</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($bookings as $booking): ?>

                <tr>
                    <td>#<?= (int)$booking['id'] ?></td>

                    <td><?= htmlspecialchars($booking['full_name']) ?></td>

                    <td>
                        <?= htmlspecialchars($booking['email']) ?><br>
                        <?= htmlspecialchars($booking['phone'] ?? 'No phone') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($booking['origin']) ?>
                        →
                        <?= htmlspecialchars($booking['destination']) ?>
                    </td>

                    <td><?= ucfirst(htmlspecialchars($booking['transport_type'])) ?></td>

                    <td><?= htmlspecialchars($booking['travel_date']) ?></td>

                    <td><?= htmlspecialchars($booking['travel_time'] ?? 'Flexible') ?></td>

                    <td><?= (int)$booking['passengers'] ?></td>

                    <td>SLE <?= number_format((float)$booking['total_fare'], 2) ?></td>

                    <td>
                        <span class="status <?= htmlspecialchars($booking['status']) ?>">
                            <?= ucfirst(htmlspecialchars($booking['status'])) ?>
                        </span>
                    </td>

                    <td>
                        <?php if ($booking['status'] === 'pending'): ?>

                            <form method="POST" class="action-form">
                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="booking_id"
                                    value="<?= (int)$booking['id'] ?>">

                                <button class="confirm-btn" name="status"
                                    value="confirmed">Confirm</button>

                                <button class="cancel-btn" name="status"
                                    value="cancelled"
                                    onclick="return confirm('Cancel this booking?')">
                                    Cancel
                                </button>
                            </form>

                        <?php elseif ($booking['status'] === 'confirmed'): ?>

                            <form method="POST" class="action-form">
                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="booking_id"
                                    value="<?= (int)$booking['id'] ?>">

                                <button class="complete-btn" name="status"
                                    value="completed">Complete</button>

                                <button class="cancel-btn" name="status"
                                    value="cancelled"
                                    onclick="return confirm('Cancel this booking?')">
                                    Cancel
                                </button>
                            </form>

                        <?php else: ?>
                            No action available
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endforeach; ?>

            <?php if (count($bookings) === 0): ?>
                <tr>
                    <td colspan="11">No bookings have been made yet.</td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

</body>
</html>
