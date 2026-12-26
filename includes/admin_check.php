
<?php
require_once __DIR__ . '/auth_check.php';

if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrator permission required.');
}
?>
