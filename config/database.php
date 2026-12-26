
<?php

// ======================================
// FLEETFLOW - DATABASE CONNECTION
// ======================================

require_once __DIR__ . '/config.php';

$dsn = "mysql:host=" . DB_HOST .
       ";dbname=" . DB_NAME .
       ";charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    PDO::ATTR_EMULATE_PREPARES => false
];

try {

    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        $options
    );

} catch (PDOException $e) {

    // Log technical error privately.
    error_log("FleetFlow Database Error: " . $e->getMessage());

    // Show a safe message.
    throw new RuntimeException(
        "Database connection failed. Please try again later."
    );

}

?>

