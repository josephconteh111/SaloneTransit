
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT id, full_name, username, email, password, role
         FROM users
         WHERE email = ? OR username = ?
         LIMIT 1"
    );

    $stmt->execute([$login, $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: ../admin/dashboard.php");
        } else {
            header("Location: ../passenger/dashboard.php");
        }
        exit;
    } else {
        $message = "Incorrect username/email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SaloneTransit</title>

    <!-- Correct CSS location -->
    <link rel="stylesheet" href="../assets/style.css?v=4">
</head>

<body class="login-page">

<div class="login-wrapper">

    <div class="login-brand-panel">
        <a href="../index.php" class="login-brand">
            <span class="login-brand-icon">S</span>
            <span>Salone<span>Transit</span></span>
        </a>

        <div class="login-brand-content">
            <span class="login-eyebrow">YOUR JOURNEY STARTS HERE</span>

            <h1>Move smarter.<br>
                Travel <span>better.</span>
            </h1>

            <p>
                Discover routes, book your journeys and manage
                your transportation conveniently with SaloneTransit.
            </p>

            <div class="login-feature">
                <span>✓</span>
                Easy bus and taxi bookings
            </div>

            <div class="login-feature">
                <span>✓</span>
                Manage all your reservations
            </div>

            <div class="login-feature">
                <span>✓</span>
                Convenient travel across Sierra Leone
            </div>
        </div>

        <div class="login-brand-footer">
            SMART TRANSPORTATION FOR SIERRA LEONE
        </div>
    </div>

    <div class="login-form-panel">

        <div class="login-form-content">

            <div class="login-mobile-brand">
                <span class="login-brand-icon">S</span>
                <strong>Salone<span>Transit</span></strong>
            </div>

            <span class="login-welcome-label">WELCOME BACK</span>

            <h2>Sign in to your account</h2>

            <p class="login-description">
                Enter your details below to continue your journey.
            </p>

            <?php if (isset($_GET['registered'])): ?>
                <div class="login-alert success">
                    Account created successfully. Please login.
                </div>
            <?php endif; ?>

            <?php if ($message): ?>
                <div class="login-alert error">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="login-field">
                    <label for="login">Email or Username</label>
                    <input
                        type="text"
                        id="login"
                        name="login"
                        placeholder="Enter your email or username"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="login-submit">
                    Sign In <span>→</span>
                </button>

            </form>

            <div class="login-register">
                Don't have an account?
                <a href="signup.php">Create an account</a>
            </div>

            <a href="../index.php" class="login-home">
                ← Back to homepage
            </a>

        </div>

    </div>

</div>

</body>
</html>
