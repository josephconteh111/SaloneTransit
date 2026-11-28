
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

// Dashboard statistics
$totalUsers = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'passenger'"
)->fetchColumn();

$totalRoutes = $conn->query(
    "SELECT COUNT(*) FROM routes WHERE status = 'active'"
)->fetchColumn();

$totalBookings = $conn->query(
    "SELECT COUNT(*) FROM bookings"
)->fetchColumn();

$pendingBookings = $conn->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'pending'"
)->fetchColumn();

$confirmedBookings = $conn->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'"
)->fetchColumn();
// Payment statistics
$totalRevenue = $conn->query(
    "SELECT COALESCE(SUM(amount), 0)
     FROM payments
     WHERE payment_status = 'paid'"
)->fetchColumn();

$paidPayments = $conn->query(
    "SELECT COUNT(*) FROM payments
     WHERE payment_status = 'paid'"
)->fetchColumn();

$pendingPayments = $conn->query(
    "SELECT COUNT(*) FROM payments
     WHERE payment_status = 'pending'"
)->fetchColumn();

$failedPayments = $conn->query(
    "SELECT COUNT(*) FROM payments
     WHERE payment_status = 'failed'"
)->fetchColumn();

// Recent bookings
$stmt = $conn->query(
    "SELECT
        bookings.id,
        bookings.travel_date,
        bookings.total_fare,
        bookings.status,
        users.full_name,
        routes.origin,
        routes.destination,
        routes.transport_type
     FROM bookings
     INNER JOIN users ON bookings.user_id = users.id
     INNER JOIN routes ON bookings.route_id = routes.id
     ORDER BY bookings.created_at DESC
     LIMIT 5"
);

$recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | SaloneTransit</title>
   <link rel="stylesheet" href="../assets/style.css?v=15">
</head>
<body>

<header class="admin-header">
    <h2>Salone<span>Transit</span> Admin</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="users.php">Passengers</a>
        <a href="routes.php">Routes</a>
        <a href="bookings.php">Bookings</a>
        <a href="../auth/logout.php">Logout</a>
        <a href="payments.php">Payments</a>
    </nav>
</header>

<main class="admin-container">

    <section class="admin-welcome">
        <div>
            <h1>Administrator Dashboard</h1>
            <p>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>.</p>
        </div>
        <span class="admin-tag">ADMINISTRATOR</span>
    </section>

    <section class="admin-stats">

        <div class="admin-stat-card">
            <span>Total Passengers</span>
            <h2><?= (int)$totalUsers ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Active Routes</span>
            <h2><?= (int)$totalRoutes ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Total Bookings</span>
            <h2><?= (int)$totalBookings ?></h2>
        </div>

        <div class="admin-stat-card">
            <span>Pending Bookings</span>
            <h2><?= (int)$pendingBookings ?></h2>
        </div>

    </section>

    <section class="admin-overview">
        <h2>Booking Overview</h2>

        <div class="overview-grid">
            <div class="overview-card">
                <h3><?= (int)$pendingBookings ?></h3>
                <p>Awaiting Review</p>
            </div>

            <div class="overview-card">
                <h3><?= (int)$confirmedBookings ?></h3>
                <p>Confirmed Bookings</p>
            </div>
        </div>
    </section>

    <section class="admin-recent">
        <section class="admin-overview">
    <h2>Payments & Revenue</h2>

    <div class="overview-grid">

        <div class="overview-card">
            <h3>
                SLE <?= number_format((float)$totalRevenue, 2) ?>
            </h3>
            <p>Total Revenue Received</p>
        </div>

        <div class="overview-card">
            <h3><?= (int)$paidPayments ?></h3>
            <p>Verified Payments</p>
        </div>

        <div class="overview-card">
            <h3><?= (int)$pendingPayments ?></h3>
            <p>Pending Payments</p>
        </div>

        <div class="overview-card">
            <h3><?= (int)$failedPayments ?></h3>
            <p>Failed Payments</p>
        </div>

    </div>

    <p>
        <a href="payments.php" class="payment-button">
            Manage Payments →
        </a>
    </p>
</section>
        <h2>Recent Bookings</h2>

        <?php if ($recentBookings): ?>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Passenger</th>
                        <th>Journey</th>
                        <th>Transport</th>
                        <th>Date</th>
                        <th>Fare</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                    <tr>
                        <td><?= htmlspecialchars($booking['full_name']) ?></td>

                        <td>
                            <?= htmlspecialchars($booking['origin']) ?>
                            →
                            <?= htmlspecialchars($booking['destination']) ?>
                        </td>

                        <td><?= ucfirst(htmlspecialchars($booking['transport_type'])) ?></td>

                        <td><?= htmlspecialchars($booking['travel_date']) ?></td>

                        <td>
                            SLE <?= number_format((float)$booking['total_fare'], 2) ?>
                        </td>

                        <td>
                            <span class="status <?= htmlspecialchars($booking['status']) ?>">
                                <?= ucfirst(htmlspecialchars($booking['status'])) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
            <p>No bookings have been made yet.</p>
        <?php endif; ?>

    </section>

    <section class="admin-quick-links">
        <h2>Management Centre</h2>

        <div class="action-grid">

            <a href="users.php" class="action-card">
                <h3>Manage Passengers</h3>
                <p>View registered passenger accounts.</p>
            </a>

            <a href="routes.php" class="action-card">
                <h3>Manage Routes</h3>
                <p>Add and update buses, taxis and fares.</p>
            </a>

            <a href="bookings.php" class="action-card">
                <h3>Manage Bookings</h3>
                <a href="payments.php" class="action-card">
    <h3>Manage Payments</h3>
    <p>Verify Orange Money and Afrimoney transactions, approve payments and monitor revenue.</p>
</a>
                <p>Review and manage passenger requests.</p>
            </a>

        </div>
    </section>

</main>

</body>
</html>
