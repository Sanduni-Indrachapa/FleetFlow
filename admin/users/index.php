
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';


// ========================================
// CSRF TOKEN
// ========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// ========================================
// SEARCH EMPLOYEES
// ========================================

$search = trim($_GET['search'] ?? '');

$sql = "SELECT
            user_id,
            full_name,
            username,
            email,
            status,
            created_at
        FROM users
        WHERE role = 'employee'";

$params = [];

if ($search !== '') {

    $sql .= " AND (
        full_name LIKE :search_name
        OR username LIKE :search_username
        OR email LIKE :search_email
    )";

    $searchTerm = '%' . $search . '%';

    $params = [
        ':search_name' => $searchTerm,
        ':search_username' => $searchTerm,
        ':search_email' => $searchTerm
    ];
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$employees = $stmt->fetchAll();


// ========================================
// EMPLOYEE STATISTICS
// ========================================

$totalEmployees = $pdo->query(
    "SELECT COUNT(*) FROM users
     WHERE role = 'employee'"
)->fetchColumn();

$activeEmployees = $pdo->query(
    "SELECT COUNT(*) FROM users
     WHERE role = 'employee'
     AND status = 'active'"
)->fetchColumn();

$inactiveEmployees = $pdo->query(
    "SELECT COUNT(*) FROM users
     WHERE role = 'employee'
     AND status = 'inactive'"
)->fetchColumn();


// ========================================
// ADMINISTRATOR DETAILS
// ========================================

$adminName = $_SESSION['full_name'] ?? 'Administrator';

$adminInitial = strtoupper(substr($adminName, 0, 1));


// ========================================
// SUCCESS AND ERROR MESSAGES
// ========================================

$successMessage = $_SESSION['success_message'] ?? '';
$errorMessage = $_SESSION['error_message'] ?? '';

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Employee Management</title>

    <link rel="stylesheet"
          href="../../assets/css/variables.css">

    <link rel="stylesheet"
          href="../../assets/css/dashboard.css">

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

</head>


<body>

<div class="dashboard-layout">


    <!-- =====================================
         SIDEBAR
    ====================================== -->

    <aside class="sidebar">


        <!-- FLEETFLOW BRAND AND CAR LOGO -->

        <div class="sidebar-brand">

            <div class="brand-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">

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


        <!-- SIDEBAR NAVIGATION -->

        <nav class="sidebar-nav">


            <!-- DASHBOARD -->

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


            <!-- BOOKINGS -->

            <a href="../bookings/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">

                        <rect x="3" y="4" width="18" height="17" rx="2"/>

                        <path d="M16 2v4M8 2v4M3 10h18"/>

                    </svg>

                </span>

                <span>Bookings</span>

            </a>


            <!-- VEHICLES -->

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


            <!-- DRIVERS -->

            <a href="../drivers/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">

                        <circle cx="12" cy="7" r="4"/>

                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>

                    </svg>

                </span>

                <span>Drivers</span>

            </a>


            <!-- TRIPS -->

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


            <!-- MAINTENANCE -->

            <a href="../maintenance/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">

                        <path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>

                    </svg>

                </span>

                <span>Maintenance</span>

            </a>


            <!-- REPORTS -->

            <a href="../analytics/index.php">

                <span class="nav-icon">

                    <svg viewBox="0 0 24 24">

                        <path d="M3 3v18h18"/>

                        <path d="M8 16v-4M13 16V7M18 16v-7"/>

                    </svg>

                </span>

                <span>Reports</span>

            </a>


            <!-- USERS - ACTIVE PAGE -->

            <a href="index.php" class="active">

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


        <!-- =====================================
             PAGE INTRODUCTION
        ====================================== -->

        <section class="dashboard-intro">


            <div>

                <h1>Employee Management</h1>

                <p>
                    Add, view and manage employee accounts.
                </p>

            </div>


            <!-- ADD EMPLOYEE POPUP BUTTON -->

            <button type="button"
                    class="view-all-button"
                    id="openEmployeeModal">

                + Add Employee

            </button>


        </section>


        <!-- =====================================
             SUCCESS MESSAGE
        ====================================== -->

        <?php if ($successMessage !== ''): ?>

            <div class="form-alert success-alert">

                <?= htmlspecialchars(
                    $successMessage,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>


        <!-- =====================================
             ERROR MESSAGE
        ====================================== -->

        <?php if ($errorMessage !== ''): ?>

            <div class="form-alert error-alert">

                <?= htmlspecialchars(
                    $errorMessage,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>


        <!-- =====================================
             EMPLOYEE STATISTICS
        ====================================== -->

        <section class="statistics-grid">


            <!-- TOTAL EMPLOYEES -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Total Employees</h3>

                    <p><?= (int)$totalEmployees ?></p>

                    <span>Registered employees</span>

                </div>


                <div class="stat-icon employee-icon">

                    <svg viewBox="0 0 24 24">

                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>

                        <circle cx="10" cy="7" r="4"/>

                    </svg>

                </div>

            </div>


            <!-- ACTIVE EMPLOYEES -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Active Employees</h3>

                    <p><?= (int)$activeEmployees ?></p>

                    <span>Active accounts</span>

                </div>


                <div class="stat-icon vehicle-icon">

                    <svg viewBox="0 0 24 24">

                        <path d="m5 12 4 4L19 6"/>

                    </svg>

                </div>

            </div>


            <!-- INACTIVE EMPLOYEES -->

            <div class="stat-card">

                <div class="stat-info">

                    <h3>Inactive Employees</h3>

                    <p><?= (int)$inactiveEmployees ?></p>

                    <span>Inactive accounts</span>

                </div>


                <div class="stat-icon booking-icon">

                    <svg viewBox="0 0 24 24">

                        <circle cx="12" cy="12" r="9"/>

                        <path d="M8 12h8"/>

                    </svg>

                </div>

            </div>


        </section>


        <!-- =====================================
             EMPLOYEE LIST
        ====================================== -->

        <section class="recent-bookings">


            <!-- EMPLOYEE LIST HEADER -->

            <div class="section-header">

                <div>

                    <h2>Employee List</h2>

                    <p>
                        View and manage registered employees.
                    </p>

                </div>

            </div>


            <!-- SEARCH FORM -->

            <div class="employee-search">

                <form method="GET" action="index.php">


                    <input
                        type="text"
                        name="search"
                        placeholder="Search by name, username or email"
                        value="<?= htmlspecialchars(
                            $search,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >


                    <button type="submit">
                        Search
                    </button>


                    <?php if ($search !== ''): ?>

                        <a href="index.php" class="clear-search">
                            Clear
                        </a>

                    <?php endif; ?>


                </form>

            </div>


            <!-- EMPLOYEE TABLE -->

            <div class="bookings-table-wrapper">


                <table class="bookings-table">


                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Employee Name</th>

                            <th>Username</th>

                            <th>Email Address</th>

                            <th>Status</th>

                            <th>Registered Date</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php if (!empty($employees)): ?>


                            <?php foreach ($employees as $employee): ?>


                                <tr>


                                    <td>

                                        EMP-<?= str_pad(
                                            (int)$employee['user_id'],
                                            3,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $employee['full_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $employee['username'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $employee['email'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </td>


                                    <td>

                                        <span class="status <?= $employee['status'] === 'active' ? 'active' : 'inactive' ?>">

                                            <?= ucfirst(
                                                htmlspecialchars(
                                                    $employee['status'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                )
                                            ) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime($employee['created_at'])
                                        ) ?>

                                    </td>


                                    <td>

                                        <a
                                            href="edit.php?id=<?= (int)$employee['user_id'] ?>"
                                            class="view-button"
                                        >

                                            Edit

                                        </a>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        <?php else: ?>


                            <tr>

                                <td colspan="7"
                                    class="empty-message">


                                    <?php if ($search !== ''): ?>

                                        No employees found matching your search.

                                    <?php else: ?>

                                        No employees have been registered yet.

                                    <?php endif; ?>


                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>


                </table>


            </div>


        </section>


        <!-- =====================================
             ADD EMPLOYEE POPUP
        ====================================== -->

        <div class="modal-overlay"
             id="employeeModal"
             aria-hidden="true">


            <div class="employee-modal"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="employeeModalTitle">


                <!-- POPUP HEADER -->

                <div class="modal-header">


                    <div>

                        <h2 id="employeeModalTitle">
                            Add New Employee
                        </h2>

                        <p>
                            Create a new FleetFlow employee account.
                        </p>

                    </div>


                    <button type="button"
                            class="modal-close"
                            id="closeEmployeeModal"
                            aria-label="Close popup">

                        &times;

                    </button>


                </div>


                <!-- EMPLOYEE REGISTRATION FORM -->

                <form action="add.php"
                      method="POST"
                      class="employee-form"
                      id="employeeForm">


                    <!-- CSRF TOKEN -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['csrf_token'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >


                    <!-- FULL NAME -->

                    <div class="form-group">

                        <label for="popup_full_name">
                            Full Name
                        </label>

                        <input
                            type="text"
                            id="popup_full_name"
                            name="full_name"
                            placeholder="Enter employee full name"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                    </div>


                    <!-- USERNAME -->

                    <div class="form-group">

                        <label for="popup_username">
                            Username
                        </label>

                        <input
                            type="text"
                            id="popup_username"
                            name="username"
                            placeholder="Enter username"
                            pattern="[A-Za-z0-9_]{3,50}"
                            maxlength="50"
                            autocomplete="username"
                            required
                        >

                        <small>
                            Use 3–50 letters, numbers or underscores.
                        </small>

                    </div>


                    <!-- EMAIL ADDRESS -->

                    <div class="form-group">

                        <label for="popup_email">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="popup_email"
                            name="email"
                            placeholder="Enter employee email"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                    </div>


                    <!-- PASSWORD FIELDS -->

                    <div class="form-row">


                        <div class="form-group">

                            <label for="popup_password">
                                Password
                            </label>

                            <input
                                type="password"
                                id="popup_password"
                                name="password"
                                placeholder="Enter password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label for="popup_confirm_password">
                                Confirm Password
                            </label>

                            <input
                                type="password"
                                id="popup_confirm_password"
                                name="confirm_password"
                                placeholder="Confirm password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                        </div>


                    </div>


                    <!-- POPUP BUTTONS -->

                    <div class="modal-actions">


                        <button
                            type="button"
                            class="cancel-button"
                            id="cancelEmployeeModal"
                        >

                            Cancel

                        </button>


                        <button
                            type="submit"
                            class="save-button"
                        >

                            Create Employee

                        </button>


                    </div>


                </form>


            </div>


        </div>


        <!-- =====================================
             FOOTER
        ====================================== -->

        <footer class="dashboard-footer">

            <p>
                &copy; <?= date('Y') ?> FleetFlow.
                All rights reserved.
            </p>

        </footer>


    </main>


</div>


<!-- =====================================
     POPUP JAVASCRIPT
====================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {


    const modal = document.getElementById('employeeModal');

    const openButton = document.getElementById('openEmployeeModal');

    const closeButton = document.getElementById('closeEmployeeModal');

    const cancelButton = document.getElementById('cancelEmployeeModal');

    const firstInput = document.getElementById('popup_full_name');

    const employeeForm = document.getElementById('employeeForm');


    // =====================================
    // OPEN POPUP
    // =====================================

    function openModal() {

        modal.classList.add('show');

        modal.setAttribute('aria-hidden', 'false');

        document.body.classList.add('modal-open');

        firstInput.focus();

    }


    // =====================================
    // CLOSE POPUP
    // =====================================

    function closeModal() {

        modal.classList.remove('show');

        modal.setAttribute('aria-hidden', 'true');

        document.body.classList.remove('modal-open');

        openButton.focus();

    }


    // =====================================
    // BUTTON EVENTS
    // =====================================

    openButton.addEventListener('click', openModal);

    closeButton.addEventListener('click', closeModal);

    cancelButton.addEventListener('click', closeModal);


    // =====================================
    // CLICK OUTSIDE POPUP TO CLOSE
    // =====================================

    modal.addEventListener('click', function (event) {

        if (event.target === modal) {

            closeModal();

        }

    });


    // =====================================
    // ESCAPE KEY TO CLOSE
    // =====================================

    document.addEventListener('keydown', function (event) {

        if (
            event.key === 'Escape' &&
            modal.classList.contains('show')
        ) {

            closeModal();

        }

    });


    // =====================================
    // PASSWORD MATCH VALIDATION
    // =====================================

    employeeForm.addEventListener('submit', function (event) {

        const password =
            document.getElementById('popup_password').value;

        const confirmPassword =
            document.getElementById('popup_confirm_password').value;


        if (password !== confirmPassword) {

            event.preventDefault();

            alert('The passwords do not match. Please check again.');

            document.getElementById('popup_confirm_password').focus();

        }

    });


});

</script>


</body>

</html>


