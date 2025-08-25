<?php
// Database Connection File

$host = "localhost";
$user = "root"; // db username
$pass = "";     // db password
$db   = "st_registration"; // database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>