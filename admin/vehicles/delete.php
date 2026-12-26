
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verify CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    $_SESSION['error_message'] =
        'Invalid request. Please refresh the page and try again.';

    header('Location: index.php');
    exit;
}

// Validate vehicle ID
$vehicleId = filter_input(
    INPUT_POST,
    'vehicle_id',
    FILTER_VALIDATE_INT
);

if (!$vehicleId || $vehicleId < 1) {
    $_SESSION['error_message'] = 'Invalid vehicle ID.';
    header('Location: index.php');
    exit;
}

try {

    // Check whether vehicle exists
    $checkVehicle = $pdo->prepare(
        "SELECT vehicle_id, registration_number
         FROM vehicles
         WHERE vehicle_id = :vehicle_id"
    );

    $checkVehicle->execute([
        ':vehicle_id' => $vehicleId
    ]);

    $vehicle = $checkVehicle->fetch(PDO::FETCH_ASSOC);

    if (!$vehicle) {
        $_SESSION['error_message'] = 'Vehicle not found.';
        header('Location: index.php');
        exit;
    }

    // Check existing assignments
    $checkAssignments = $pdo->prepare(
        "SELECT COUNT(*)
         FROM assignments
         WHERE vehicle_id = :vehicle_id"
    );

    $checkAssignments->execute([
        ':vehicle_id' => $vehicleId
    ]);

    $assignmentCount = (int)$checkAssignments->fetchColumn();

    // Check maintenance records
    $checkMaintenance = $pdo->prepare(
        "SELECT COUNT(*)
         FROM maintenance
         WHERE vehicle_id = :vehicle_id"
    );

    $checkMaintenance->execute([
        ':vehicle_id' => $vehicleId
    ]);

    $maintenanceCount = (int)$checkMaintenance->fetchColumn();

    // Prevent deletion if related records exist
    if ($assignmentCount > 0 || $maintenanceCount > 0) {

        $_SESSION['error_message'] =
            'This vehicle cannot be deleted because it has existing assignment or maintenance records. You can mark it as inactive instead.';

        header('Location: index.php');
        exit;
    }

    // Delete vehicle
    $delete = $pdo->prepare(
        "DELETE FROM vehicles
         WHERE vehicle_id = :vehicle_id"
    );

    $delete->execute([
        ':vehicle_id' => $vehicleId
    ]);

    $_SESSION['success_message'] =
        'Vehicle ' . $vehicle['registration_number'] .
        ' deleted successfully.';

} catch (PDOException $e) {

    error_log(
        'FleetFlow vehicle deletion error: ' . $e->getMessage()
    );

    $_SESSION['error_message'] =
        'Unable to delete this vehicle. It may be linked to other records.';

}

header('Location: index.php');
exit;
