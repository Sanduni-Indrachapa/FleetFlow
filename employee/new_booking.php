
<?php
require_once '../includes/employee_check.php';
require_once '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function bookingEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$employeeId = $_SESSION['user_id'] ?? null;
$employeeName = $_SESSION['full_name'] ?? 'Employee';

if (!$employeeId) {
    header('Location: ../auth/login.php');
    exit;
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$successMessage = '';

$bookingDate = '';
$startTime = '';
$endTime = '';
$destination = '';
$purpose = '';
$passengerCount = 1;

// Process booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    $bookingDate = trim($_POST['booking_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $passengerCount = filter_var(
        $_POST['passenger_count'] ?? null,
        FILTER_VALIDATE_INT
    );

    // Validate booking date
    $dateObject = DateTime::createFromFormat('!Y-m-d', $bookingDate);

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $bookingDate
    ) {
        $errors[] = 'Please select a valid booking date.';
    } elseif ($dateObject->format('Y-m-d') < date('Y-m-d')) {
        $errors[] = 'Booking date cannot be in the past.';
    }

    // Validate times
    $startObject = DateTime::createFromFormat('!H:i', $startTime);
    $endObject = DateTime::createFromFormat('!H:i', $endTime);

    if (!$startObject || $startObject->format('H:i') !== $startTime) {
        $errors[] = 'Please enter a valid start time.';
    }

    if (!$endObject || $endObject->format('H:i') !== $endTime) {
        $errors[] = 'Please enter a valid end time.';
    }

    if (
        $startObject &&
        $endObject &&
        $startObject->format('H:i') >= $endObject->format('H:i')
    ) {
        $errors[] = 'End time must be later than start time.';
    }

    // Validate destination
    if ($destination === '') {
        $errors[] = 'Destination is required.';
    } elseif (mb_strlen($destination) > 255) {
        $errors[] = 'Destination cannot exceed 255 characters.';
    }

    // Validate purpose
    if ($purpose === '') {
        $errors[] = 'Purpose of journey is required.';
    } elseif (mb_strlen($purpose) > 5000) {
        $errors[] = 'Purpose is too long.';
    }

    // Validate passenger count
    if (
        $passengerCount === false ||
        $passengerCount === null ||
        $passengerCount < 1 ||
        $passengerCount > 100
    ) {
        $errors[] = 'Passenger count must be between 1 and 100.';
    }

    // Insert booking
    if (empty($errors)) {

        try {

            $insertQuery = $pdo->prepare("
                INSERT INTO bookings (
                    employee_id,
                    booking_date,
                    start_time,
                    end_time,
                    destination,
                    purpose,
                    passenger_count,
                    status
                )
                VALUES (
                    :employee_id,
                    :booking_date,
                    :start_time,
                    :end_time,
                    :destination,
                    :purpose,
                    :passenger_count,
                    'pending'
                )
            ");

            $insertQuery->execute([
                ':employee_id' => $employeeId,
                ':booking_date' => $bookingDate,
                ':start_time' => $startTime . ':00',
                ':end_time' => $endTime . ':00',
                ':destination' => $destination,
                ':purpose' => $purpose,
                ':passenger_count' => $passengerCount
            ]);

            $newBookingId = $pdo->lastInsertId();

            $_SESSION['success'] =
                'Your booking request #' . $newBookingId .
                ' has been submitted successfully.';

            // Prevent duplicate submissions
            header('Location: my_bookings.php');
            exit;

        } catch (PDOException $e) {

            error_log('Employee booking submission error: ' . $e->getMessage());

            $errors[] = 'Unable to submit your booking. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FleetFlow - New Booking</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <link rel="stylesheet" href="../assets/css/employee.css">

    <link rel="stylesheet" href="../assets/css/admin.css">

    <link rel="stylesheet" href="../assets/css/forms.css">

</head>

<body>

<div class="dashboard-container">

    <!-- =====================================
         EMPLOYEE SIDEBAR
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


        <div class="sidebar-heading">
            EMPLOYEE
        </div>


        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-link">

                <svg viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>

                <span>Dashboard</span>

            </a>


            <a href="new_booking.php" class="nav-link active">

                <svg viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M16 3v4M8 3v4M3 10h18"/>
                </svg>

                <span>New Booking</span>

            </a>


            <a href="my_bookings.php" class="nav-link">

                <svg viewBox="0 0 24 24">
                    <path d="M8 3h8l4 4v14H4V3h4Z"/>
                    <path d="M14 3v5h6M8 13h8M8 17h8"/>
                </svg>

                <span>My Bookings</span>

            </a>


            <a href="profile.php" class="nav-link">

                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                </svg>

                <span>My Profile</span>

            </a>

        </nav>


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


        <!-- HEADER -->
        <header class="dashboard-header">

            <div>

                <h2>New Vehicle Booking</h2>

                <p>Submit a vehicle booking request</p>

            </div>

            <div class="admin-profile">

                <span>
                    <?php echo bookingEscape($employeeName); ?>
                </span>

            </div>

        </header>


        <!-- PAGE INTRODUCTION -->
        <section class="dashboard-intro">

            <div>

                <h1>Request a Vehicle</h1>

                <p>
                    Complete the information below to request a vehicle
                    for your journey.
                </p>

            </div>

        </section>


        <!-- ERROR MESSAGES -->
        <?php if (!empty($errors)): ?>

            <div class="form-alert error-alert">

                <strong>Please correct the following:</strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li><?php echo bookingEscape($error); ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <!-- BOOKING FORM -->
        <section class="recent-bookings">

            <div class="section-header">

                <div>

                    <h2>Booking Information</h2>

                    <p>Enter your journey details.</p>

                </div>

            </div>


            <div class="employee-booking-form-container">

                <form method="POST" action="new_booking.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo bookingEscape($_SESSION['csrf_token']); ?>"
                    >


                    <!-- BOOKING DATE -->
                    <div class="employee-form-group">

                        <label for="booking_date">
                            Booking Date <span>*</span>
                        </label>

                        <input
                            type="date"
                            id="booking_date"
                            name="booking_date"
                            min="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo bookingEscape($bookingDate); ?>"
                            required
                        >

                    </div>


                    <!-- TIME ROW -->
                    <div class="employee-form-row">


                        <div class="employee-form-group">

                            <label for="start_time">
                                Start Time <span>*</span>
                            </label>

                            <input
                                type="time"
                                id="start_time"
                                name="start_time"
                                value="<?php echo bookingEscape($startTime); ?>"
                                required
                            >

                        </div>


                        <div class="employee-form-group">

                            <label for="end_time">
                                End Time <span>*</span>
                            </label>

                            <input
                                type="time"
                                id="end_time"
                                name="end_time"
                                value="<?php echo bookingEscape($endTime); ?>"
                                required
                            >

                        </div>


                    </div>


                    <!-- DESTINATION -->
                    <div class="employee-form-group">

                        <label for="destination">
                            Destination <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="destination"
                            name="destination"
                            placeholder="Enter your destination"
                            maxlength="255"
                            value="<?php echo bookingEscape($destination); ?>"
                            required
                        >

                    </div>


                    <!-- PURPOSE -->
                    <div class="employee-form-group">

                        <label for="purpose">
                            Purpose of Journey <span>*</span>
                        </label>

                        <textarea
                            id="purpose"
                            name="purpose"
                            rows="5"
                            maxlength="5000"
                            placeholder="Explain the purpose of your journey..."
                            required
                        ><?php echo bookingEscape($purpose); ?></textarea>

                    </div>


                    <!-- PASSENGER COUNT -->
                    <div class="employee-form-group">

                        <label for="passenger_count">
                            Number of Passengers <span>*</span>
                        </label>

                        <input
                            type="number"
                            id="passenger_count"
                            name="passenger_count"
                            min="1"
                            max="100"
                            value="<?php echo bookingEscape($passengerCount); ?>"
                            required
                        >

                        <small>
                            Enter the total number of passengers travelling.
                        </small>

                    </div>


                    <!-- FORM BUTTONS -->
                    <div class="employee-form-actions">

                        <a href="dashboard.php" class="employee-cancel-button">
                            Cancel
                        </a>

                        <button type="submit" class="employee-submit-button">
                            Submit Booking Request
                        </button>

                    </div>


                </form>

            </div>

        </section>


    </main>

</div>

</body>

</html>
