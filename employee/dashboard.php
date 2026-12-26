
<?php
require_once '../includes/employee_check.php';
require_once '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function employeeEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$employeeId = $_SESSION['user_id'] ?? null;
$employeeName = $_SESSION['full_name'] ?? 'Employee';

if (!$employeeId) {
    header('Location: ../auth/login.php');
    exit;
}

$pageError = '';

try {

    // ==========================================
    // BOOKING STATISTICS
    // ==========================================

    $statsQuery = $pdo->prepare("
        SELECT
            COUNT(*) AS total_bookings,
            SUM(status = 'pending') AS pending_bookings,
            SUM(status = 'approved') AS approved_bookings,
            SUM(status = 'rejected') AS rejected_bookings
        FROM bookings
        WHERE employee_id = :employee_id
    ");

    $statsQuery->execute([
        ':employee_id' => $employeeId
    ]);

    $stats = $statsQuery->fetch(PDO::FETCH_ASSOC);


    // ==========================================
    // RECENT BOOKINGS
    // ==========================================

    $bookingQuery = $pdo->prepare("
        SELECT
            booking_id,
            booking_date,
            start_time,
            end_time,
            destination,
            purpose,
            passenger_count,
            status
        FROM bookings
        WHERE employee_id = :employee_id
        ORDER BY created_at DESC
        LIMIT 5
    ");

    $bookingQuery->execute([
        ':employee_id' => $employeeId
    ]);

    $recentBookings = $bookingQuery->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    error_log('Employee dashboard error: ' . $e->getMessage());

    $stats = [
        'total_bookings' => 0,
        'pending_bookings' => 0,
        'approved_bookings' => 0,
        'rejected_bookings' => 0
    ];

    $recentBookings = [];

    $pageError = 'Unable to load your dashboard information.';

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow - Employee Dashboard</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <link rel="stylesheet" href="../assets/css/employee.css">

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>


<body>

<div class="dashboard-container">


    <!-- =====================================
         EMPLOYEE SIDEBAR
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


        <!-- MENU HEADING -->
        <div class="sidebar-heading">

            EMPLOYEE

        </div>


        <!-- NAVIGATION MENU -->
        <nav class="sidebar-nav">


            <!-- DASHBOARD -->
            <a href="dashboard.php" class="nav-link active">

                <svg viewBox="0 0 24 24">

                    <rect x="3" y="3" width="7" height="7" rx="1"/>

                    <rect x="14" y="3" width="7" height="7" rx="1"/>

                    <rect x="3" y="14" width="7" height="7" rx="1"/>

                    <rect x="14" y="14" width="7" height="7" rx="1"/>

                </svg>

                <span>Dashboard</span>

            </a>


            <!-- NEW BOOKING -->
            <a href="new_booking.php" class="nav-link">

                <svg viewBox="0 0 24 24">

                    <rect x="3" y="5" width="18" height="16" rx="2"/>

                    <path d="M16 3v4"/>

                    <path d="M8 3v4"/>

                    <path d="M3 10h18"/>

                </svg>

                <span>New Booking</span>

            </a>


            <!-- MY BOOKINGS -->
            <a href="my_bookings.php" class="nav-link">

                <svg viewBox="0 0 24 24">

                    <path d="M8 3h8l4 4v14H4V3h4Z"/>

                    <path d="M14 3v5h6"/>

                    <path d="M8 13h8"/>

                    <path d="M8 17h8"/>

                </svg>

                <span>My Bookings</span>

            </a>


            <!-- MY PROFILE -->
            <a href="profile.php" class="nav-link">

                <svg viewBox="0 0 24 24">

                    <circle cx="12" cy="8" r="4"/>

                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                </svg>

                <span>My Profile</span>

            </a>


        </nav>


        <!-- LOGOUT -->
        <div class="sidebar-bottom">

            <a href="../auth/logout.php" class="nav-link">

                <svg viewBox="0 0 24 24">

                    <path d="M10 17l5-5-5-5"/>

                    <path d="M15 12H3"/>

                    <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>

                </svg>

                <span>Logout</span>

            </a>

        </div>


    </aside>



    <!-- =====================================
         MAIN CONTENT
    ====================================== -->

    <main class="main-content">


        <!-- TOP HEADER -->
        <header class="dashboard-header">

            <div>

                <h2>Employee Dashboard</h2>

                <p>Welcome to FleetFlow Transport Management</p>

            </div>


            <div class="admin-profile">

                <span>

                    <?php echo employeeEscape($employeeName); ?>

                </span>

            </div>

        </header>



        <!-- =================================
             WELCOME SECTION
        ================================== -->

        <section class="dashboard-intro">

            <div>

                <h1>

                    Welcome,
                    <?php echo employeeEscape($employeeName); ?>!

                </h1>

                <p>

                    Manage your vehicle bookings and track their progress.

                </p>

            </div>


            <a href="new_booking.php" class="view-all-button">

                + New Vehicle Booking

            </a>

        </section>



        <!-- ERROR MESSAGE -->
        <?php if (!empty($pageError)): ?>

            <div class="form-alert error-alert">

                <?php echo employeeEscape($pageError); ?>

            </div>

        <?php endif; ?>



        <!-- =================================
             BOOKING STATISTICS
        ================================== -->

        <section class="statistics-grid">


            <!-- TOTAL BOOKINGS -->
            <div class="stat-card">

                <div class="stat-info">

                    <h3>Total Bookings</h3>

                    <p>

                        <?php echo (int)$stats['total_bookings']; ?>

                    </p>

                    <span>All your requests</span>

                </div>


                <div class="stat-icon employee-icon">

                    <svg viewBox="0 0 24 24">

                        <path d="M4 4h16v16H4z"/>

                        <path d="M8 8h8M8 12h8M8 16h5"/>

                    </svg>

                </div>

            </div>



            <!-- PENDING BOOKINGS -->
            <div class="stat-card">

                <div class="stat-info">

                    <h3>Pending Bookings</h3>

                    <p>

                        <?php echo (int)$stats['pending_bookings']; ?>

                    </p>

                    <span>Awaiting approval</span>

                </div>


                <div class="stat-icon booking-icon">

                    <svg viewBox="0 0 24 24">

                        <circle cx="12" cy="12" r="9"/>

                        <path d="M12 7v5l3 2"/>

                    </svg>

                </div>

            </div>



            <!-- APPROVED BOOKINGS -->
            <div class="stat-card">

                <div class="stat-info">

                    <h3>Approved Bookings</h3>

                    <p>

                        <?php echo (int)$stats['approved_bookings']; ?>

                    </p>

                    <span>Approved requests</span>

                </div>


                <div class="stat-icon vehicle-icon">

                    <svg viewBox="0 0 24 24">

                        <path d="M5 12l4 4L19 6"/>

                    </svg>

                </div>

            </div>


        </section>



        <!-- =================================
             RECENT BOOKINGS
        ================================== -->

        <section class="recent-bookings">


            <div class="section-header">

                <div>

                    <h2>My Recent Bookings</h2>

                    <p>

                        Your latest vehicle booking requests.

                    </p>

                </div>


                <a href="my_bookings.php" class="clear-search">

                    View All

                </a>

            </div>



            <!-- BOOKING TABLE -->
            <div class="bookings-table-wrapper">

                <table class="bookings-table">


                    <thead>

                        <tr>

                            <th>Booking ID</th>

                            <th>Booking Date</th>

                            <th>Time</th>

                            <th>Destination</th>

                            <th>Passengers</th>

                            <th>Status</th>

                        </tr>

                    </thead>



                    <tbody>

                        <?php if (!empty($recentBookings)): ?>


                            <?php foreach ($recentBookings as $booking): ?>


                                <tr>


                                    <td>

                                        #<?php echo (int)$booking['booking_id']; ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo date(
                                            'd M Y',
                                            strtotime($booking['booking_date'])
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo date(
                                            'h:i A',
                                            strtotime($booking['start_time'])
                                        );

                                        ?>

                                        -

                                        <?php

                                        echo date(
                                            'h:i A',
                                            strtotime($booking['end_time'])
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo employeeEscape(
                                            $booking['destination']
                                        );

                                        ?>

                                    </td>


                                    <td>

                                        <?php

                                        echo (int)$booking['passenger_count'];

                                        ?>

                                    </td>


                                    <td>

                                        <span class="status <?php echo employeeEscape($booking['status']); ?>">

                                            <?php

                                            echo ucfirst(
                                                employeeEscape($booking['status'])
                                            );

                                            ?>

                                        </span>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        <?php else: ?>


                            <tr>

                                <td colspan="6" class="empty-message">

                                    You have not submitted any vehicle bookings yet.

                                    <br><br>

                                    <a href="new_booking.php" class="view-button">

                                        Create Your First Booking

                                    </a>

                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>


                </table>

            </div>


        </section>



        <!-- =================================
             QUICK ACTIONS
        ================================== -->

        <section class="employee-quick-actions">


            <h2>Quick Actions</h2>


            <div class="employee-action-grid">


                <!-- NEW BOOKING -->
                <a href="new_booking.php" class="employee-action-card">

                    <div class="employee-action-icon">

                        +

                    </div>

                    <h3>New Booking</h3>

                    <p>

                        Submit a new vehicle booking request.

                    </p>

                </a>



                <!-- MY BOOKINGS -->
                <a href="my_bookings.php" class="employee-action-card">

                    <div class="employee-action-icon">

                        ≡

                    </div>

                    <h3>My Bookings</h3>

                    <p>

                        View your booking history and status.

                    </p>

                </a>



                <!-- PROFILE -->
                <a href="profile.php" class="employee-action-card">

                    <div class="employee-action-icon">

                        ○

                    </div>

                    <h3>My Profile</h3>

                    <p>

                        View and manage your account information.

                    </p>

                </a>


            </div>


        </section>


    </main>


</div>

</body>

</html>
