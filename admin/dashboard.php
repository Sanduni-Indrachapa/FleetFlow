
<?php

require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/database.php';

// ========================================
// DASHBOARD STATISTICS
// ========================================

// Total active employees
$totalEmployees = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'employee'
    AND status = 'active'
")->fetchColumn();

// Total drivers
// Drivers are not users, so no JOIN is required.
$totalDrivers = $pdo->query("
    SELECT COUNT(*)
    FROM drivers
")->fetchColumn();

// Total vehicles
$totalVehicles = $pdo->query("
    SELECT COUNT(*)
    FROM vehicles
")->fetchColumn();

// Pending bookings
$pendingBookings = $pdo->query("
    SELECT COUNT(*)
    FROM bookings
    WHERE status = 'pending'
")->fetchColumn();


// ========================================
// RECENT BOOKINGS
// ========================================

$recentBookings = $pdo->query("
    SELECT
        b.booking_id,
        b.destination,
        b.booking_date,
        b.status,
        u.full_name
    FROM bookings b
    INNER JOIN users u
        ON b.employee_id = u.user_id
    ORDER BY b.created_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);


// ========================================
// ADMINISTRATOR DETAILS
// ========================================

$adminName = $_SESSION['full_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Administrator Dashboard</title>

    <link rel="stylesheet" href="../assets/css/variables.css">

    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>

<body>

<div class="dashboard-layout">


    <!-- =====================================
         SIDEBAR
    ====================================== -->

    <aside class="sidebar">

        <!-- FLEETFLOW BRAND -->

        <div class="sidebar-brand">

            <div class="brand-icon">

                <svg viewBox="0 0 24 24">
                    <path d="M5 17h14l1-6-2-5H6l-2 5 1 6Z"/>
                    <path d="M4 11h16"/>
                    <path d="M7 17v3m10-3v3"/>
                    <circle cx="7.5" cy="14" r="1"/>
                    <circle cx="16.5" cy="14" r="1"/>
                </svg>

            </div>

            <div class="brand-details">

                <h2>FleetFlow</h2>

                <p>TRANSPORT MANAGEMENT</p>

            </div>

        </div>


        <!-- SIDEBAR LABEL -->

        <div class="sidebar-label">
            ADMINISTRATOR
        </div>


        <!-- NAVIGATION MENU -->

        <nav class="sidebar-nav">

            <!-- DASHBOARD -->

            <a href="dashboard.php" class="active">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>

                </span>

                <span>Dashboard</span>

            </a>


            <!-- BOOKINGS -->

            <a href="bookings/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>

                </span>

                <span>Bookings</span>

            </a>


            <!-- VEHICLES -->

            <a href="vehicles/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M5 17h14l1-6-2-5H6l-2 5 1 6Z"/>
                        <path d="M4 11h16M7 17v3m10-3v3"/>
                        <circle cx="7.5" cy="14" r="1"/>
                        <circle cx="16.5" cy="14" r="1"/>
                    </svg>

                </span>

                <span>Vehicles</span>

            </a>


            <!-- DRIVERS -->

            <a href="drivers/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                    </svg>

                </span>

                <span>Drivers</span>

            </a>


            <!-- TRIPS -->

            <a href="assignments/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M3 17l2-6h14l2 6"/>
                        <path d="M5 17h14v3H5z"/>
                        <circle cx="7.5" cy="17" r="1"/>
                        <circle cx="16.5" cy="17" r="1"/>
                        <path d="M7 11l2-5h6l2 5"/>
                    </svg>

                </span>

                <span>Trips</span>

            </a>


            <!-- MAINTENANCE -->

            <a href="maintenance/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>
                    </svg>

                </span>

                <span>Maintenance</span>

            </a>


            <!-- REPORTS -->

            <a href="analytics/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M3 3v18h18"/>
                        <path d="M8 16v-4M13 16V7M18 16v-7"/>
                    </svg>

                </span>

                <span>Reports</span>

            </a>


            <!-- USERS -->

            <a href="users/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>

                </span>

                <span>Users</span>

            </a>

        </nav>


        <!-- LOGOUT -->

        <a href="../auth/logout.php" class="logout-link">

            <span class="nav-icon">

                <svg viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <path d="M16 17l5-5-5-5"/>
                    <path d="M21 12H9"/>
                </svg>

            </span>

            <span>Logout</span>

        </a>

    </aside>


    <!-- =====================================
         MAIN DASHBOARD
    ====================================== -->

    <main class="dashboard-main">


        <!-- TOP HEADER -->

        <header class="dashboard-header">

            <div class="header-left">

                <span class="portal-label">
                    ADMINISTRATOR PORTAL
                </span>

            </div>


            <div class="header-right">

                <div class="admin-profile">

                    <div class="profile-icon">

                        <?= htmlspecialchars(
                            $adminInitial,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                    <div class="profile-details">

                        <strong>

                            <?= htmlspecialchars(
                                $adminName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </strong>

                        <span>Administrator</span>

                    </div>

                </div>

            </div>

        </header>


        <!-- PAGE HEADING -->

        <section class="dashboard-intro">

            <div>

                <h1>Administrator Dashboard</h1>

                <p>
                    Overview of your vehicle booking operations.
                </p>

            </div>

        </section>


        <!-- =====================================
             STATISTICS CARDS
        ====================================== -->

        <section class="statistics-grid">


            <!-- TOTAL EMPLOYEES -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Total Employees</h3>

                    <p><?= (int)$totalEmployees ?></p>

                    <span>Active employees</span>

                </div>

                <div class="stat-icon employee-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="10" cy="7" r="4"/>
                    </svg>

                </div>

            </div>


            <!-- TOTAL DRIVERS -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Total Drivers</h3>

                    <p><?= (int)$totalDrivers ?></p>

                    <span>Registered drivers</span>

                </div>

                <div class="stat-icon driver-icon">

                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                    </svg>

                </div>

            </div>


            <!-- TOTAL VEHICLES -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Total Vehicles</h3>

                    <p><?= (int)$totalVehicles ?></p>

                    <span>Registered vehicles</span>

                </div>

                <div class="stat-icon vehicle-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M5 17h14l1-6-2-5H6l-2 5 1 6Z"/>
                        <path d="M4 11h16"/>
                        <circle cx="7.5" cy="14" r="1"/>
                        <circle cx="16.5" cy="14" r="1"/>
                    </svg>

                </div>

            </div>


            <!-- PENDING BOOKINGS -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Pending Bookings</h3>

                    <p><?= (int)$pendingBookings ?></p>

                    <span>Awaiting approval</span>

                </div>

                <div class="stat-icon booking-icon">

                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>

                </div>

            </div>


        </section>


        <!-- =====================================
             RECENT BOOKINGS
        ====================================== -->

        <section class="recent-bookings">

            <div class="section-header">

                <div>

                    <h2>Recent Bookings</h2>

                    <p>
                        Latest employee vehicle booking requests.
                    </p>

                </div>

                <a href="bookings/index.php"
                   class="view-all-button">

                    View All

                </a>

            </div>


            <div class="bookings-table-wrapper">

                <table class="bookings-table">

                    <thead>

                        <tr>

                            <th>Booking ID</th>

                            <th>Employee</th>

                            <th>Destination</th>

                            <th>Date</th>

                            <th>Status</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!empty($recentBookings)): ?>

                            <?php foreach ($recentBookings as $booking): ?>

                                <tr>

                                    <td>

                                        BK-<?= str_pad(
                                            (int)$booking['booking_id'],
                                            3,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $booking['full_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $booking['destination'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime($booking['booking_date'])
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="status <?= htmlspecialchars(
                                            $booking['status'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">

                                            <?= ucfirst(htmlspecialchars(
                                                $booking['status'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            )) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <a href="bookings/index.php"
                                           class="view-button">

                                            View

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="6" class="empty-message">

                                    No bookings available yet.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- FOOTER -->

        <footer class="dashboard-footer">

            <p>
                &copy; <?= date('Y') ?> FleetFlow.
                All rights reserved.
            </p>

        </footer>


    </main>

</div>

</body>
</html>
