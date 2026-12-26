
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $sql = "SELECT user_id, full_name, username, password, role, status
                    FROM users
                    WHERE username = :username
                    LIMIT 1";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $username]);

            $user = $stmt->fetch();

            if (
                $user &&
                $user['status'] === 'active' &&
                password_verify($password, $user['password'])
            ) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                switch ($user['role']) {
                    case 'admin':
                        header('Location: ../admin/dashboard.php');
                        exit;

                    case 'employee':
                        header('Location: ../employee/dashboard.php');
                        exit;

                    case 'driver':
                        header('Location: ../driver/dashboard.php');
                        exit;
                }
            } else {
                $error = 'Invalid username or password.';
            }

        } catch (PDOException $e) {
            error_log('FleetFlow Login Error: ' . $e->getMessage());
            $error = 'Unable to log in right now. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FleetFlow | Login</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

    <main class="login-page">
        <section class="login-container">

            <div class="login-logo">
                <div class="logo-icon">🚘</div>
                <h1>FleetFlow</h1>
                <p>Vehicle Booking and Management System</p>
            </div>

            <div class="login-heading">
                <h2>Welcome Back</h2>
                <p>Please log in to your account</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="on">

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                        autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="login-button">
                    Login
                </button>

            </form>

            <div class="login-footer">
                <p>FleetFlow &copy; <?= date('Y') ?>. All rights reserved.</p>
            </div>

        </section>
    </main>

</body>
</html>
