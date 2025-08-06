<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

// Get current month's expense
$current_month = date('Y-m');
$stmt = $conn->prepare("SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND type = 'expense' AND DATE_FORMAT(date, '%Y-%m') = ?");
$stmt->bind_param("is", $user_id, $current_month);
$stmt->execute();
$stmt->bind_result($current_expense);
$stmt->fetch();
$stmt->close();

// Simple prediction: increase by 10%
$predicted_expense = round($current_expense * 1.10, 2);

echo json_encode([
    'current_expense' => (float)$current_expense,
    'predicted_expense' => (float)$predicted_expense
]);
