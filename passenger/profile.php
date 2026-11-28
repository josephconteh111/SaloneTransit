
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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = $_SESSION['user_id'];
$message = '';
$messageType = 'error';

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = "Invalid request. Please try again.";
    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (
            $fullName === '' ||
            $email === '' ||
            $username === ''
        ) {
            $message = "Name, email and username are required.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";

        } else {

            $check = $conn->prepare(
                "SELECT id FROM users
                 WHERE (email = ? OR username = ?)
                 AND id != ?"
            );

            $check->execute([$email, $username, $userId]);

            if ($check->fetch()) {
                $message = "That email or username is already in use.";

            } else {

                $newPicture = $user['profile_picture'];
                $uploadedFile = null;

                if (
                    isset($_FILES['profile_picture']) &&
                    $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
                ) {
                    $file = $_FILES['profile_picture'];

                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $message = "There was a problem uploading your image.";

                    } elseif ($file['size'] > 2 * 1024 * 1024) {
                        $message = "Image must not exceed 2 MB.";

                    } else {

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($file['tmp_name']);

                        $allowed = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        if (!isset($allowed[$mime])) {
                            $message = "Only JPG, PNG and WEBP images are allowed.";

                        } elseif (getimagesize($file['tmp_name']) === false) {
                            $message = "The uploaded file is not a valid image.";

                        } else {

                            $uploadDirectory = __DIR__ . '/../uploads/';

                            if (!is_dir($uploadDirectory)) {
                                mkdir($uploadDirectory, 0755, true);
                            }

                            $filename = bin2hex(random_bytes(16))
                                . '.' . $allowed[$mime];

                            $destination = $uploadDirectory . $filename;

                            if (move_uploaded_file(
                                $file['tmp_name'],
                                $destination
                            )) {
                                $newPicture = 'uploads/' . $filename;
                                $uploadedFile = $destination;
                            } else {
                                $message = "Unable to save your profile picture.";
                            }
                        }
                    }
                }

                if ($message === '') {
                    try {
                        $update = $conn->prepare(
                            "UPDATE users
                             SET full_name = ?,
                                 email = ?,
                                 username = ?,
                                 phone = ?,
                                 address = ?,
                                 profile_picture = ?
                             WHERE id = ?"
                        );

                        $update->execute([
                            $fullName,
                            $email,
                            $username,
                            $phone,
                            $address,
                            $newPicture,
                            $userId
                        ]);

                        // Update session information
                        $_SESSION['full_name'] = $fullName;
                        $_SESSION['username'] = $username;

                        // Remove the previous uploaded image
                        if (
                            $uploadedFile &&
                            !empty($user['profile_picture'])
                        ) {
                            $oldPath = realpath(
                                __DIR__ . '/../' . $user['profile_picture']
                            );

                            $uploadRoot = realpath(
                                __DIR__ . '/../uploads'
                            );

                            if (
                                $oldPath &&
                                $uploadRoot &&
                                strpos(
                                    $oldPath,
                                    $uploadRoot . DIRECTORY_SEPARATOR
                                ) === 0 &&
                                is_file($oldPath)
                            ) {
                                unlink($oldPath);
                            }
                        }

                        $message = "Your profile has been updated successfully!";
                        $messageType = 'success';

                        $stmt = $conn->prepare(
                            "SELECT * FROM users WHERE id = ?"
                        );
                        $stmt->execute([$userId]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    } catch (PDOException $e) {
                        if ($uploadedFile && is_file($uploadedFile)) {
                            unlink($uploadedFile);
                        }

                        $message = "Unable to update your profile. Please try again.";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SaloneTransit</title>
 <link rel="stylesheet" href="../assets/style.css?v=10">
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

<main class="profile-container">

    <div class="profile-heading">
        <h1>My Profile</h1>
        <p>Manage your personal information and account details.</p>
    </div>

    <?php if ($message): ?>
        <div class="booking-message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="profile-card">

        <div class="profile-picture-section">

            <?php if (!empty($user['profile_picture'])): ?>

                <img
                    src="../<?= htmlspecialchars($user['profile_picture']) ?>"
                    alt="Profile Picture"
                    class="profile-avatar"
                >

            <?php else: ?>

                <div class="profile-avatar profile-placeholder">
                    <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                </div>

            <?php endif; ?>

            <h2><?= htmlspecialchars($user['full_name']) ?></h2>
            <p>SaloneTransit Passenger</p>

        </div>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="profile-form-grid">

                <div class="profile-field">
                    <label>Full Name</label>
                    <input type="text" name="full_name"
                        value="<?= htmlspecialchars($user['full_name']) ?>"
                        required>
                </div>

                <div class="profile-field">
                    <label>Email Address</label>
                    <input type="email" name="email"
                        value="<?= htmlspecialchars($user['email']) ?>"
                        required>
                </div>

                <div class="profile-field">
                    <label>Username</label>
                    <input type="text" name="username"
                        value="<?= htmlspecialchars($user['username']) ?>"
                        required>
                </div>

                <div class="profile-field">
                    <label>Phone Number</label>
                    <input type="tel" name="phone"
                        value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                        placeholder="+232 XX XXX XXX">
                </div>

                <div class="profile-field full-width">
                    <label>Address</label>
                    <textarea name="address"
                        placeholder="Enter your address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>

                <div class="profile-field full-width">
                    <label>Change Profile Picture</label>
                    <input type="file" name="profile_picture"
                        accept=".jpg,.jpeg,.png,.webp">
                    <small>JPG, PNG or WEBP. Maximum size: 2 MB.</small>
                </div>

            </div>

            <button type="submit" class="profile-save-button">
                Save Changes
            </button>

        </form>

    </section>

</main>

</body>
</html>

<a href="profile.php" class="action-card">
    <h3>My Profile</h3>
    <p>View and update your account details.</p>
</a>