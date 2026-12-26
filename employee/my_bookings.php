
<?php
require_once '../includes/employee_check.php';
require_once '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = $_SESSION['user_id'];

// Generate CSRF token if needed
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['pending', 'approved', 'rejected', 'cancelled'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Booking statistics
$statsQuery = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected
    FROM bookings
    WHERE employee_id = ?
");

$statsQuery->execute([$userId]);
$stats = $statsQuery->fetch(PDO::FETCH_ASSOC);

// Fetch bookings belonging to the logged-in employee
$sql = "
    SELECT *
    FROM bookings
    WHERE employee_id = :employee_id
";

$params = [
    ':employee_id' => $userId
];

if ($search !== '') {
    $sql .= "
        AND (
            destination LIKE :search
            OR purpose LIKE :search
        )
    ";

    $params[':search'] = '%' . $search . '%';
}

if ($statusFilter !== '') {
    $sql .= " AND status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY created_at DESC";

$bookingQuery = $pdo->prepare($sql);
$bookingQuery->execute($params);

$bookings = $bookingQuery->fetchAll(PDO::FETCH_ASSOC);

// Flash messages
$successMessage = $_SESSION['success'] ?? '';
$errorMessage = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Bookings | FleetFlow</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/employee.css">
    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        /* =================================
           BOOKING DETAILS POPUP
        ================================= */

        .booking-modal-overlay {
            display: none;

            position: fixed;
            inset: 0;

            background: rgba(0, 0, 0, 0.55);

            z-index: 9999;

            justify-content: center;
            align-items: center;

            padding: 20px;
        }

        .booking-modal-overlay.show {
            display: flex;
        }

        .booking-modal {
            background: #FFFFFF;

            width: 100%;
            max-width: 650px;

            max-height: 90vh;
            overflow-y: auto;

            border-radius: 14px;

            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);

            animation: bookingPopup 0.25s ease;
        }

        @keyframes bookingPopup {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .booking-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;

            padding: 22px 25px;

            border-bottom: 1px solid #EEEEEE;
        }

        .booking-modal-header h2 {
            font-size: 20px;
            color: #333333;
        }

        .booking-modal-close {
            background: none;
            border: none;

            font-size: 27px;
            color: #777777;

            cursor: pointer;

            line-height: 1;
        }

        .booking-modal-close:hover {
            color: #741C35;
        }

        .booking-modal-body {
            padding: 25px;
        }

        .booking-modal-intro {
            display: flex;
            justify-content: space-between;
            align-items: center;

            gap: 12px;

            margin-bottom: 23px;
            flex-wrap: wrap;
        }

        .booking-modal-id {
            font-size: 15px;
            font-weight: 700;
            color: #741C35;
        }

        .booking-details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));

            gap: 17px;

            margin-bottom: 22px;
        }

        .booking-detail-item {
            background: #F9F7F8;

            padding: 15px;

            border-radius: 8px;

            border: 1px solid #F0E9EC;
        }

        .booking-detail-item.full-width {
            grid-column: 1 / -1;
        }

        .booking-detail-label {
            display: block;

            font-size: 11px;
            font-weight: 700;

            color: #888888;

            text-transform: uppercase;
            letter-spacing: 0.5px;

            margin-bottom: 8px;
        }

        .booking-detail-value {
            font-size: 14px;
            font-weight: 600;

            color: #333333;

            line-height: 1.6;

            overflow-wrap: anywhere;
        }

        .booking-modal-message {
            padding: 14px 16px;

            border-radius: 8px;

            font-size: 13px;
            line-height: 1.6;

            margin-top: 15px;
        }

        .booking-modal-message.pending {
            background: #FFF4D6;
            color: #966000;
        }

        .booking-modal-message.approved {
            background: #E8F5E9;
            color: #218838;
        }

        .booking-modal-message.rejected {
            background: #FDECEC;
            color: #C62828;
        }

        .booking-modal-message.cancelled {
            background: #EEEEEE;
            color: #666666;
        }

        .booking-modal-footer {
            display: flex;
            justify-content: flex-end;

            padding: 18px 25px;

            border-top: 1px solid #EEEEEE;
        }

        .booking-modal-footer button {
            background: #741C35;
            color: white;

            border: none;
            border-radius: 7px;

            padding: 11px 25px;

            font-size: 13px;
            font-weight: 600;

            cursor: pointer;
        }

        .booking-modal-footer button:hover {
            background: #590F2B;
        }

        @media (max-width: 550px) {
            .booking-details-grid {
                grid-template-columns: 1fr;
            }

            .booking-modal-body {
                padding: 18px;
            }

            .booking-modal-header {
                padding: 18px;
            }

            .booking-modal-footer {
                padding: 15px 18px;
            }
        }
    </style>

</head>

<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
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

        <div class="sidebar-section-title">
            EMPLOYEE
        </div>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-item">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="8" height="8" rx="1"/>
                        <rect x="13" y="3" width="8" height="8" rx="1"/>
                        <rect x="3" y="13" width="8" height="8" rx="1"/>
                        <rect x="13" y="13" width="8" height="8" rx="1"/>
                    </svg>
                </span>

                Dashboard

            </a>

            <a href="new_booking.php" class="nav-item">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M16 3v4M8 3v4M3 10h18"/>
                        <path d="M12 14v5m-2.5-2.5h5"/>
                    </svg>
                </span>

                New Booking

            </a>

            <a href="my_bookings.php" class="nav-item active">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M7 3h10l4 4v14H3V3h4Z"/>
                        <path d="M14 3v5h7M7 13h10M7 17h10"/>
                    </svg>
                </span>

                My Bookings

            </a>

            <a href="profile.php" class="nav-item">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21a8 8 0 0 1 16 0"/>
                    </svg>
                </span>

                My Profile

            </a>

        </nav>

        <a href="../auth/logout.php" class="nav-item logout-link">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M10 17l5-5-5-5"/>
                    <path d="M15 12H3"/>
                    <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                </svg>
            </span>

            Logout

        </a>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- HEADER -->
        <header class="dashboard-header">

            <div>
                <h1>My Bookings</h1>

                <p>
                    View and track your vehicle booking requests.
                </p>
            </div>

            <div class="header-profile">
                <span>
                    <?php echo e($_SESSION['full_name'] ?? 'Employee'); ?>
                </span>
            </div>

        </header>


        <!-- FLASH MESSAGES -->
        <?php if ($successMessage): ?>

            <div class="success-message">
                <?php echo e($successMessage); ?>
            </div>

        <?php endif; ?>


        <?php if ($errorMessage): ?>

            <div class="error-message">
                <?php echo e($errorMessage); ?>
            </div>

        <?php endif; ?>


        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <h3>Total Bookings</h3>
                <p><?php echo (int)($stats['total'] ?? 0); ?></p>
            </div>

            <div class="stat-card">
                <h3>Pending</h3>
                <p><?php echo (int)($stats['pending'] ?? 0); ?></p>
            </div>

            <div class="stat-card">
                <h3>Approved</h3>
                <p><?php echo (int)($stats['approved'] ?? 0); ?></p>
            </div>

            <div class="stat-card">
                <h3>Rejected</h3>
                <p><?php echo (int)($stats['rejected'] ?? 0); ?></p>
            </div>

        </section>


        <!-- BOOKING HISTORY -->
        <section class="content-card">

            <div class="section-heading">

                <div>
                    <h2>Booking History</h2>

                    <p>
                        All your submitted vehicle requests.
                    </p>
                </div>

                <a href="new_booking.php" class="primary-button">
                    + New Booking
                </a>

            </div>


            <!-- SEARCH AND FILTER -->
            <form method="GET" class="booking-search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search destination or purpose"
                    value="<?php echo e($search); ?>"
                >

                <select name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?php echo e($status); ?>"
                            <?php echo $statusFilter === $status ? 'selected' : ''; ?>
                        >
                            <?php echo ucfirst($status); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="primary-button">
                    Search
                </button>

                <a href="my_bookings.php" class="secondary-button">
                    Clear
                </a>

            </form>


            <!-- BOOKINGS TABLE -->
            <div class="table-responsive">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Booking Date</th>
                            <th>Time</th>
                            <th>Destination</th>
                            <th>Passengers</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($bookings)): ?>

                        <?php foreach ($bookings as $booking): ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$booking['booking_id']; ?>
                                </td>

                                <td>
                                    <?php
                                    echo e(date(
                                        'd M Y',
                                        strtotime($booking['booking_date'])
                                    ));
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo e(date(
                                        'h:i A',
                                        strtotime($booking['start_time'])
                                    ));
                                    ?>

                                    -

                                    <?php
                                    echo e(date(
                                        'h:i A',
                                        strtotime($booking['end_time'])
                                    ));
                                    ?>
                                </td>

                                <td>
                                    <?php echo e($booking['destination']); ?>
                                </td>

                                <td>
                                    <?php echo (int)$booking['passenger_count']; ?>
                                </td>

                                <td>

                                    <span class="status-badge status-<?php echo e($booking['status']); ?>">

                                        <?php echo ucfirst(e($booking['status'])); ?>

                                    </span>

                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="view-button"
                                        onclick="openBookingModal(<?php echo (int)$booking['booking_id']; ?>)"
                                    >
                                        View
                                    </button>

                                </td>

                            </tr>

                            <!-- HIDDEN BOOKING DETAILS -->
                            <div
                                id="booking-data-<?php echo (int)$booking['booking_id']; ?>"
                                hidden
                            >

                                <div class="booking-modal-intro">

                                    <span class="booking-modal-id">
                                        Booking #<?php echo (int)$booking['booking_id']; ?>
                                    </span>

                                    <span class="status-badge status-<?php echo e($booking['status']); ?>">
                                        <?php echo ucfirst(e($booking['status'])); ?>
                                    </span>

                                </div>


                                <div class="booking-details-grid">

                                    <div class="booking-detail-item">

                                        <span class="booking-detail-label">
                                            Booking Date
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php
                                            echo e(date(
                                                'd M Y',
                                                strtotime($booking['booking_date'])
                                            ));
                                            ?>
                                        </span>

                                    </div>


                                    <div class="booking-detail-item">

                                        <span class="booking-detail-label">
                                            Passengers
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php echo (int)$booking['passenger_count']; ?>
                                        </span>

                                    </div>


                                    <div class="booking-detail-item">

                                        <span class="booking-detail-label">
                                            Start Time
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php
                                            echo e(date(
                                                'h:i A',
                                                strtotime($booking['start_time'])
                                            ));
                                            ?>
                                        </span>

                                    </div>


                                    <div class="booking-detail-item">

                                        <span class="booking-detail-label">
                                            End Time
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php
                                            echo e(date(
                                                'h:i A',
                                                strtotime($booking['end_time'])
                                            ));
                                            ?>
                                        </span>

                                    </div>


                                    <div class="booking-detail-item full-width">

                                        <span class="booking-detail-label">
                                            Destination
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php echo e($booking['destination']); ?>
                                        </span>

                                    </div>


                                    <div class="booking-detail-item full-width">

                                        <span class="booking-detail-label">
                                            Purpose of Journey
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php echo nl2br(e($booking['purpose'])); ?>
                                        </span>

                                    </div>


                                    <div class="booking-detail-item full-width">

                                        <span class="booking-detail-label">
                                            Submitted On
                                        </span>

                                        <span class="booking-detail-value">
                                            <?php
                                            echo e(date(
                                                'd M Y, h:i A',
                                                strtotime($booking['created_at'])
                                            ));
                                            ?>
                                        </span>

                                    </div>


                                    <?php if ($booking['status'] === 'rejected'): ?>

                                        <div class="booking-detail-item full-width">

                                            <span class="booking-detail-label">
                                                Rejection Reason
                                            </span>

                                            <span class="booking-detail-value">
                                                <?php
                                                echo e(
                                                    $booking['rejection_reason']
                                                    ?: 'No reason provided.'
                                                );
                                                ?>
                                            </span>

                                        </div>

                                    <?php endif; ?>

                                    <?php if (!empty($booking['reviewed_at'])): ?>

                                        <div class="booking-detail-item full-width">

                                            <span class="booking-detail-label">
                                                Reviewed On
                                            </span>

                                            <span class="booking-detail-value">
                                                <?php
                                                echo e(date(
                                                    'd M Y, h:i A',
                                                    strtotime($booking['reviewed_at'])
                                                ));
                                                ?>
                                            </span>

                                        </div>

                                    <?php endif; ?>

                                </div>


                                <?php if ($booking['status'] === 'pending'): ?>

                                    <div class="booking-modal-message pending">
                                        Your booking request has been submitted and is waiting for administrator approval.
                                    </div>

                                <?php elseif ($booking['status'] === 'approved'): ?>

                                    <div class="booking-modal-message approved">
                                        Your booking request has been approved by the administrator.
                                    </div>

                                <?php elseif ($booking['status'] === 'rejected'): ?>

                                    <div class="booking-modal-message rejected">
                                        Your booking request has been rejected. Please check the rejection reason above.
                                    </div>

                                <?php elseif ($booking['status'] === 'cancelled'): ?>

                                    <div class="booking-modal-message cancelled">
                                        This booking request has been cancelled.
                                    </div>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-state">
                                No bookings found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>


<!-- =================================
     BOOKING DETAILS POPUP
================================= -->

<div
    class="booking-modal-overlay"
    id="bookingModalOverlay"
    onclick="closeBookingModal(event)"
>

    <div
        class="booking-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="bookingModalTitle"
        onclick="event.stopPropagation()"
    >

        <div class="booking-modal-header">

            <h2 id="bookingModalTitle">
                Booking Details
            </h2>

            <button
                type="button"
                class="booking-modal-close"
                onclick="closeBookingModal()"
                aria-label="Close popup"
            >
                &times;
            </button>

        </div>


        <div
            class="booking-modal-body"
            id="bookingModalContent"
        >
        </div>


        <div class="booking-modal-footer">

            <button
                type="button"
                onclick="closeBookingModal()"
            >
                Close
            </button>

        </div>

    </div>

</div>


<script>

// Open booking details popup
function openBookingModal(bookingId) {

    const bookingData = document.getElementById(
        'booking-data-' + bookingId
    );

    const modal = document.getElementById(
        'bookingModalOverlay'
    );

    const modalContent = document.getElementById(
        'bookingModalContent'
    );

    if (!bookingData || !modal || !modalContent) {
        return;
    }

    modalContent.innerHTML = bookingData.innerHTML;

    modal.classList.add('show');

    document.body.style.overflow = 'hidden';

    document.querySelector('.booking-modal-close').focus();
}


// Close booking details popup
function closeBookingModal(event) {

    if (event && event.target !== event.currentTarget) {
        return;
    }

    const modal = document.getElementById(
        'bookingModalOverlay'
    );

    modal.classList.remove('show');

    document.body.style.overflow = '';

}


// Close popup using Escape key
document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        closeBookingModal();
    }

});

</script>

</body>
</html>

