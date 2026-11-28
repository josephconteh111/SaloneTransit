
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

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $conn->prepare(
        "SELECT id, full_name, email, username, phone, created_at
         FROM users
         WHERE role = 'passenger'
         AND (full_name LIKE :search
         OR email LIKE :search
         OR username LIKE :search)
         ORDER BY created_at DESC"
    );

    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt = $conn->query(
        "SELECT id, full_name, email, username, phone, created_at
         FROM users
         WHERE role = 'passenger'
         ORDER BY created_at DESC"
    );
}

$passengers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Management | SaloneTransit</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .admin-container {
            width: 92%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .admin-page-heading {
            margin-bottom: 25px;
        }

        .admin-page-heading h1 {
            color: #102a43;
            margin-bottom: 8px;
        }

        .admin-nav {
            background: #102a43;
            padding: 18px 4%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .admin-nav a {
            color: white;
            text-decoration: none;
            margin-right: 18px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-form input {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            min-width: 230px;
        }

        .search-form button {
            background: #0878d1;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .admin-table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .admin-table th,
        .admin-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .admin-table th {
            background: #f2f6fa;
            color: #102a43;
        }

        .passenger-count {
            margin-bottom: 15px;
            color: #526477;
        }

        .empty-message {
            padding: 25px;
            text-align: center;
            color: #777;
        }

        @media (max-width: 600px) {
            .admin-nav {
                flex-direction: column;
                align-items: flex-start;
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

<main class="admin-container">

    <div class="admin-page-heading">
        <h1>Passenger Management</h1>
        <p>View and search registered SaloneTransit passengers.</p>
    </div>

    <form method="GET" class="search-form">
        <input
            type="text"
            name="search"
            placeholder="Search name, email or username"
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit">Search</button>

        <a href="users.php">Clear</a>
    </form>

    <p class="passenger-count">
        Registered passengers: <strong><?= count($passengers) ?></strong>
    </p>

    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Phone</th>
                    <th>Date Registered</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($passengers) > 0): ?>

                    <?php foreach ($passengers as $passenger): ?>
                        <tr>
                            <td><?= (int)$passenger['id'] ?></td>
                            <td><?= htmlspecialchars($passenger['full_name']) ?></td>
                            <td><?= htmlspecialchars($passenger['email']) ?></td>
                            <td><?= htmlspecialchars($passenger['username']) ?></td>
                            <td><?= htmlspecialchars($passenger['phone'] ?? 'Not provided') ?></td>
                            <td><?= date('d M Y', strtotime($passenger['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-message">
                            No passengers found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

</body>
</html>
