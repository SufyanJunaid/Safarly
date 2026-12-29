<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host = getenv('DB_HOST') ?: '127.0.0.1';
$db = getenv('DB_NAME') ?: 'travel_booking_system';
$user = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
if (getenv('SAFARLY_ENV') === 'production' && (!$password || $user === 'root')) {
    http_response_code(503);
    exit('Database setup required.');
}
$conn = new mysqli($host, $user, $password, $db, (int)(getenv('DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
