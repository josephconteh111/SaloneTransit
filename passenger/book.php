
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
    "SELECT * FROM routes
     WHERE status = 'active'
     ORDER BY origin, destination"
);

$routes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $route_id = filter_input(INPUT_POST, 'route_id', FILTER_VALIDATE_INT);
    $travel_date = $_POST['travel_date'] ?? '';
    $travel_time = $_POST['travel_time'] ?? '';
    $passengers = filter_input(INPUT_POST, 'passengers', FILTER_VALIDATE_INT);

    if (!$route_id || !$passengers || !$travel_date) {
        $message = "Please complete all required fields.";
    } elseif ($travel_date < date('Y-m-d')) {
        $message = "Please choose today or a future travel date.";
    } else {
        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT * FROM routes
                 WHERE id = ? AND status = 'active'
                 FOR UPDATE"
            );
            $stmt->execute([$route_id]);
            $route = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$route) {
                throw new Exception("This route is no longer available.");
            }

            $type = $route['transport_type'];

            if ($type === 'bus') {
                if ($passengers > 40) {
                    throw new Exception("You can book a maximum of 40 seats.");
                }

                $bookedStmt = $conn->prepare(
                    "SELECT COALESCE(SUM(passengers), 0)
                     FROM bookings
                     WHERE route_id = ?
                     AND travel_date = ?
                     AND status IN ('pending', 'confirmed')"
                );
                $bookedStmt->execute([$route_id, $travel_date]);
                $alreadyBooked = (int)$bookedStmt->fetchColumn();

                $available = (int)$route['seats_available'] - $alreadyBooked;

                if ($passengers > $available) {
                    throw new Exception(
                        "Only {$available} seats are available for this date."
                    );
                }

                $selectedTime = $route['departure_time'];

            } else {
                if ($passengers > 4) {
                    throw new Exception(
                        "Taxi bookings allow a maximum of 4 passengers."
                    );
                }

                if (
                    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $travel_time)
                ) {
                    throw new Exception("Please choose a valid pickup time.");
                }

                $selectedTime = $travel_time . ':00';
            }

            $totalFare = $type === 'bus'
                ? (float)$route['fare'] * $passengers
                : (float)$route['fare'];

            $insert = $conn->prepare(
                "INSERT INTO bookings
                (user_id, route_id, travel_date, travel_time,
                 passengers, total_fare, status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')"
            );

            $insert->execute([
                $_SESSION['user_id'],
                $route_id,
                $travel_date,
                $selectedTime,
                $passengers,
                $totalFare
            ]);

            $conn->commit();

$_SESSION['success_message'] = "Your journey has been booked successfully!";

session_write_close();

header("Location: http://localhost/salone_transit_final/passenger/dashboard.php", true, 303);
exit;
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Journey | SaloneTransit</title>
  <<link rel="stylesheet" href="../assets/style.css?v=11">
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
        <h1>Book Your Journey</h1>
        <p>Choose a bus or taxi and plan your next trip.</p>
    </div>

    <?php if ($message): ?>
        <div class="booking-message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (count($routes) > 0): ?>

    <div class="booking-card">
        <form method="POST">

            <label for="route_id">Choose Transport Route</label>
            <select name="route_id" id="route_id" required>
                <option value="">Select a route</option>

                <?php foreach ($routes as $route): ?>
                    <option
                        value="<?= (int)$route['id'] ?>"
                        data-type="<?= htmlspecialchars($route['transport_type']) ?>"
                    >
                        <?= htmlspecialchars($route['origin']) ?>
                        to
                        <?= htmlspecialchars($route['destination']) ?>
                        —
                        <?= strtoupper(htmlspecialchars($route['transport_type'])) ?>
                        —
                        SLE <?= number_format((float)$route['fare'], 2) ?>
                        <?= $route['transport_type'] === 'bus'
                            ? 'per passenger'
                            : 'per taxi ride' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="travel_date">Travel Date</label>
            <input
                type="date"
                name="travel_date"
                id="travel_date"
                min="<?= date('Y-m-d') ?>"
                required
            >

            <div id="bus-info" class="transport-info">
                <p>Bus departure times are fixed for each route.</p>
            </div>

            <div id="taxi-info" class="transport-info" hidden>
                <label for="travel_time">Preferred Pickup Time</label>
                <input type="time" name="travel_time" id="travel_time">
                <p>Taxi requests are subject to confirmation.</p>
            </div>

            <label for="passengers">Number of Passengers</label>
            <input
                type="number"
                name="passengers"
                id="passengers"
                min="1"
                max="40"
                value="1"
                required
            >

            <button type="submit">Submit Booking Request</button>

        </form>
    </div>

    <?php else: ?>
        <p>No active routes are available at the moment.</p>
    <?php endif; ?>

</main>

<script>
const routeSelect = document.getElementById('route_id');
const passengersInput = document.getElementById('passengers');
const taxiInfo = document.getElementById('taxi-info');
const busInfo = document.getElementById('bus-info');
const travelTime = document.getElementById('travel_time');

function updateTransportFields() {
    const option = routeSelect.options[routeSelect.selectedIndex];
    const type = option ? option.dataset.type : '';

    const isTaxi = type === 'taxi';

    taxiInfo.hidden = !isTaxi;
    busInfo.hidden = isTaxi;
    travelTime.required = isTaxi;

    passengersInput.max = isTaxi ? 4 : 40;
    if (Number(passengersInput.value) > Number(passengersInput.max)) {
        passengersInput.value = passengersInput.max;
    }
}

routeSelect.addEventListener('change', updateTransportFields);
updateTransportFields();
</script>

</body>
</html>
