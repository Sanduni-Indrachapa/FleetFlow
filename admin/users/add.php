
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$errors = [];

$fullName = '';
$username = '';
$email = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Check CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    // Validate full name
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen($fullName) > 100) {
        $errors[] = 'Full name must not exceed 100 characters.';
    }

    // Validate username
    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3–50 characters and contain only letters, numbers and underscores.';
    }

    // Validate email
    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Email address is too long.';
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Check duplicate username and email
    if (empty($errors)) {

        $check = $pdo->prepare(
            "SELECT user_id
             FROM users
             WHERE username = :username
                OR email = :email
             LIMIT 1"
        );

        $check->execute([
            ':username' => $username,
            ':email' => $email
        ]);

        if ($check->fetch()) {
            $errors[] = 'This username or email address is already registered.';
        }
    }

    // Insert employee account
    if (empty($errors)) {

        try {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $insert = $pdo->prepare(
                "INSERT INTO users
                (full_name, username, email, password, role, status)
                VALUES
                (:full_name, :username, :email, :password, 'employee', 'active')"
            );

            $insert->execute([
                ':full_name' => $fullName,
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashedPassword
            ]);

            $_SESSION['success_message'] = 'Employee account created successfully.';

            // Generate a new token after successful submission
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            error_log('FleetFlow Employee Creation Error: ' . $e->getMessage());

            $errors[] = 'Unable to create the employee account. Please try again.';
        }
    }
}

$adminName = $_SESSION['full_name'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Add Employee</title>

    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">

</head>

<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="sidebar-brand">

            <div class="brand-icon">
                <!-- Use the same car image as the working dashboard -->
                <img src="../../assets/images/fleetflow-car.webp"
                     alt="FleetFlow">
            </div>

            <div class="brand-details">
                <h2>FleetFlow</h2>
                <p>TRANSPORT MANAGEMENT</p>
            </div>

        </div>

        <div class="sidebar-label">ADMINISTRATOR</div>

        <nav class="sidebar-nav">

            <a href="../dashboard.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                </span>
                Dashboard
            </a>

            <a href="../bookings/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                </span>
                Bookings
            </a>

            <a href="../vehicles/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 17h14l1-6-2-5H6l-2 5 1 6Z"/>
                        <path d="M4 11h16M7 17v3m10-3v3"/>
                        <circle cx="7.5" cy="14" r="1"/>
                        <circle cx="16.5" cy="14" r="1"/>
                    </svg>
                </span>
                Vehicles
            </a>

            <a href="../drivers/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                    </svg>
                </span>
                Drivers
            </a>

            <a href="../assignments/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 17l2-6h14l2 6"/>
                        <path d="M5 17h14v3H5z"/>
                        <circle cx="7.5" cy="17" r="1"/>
                        <circle cx="16.5" cy="17" r="1"/>
                    </svg>
                </span>
                Trips
            </a>

            <a href="../maintenance/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>
                    </svg>
                </span>
                Maintenance
            </a>

            <a href="../analytics/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 3v18h18"/>
                        <path d="M8 16v-4M13 16V7M18 16v-7"/>
                    </svg>
                </span>
                Reports
            </a>

            <a href="index.php" class="active">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                Users
            </a>

        </nav>

        <a href="../../auth/logout.php" class="logout-link">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="M16 17l5-5-5-5"/>
                    <path d="M21 12H9"/>
                </svg>
            </span>
            Logout
        </a>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div class="header-left">
                <span class="portal-label">ADMINISTRATOR PORTAL</span>
            </div>

            <div class="header-right">

                <div class="admin-profile">

                    <div class="profile-icon">
                        <?= htmlspecialchars(
                            strtoupper(substr($adminName, 0, 1)),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                    <div class="profile-details">
                        <strong>
                            <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>
                        </strong>
                        <span>Administrator</span>
                    </div>

                </div>

            </div>

        </header>


        <!-- PAGE HEADING -->

        <section class="dashboard-intro">

            <div>
                <h1>Add New Employee</h1>
                <p>Create a new employee account for FleetFlow.</p>
            </div>

        </section>


        <!-- EMPLOYEE FORM -->

        <section class="employee-form-section">

            <div class="employee-form-heading">
                <h2>Employee Information</h2>
                <p>Enter the employee details below.</p>
            </div>


            <!-- ERROR MESSAGES -->

            <?php if (!empty($errors)): ?>

                <div class="form-alert error-alert">

                    <strong>Please correct the following:</strong>

                    <ul>

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>


            <form method="POST" action="add.php" class="employee-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >


                <div class="form-group">

                    <label for="full_name">Full Name</label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= htmlspecialchars(
                            $fullName,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter employee's full name"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= htmlspecialchars(
                            $username,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter username"
                        maxlength="50"
                        pattern="[A-Za-z0-9_]{3,50}"
                        autocomplete="username"
                        required
                    >

                    <small>
                        Use 3–50 letters, numbers or underscores.
                    </small>

                </div>


                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars(
                            $email,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter employee email address"
                        maxlength="150"
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="form-row">

                    <div class="form-group">

                        <label for="password">Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <small>Minimum 8 characters.</small>

                    </div>


                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                        </label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                </div>


                <!-- ACTION BUTTONS -->

                <div class="form-actions">

                    <a href="index.php" class="cancel-button">
                        Cancel
                    </a>

                    <button type="submit" class="save-button">
                        Create Employee Account
                    </button>

                </div>

            </form>

        </section>


        <footer class="dashboard-footer">

            <p>
                &copy; <?= date('Y') ?> FleetFlow. All rights reserved.
            </p>

        </footer>

    </main>

</div>

</body>
</html>
