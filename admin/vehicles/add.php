
<?php

require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';


// ========================================
// INITIALISE VARIABLES
// ========================================

$errors = [];

$registrationNumber = '';
$vehicleModel = '';
$vehicleType = '';
$seatingCapacity = '';
$fuelType = '';
$status = 'available';


// ========================================
// PROCESS FORM SUBMISSION
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect form values

    $registrationNumber = strtoupper(trim($_POST['registration_number'] ?? ''));
    $vehicleModel = trim($_POST['vehicle_model'] ?? '');
    $vehicleType = trim($_POST['vehicle_type'] ?? '');
    $seatingCapacity = trim($_POST['seating_capacity'] ?? '');
    $fuelType = trim($_POST['fuel_type'] ?? '');
    $status = trim($_POST['status'] ?? 'available');


    // ====================================
    // SERVER-SIDE VALIDATION
    // ====================================

    if ($registrationNumber === '') {
        $errors[] = 'Registration number is required.';
    }

    if ($vehicleModel === '') {
        $errors[] = 'Vehicle model is required.';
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
             WHERE registration_number = :registration_number"
        );

        $check->execute([
            ':registration_number' => $registrationNumber
        ]);

        if ($check->fetch()) {
            $errors[] = 'This vehicle registration number is already registered.';
        }

    }


    // ====================================
    // INSERT VEHICLE INTO DATABASE
    // ====================================

    if (empty($errors)) {

        try {

            $insert = $pdo->prepare(
                "INSERT INTO vehicles
                (
                    registration_number,
                    vehicle_model,
                    vehicle_type,
                    seating_capacity,
                    fuel_type,
                    status
                )
                VALUES
                (
                    :registration_number,
                    :vehicle_model,
                    :vehicle_type,
                    :seating_capacity,
                    :fuel_type,
                    :status
                )"
            );

            $insert->execute([

                ':registration_number' => $registrationNumber,

                ':vehicle_model' => $vehicleModel,

                ':vehicle_type' => $vehicleType,

                ':seating_capacity' => (int)$seatingCapacity,

                ':fuel_type' => $fuelType,

                ':status' => $status

            ]);


            $_SESSION['success_message'] =
                'Vehicle registered successfully!';

            header('Location: index.php');
            exit;


        } catch (PDOException $e) {

            error_log(
                'FleetFlow vehicle registration error: ' .
                $e->getMessage()
            );

            $errors[] =
                'Unable to register the vehicle. Please try again.';

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>FleetFlow | Add Vehicle</title>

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


    <!-- =================================
         SIDEBAR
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


        <nav class="sidebar-nav">

            <a href="../dashboard.php" class="nav-link">
                <span>Dashboard</span>
            </a>

            <a href="../users/index.php" class="nav-link">
                <span>Employees</span>
            </a>

            <a href="index.php" class="nav-link active">
                <span>Vehicles</span>
            </a>

            <a href="../drivers/index.php" class="nav-link">
                <span>Drivers</span>
            </a>

            <a href="../bookings/index.php" class="nav-link">
                <span>Bookings</span>
            </a>

            <a href="../assignments/index.php" class="nav-link">
                <span>Assignments</span>
            </a>

            <a href="../maintenance/index.php" class="nav-link">
                <span>Maintenance</span>
            </a>

            <a href="../analytics/index.php" class="nav-link">
                <span>Analytics</span>
            </a>

        </nav>


        <a href="../../auth/logout.php"
           class="logout-link">

            Logout

        </a>

    </aside>


    <!-- =================================
         MAIN CONTENT
    ================================== -->

    <main class="dashboard-main">


        <!-- TOP HEADER -->

        <header class="dashboard-header">

            <div>

                <h2>Vehicle Management</h2>

                <p>Manage your transport fleet</p>

            </div>

        </header>


        <!-- PAGE INTRODUCTION -->

        <div class="dashboard-intro">

            <div>

                <h1>Add New Vehicle</h1>

                <p>
                    Enter the vehicle information to register it in FleetFlow.
                </p>

            </div>

        </div>


        <!-- =================================
             FORM CONTAINER
        ================================== -->

        <div class="recent-bookings">

            <div class="section-header">

                <div>

                    <h2>Vehicle Information</h2>

                    <p>
                        Complete all required vehicle details.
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


                <!-- ADD VEHICLE FORM -->

                <form method="POST"
                      action="add.php"
                      class="vehicle-form">


                    <!-- REGISTRATION NUMBER -->

                    <div class="form-group">

                        <label for="registration_number">
                            Registration Number *
                        </label>

                        <input
                            type="text"
                            id="registration_number"
                            name="registration_number"
                            placeholder="Example: ABC-1234"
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
                            placeholder="Example: Toyota Corolla"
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
                            placeholder="Example: 5"
                            value="<?= htmlspecialchars($seatingCapacity) ?>"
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

                            <option
                                value="available"
                                <?= $status === 'available' ? 'selected' : '' ?>
                            >
                                Available
                            </option>

                            <option
                                value="maintenance"
                                <?= $status === 'maintenance' ? 'selected' : '' ?>
                            >
                                Under Maintenance
                            </option>

                            <option
                                value="inactive"
                                <?= $status === 'inactive' ? 'selected' : '' ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- FORM BUTTONS -->

                    <div class="form-actions">

                        <a href="index.php"
                           class="cancel-button">

                            Cancel

                        </a>


                        <button type="submit"
                                class="save-button">

                            Save Vehicle

                        </button>

                    </div>


                </form>


            </div>

        </div>


    </main>

</div>

</body>

</html>
