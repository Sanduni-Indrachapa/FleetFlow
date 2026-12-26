
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

// ========================================
// GET VEHICLE ID
// ========================================

$vehicleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$vehicleId || $vehicleId < 1) {
    $_SESSION['error_message'] = 'Invalid vehicle ID.';
    header('Location: index.php');
    exit;
}

// ========================================
// FETCH VEHICLE DETAILS
// ========================================

$stmt = $pdo->prepare(
    "SELECT * FROM vehicles WHERE vehicle_id = :vehicle_id"
);

$stmt->execute([
    ':vehicle_id' => $vehicleId
]);

$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    $_SESSION['error_message'] = 'Vehicle not found.';
    header('Location: index.php');
    exit;
}

// ========================================
// INITIALISE FORM VALUES
// ========================================

$errors = [];

$registrationNumber = $vehicle['registration_number'];
$vehicleModel = $vehicle['vehicle_model'];
$vehicleType = $vehicle['vehicle_type'];
$seatingCapacity = $vehicle['seating_capacity'];
$fuelType = $vehicle['fuel_type'];
$status = $vehicle['status'];

// ========================================
// PROCESS FORM SUBMISSION
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    // Collect submitted values

    $registrationNumber = strtoupper(
        trim($_POST['registration_number'] ?? '')
    );

    $vehicleModel = trim($_POST['vehicle_model'] ?? '');

    $vehicleType = trim($_POST['vehicle_type'] ?? '');

    $seatingCapacity = trim($_POST['seating_capacity'] ?? '');

    $fuelType = trim($_POST['fuel_type'] ?? '');

    $status = trim($_POST['status'] ?? '');

    // ====================================
    // VALIDATION
    // ====================================

    if ($registrationNumber === '') {
        $errors[] = 'Registration number is required.';
    } elseif (strlen($registrationNumber) > 30) {
        $errors[] = 'Registration number cannot exceed 30 characters.';
    }

    if ($vehicleModel === '') {
        $errors[] = 'Vehicle model is required.';
    } elseif (strlen($vehicleModel) > 100) {
        $errors[] = 'Vehicle model cannot exceed 100 characters.';
    }

    $allowedTypes = [
        'Car',
        'Van',
        'Bus',
        'SUV',
        'Truck',
        'Other'
    ];

    if (!in_array($vehicleType, $allowedTypes, true)) {
        $errors[] = 'Please select a valid vehicle type.';
    }

    if (
        $seatingCapacity === '' ||
        filter_var($seatingCapacity, FILTER_VALIDATE_INT) === false ||
        (int)$seatingCapacity < 1 ||
        (int)$seatingCapacity > 100
    ) {
        $errors[] = 'Seating capacity must be between 1 and 100.';
    }

    $allowedFuelTypes = [
        'Petrol',
        'Diesel',
        'Hybrid',
        'Electric',
        'Other'
    ];

    if (!in_array($fuelType, $allowedFuelTypes, true)) {
        $errors[] = 'Please select a valid fuel type.';
    }

    $allowedStatuses = [
        'available',
        'maintenance',
        'inactive'
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        $errors[] = 'Please select a valid vehicle status.';
    }

    // ====================================
    // CHECK DUPLICATE REGISTRATION
    // ====================================

    if (empty($errors)) {

        $check = $pdo->prepare(
            "SELECT vehicle_id
             FROM vehicles
             WHERE registration_number = :registration_number
             AND vehicle_id != :vehicle_id"
        );

        $check->execute([
            ':registration_number' => $registrationNumber,
            ':vehicle_id' => $vehicleId
        ]);

        if ($check->fetch()) {
            $errors[] = 'This registration number is already used by another vehicle.';
        }
    }

    // ====================================
    // UPDATE VEHICLE
    // ====================================

    if (empty($errors)) {

        try {

            $update = $pdo->prepare(
                "UPDATE vehicles
                 SET
                    registration_number = :registration_number,
                    vehicle_model = :vehicle_model,
                    vehicle_type = :vehicle_type,
                    seating_capacity = :seating_capacity,
                    fuel_type = :fuel_type,
                    status = :status
                 WHERE vehicle_id = :vehicle_id"
            );

            $update->execute([
                ':registration_number' => $registrationNumber,
                ':vehicle_model' => $vehicleModel,
                ':vehicle_type' => $vehicleType,
                ':seating_capacity' => (int)$seatingCapacity,
                ':fuel_type' => $fuelType,
                ':status' => $status,
                ':vehicle_id' => $vehicleId
            ]);

            $_SESSION['success_message'] =
                'Vehicle details updated successfully.';

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            error_log(
                'FleetFlow vehicle update error: ' . $e->getMessage()
            );

            $errors[] =
                'Unable to update vehicle details. Please try again.';
        }
    }
}

// ========================================
// GENERATE CSRF TOKEN
// ========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Edit Vehicle</title>

    <link rel="stylesheet"
          href="../../assets/css/main.css">

    <link rel="stylesheet"
          href="../../assets/css/dashboard.css">

    <link rel="stylesheet"
          href="../../assets/css/admin.css">

    <link rel="stylesheet"
          href="../../assets/css/forms.css">

</head>

<body>

<div class="dashboard-layout">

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

        <nav class="sidebar-nav">

            <a href="../dashboard.php" class="nav-link">
                Dashboard
            </a>

            <a href="../users/index.php" class="nav-link">
                Employees
            </a>

            <a href="index.php" class="nav-link active">
                Vehicles
            </a>

            <a href="../drivers/index.php" class="nav-link">
                Drivers
            </a>

            <a href="../bookings/index.php" class="nav-link">
                Bookings
            </a>

            <a href="../assignments/index.php" class="nav-link">
                Assignments
            </a>

            <a href="../maintenance/index.php" class="nav-link">
                Maintenance
            </a>

            <a href="../analytics/index.php" class="nav-link">
                Analytics
            </a>

        </nav>

        <a href="../../auth/logout.php" class="logout-link">
            Logout
        </a>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>

                <h2>Vehicle Management</h2>

                <p>Manage your transport fleet</p>

            </div>

        </header>


        <div class="dashboard-intro">

            <div>

                <h1>Edit Vehicle</h1>

                <p>
                    Update the registered vehicle information.
                </p>

            </div>

        </div>


        <div class="recent-bookings">

            <div class="section-header">

                <div>

                    <h2>Vehicle Information</h2>

                    <p>
                        Edit the details below and save your changes.
                    </p>

                </div>

            </div>


            <div class="vehicle-form-container">


                <!-- ERROR MESSAGES -->

                <?php if (!empty($errors)): ?>

                    <div class="form-alert error-alert">

                        <strong>Please correct the following:</strong>

                        <ul>

                            <?php foreach ($errors as $error): ?>

                                <li>
                                    <?= htmlspecialchars($error) ?>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                <?php endif; ?>


                <!-- EDIT VEHICLE FORM -->

                <form method="POST"
                      action="edit.php?id=<?= (int)$vehicleId ?>"
                      class="vehicle-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                    >


                    <!-- REGISTRATION NUMBER -->

                    <div class="form-group">

                        <label for="registration_number">
                            Registration Number *
                        </label>

                        <input
                            type="text"
                            id="registration_number"
                            name="registration_number"
                            value="<?= htmlspecialchars($registrationNumber) ?>"
                            maxlength="30"
                            required
                        >

                    </div>


                    <!-- VEHICLE MODEL -->

                    <div class="form-group">

                        <label for="vehicle_model">
                            Vehicle Model *
                        </label>

                        <input
                            type="text"
                            id="vehicle_model"
                            name="vehicle_model"
                            value="<?= htmlspecialchars($vehicleModel) ?>"
                            maxlength="100"
                            required
                        >

                    </div>


                    <!-- VEHICLE TYPE -->

                    <div class="form-group">

                        <label for="vehicle_type">
                            Vehicle Type *
                        </label>

                        <select
                            id="vehicle_type"
                            name="vehicle_type"
                            required
                        >

                            <option value="">
                                Select Vehicle Type
                            </option>

                            <?php foreach (
                                ['Car', 'Van', 'Bus', 'SUV', 'Truck', 'Other']
                                as $type
                            ): ?>

                                <option
                                    value="<?= htmlspecialchars($type) ?>"
                                    <?= $vehicleType === $type ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars($type) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- SEATING CAPACITY -->

                    <div class="form-group">

                        <label for="seating_capacity">
                            Seating Capacity *
                        </label>

                        <input
                            type="number"
                            id="seating_capacity"
                            name="seating_capacity"
                            value="<?= htmlspecialchars((string)$seatingCapacity) ?>"
                            min="1"
                            max="100"
                            required
                        >

                    </div>


                    <!-- FUEL TYPE -->

                    <div class="form-group">

                        <label for="fuel_type">
                            Fuel Type *
                        </label>

                        <select
                            id="fuel_type"
                            name="fuel_type"
                            required
                        >

                            <option value="">
                                Select Fuel Type
                            </option>

                            <?php foreach (
                                ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'Other']
                                as $fuel
                            ): ?>

                                <option
                                    value="<?= htmlspecialchars($fuel) ?>"
                                    <?= $fuelType === $fuel ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars($fuel) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- VEHICLE STATUS -->

                    <div class="form-group">

                        <label for="status">
                            Vehicle Status *
                        </label>

                        <select
                            id="status"
                            name="status"
                            required
                        >

                            <option value="available"
                                <?= $status === 'available' ? 'selected' : '' ?>>
                                Available
                            </option>

                            <option value="maintenance"
                                <?= $status === 'maintenance' ? 'selected' : '' ?>>
                                Under Maintenance
                            </option>

                            <option value="inactive"
                                <?= $status === 'inactive' ? 'selected' : '' ?>>
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- ACTION BUTTONS -->

                    <div class="form-actions">

                        <a href="index.php"
                           class="cancel-button">

                            Cancel

                        </a>

                        <button type="submit"
                                class="save-button">

                            Update Vehicle

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>

</html>
