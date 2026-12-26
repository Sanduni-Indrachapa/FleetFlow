
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

// ========================================
// HELPER FUNCTION
// ========================================

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ========================================
// VEHICLE STATISTICS
// ========================================

$totalVehicles = $pdo->query("
    SELECT COUNT(*)
    FROM vehicles
")->fetchColumn();

$availableVehicles = $pdo->query("
    SELECT COUNT(*)
    FROM vehicles
    WHERE status = 'available'
")->fetchColumn();

$maintenanceVehicles = $pdo->query("
    SELECT COUNT(*)
    FROM vehicles
    WHERE status = 'maintenance'
")->fetchColumn();

$inactiveVehicles = $pdo->query("
    SELECT COUNT(*)
    FROM vehicles
    WHERE status = 'inactive'
")->fetchColumn();

// ========================================
// SEARCH VEHICLES
// ========================================

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        vehicle_id,
        registration_number,
        vehicle_model,
        vehicle_type,
        seating_capacity,
        fuel_type,
        status
    FROM vehicles
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            registration_number LIKE :search
            OR vehicle_model LIKE :search
            OR vehicle_type LIKE :search
            OR fuel_type LIKE :search
        )
    ";

    $params[':search'] = '%' . $search . '%';
}

$sql .= " ORDER BY vehicle_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// ADMINISTRATOR DETAILS
// ========================================

$adminName = $_SESSION['full_name'] ?? 'Administrator';

// ========================================
// FLASH MESSAGES
// ========================================

$successMessage = $_SESSION['success_message'] ?? '';
$errorMessage = $_SESSION['error_message'] ?? '';

unset(
    $_SESSION['success_message'],
    $_SESSION['error_message']
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Vehicle Management</title>

    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>

/* ========================================
   GENERAL VEHICLE PAGE
======================================== */

* {
    box-sizing: border-box;
}

.vehicle-page-intro {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin: 32px 0 25px;
}

.vehicle-page-intro h1 {
    color: #741C35;
    font-size: 28px;
    margin: 0 0 7px;
}

.vehicle-page-intro p {
    color: #858085;
    font-size: 14px;
    margin: 0;
}

.add-vehicle-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 20px;
    background: #741C35;
    color: #FFFFFF;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.add-vehicle-button:hover {
    background: #590F2B;
}

/* ========================================
   STATISTICS
======================================== */

.vehicle-statistics {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
    margin-bottom: 32px;
}

.vehicle-statistics .stat-card {
    min-width: 0;
}

.vehicle-statistics .stat-icon {
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
}

.vehicle-statistics .stat-icon svg {
    width: 25px;
    height: 25px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.vehicle-icon {
    background: #F7EEF1;
    color: #741C35;
}

.available-icon {
    background: #E8F5EF;
    color: #39815A;
}

.maintenance-icon {
    background: #FFF4D6;
    color: #A6750A;
}

/* ========================================
   VEHICLE LIST
======================================== */

.vehicle-list-card {
    background: #FFFFFF;
    border: 1px solid #E5E5E5;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(60,20,35,0.04);
}

.vehicle-list-heading {
    padding: 22px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.vehicle-list-heading h2 {
    color: #741C35;
    font-size: 19px;
    margin: 0 0 6px;
}

.vehicle-list-heading p {
    color: #858085;
    font-size: 13px;
    margin: 0;
}

/* ========================================
   SEARCH
======================================== */

.vehicle-search-section {
    padding: 18px 25px;
    border-bottom: 1px solid #EAE3E6;
}

.vehicle-search-form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.vehicle-search-form input {
    width: 430px;
    max-width: 100%;
    height: 46px;
    padding: 0 14px;
    border: 1px solid #DDDDDD;
    border-radius: 7px;
    background: #FFFFFF;
    font-size: 13px;
    outline: none;
}

.vehicle-search-form input:focus {
    border-color: #741C35;
}

.vehicle-search-form button {
    height: 45px;
    padding: 0 22px;
    background: #741C35;
    color: #FFFFFF;
    border: none;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.vehicle-search-form button:hover {
    background: #590F2B;
}

.vehicle-clear {
    color: #741C35;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

/* ========================================
   VEHICLE TABLE
======================================== */

.vehicle-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.vehicle-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

.vehicle-table thead {
    background: #F7EEF1;
}

.vehicle-table th {
    padding: 15px 16px;
    text-align: left;
    color: #590F2B;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.vehicle-table td {
    padding: 16px;
    color: #55515A;
    font-size: 12px;
    border-bottom: 1px solid #F0EAED;
    vertical-align: middle;
}

.vehicle-table tbody tr:last-child td {
    border-bottom: none;
}

.vehicle-table tbody tr:hover {
    background: #FCF9FA;
}

/* ========================================
   VEHICLE STATUS
======================================== */

.vehicle-status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.vehicle-status.available {
    background: #E5F5EB;
    color: #267345;
}

.vehicle-status.maintenance {
    background: #FFF4D6;
    color: #A6750A;
}

.vehicle-status.inactive {
    background: #FCE8EA;
    color: #A32C42;
}

/* ========================================
   ACTION BUTTONS
======================================== */

.vehicle-edit-button {
    display: inline-block;
    padding: 8px 13px;
    background: #741C35;
    color: #FFFFFF;
    border-radius: 5px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.vehicle-edit-button:hover {
    background: #590F2B;
}

/* ========================================
   ALERTS
======================================== */

.vehicle-alert {
    padding: 13px 16px;
    border-radius: 6px;
    margin-bottom: 18px;
    font-size: 13px;
}

.vehicle-alert.success {
    background: #E5F5EB;
    color: #267345;
}

.vehicle-alert.error {
    background: #FCE8EA;
    color: #A32C42;
}

.vehicle-empty {
    text-align: center;
    padding: 35px !important;
    color: #858085 !important;
}

/* ========================================
   RESPONSIVE DESIGN
======================================== */

@media (max-width: 1100px) {

    .vehicle-statistics {
        gap: 14px;
    }

}

@media (max-width: 850px) {

    .vehicle-statistics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 650px) {

    .vehicle-statistics {
        grid-template-columns: 1fr;
    }

    .vehicle-page-intro {
        align-items: flex-start;
        flex-direction: column;
    }

    .vehicle-search-form {
        align-items: stretch;
        flex-direction: column;
    }

    .vehicle-search-form input,
    .vehicle-search-form button {
        width: 100%;
    }

}

    </style>

</head>

<body>

<div class="dashboard-layout">

    <!-- =====================================
         ADMIN SIDEBAR
    ====================================== -->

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

            <a href="index.php" class="active">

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


    <!-- =====================================
         MAIN CONTENT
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
                        F
                    </div>

                    <div class="profile-details">

                        <strong>FleetFlow Administrator</strong>

                        <span>Administrator</span>

                    </div>

                </div>

            </div>

        </header>


        <!-- PAGE INTRODUCTION -->

        <section class="vehicle-page-intro">

            <div>

                <h1>Vehicle Management</h1>

                <p>
                    Add, view and manage registered vehicles.
                </p>

            </div>

            <a href="add.php" class="add-vehicle-button">
                + Add Vehicle
            </a>

        </section>


        <!-- FLASH MESSAGES -->

        <?php if ($successMessage !== ''): ?>

            <div class="vehicle-alert success">
                <?= e($successMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>

            <div class="vehicle-alert error">
                <?= e($errorMessage) ?>
            </div>

        <?php endif; ?>


        <!-- VEHICLE STATISTICS -->

        <section class="vehicle-statistics">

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


            <div class="stat-card">

                <div class="stat-info">

                    <h3>Available Vehicles</h3>

                    <p><?= (int)$availableVehicles ?></p>

                    <span>Ready for booking</span>

                </div>

                <div class="stat-icon available-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="m5 12 5 5L20 7"/>
                    </svg>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-info">

                    <h3>Under Maintenance</h3>

                    <p><?= (int)$maintenanceVehicles ?></p>

                    <span>Currently under maintenance</span>

                </div>

                <div class="stat-icon maintenance-icon">

                    <svg viewBox="0 0 24 24">
                        <path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>
                    </svg>

                </div>

            </div>

        </section>


        <!-- VEHICLE LIST -->

        <section class="vehicle-list-card">

            <div class="vehicle-list-heading">

                <h2>Vehicle List</h2>

                <p>
                    View and manage registered vehicles.
                </p>

            </div>


            <!-- SEARCH -->

            <div class="vehicle-search-section">

                <form method="GET"
                      action="index.php"
                      class="vehicle-search-form">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search by registration, model or vehicle type"
                        value="<?= e($search) ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a href="index.php" class="vehicle-clear">
                            Clear Search
                        </a>

                    <?php endif; ?>

                </form>

            </div>


            <!-- VEHICLE TABLE -->

            <div class="vehicle-table-wrapper">

                <table class="vehicle-table">

                    <thead>

                        <tr>

                            <th>Vehicle ID</th>

                            <th>Registration Number</th>

                            <th>Model</th>

                            <th>Vehicle Type</th>

                            <th>Seating Capacity</th>

                            <th>Fuel Type</th>

                            <th>Status</th>

                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!empty($vehicles)): ?>

                        <?php foreach ($vehicles as $vehicle): ?>

                            <?php
                            $status = strtolower($vehicle['status']);
                            ?>

                            <tr>

                                <td>
                                    VH-<?= str_pad(
                                        (int)$vehicle['vehicle_id'],
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    ) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['registration_number']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['vehicle_model']) ?>
                                </td>

                                <td>
                                    <?= e($vehicle['vehicle_type']) ?>
                                </td>

                                <td>
                                    <?= (int)$vehicle['seating_capacity'] ?>
                                </td>

                                <td>
                                    <?= e($vehicle['fuel_type']) ?>
                                </td>

                                <td>

                                    <span class="vehicle-status <?= e($status) ?>">
                                        <?= ucfirst(e($status)) ?>
                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="edit.php?id=<?= (int)$vehicle['vehicle_id'] ?>"
                                        class="vehicle-edit-button"
                                    >
                                        Edit
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" class="vehicle-empty">
                                No vehicles found.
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

