<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

require 'db.php';

$user_id = $_SESSION['user_id'];
$month = $_POST['target_month'];
$target = $_POST['expense_target'];

$month = substr($month, 0, 7); // ensure format is YYYY-MM

// Sanitize and validate input
$target = filter_var($target, FILTER_VALIDATE_FLOAT);
if ($target === false || $target < 0) {
    die("Invalid target amount.");
}

// Check if the target already exists
$stmt = $conn->prepare("SELECT id FROM targets WHERE user_id = ? AND month = ?");
$stmt->bind_param("is", $user_id, $month);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update target
    $stmt = $conn->prepare("UPDATE targets SET expense_target = ? WHERE user_id = ? AND month = ?");
    $stmt->bind_param("dis", $target, $user_id, $month);
} else {
    // Insert new target
    $stmt = $conn->prepare("INSERT INTO targets (user_id, month, expense_target) VALUES (?, ?, ?)");
    $stmt->bind_param("isd", $user_id, $month, $target);
}

$stmt->execute();
header("Location: dashboard.php?start={$month}-01");
exit();
?>