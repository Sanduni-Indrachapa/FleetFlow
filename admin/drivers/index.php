
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================================
   HELPER FUNCTIONS
========================================= */

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function displayDate($date) {
    return $date ? date('d M Y', strtotime($date)) : '-';
}

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

/* =========================================
   ADMIN DETAILS
========================================= */

$adminName = $_SESSION['full_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));

/* =========================================
   FLASH MESSAGES
========================================= */

$successMessage = $_SESSION['success_message'] ?? '';
$errorMessage = $_SESSION['error_message'] ?? '';

unset($_SESSION['success_message'], $_SESSION['error_message']);

$formError = '';

/* =========================================
   SEARCH
========================================= */

$search = trim($_GET['search'] ?? '');

/* =========================================
   ADD DRIVER
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, $submittedToken)) {

        $formError = 'Invalid request. Please refresh the page and try again.';

    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $licenceNumber = trim($_POST['licence_number'] ?? '');
        $licenceExpiry = trim($_POST['licence_expiry'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (
            $fullName === '' ||
            $licenceNumber === '' ||
            $licenceExpiry === '' ||
            $email === '' ||
            $phone === ''
        ) {

            $formError = 'Please complete all required fields.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $formError = 'Please enter a valid email address.';

        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $licenceExpiry)) {

            $formError = 'Please enter a valid licence expiry date.';

        } else {

            $dateObject = DateTime::createFromFormat('Y-m-d', $licenceExpiry);

            if (!$dateObject || $dateObject->format('Y-m-d') !== $licenceExpiry) {

                $formError = 'Please enter a valid licence expiry date.';

            } else {

                try {

                    /* Check duplicate licence number */
                    $stmt = $pdo->prepare("
                        SELECT driver_id
                        FROM drivers
                        WHERE licence_number = :licence_number
                        LIMIT 1
                    ");

                    $stmt->execute([
                        ':licence_number' => $licenceNumber
                    ]);

                    if ($stmt->fetch()) {

                        $formError = 'This driving licence number already exists.';

                    } else {

                        /* Insert driver */
                        $stmt = $pdo->prepare("
                            INSERT INTO drivers (
                                licence_number,
                                licence_expiry,
                                full_name,
                                email,
                                phone
                            ) VALUES (
                                :licence_number,
                                :licence_expiry,
                                :full_name,
                                :email,
                                :phone
                            )
                        ");

                        $stmt->execute([
                            ':licence_number' => $licenceNumber,
                            ':licence_expiry' => $licenceExpiry,
                            ':full_name' => $fullName,
                            ':email' => $email,
                            ':phone' => $phone
                        ]);

                        $_SESSION['success_message'] = 'Driver added successfully.';

                        header('Location: index.php');
                        exit;
                    }

                } catch (PDOException $e) {

                    error_log('FleetFlow Add Driver Error: ' . $e->getMessage());

                    $formError = 'Unable to add driver. Please check the database and try again.';
                }
            }
        }
    }
}

/* =========================================
   DRIVER STATISTICS
========================================= */

$totalDrivers = 0;
$availableDrivers = 0;
$assignedDrivers = 0;
$expiredLicences = 0;

$drivers = [];

try {

    $totalDrivers = (int)$pdo->query("
        SELECT COUNT(*)
        FROM drivers
    ")->fetchColumn();

    $expiredLicences = (int)$pdo->query("
        SELECT COUNT(*)
        FROM drivers
        WHERE licence_expiry < CURDATE()
    ")->fetchColumn();

    /*
       A driver is assigned if they have an active
       assignment for today or a future booking.

       Otherwise, a driver with a valid licence
       is considered available.
    */

    $assignedDrivers = (int)$pdo->query("
        SELECT COUNT(DISTINCT d.driver_id)
        FROM drivers d
        INNER JOIN assignments a
            ON a.driver_id = d.driver_id
        INNER JOIN bookings b
            ON b.booking_id = a.booking_id
        WHERE a.status = 'assigned'
          AND b.booking_date >= CURDATE()
          AND d.licence_expiry >= CURDATE()
    ")->fetchColumn();

    $availableDrivers = (int)$pdo->query("
        SELECT COUNT(*)
        FROM drivers d
        WHERE d.licence_expiry >= CURDATE()
          AND NOT EXISTS (
              SELECT 1
              FROM assignments a
              INNER JOIN bookings b
                  ON b.booking_id = a.booking_id
              WHERE a.driver_id = d.driver_id
                AND a.status = 'assigned'
                AND b.booking_date >= CURDATE()
          )
    ")->fetchColumn();

    /* =========================================
       DRIVER LIST
    ========================================= */

    $sql = "
        SELECT
            d.driver_id,
            d.licence_number,
            d.licence_expiry,
            d.full_name,
            d.email,
            d.phone,

            CASE
                WHEN d.licence_expiry < CURDATE()
                    THEN 'expired'

                WHEN EXISTS (
                    SELECT 1
                    FROM assignments a
                    INNER JOIN bookings b
                        ON b.booking_id = a.booking_id
                    WHERE a.driver_id = d.driver_id
                      AND a.status = 'assigned'
                      AND b.booking_date >= CURDATE()
                )
                    THEN 'assigned'

                ELSE 'available'
            END AS driver_status

        FROM drivers d
        WHERE 1 = 1
    ";

    $params = [];

    if ($search !== '') {

        $sql .= "
            AND (
                d.full_name LIKE :search_name
                OR d.licence_number LIKE :search_licence
                OR d.email LIKE :search_email
                OR d.phone LIKE :search_phone
            )
        ";

        $searchValue = '%' . $search . '%';

        $params[':search_name'] = $searchValue;
        $params[':search_licence'] = $searchValue;
        $params[':search_email'] = $searchValue;
        $params[':search_phone'] = $searchValue;
    }

    $sql .= "
        ORDER BY d.driver_id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('FleetFlow Driver Management Error: ' . $e->getMessage());

    $errorMessage = 'Unable to load driver information. Please check the database structure.';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Driver Management</title>

    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>

/* ========================================
   DRIVER MANAGEMENT PAGE
======================================== */

.driver-page-intro {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.driver-page-intro h1 {
    color: #741C35;
    font-size: 28px;
    margin: 0 0 7px;
}

.driver-page-intro p {
    color: #858085;
    font-size: 14px;
    margin: 0;
}

/* Add Driver Button */

.add-driver-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 19px;
    border: none;
    border-radius: 7px;
    background: #741C35;
    color: white;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.add-driver-button:hover {
    background: #590F2B;
}

/* Statistics */

.driver-statistics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.driver-statistics .stat-card {
    min-width: 0;
}

/* Driver List Card */

.driver-list-card {
    background: #FFFFFF;
    border: 1px solid #E5E5E5;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(60,20,35,0.04);
}

.driver-list-heading {
    padding: 22px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.driver-list-heading h2 {
    color: #741C35;
    font-size: 19px;
    margin: 0 0 6px;
}

.driver-list-heading p {
    color: #858085;
    font-size: 13px;
    margin: 0;
}

/* Search */

.driver-search-section {
    padding: 18px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.driver-search-form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.driver-search-form input {
    width: 360px;
    max-width: 100%;
    height: 45px;
    padding: 0 13px;
    border: 1px solid #DDDDDD;
    border-radius: 7px;
    background: #FFFFFF;
    color: #333333;
    font-size: 13px;
    outline: none;
}

.driver-search-form input:focus {
    border-color: #741C35;
}

.driver-search-form button {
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

.driver-search-form button:hover {
    background: #590F2B;
}

.driver-clear {
    color: #741C35;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

/* Table */

.driver-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.driver-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

.driver-table thead {
    background: #F7EEF1;
}

.driver-table th {
    padding: 15px 16px;
    text-align: left;
    color: #590F2B;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.driver-table td {
    padding: 16px;
    color: #55515A;
    font-size: 12px;
    border-bottom: 1px solid #F0EAED;
    vertical-align: middle;
}

.driver-table tbody tr:last-child td {
    border-bottom: none;
}

.driver-table tbody tr:hover {
    background: #FCF9FA;
}

.driver-name {
    color: #741C35;
    font-weight: 700;
}

/* Driver Status */

.driver-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    text-transform: capitalize;
}

.driver-status.available {
    background: #E5F5EB;
    color: #267345;
}

.driver-status.assigned {
    background: #FFF4D6;
    color: #A6750A;
}

.driver-status.expired {
    background: #FCE8EA;
    color: #A32C42;
}

/* Alerts */

.driver-alert {
    padding: 13px 16px;
    border-radius: 6px;
    margin-bottom: 18px;
    font-size: 13px;
}

.driver-alert.success {
    background: #E5F5EB;
    color: #267345;
}

.driver-alert.error {
    background: #FCE8EA;
    color: #A32C42;
}

/* Empty */

.driver-empty {
    text-align: center;
    padding: 35px !important;
    color: #858085 !important;
}

/* ========================================
   ADD DRIVER MODAL
======================================== */

.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(25, 10, 16, 0.55);
    z-index: 2000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-overlay.show {
    display: flex;
}

.driver-modal {
    width: 100%;
    max-width: 550px;
    max-height: 90vh;
    overflow-y: auto;
    background: #FFFFFF;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 22px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.modal-header h2 {
    color: #741C35;
    font-size: 20px;
    margin: 0;
}

.modal-close {
    width: 32px;
    height: 32px;
    border: none;
    background: #F7EEF1;
    color: #741C35;
    border-radius: 50%;
    font-size: 21px;
    cursor: pointer;
}

.modal-body {
    padding: 25px;
}

.driver-form-group {
    margin-bottom: 18px;
}

.driver-form-group label {
    display: block;
    color: #444;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.driver-form-group input {
    width: 100%;
    height: 44px;
    padding: 0 12px;
    border: 1px solid #DDDDDD;
    border-radius: 7px;
    font-size: 13px;
    outline: none;
}

.driver-form-group input:focus {
    border-color: #741C35;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 25px;
}

.modal-cancel {
    padding: 11px 18px;
    border: 1px solid #DDDDDD;
    border-radius: 6px;
    background: white;
    color: #555;
    cursor: pointer;
}

.modal-submit {
    padding: 11px 20px;
    border: none;
    border-radius: 6px;
    background: #741C35;
    color: white;
    font-weight: 600;
    cursor: pointer;
}

.modal-submit:hover {
    background: #590F2B;
}

/* Responsive */

@media (max-width: 1100px) {
    .driver-statistics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {

    .driver-statistics {
        grid-template-columns: 1fr;
    }

    .driver-page-intro {
        align-items: flex-start;
        flex-direction: column;
    }

    .driver-search-form {
        align-items: stretch;
        flex-direction: column;
    }

    .driver-search-form input,
    .driver-search-form button {
        width: 100%;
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

            <a href="../bookings/index.php">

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

            <a href="index.php" class="active">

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

        <section class="driver-page-intro">

            <div>

                <h1>Driver Management</h1>

                <p>
                    View, register and manage vehicle drivers.
                </p>

            </div>

            <button type="button"
                    class="add-driver-button"
                    onclick="openDriverModal()">

                <span>+</span>
                Add Driver

            </button>

        </section>

        <!-- ALERTS -->

        <?php if ($successMessage !== ''): ?>

            <div class="driver-alert success">
                <?= e($successMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>

            <div class="driver-alert error">
                <?= e($errorMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($formError !== ''): ?>

            <div class="driver-alert error">
                <?= e($formError) ?>
            </div>

        <?php endif; ?>

        <!-- STATISTICS -->

        <section class="driver-statistics">

            <div class="stat-card">

                <div class="stat-info">
                    <h3>Total Drivers</h3>
                    <p><?= $totalDrivers ?></p>
                    <span>Registered drivers</span>
                </div>

                <div class="stat-icon employee-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                    </svg>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-info">
                    <h3>Available Drivers</h3>
                    <p><?= $availableDrivers ?></p>
                    <span>Available for assignments</span>
                </div>

                <div class="stat-icon valid-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="m5 12 5 5L20 7"/>
                    </svg>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-info">
                    <h3>Assigned Drivers</h3>
                    <p><?= $assignedDrivers ?></p>
                    <span>With active future trips</span>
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
                    <h3>Expired Licences</h3>
                    <p><?= $expiredLicences ?></p>
                    <span>Require licence renewal</span>
                </div>

                <div class="stat-icon expired-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m9 9 6 6m0-6-6 6"/>
                    </svg>
                </div>

            </div>

        </section>

        <!-- DRIVER LIST -->

        <section class="driver-list-card">

            <div class="driver-list-heading">

                <h2>Driver List</h2>

                <p>
                    View and manage registered drivers.
                </p>

            </div>

            <!-- SEARCH -->

            <div class="driver-search-section">

                <form method="GET"
                      action="index.php"
                      class="driver-search-form">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search by name, licence, email or phone"
                        value="<?= e($search) ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a href="index.php" class="driver-clear">
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <!-- DRIVER TABLE -->

            <div class="driver-table-wrapper">

                <table class="driver-table">

                    <thead>

                        <tr>
                            <th>Driver ID</th>
                            <th>Driver Name</th>
                            <th>Phone Number</th>
                            <th>Email Address</th>
                            <th>Licence Number</th>
                            <th>Licence Expiry</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!empty($drivers)): ?>

                        <?php foreach ($drivers as $driver): ?>

                            <tr>

                                <td>
                                    DR-<?= str_pad(
                                        (int)$driver['driver_id'],
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    ) ?>
                                </td>

                                <td class="driver-name">
                                    <?= e($driver['full_name']) ?>
                                </td>

                                <td>
                                    <?= e($driver['phone']) ?>
                                </td>

                                <td>
                                    <?= e($driver['email']) ?>
                                </td>

                                <td>
                                    <?= e($driver['licence_number']) ?>
                                </td>

                                <td>
                                    <?= e(displayDate($driver['licence_expiry'])) ?>
                                </td>

                                <td>

                                    <span class="driver-status <?= e($driver['driver_status']) ?>">

                                        <?= e(ucfirst($driver['driver_status'])) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="driver-empty">
                                No drivers found.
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

<!-- =================================
     ADD DRIVER MODAL
================================== -->

<div class="modal-overlay" id="driverModal">

    <div class="driver-modal">

        <div class="modal-header">

            <h2>Add New Driver</h2>

            <button type="button"
                    class="modal-close"
                    onclick="closeDriverModal()">
                &times;
            </button>

        </div>

        <div class="modal-body">

            <form method="POST" action="index.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrfToken) ?>">

                <div class="driver-form-group">

                    <label for="full_name">
                        Driver Full Name
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter driver's full name"
                        maxlength="100"
                        required
                    >

                </div>

                <div class="driver-form-group">

                    <label for="licence_number">
                        Driving Licence Number
                    </label>

                    <input
                        type="text"
                        id="licence_number"
                        name="licence_number"
                        placeholder="Enter licence number"
                        maxlength="50"
                        required
                    >

                </div>

                <div class="driver-form-group">

                    <label for="licence_expiry">
                        Licence Expiry Date
                    </label>

                    <input
                        type="date"
                        id="licence_expiry"
                        name="licence_expiry"
                        required
                    >

                </div>

                <div class="driver-form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter email address"
                        maxlength="150"
                        required
                    >

                </div>

                <div class="driver-form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter phone number"
                        maxlength="20"
                        required
                    >

                </div>

                <div class="modal-actions">

                    <button type="button"
                            class="modal-cancel"
                            onclick="closeDriverModal()">
                        Cancel
                    </button>

                    <button type="submit" class="modal-submit">
                        Save Driver
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>

/* Open Add Driver Popup */
function openDriverModal() {
    document.getElementById('driverModal').classList.add('show');
}

/* Close Add Driver Popup */
function closeDriverModal() {
    document.getElementById('driverModal').classList.remove('show');
}

/* Close popup when clicking outside */
document.getElementById('driverModal').addEventListener('click', function(event) {

    if (event.target === this) {
        closeDriverModal();
    }

});

/* Close popup using Escape key */
document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        closeDriverModal();
    }

});

</script>

</body>
</html>
