
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

// ========================================
// ONLY ALLOW POST REQUESTS
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ========================================
// VERIFY CSRF TOKEN
// ========================================

$submittedToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    $_SESSION['error_message'] = 'Invalid security token. Please try again.';
    header('Location: index.php');
    exit;
}

// ========================================
// GET FORM DATA
// ========================================

$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$vehicleId = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);
$driverId = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT);

$adminId = $_SESSION['user_id'] ?? null;

if (!$bookingId || !$vehicleId || !$driverId) {
    $_SESSION['error_message'] = 'Please select a valid booking, vehicle and driver.';
    header('Location: index.php');
    exit;
}

if (!$adminId) {
    $_SESSION['error_message'] = 'Administrator session not found.';
    header('Location: index.php');
    exit;
}

try {

    // ========================================
    // START DATABASE TRANSACTION
    // ========================================

    $pdo->beginTransaction();

    // ========================================
    // CHECK BOOKING
    // ========================================

    $bookingStmt = $pdo->prepare("
        SELECT *
        FROM bookings
        WHERE booking_id = :booking_id
        FOR UPDATE
    ");

    $bookingStmt->execute([
        ':booking_id' => $bookingId
    ]);

    $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new Exception('Booking not found.');
    }

    if ($booking['status'] !== 'pending') {
        throw new Exception('Only pending bookings can be approved.');
    }

    // ========================================
    // CHECK VEHICLE
    // ========================================

    $vehicleStmt = $pdo->prepare("
        SELECT *
        FROM vehicles
        WHERE vehicle_id = :vehicle_id
        FOR UPDATE
    ");

    $vehicleStmt->execute([
        ':vehicle_id' => $vehicleId
    ]);

    $vehicle = $vehicleStmt->fetch(PDO::FETCH_ASSOC);

    if (!$vehicle) {
        throw new Exception('Selected vehicle was not found.');
    }

    if ($vehicle['status'] !== 'available') {
        throw new Exception('Selected vehicle is not available.');
    }

    if ((int)$vehicle['seating_capacity'] < (int)$booking['passenger_count']) {
        throw new Exception('Selected vehicle does not have sufficient seating capacity.');
    }

    // ========================================
    // CHECK DRIVER
    // ========================================

    $driverStmt = $pdo->prepare("
        SELECT *
        FROM drivers
        WHERE driver_id = :driver_id
        FOR UPDATE
    ");

    $driverStmt->execute([
        ':driver_id' => $driverId
    ]);

    $driver = $driverStmt->fetch(PDO::FETCH_ASSOC);

    if (!$driver) {
        throw new Exception('Selected driver was not found.');
    }

    if ($driver['licence_expiry'] < $booking['booking_date']) {
        throw new Exception('The selected driver licence will be expired on the booking date.');
    }

    // ========================================
    // CHECK VEHICLE TIME CONFLICT
    // ========================================

    $vehicleConflictStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM assignments a
        INNER JOIN bookings b
            ON a.booking_id = b.booking_id
        WHERE a.vehicle_id = :vehicle_id
          AND a.status = 'assigned'
          AND b.status = 'approved'
          AND b.booking_date = :booking_date
          AND b.start_time < :end_time
          AND b.end_time > :start_time
    ");

    $vehicleConflictStmt->execute([
        ':vehicle_id' => $vehicleId,
        ':booking_date' => $booking['booking_date'],
        ':start_time' => $booking['start_time'],
        ':end_time' => $booking['end_time']
    ]);

    if ((int)$vehicleConflictStmt->fetchColumn() > 0) {
        throw new Exception('The selected vehicle is already assigned to another booking during this time.');
    }

    // ========================================
    // CHECK DRIVER TIME CONFLICT
    // ========================================

    $driverConflictStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM assignments a
        INNER JOIN bookings b
            ON a.booking_id = b.booking_id
        WHERE a.driver_id = :driver_id
          AND a.status = 'assigned'
          AND b.status = 'approved'
          AND b.booking_date = :booking_date
          AND b.start_time < :end_time
          AND b.end_time > :start_time
    ");

    $driverConflictStmt->execute([
        ':driver_id' => $driverId,
        ':booking_date' => $booking['booking_date'],
        ':start_time' => $booking['start_time'],
        ':end_time' => $booking['end_time']
    ]);

    if ((int)$driverConflictStmt->fetchColumn() > 0) {
        throw new Exception('The selected driver is already assigned to another booking during this time.');
    }

    // ========================================
    // CHECK EXISTING ASSIGNMENT
    // ========================================

    $existingAssignmentStmt = $pdo->prepare("
        SELECT assignment_id
        FROM assignments
        WHERE booking_id = :booking_id
        LIMIT 1
    ");

    $existingAssignmentStmt->execute([
        ':booking_id' => $bookingId
    ]);

    if ($existingAssignmentStmt->fetch()) {
        throw new Exception('An assignment already exists for this booking.');
    }

    // ========================================
    // CREATE VEHICLE AND DRIVER ASSIGNMENT
    // ========================================

    $assignmentStmt = $pdo->prepare("
        INSERT INTO assignments
        (
            booking_id,
            vehicle_id,
            driver_id,
            assigned_by,
            status
        )
        VALUES
        (
            :booking_id,
            :vehicle_id,
            :driver_id,
            :assigned_by,
            'assigned'
        )
    ");

    $assignmentStmt->execute([
        ':booking_id' => $bookingId,
        ':vehicle_id' => $vehicleId,
        ':driver_id' => $driverId,
        ':assigned_by' => $adminId
    ]);

    // ========================================
    // UPDATE BOOKING STATUS
    // ========================================

    $updateBookingStmt = $pdo->prepare("
        UPDATE bookings
        SET
            status = 'approved',
            reviewed_by = :admin_id,
            reviewed_at = NOW(),
            rejection_reason = NULL
        WHERE booking_id = :booking_id
          AND status = 'pending'
    ");

    $updateBookingStmt->execute([
        ':admin_id' => $adminId,
        ':booking_id' => $bookingId
    ]);

    if ($updateBookingStmt->rowCount() !== 1) {
        throw new Exception('Booking approval failed. Please try again.');
    }

    // ========================================
    // COMMIT TRANSACTION
    // ========================================

    $pdo->commit();

    $_SESSION['success_message'] =
        'Booking approved successfully. Vehicle and driver have been assigned.';

    header('Location: view.php?id=' . $bookingId);
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Booking approval error: ' . $e->getMessage());

    $_SESSION['error_message'] = $e->getMessage();

    if ($bookingId) {
        header('Location: view.php?id=' . $bookingId);
    } else {
        header('Location: index.php');
    }

    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Booking database error: ' . $e->getMessage());

    $_SESSION['error_message'] =
        'A database error occurred while approving the booking. Please try again.';

    header('Location: view.php?id=' . $bookingId);
    exit;
}
