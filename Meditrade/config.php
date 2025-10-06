<?php
// config.php - centralized MySQLi connection with sane defaults
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'meditrade_db7';

$mysqli = new mysqli($host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_error) {
    http_response_code(500);
    die('Database connection error.');
}

// Ensure utf8mb4 for full Unicode and set strict error reporting
$mysqli->set_charset('utf8mb4');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>
