
<?php
require_once __DIR__ . '/auth_check.php';

if ($_SESSION['role'] !== 'employee') {
    http_response_code(403);
    exit('Access denied. Employee permission required.');
}
?>
