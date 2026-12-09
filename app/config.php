<?php
// Database settings. When hosting online, set these as environment variables
// (or just edit the fallback values) and NEVER use the root user with no password.
$host     = getenv('DB_HOST') ?: "localhost";
$user     = getenv('DB_USER') ?: "root";
$password = getenv('DB_PASS') ?: "";
$database = getenv('DB_NAME') ?: "users_db";

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    error_log("DB connection failed: " . $conn->connect_error);
    http_response_code(500);
    die("Database connection failed.");
}
$conn->set_charset("utf8mb4");
