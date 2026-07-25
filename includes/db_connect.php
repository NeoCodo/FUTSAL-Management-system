<?php
// includes/db_connect.php
// Update these four values to match your local server (XAMPP/WAMP default shown below).

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "futsal_system";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error .
        "<br>Make sure MySQL is running and you have imported database/schema.sql");
}

$conn->set_charset("utf8mb4");
