
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Helper functions */
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function displayDate($date) {
    return $date ? date('d M Y', strtotime($date)) : '-';
}

function displayTime($time) {
    return $time ? date('h:i A', strtotime($time)) : '-';
}

/* Validate booking ID */
$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$bookingId) {
    header('Location: index.php');
    exit;
}

/* CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

/* Admin details */
$adminName = $_SESSION['full_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));

/* Fetch booking details */
$stmt = $pdo->prepare("
    SELECT
        b.*,
        u.full_name AS employee_name,
        u.email AS employee_email
    FROM bookings b
    INNER JOIN users u
        ON u.user_id = b.employee_id
    WHERE b.booking_id = :booking_id
");

$stmt->execute([
    ':booking_id' => $bookingId
]);

$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: index.php');
    exit;
}

/* Fetch existing assignment */
$stmt = $pdo->prepare("
    SELECT
        a.*,
        v.registration_number,
        v.vehicle_model,
        d.full_name AS driver_name,
        d.phone AS driver_phone,
        d.licence_number,
        d.licence_expiry
    FROM assignments a
    INNER JOIN vehicles v
        ON v.vehicle_id = a.vehicle_id
    INNER JOIN drivers d
        ON d.driver_id = a.driver_id
    WHERE a.booking_id = :booking_id
");

$stmt->execute([
    ':booking_id' => $bookingId
]);

$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

/* Available vehicles and drivers */
$vehicles = [];
$drivers = [];

if ($booking['status'] === 'pending') {

    /* Find available vehicles */
    $stmt = $pdo->prepare("
        SELECT v.*
        FROM vehicles v
        WHERE v.status = 'available'
          AND v.seating_capacity >= :passengers

          AND NOT EXISTS (
              SELECT 1
              FROM assignments a
              INNER JOIN bookings b2
                  ON b2.booking_id = a.booking_id
              WHERE a.vehicle_id = v.vehicle_id
                AND a.status = 'assigned'
                AND b2.booking_date = :vehicle_date
                AND b2.start_time < :vehicle_end
                AND b2.end_time > :vehicle_start
          )

        ORDER BY v.registration_number ASC
    ");

    $stmt->execute([
        ':passengers' => $booking['passenger_count'],
        ':vehicle_date' => $booking['booking_date'],
        ':vehicle_end' => $booking['end_time'],
        ':vehicle_start' => $booking['start_time']
    ]);

    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* Find available drivers with valid licences */
    $stmt = $pdo->prepare("
        SELECT d.*
        FROM drivers d
        WHERE d.licence_expiry >= :licence_date

          AND NOT EXISTS (
              SELECT 1
              FROM assignments a
              INNER JOIN bookings b2
                  ON b2.booking_id = a.booking_id
              WHERE a.driver_id = d.driver_id
                AND a.status = 'assigned'
                AND b2.booking_date = :driver_date
                AND b2.start_time < :driver_end
                AND b2.end_time > :driver_start
          )

        ORDER BY d.full_name ASC
    ");

    $stmt->execute([
        ':licence_date' => $booking['booking_date'],
        ':driver_date' => $booking['booking_date'],
        ':driver_end' => $booking['end_time'],
        ':driver_start' => $booking['start_time']
    ]);

    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$statusClass = strtolower($booking['status']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Booking Details</title>

    <!-- Original FleetFlow CSS -->
    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>

/* ========================================
   BOOKING VIEW PAGE
======================================== */

.booking-page-intro {
    display: flex;
    justify-content: space-between;
    align-items: center;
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

.back-button {
    display: inline-block;
    padding: 10px 16px;
    background: #741C35;
    color: white;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.back-button:hover {
    background: #590F2B;
}

/* Cards */

.booking-detail-card {
    background: #FFFFFF;
    border: 1px solid #E5E5E5;
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(60,20,35,0.04);
}

.booking-detail-card h2 {
    color: #741C35;
    font-size: 19px;
    margin: 0 0 22px;
    padding-bottom: 15px;
    border-bottom: 1px solid #EAE3E6;
}

/* Details grid */

.booking-details-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 23px;
}

.detail-item {
    min-width: 0;
}

.detail-label {
    color: #858085;
    font-size: 12px;
    margin-bottom: 7px;
}

.detail-value {
    color: #333333;
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

/* Status */

.booking-status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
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

/* Purpose */

.purpose-box {
    margin-top: 24px;
    padding: 17px;
    background: #F9F5F7;
    border-radius: 7px;
}

.purpose-box p {
    margin-top: 8px;
    font-size: 14px;
    line-height: 1.7;
    color: #444;
}

/* Rejection reason */

.rejection-box {
    margin-top: 20px;
    padding: 16px;
    background: #FCE8EA;
    border-left: 4px solid #A32C42;
    border-radius: 5px;
}

.rejection-box strong {
    color: #A32C42;
}

.rejection-box p {
    margin-top: 8px;
    font-size: 13px;
    line-height: 1.6;
}

/* Assignment */

.assignment-status {
    text-transform: capitalize;
    font-weight: 600;
}

/* Form */

.booking-form-group {
    margin-bottom: 20px;
}

.booking-form-group label {
    display: block;
    color: #444;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 9px;
}

.booking-form-group select {
    width: 100%;
    height: 46px;
    padding: 0 13px;
    border: 1px solid #DDDDDD;
    border-radius: 7px;
    background: #FFFFFF;
    color: #333;
    font-size: 13px;
    outline: none;
}

.booking-form-group select:focus {
    border-color: #741C35;
}

/* Buttons */

.booking-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 25px;
}

.approve-button,
.reject-button {
    display: inline-block;
    border: none;
    padding: 12px 22px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

.approve-button {
    background: #741C35;
    color: #FFFFFF;
}

.approve-button:hover {
    background: #590F2B;
}

.reject-button {
    background: #FCE8EA;
    color: #A32C42;
}

.reject-button:hover {
    background: #F5D5D9;
}

/* Notice */

.booking-notice {
    padding: 15px;
    background: #FFF4D6;
    color: #856404;
    border-radius: 7px;
    font-size: 13px;
    line-height: 1.6;
}

/* Footer */

.dashboard-footer {
    text-align: center;
    padding: 22px;
    color: #858085;
    font-size: 12px;
    border-top: 1px solid #EAE3E6;
    margin-top: 30px;
}

/* Responsive */

@media (max-width: 900px) {

    .booking-details-grid {
        grid-template-columns: 1fr 1fr;
    }

}

@media (max-width: 650px) {

    .booking-details-grid {
        grid-template-columns: 1fr;
    }

    .booking-page-intro {
        align-items: flex-start;
        flex-direction: column;
    }

    .booking-detail-card {
        padding: 18px;
    }

}

    </style>

</head>

<body>

<div class="dashboard-layout">

    <!-- =================================
         ORIGINAL FLEETFLOW ADMIN SIDEBAR
    ================================== -->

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

    <!-- =================================
         MAIN CONTENT
    ================================== -->

    <main class="dashboard-main">

        <!-- Top header -->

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

        <!-- Page heading -->

        <section class="booking-page-intro">

            <div>

                <h1>Booking Details</h1>

                <p>
                    View and manage employee vehicle booking requests.
                </p>

            </div>

            <a href="index.php" class="back-button">
                ← Back to Bookings
            </a>

        </section>

        <!-- Booking information -->

        <section class="booking-detail-card">

            <h2>Booking Information</h2>

            <div class="booking-details-grid">

                <div class="detail-item">
                    <div class="detail-label">Booking ID</div>
                    <div class="detail-value">
                        BK-<?= str_pad((int)$booking['booking_id'], 3, '0', STR_PAD_LEFT) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Booking Status</div>
                    <span class="booking-status <?= e($statusClass) ?>">
                        <?= e(ucfirst($booking['status'])) ?>
                    </span>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Employee Name</div>
                    <div class="detail-value">
                        <?= e($booking['employee_name']) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Employee Email</div>
                    <div class="detail-value">
                        <?= e($booking['employee_email']) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Booking Date</div>
                    <div class="detail-value">
                        <?= e(displayDate($booking['booking_date'])) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Destination</div>
                    <div class="detail-value">
                        <?= e($booking['destination']) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Start Time</div>
                    <div class="detail-value">
                        <?= e(displayTime($booking['start_time'])) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">End Time</div>
                    <div class="detail-value">
                        <?= e(displayTime($booking['end_time'])) ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Passengers</div>
                    <div class="detail-value">
                        <?= (int)$booking['passenger_count'] ?>
                    </div>
                </div>

                <div class="detail-item">
                    <div class="detail-label">Submitted On</div>
                    <div class="detail-value">
                        <?= e(displayDate($booking['created_at'])) ?>
                    </div>
                </div>

            </div>

            <div class="purpose-box">

                <div class="detail-label">Purpose of Booking</div>

                <p>
                    <?= nl2br(e($booking['purpose'])) ?>
                </p>

            </div>

            <?php if (!empty($booking['rejection_reason'])): ?>

                <div class="rejection-box">

                    <strong>Rejection Reason</strong>

                    <p>
                        <?= nl2br(e($booking['rejection_reason'])) ?>
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <!-- Existing assignment -->

        <?php if ($assignment): ?>

            <section class="booking-detail-card">

                <h2>Assigned Vehicle and Driver</h2>

                <div class="booking-details-grid">

                    <div class="detail-item">
                        <div class="detail-label">Vehicle Registration</div>
                        <div class="detail-value">
                            <?= e($assignment['registration_number']) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Vehicle Model</div>
                        <div class="detail-value">
                            <?= e($assignment['vehicle_model']) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Driver Name</div>
                        <div class="detail-value">
                            <?= e($assignment['driver_name']) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Driver Phone</div>
                        <div class="detail-value">
                            <?= e($assignment['driver_phone']) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Licence Number</div>
                        <div class="detail-value">
                            <?= e($assignment['licence_number']) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Licence Expiry</div>
                        <div class="detail-value">
                            <?= e(displayDate($assignment['licence_expiry'])) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Assignment Status</div>
                        <div class="detail-value assignment-status">
                            <?= e($assignment['status']) ?>
                        </div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Assigned On</div>
                        <div class="detail-value">
                            <?= e(displayDate($assignment['assigned_at'])) ?>
                        </div>
                    </div>

                </div>

            </section>

        <?php endif; ?>

        <!-- Approval section -->

        <?php if ($booking['status'] === 'pending'): ?>

            <section class="booking-detail-card">

                <h2>Approve Booking and Assign Resources</h2>

                <?php if (empty($vehicles) || empty($drivers)): ?>

                    <div class="booking-notice">

                        <?php if (empty($vehicles) && empty($drivers)): ?>

                            No suitable vehicles or available drivers were found for this booking.

                        <?php elseif (empty($vehicles)): ?>

                            No suitable vehicles were found for this booking.

                        <?php else: ?>

                            No available drivers with a valid licence were found for this booking.

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <form method="POST"
                          action="approve.php"
                          onsubmit="return confirm('Are you sure you want to approve this booking and assign the selected vehicle and driver?');">

                        <input type="hidden"
                               name="booking_id"
                               value="<?= (int)$booking['booking_id'] ?>">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrfToken) ?>">

                        <div class="booking-form-group">

                            <label for="vehicle_id">
                                Select Vehicle
                            </label>

                            <select name="vehicle_id"
                                    id="vehicle_id"
                                    required>

                                <option value="">
                                    -- Select Vehicle --
                                </option>

                                <?php foreach ($vehicles as $vehicle): ?>

                                    <option value="<?= (int)$vehicle['vehicle_id'] ?>">

                                        <?= e($vehicle['registration_number']) ?>
                                        -
                                        <?= e($vehicle['vehicle_model']) ?>
                                        (<?= (int)$vehicle['seating_capacity'] ?> seats)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="booking-form-group">

                            <label for="driver_id">
                                Select Driver
                            </label>

                            <select name="driver_id"
                                    id="driver_id"
                                    required>

                                <option value="">
                                    -- Select Driver --
                                </option>

                                <?php foreach ($drivers as $driver): ?>

                                    <option value="<?= (int)$driver['driver_id'] ?>">

                                        <?= e($driver['full_name']) ?>
                                        - Licence:
                                        <?= e($driver['licence_number']) ?>
                                        (Expires:
                                        <?= e(displayDate($driver['licence_expiry'])) ?>)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="booking-actions">

                            <button type="submit" class="approve-button">
                                Approve Booking
                            </button>

                            <a href="reject.php?id=<?= (int)$booking['booking_id'] ?>"
                               class="reject-button"
                               onclick="return confirm('Do you want to proceed to reject this booking?');">

                                Reject Booking

                            </a>

                        </div>

                    </form>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <section class="booking-detail-card">

                <h2>Booking Review</h2>

                <p>
                    This booking has already been
                    <?= e($booking['status']) ?>.
                </p>

            </section>

        <?php endif; ?>

        <!-- Footer -->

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



