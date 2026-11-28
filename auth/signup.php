
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($full_name === '' || $email === '' ||
        $username === '' || $password === '') {
        $message = "Please complete all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? OR username = ?"
        );
        $check->execute([$email, $username]);

        if ($check->fetch()) {
            $message = "Email or username already exists.";
        } else {
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, username, password, role)
                VALUES (?, ?, ?, ?, 'passenger')"
            );

            $stmt->execute([
                $full_name,
                $email,
                $username,
                $hashed_password
            ]);

            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | SaloneTransit</title>
    <link rel="stylesheet" href="../assets/style.css?v=5">
</head>

<body class="login-page">

<div class="login-wrapper">

    <div class="login-brand-panel">
        <a href="../index.php" class="login-brand">
            <span class="login-brand-icon">S</span>
            <span>Salone<span>Transit</span></span>
        </a>

        <div class="login-brand-content">
            <span class="login-eyebrow">WELCOME TO SALONETRANSIT</span>

            <h1>Your journey.<br>
                Your way.<br>
                <span>Start here.</span>
            </h1>

            <p>
                Join SaloneTransit and experience a smarter,
                simpler and more convenient way to travel
                across Sierra Leone.
            </p>

            <div class="login-feature">
                <span>✓</span>
                Create and manage your bookings
            </div>

            <div class="login-feature">
                <span>✓</span>
                Explore bus and taxi services
            </div>

            <div class="login-feature">
                <span>✓</span>
                Keep track of your journeys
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

            <span class="login-welcome-label">GET STARTED</span>

            <h2>Create your account</h2>

            <p class="login-description">
                Enter your details to join SaloneTransit.
            </p>

            <?php if (!empty($message)): ?>
                <div class="login-alert error">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="login-field">
                    <label>Full Name</label>
                    <input type="text" name="full_name"
                        placeholder="Enter your full name" required>
                </div>

                <div class="login-field">
                    <label>Email Address</label>
                    <input type="email" name="email"
                        placeholder="Enter your email" required>
                </div>

                <div class="login-field">
                    <label>Username</label>
                    <input type="text" name="username"
                        placeholder="Choose a username" required>
                </div>

                <div class="login-field">
                    <label>Password</label>
                    <input type="password" name="password"
                        placeholder="Create a password" required>
                </div>

                <button type="submit" class="login-submit">
                    Create Account <span>→</span>
                </button>

            </form>

            <div class="login-register">
                Already have an account?
                <a href="login.php">Sign in</a>
            </div>

            <a href="../index.php" class="login-home">
                ← Back to homepage
            </a>

        </div>
    </div>
</div>

</body>
</html>
