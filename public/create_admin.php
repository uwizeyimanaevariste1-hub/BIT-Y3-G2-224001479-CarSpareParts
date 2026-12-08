<?php

session_start();

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$conn = $database->connect();

$errors = [];
$success = false;

// Check whether an administrator already exists
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);

$stmt->execute();

$admin_exists = (int)$stmt->fetchColumn() > 0;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$admin_exists) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = "Invalid form submission.";
    }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($username) < 3) {
        $errors[] = "Username must have at least 3 characters.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must have at least 8 characters.";
    }

    // Check whether email already exists
    if (empty($errors)) {

        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = :email"
        );

        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $errors[] = "This email is already registered.";
        }
    }

    // Create administrator
    if (empty($errors)) {

        $password_hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = "INSERT INTO users
                (username, email, password_hash, role)
                VALUES (:username, :email, :password_hash, 'admin')";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $password_hash
        ]);

        $success = true;

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Administrator</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="auth-container">

    <div class="auth-box">

        <h2>Create Administrator</h2>

        <?php if ($admin_exists): ?>

            <div class="error-message">
                An administrator account already exists.
            </div>

        <?php elseif ($success): ?>

            <div class="success-message">
                Administrator created successfully!
            </div>

            <p>
                <a href="login.php">Go to Login</a>
            </p>

        <?php else: ?>

            <?php foreach ($errors as $error): ?>

                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endforeach; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                >

                <label>Administrator Username</label>

                <input
                    type="text"
                    name="username"
                    required
                >

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    required
                >

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    minlength="8"
                    required
                >

                <button type="submit" class="auth-btn">
                    Create Administrator
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>

</html>