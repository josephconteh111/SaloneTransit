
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

$stmt = $conn->query(
    "SELECT * FROM routes WHERE status = 'active' ORDER BY origin, destination"
);
$routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Routes | SaloneTransit</title>
    <link rel="stylesheet" href="../assets/style.css?v=12">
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

<main class="booking-container">
    <div class="booking-heading">
        <h1>Explore Routes</h1>
        <p>Discover available bus and taxi destinations across Sierra Leone.</p>
    </div>

    <div class="route-explore-grid">
        <?php if (count($routes) > 0): ?>
            <?php foreach ($routes as $route): ?>
                <div class="route-explore-card">
                    <span class="route-type">
                        <?= strtoupper(htmlspecialchars($route['transport_type'])) ?>
                    </span>

                    <h3>
                        <?= htmlspecialchars($route['origin']) ?>
                        <span>→</span>
                        <?= htmlspecialchars($route['destination']) ?>
                    </h3>

                    <p>
                        Fare:
                        <strong>SLE <?= number_format((float)$route['fare'], 2) ?></strong>
                        <?= $route['transport_type'] === 'bus'
                            ? 'per passenger'
                            : 'per taxi ride' ?>
                    </p>

                    <?php if ($route['transport_type'] === 'bus'): ?>
                        <p>Departure: <?= htmlspecialchars($route['departure_time']) ?></p>
                    <?php else: ?>
                        <p>Transport: Taxi pickup by arrangement</p>
                    <?php endif; ?>

                    <a href="book.php" class="btn btn-primary">Book This Route</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No active routes are currently available.</p>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
