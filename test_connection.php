
<?php

// FleetFlow Database Connection Test

try {

    require_once __DIR__ . '/config/database.php';

    echo "<h2>FleetFlow Database Connection Successful!</h2>";

    echo "<p>PHP is successfully connected to MySQL.</p>";

    echo "<p>Database: fleetflow_db</p>";

} catch (Throwable $e) {

    http_response_code(500);

    echo "<h2>Database Connection Failed!</h2>";

    echo "<p>Please check your database configuration.</p>";

}

?>
