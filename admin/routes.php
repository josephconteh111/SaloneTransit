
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

$message = '';
$editRoute = null;

// Add or update a route
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $routeId = (int)($_POST['route_id'] ?? 0);
    $origin = trim($_POST['origin'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $transportType = $_POST['transport_type'] ?? '';
    $fare = (float)($_POST['fare'] ?? 0);
    $departureTime = $_POST['departure_time'] ?? '';
    $seats = $_POST['seats_available'] ?? '';

    if (
        $origin === '' ||
        $destination === '' ||
        !in_array($transportType, ['bus', 'taxi'], true) ||
        $fare <= 0
    ) {
        $message = "Please enter valid route details and a fare greater than zero.";
    } elseif (
        $transportType === 'bus' &&
        ($departureTime === '' || !ctype_digit((string)$seats) || (int)$seats < 1)
    ) {
        $message = "Bus routes require a departure time and at least one available seat.";
    } else {
        $departureTime = $transportType === 'bus' ? $departureTime : null;
        $seats = $transportType === 'bus' ? (int)$seats : null;

        if ($routeId > 0) {
            $stmt = $conn->prepare(
                "UPDATE routes
                 SET origin = ?, destination = ?, transport_type = ?,
                     fare = ?, departure_time = ?, seats_available = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $origin, $destination, $transportType,
                $fare, $departureTime, $seats, $routeId
            ]);

            $message = "Route updated successfully.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO routes
                 (origin, destination, transport_type, fare,
                  departure_time, seats_available, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'active')"
            );

            $stmt->execute([
                $origin, $destination, $transportType,
                $fare, $departureTime, $seats
            ]);

            $message = "New route added successfully.";
        }
    }
}

// Activate or deactivate a route
if (isset($_GET['toggle'])) {
    $routeId = (int)$_GET['toggle'];

    $stmt = $conn->prepare(
        "UPDATE routes
         SET status = CASE
             WHEN status = 'active' THEN 'inactive'
             ELSE 'active'
         END
         WHERE id = ?"
    );

    $stmt->execute([$routeId]);

    header("Location: routes.php");
    exit;
}

// Load route for editing
if (isset($_GET['edit'])) {
    $routeId = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM routes WHERE id = ?");
    $stmt->execute([$routeId]);
    $editRoute = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Retrieve all routes
$routes = $conn->query(
    "SELECT * FROM routes ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Route Management | SaloneTransit</title>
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

        .route-container {
            width: 92%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .route-form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.06);
            margin-bottom: 30px;
        }

        .route-form h2 {
            color: #102a43;
            margin-bottom: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .route-form label {
            display: block;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .route-form input,
        .route-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .route-form button {
            margin-top: 20px;
            padding: 12px 22px;
            background: #0878d1;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .message {
            background: #e8f5e9;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .table-wrapper {
            overflow-x: auto;
            background: white;
            padding: 15px;
            border-radius: 10px;
        }

        .route-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .route-table th,
        .route-table td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .route-table th {
            background: #f2f6fa;
        }

        .route-table a {
            color: #0878d1;
            text-decoration: none;
        }

        .status-active {
            color: green;
            font-weight: bold;
        }

        .status-inactive {
            color: #c0392b;
            font-weight: bold;
        }

        @media(max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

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

<main class="route-container">

    <h1>Route Management</h1>
    <p>Add, update and manage bus and taxi routes.</p>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="route-form">

        <h2><?= $editRoute ? 'Edit Route' : 'Add New Route' ?></h2>

        <form method="POST">

            <input
                type="hidden"
                name="route_id"
                value="<?= (int)($editRoute['id'] ?? 0) ?>"
            >

            <div class="form-grid">

                <div>
                    <label>Origin</label>
                    <input type="text" name="origin" required
                        value="<?= htmlspecialchars($editRoute['origin'] ?? '') ?>">
                </div>

                <div>
                    <label>Destination</label>
                    <input type="text" name="destination" required
                        value="<?= htmlspecialchars($editRoute['destination'] ?? '') ?>">
                </div>

                <div>
                    <label>Transport Type</label>
                    <select name="transport_type" id="transport_type" required>
                        <option value="bus"
                            <?= ($editRoute['transport_type'] ?? '') === 'bus' ? 'selected' : '' ?>>
                            Bus
                        </option>
                        <option value="taxi"
                            <?= ($editRoute['transport_type'] ?? '') === 'taxi' ? 'selected' : '' ?>>
                            Taxi
                        </option>
                    </select>
                </div>

                <div>
                    <label>Fare (SLE)</label>
                    <input type="number" name="fare" min="0.01" step="0.01"
                        required value="<?= htmlspecialchars($editRoute['fare'] ?? '') ?>">
                </div>

                <div id="departure-field">
                    <label>Departure Time (Bus)</label>
                    <input type="time" name="departure_time"
                        value="<?= htmlspecialchars($editRoute['departure_time'] ?? '') ?>">
                </div>

                <div id="seats-field">
                    <label>Available Seats (Bus)</label>
                    <input type="number" name="seats_available" min="1"
                        value="<?= htmlspecialchars($editRoute['seats_available'] ?? '') ?>">
                </div>

            </div>

            <button type="submit">
                <?= $editRoute ? 'Update Route' : 'Add Route' ?>
            </button>

            <?php if ($editRoute): ?>
                <a href="routes.php">Cancel Editing</a>
            <?php endif; ?>

        </form>
    </section>

    <h2>All Routes</h2>

    <div class="table-wrapper">
        <table class="route-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Origin</th>
                    <th>Destination</th>
                    <th>Type</th>
                    <th>Fare (SLE)</th>
                    <th>Departure</th>
                    <th>Seats</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($routes as $route): ?>
                    <tr>
                        <td><?= (int)$route['id'] ?></td>
                        <td><?= htmlspecialchars($route['origin']) ?></td>
                        <td><?= htmlspecialchars($route['destination']) ?></td>
                        <td><?= ucfirst(htmlspecialchars($route['transport_type'])) ?></td>
                        <td><?= number_format((float)$route['fare'], 2) ?></td>
                        <td><?= htmlspecialchars($route['departure_time'] ?? 'Flexible') ?></td>
                        <td><?= htmlspecialchars($route['seats_available'] ?? 'N/A') ?></td>

                        <td class="<?= $route['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                            <?= ucfirst(htmlspecialchars($route['status'])) ?>
                        </td>

                        <td>
                            <a href="routes.php?edit=<?= (int)$route['id'] ?>">Edit</a>
                            |
                            <a href="routes.php?toggle=<?= (int)$route['id'] ?>"
                               onclick="return confirm('Change this route status?')">
                                <?= $route['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($routes) === 0): ?>
                    <tr>
                        <td colspan="9">No routes have been added yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

<script>
const transportType = document.getElementById('transport_type');
const departureField = document.getElementById('departure-field');
const seatsField = document.getElementById('seats-field');

function updateTransportFields() {
    const isBus = transportType.value === 'bus';

    departureField.style.display = isBus ? 'block' : 'none';
    seatsField.style.display = isBus ? 'block' : 'none';

    departureField.querySelector('input').required = isBus;
    seatsField.querySelector('input').required = isBus;
}

transportType.addEventListener('change', updateTransportFields);
updateTransportFields();
</script>

</body>
</html>
