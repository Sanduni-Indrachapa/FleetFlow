
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

// Helper function
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Default values
$totalBookings = 0;
$pendingBookings = 0;
$approvedBookings = 0;
$rejectedBookings = 0;
$bookings = [];
$errorMessage = '';

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$allowedStatuses = [
    'pending',
    'approved',
    'rejected',
    'cancelled'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Admin details
$adminName = $_SESSION['full_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));

// Flash messages
$successMessage = $_SESSION['success_message'] ?? '';
$flashErrorMessage = $_SESSION['error_message'] ?? '';

unset($_SESSION['success_message'], $_SESSION['error_message']);

// Load booking information
try {

    // Booking statistics
    $totalBookings = (int)$pdo->query("
        SELECT COUNT(*) FROM bookings
    ")->fetchColumn();

    $pendingBookings = (int)$pdo->query("
        SELECT COUNT(*) FROM bookings
        WHERE status = 'pending'
    ")->fetchColumn();

    $approvedBookings = (int)$pdo->query("
        SELECT COUNT(*) FROM bookings
        WHERE status = 'approved'
    ")->fetchColumn();

    $rejectedBookings = (int)$pdo->query("
        SELECT COUNT(*) FROM bookings
        WHERE status = 'rejected'
    ")->fetchColumn();


    // Booking list query
    $sql = "
        SELECT
            b.booking_id,
            b.employee_id,
            b.booking_date,
            b.start_time,
            b.end_time,
            b.destination,
            b.purpose,
            b.passenger_count,
            b.status,
            b.rejection_reason,
            b.created_at,
            u.full_name
        FROM bookings b
        INNER JOIN users u
            ON b.employee_id = u.user_id
        WHERE 1 = 1
    ";

    $params = [];

    // Search using separate placeholders
    if ($search !== '') {

        $sql .= "
            AND (
                u.full_name LIKE :search_name
                OR b.destination LIKE :search_destination
                OR b.purpose LIKE :search_purpose
                OR CAST(b.booking_id AS CHAR) LIKE :search_id
            )
        ";

        $searchValue = '%' . $search . '%';

        $params[':search_name'] = $searchValue;
        $params[':search_destination'] = $searchValue;
        $params[':search_purpose'] = $searchValue;
        $params[':search_id'] = $searchValue;
    }

    // Status filter
    if ($statusFilter !== '') {

        $sql .= " AND b.status = :status";

        $params[':status'] = $statusFilter;
    }

    $sql .= "
        ORDER BY b.created_at DESC, b.booking_id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('FleetFlow Booking Management Error: ' . $e->getMessage());

    $errorMessage = 'Unable to load booking information. Please check the database query and table structure.';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Booking Management</title>

    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>

/* ========================================
   BOOKING PAGE STYLES
======================================== */

.booking-page-intro {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 25px;
}

.booking-page-intro h1 {
    color: #741C35;
    font-size: 28px;
    margin: 0 0 7px;
}

.booking-page-intro p {
    color: #858085;
    font-size: 14px;
    margin: 0;
}

/* Statistics */

.booking-statistics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.booking-statistics .stat-card {
    min-width: 0;
}

/* Booking list card */

.booking-list-card {
    background: #FFFFFF;
    border: 1px solid #E5E5E5;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(60,20,35,0.04);
}

.booking-list-heading {
    padding: 22px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.booking-list-heading h2 {
    color: #741C35;
    font-size: 19px;
    margin: 0 0 6px;
}

.booking-list-heading p {
    color: #858085;
    font-size: 13px;
    margin: 0;
}

/* Search section */

.booking-search-section {
    padding: 18px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.booking-search-form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.booking-search-form input,
.booking-search-form select {
    height: 45px;
    padding: 0 13px;
    border: 1px solid #DDDDDD;
    border-radius: 7px;
    background: #FFFFFF;
    color: #333333;
    font-size: 13px;
    outline: none;
}

.booking-search-form input {
    width: 360px;
    max-width: 100%;
}

.booking-search-form select {
    min-width: 155px;
}

.booking-search-form input:focus,
.booking-search-form select:focus {
    border-color: #741C35;
}

.booking-search-form button {
    height: 45px;
    padding: 0 22px;
    border: none;
    border-radius: 7px;
    background: #741C35;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.booking-search-form button:hover {
    background: #590F2B;
}

.booking-clear {
    color: #741C35;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

/* Booking table */

.booking-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.booking-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

.booking-table thead {
    background: #F7EEF1;
}

.booking-table th {
    padding: 15px 16px;
    text-align: left;
    color: #590F2B;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.booking-table td {
    padding: 16px;
    color: #55515A;
    font-size: 12px;
    border-bottom: 1px solid #F0EAED;
    vertical-align: middle;
}

.booking-table tbody tr:last-child td {
    border-bottom: none;
}

.booking-table tbody tr:hover {
    background: #FCF9FA;
}

.booking-id {
    color: #741C35;
    font-weight: 700;
}

.booking-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.booking-status.pending {
    background: #FFF4D6;
    color: #A6750A;
}

.booking-status.approved {
    background: #E5F5EB;
    color: #267345;
}

.booking-status.rejected {
    background: #FCE8EA;
    color: #A32C42;
}

.booking-status.cancelled {
    background: #EEEEEE;
    color: #666666;
}

/* View button */

.booking-view-button {
    display: inline-block;
    padding: 8px 13px;
    background: #741C35;
    color: #FFFFFF;
    border-radius: 5px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.booking-view-button:hover {
    background: #590F2B;
}

/* Messages */

.booking-empty {
    text-align: center;
    padding: 35px !important;
    color: #858085 !important;
}

.booking-alert {
    padding: 13px 16px;
    border-radius: 6px;
    margin-bottom: 18px;
    font-size: 13px;
}

.booking-alert.success {
    background: #E5F5EB;
    color: #267345;
}

.booking-alert.error {
    background: #FCE8EA;
    color: #A32C42;
}

/* Responsive */

@media (max-width: 1100px) {
    .booking-statistics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .booking-statistics {
        grid-template-columns: 1fr;
    }

    .booking-page-intro {
        align-items: flex-start;
        flex-direction: column;
    }

    .booking-search-form {
        align-items: stretch;
        flex-direction: column;
    }

    .booking-search-form input,
    .booking-search-form select,
    .booking-search-form button {
        width: 100%;
    }
}

    </style>

</head>

<body>

<div class="dashboard-layout">

    <!-- ADMIN SIDEBAR -->

    <aside class="sidebar">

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

        <div class="sidebar-label">
            ADMINISTRATOR
        </div>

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
                <span>Dashboard</span>
            </a>

            <a href="index.php" class="active">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                </span>
                <span>Bookings</span>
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
                <span>Vehicles</span>
            </a>

            <a href="../drivers/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                    </svg>
                </span>
                <span>Drivers</span>
            </a>

            <a href="../assignments/index.php">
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

            <a href="../maintenance/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>
                    </svg>
                </span>
                <span>Maintenance</span>
            </a>

            <a href="../analytics/index.php">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 3v18h18"/>
                        <path d="M8 16v-4M13 16V7M18 16v-7"/>
                    </svg>
                </span>
                <span>Reports</span>
            </a>

            <a href="../users/index.php">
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

        <a href="../../auth/logout.php" class="logout-link">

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


    <!-- MAIN CONTENT -->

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
                        <?= e($adminInitial) ?>
                    </div>

                    <div class="profile-details">
                        <strong>FleetFlow Administrator</strong>
                        <span>Administrator</span>
                    </div>

                </div>

            </div>

        </header>


        <!-- PAGE HEADING -->

        <section class="booking-page-intro">

            <div>
                <h1>Booking Management</h1>

                <p>
                    View, review and manage employee vehicle booking requests.
                </p>
            </div>

        </section>


        <!-- ALERTS -->

        <?php if ($successMessage !== ''): ?>

            <div class="booking-alert success">
                <?= e($successMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($flashErrorMessage !== ''): ?>

            <div class="booking-alert error">
                <?= e($flashErrorMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>

            <div class="booking-alert error">
                <?= e($errorMessage) ?>
            </div>

        <?php endif; ?>


        <!-- STATISTICS -->

        <section class="booking-statistics">

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Total Bookings</h3>

                    <p><?= $totalBookings ?></p>

                    <span>All booking requests</span>

                </div>

                <div class="stat-icon employee-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-info">

                    <h3>Pending</h3>

                    <p><?= $pendingBookings ?></p>

                    <span>Awaiting approval</span>

                </div>

                <div class="stat-icon booking-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-info">

                    <h3>Approved</h3>

                    <p><?= $approvedBookings ?></p>

                    <span>Approved requests</span>

                </div>

                <div class="stat-icon valid-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="m5 12 5 5L20 7"/>
                    </svg>
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-info">

                    <h3>Rejected</h3>

                    <p><?= $rejectedBookings ?></p>

                    <span>Rejected requests</span>

                </div>

                <div class="stat-icon expired-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m9 9 6 6m0-6-6 6"/>
                    </svg>
                </div>

            </div>

        </section>


        <!-- BOOKING LIST -->

        <section class="booking-list-card">

            <div class="booking-list-heading">

                <h2>Booking List</h2>

                <p>
                    View and manage employee booking requests.
                </p>

            </div>


            <!-- SEARCH AND FILTER -->

            <div class="booking-search-section">

                <form method="GET"
                      action="index.php"
                      class="booking-search-form">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search by employee, destination or booking ID"
                        value="<?= e($search) ?>"
                    >

                    <select name="status">

                        <option value="">All Statuses</option>

                        <option value="pending"
                            <?= $statusFilter === 'pending' ? 'selected' : '' ?>>
                            Pending
                        </option>

                        <option value="approved"
                            <?= $statusFilter === 'approved' ? 'selected' : '' ?>>
                            Approved
                        </option>

                        <option value="rejected"
                            <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>
                            Rejected
                        </option>

                        <option value="cancelled"
                            <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>
                            Cancelled
                        </option>

                    </select>

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== '' || $statusFilter !== ''): ?>

                        <a href="index.php" class="booking-clear">
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>


            <!-- BOOKING TABLE -->

            <div class="booking-table-wrapper">

                <table class="booking-table">

                    <thead>

                        <tr>
                            <th>Booking ID</th>
                            <th>Employee</th>
                            <th>Destination</th>
                            <th>Booking Date</th>
                            <th>Time</th>
                            <th>Passengers</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!empty($bookings)): ?>

                        <?php foreach ($bookings as $booking): ?>

                            <tr>

                                <td class="booking-id">

                                    BK-<?= str_pad(
                                        (int)$booking['booking_id'],
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    ) ?>

                                </td>

                                <td>
                                    <?= e($booking['full_name']) ?>
                                </td>

                                <td>
                                    <?= e($booking['destination']) ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd/m/Y',
                                        strtotime($booking['booking_date'])
                                    )) ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'h:i A',
                                        strtotime($booking['start_time'])
                                    )) ?>

                                    -

                                    <?= e(date(
                                        'h:i A',
                                        strtotime($booking['end_time'])
                                    )) ?>
                                </td>

                                <td>
                                    <?= (int)$booking['passenger_count'] ?>
                                </td>

                                <td>

                                    <span class="booking-status <?= e($booking['status']) ?>">

                                        <?= e(ucfirst($booking['status'])) ?>

                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="view.php?id=<?= (int)$booking['booking_id'] ?>"
                                        class="booking-view-button"
                                    >
                                        View
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="booking-empty">
                                No bookings found.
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
