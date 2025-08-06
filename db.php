<?php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "expense_tracker"; // Make sure this matches your database name

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
