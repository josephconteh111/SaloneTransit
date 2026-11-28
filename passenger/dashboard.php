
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

$stmt = $conn->prepare(
    "SELECT * FROM users WHERE id = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM bookings WHERE user_id = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$totalBookings = $stmt->fetchColumn();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Dashboard | SaloneTransit</title>
 <link rel="stylesheet" href="../assets/style.css?v=10">
</head>
<body>

<header class="dashboard-header">
    <h2>Salone<span>Transit</span></h2>

    <nav>
        <a href="../index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</header>

<main class="dashboard-container">
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="success-message">
        <?= htmlspecialchars($_SESSION['success_message']) ?>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

    <section class="welcome-section">
        <h1>
            Welcome, <?= htmlspecialchars($user['full_name']) ?>!
        </h1>
        <p>Manage your journeys and bookings from one place.</p>
    </section>

    <section class="dashboard-stats">

        <div class="stat-card">
            <h3><?= (int)$totalBookings ?></h3>
            <p>Total Bookings</p>
        </div>

        <div class="stat-card">
            <h3>0</h3>
            <p>Upcoming Journeys</p>
        </div>

        <div class="stat-card">
            <h3>Active</h3>
            <p>Account Status</p>
        </div>

    </section>

    <div class="passenger-action-grid">

    <a href="book.php" class="passenger-action-card book-action">
        <div class="action-icon">🚌</div>
        <div class="action-content">
            <h3>Book a Journey</h3>
            <p>Find routes and book your next trip.</p>
            <span class="action-link">Book your trip →</span>
        </div>
    </a>

    <a href="my_bookings.php" class="passenger-action-card booking-action">
        <div class="action-icon">🎫</div>
        <div class="action-content">
            <h3>My Bookings</h3>
            <p>View and manage your reservations.</p>
            <span class="action-link">View bookings →</span>
        </div>
    </a>

    <a href="profile.php" class="passenger-action-card profile-action">
        <div class="action-icon">👤</div>
        <div class="action-content">
            <h3>My Profile</h3>
            <p>View and update your account details.</p>
            <span class="action-link">Manage profile →</span>
        </div>
    </a>

   <a href="explore_routes.php" class="passenger-action-card routes-action">
        <div class="action-icon">📍</div>
        <div class="action-content">
            <h3>Explore Routes</h3>
            <p>Discover available destinations.</p>
            <span class="action-link">Explore routes →</span>
        </div>
    </a>

</div>