
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';

// Preserve return destination
$returnTo = $_GET['return'] ?? $_POST['return'] ?? '';

// Validate return destination
if (
    strpos($returnTo, 'passenger/book.php') !== 0 ||
    strpos($returnTo, '..') !== false ||
    strpos($returnTo, '://') !== false ||
    strpos($returnTo, '\\') !== false
) {
    $returnTo = '';
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate required fields
    if (
        $full_name === '' ||
        $email === '' ||
        $username === '' ||
        $password === ''
    ) {
        $message = "Please complete all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";

    } else {

        // Check whether email or username already exists
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? OR username = ?"
        );

        $check->execute([$email, $username]);

        if ($check->fetch()) {

            $message = "Email or username already exists.";

        } else {

            // Hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert new passenger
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

            // Redirect to login after registration
            header(
                "Location: login.php?registered=1&return=" .
                urlencode($returnTo)
            );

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
    <link rel="stylesheet" href="../assets/redesign.css">

</head>

<body class="login-page">

<div class="login-wrapper">

    <!-- LEFT BRANDING SECTION -->
    <div class="login-brand-panel">

        <a href="../index.php" class="login-brand">

            <span class="login-brand-icon">S</span>

            <span>
                Salone<span>Transit</span>
            </span>

        </a>

        <div class="login-brand-content">

            <span class="login-eyebrow">
                WELCOME TO SALONETRANSIT
            </span>

            <h1>
                Your journey.<br>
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


    <!-- RIGHT SIGNUP FORM SECTION -->
    <div class="login-form-panel">

        <div class="login-form-content">

            <div class="login-mobile-brand">

                <span class="login-brand-icon">S</span>

                <strong>
                    Salone<span>Transit</span>
                </strong>

            </div>

            <span class="login-welcome-label">
                GET STARTED
            </span>

            <h2>Create your account</h2>

            <p class="login-description">
                Enter your details to join SaloneTransit.
            </p>


            <!-- ERROR MESSAGE -->
            <?php if (!empty($message)): ?>

                <div class="login-alert error">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>


            <!-- SIGNUP FORM -->
            <form method="POST" action="">

                <!-- Preserve booking return destination -->
                <input
                    type="hidden"
                    name="return"
                    value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>"
                >


                <div class="login-field">

                    <label for="full_name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        name="full_name"
                        id="full_name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>


                <div class="login-field">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>


                <div class="login-field">

                    <label for="username">
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        id="username"
                        placeholder="Choose a username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>


                <div class="login-field">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Create a password"
                        minlength="8"
                        required
                    >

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
