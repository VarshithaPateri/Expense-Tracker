<?php
session_start();
require 'db.php';

$user_id = $_SESSION['user'];
$sql = "SELECT title, date FROM expenses WHERE user_id = $user_id";
$result = $conn->query($sql);

$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = [
        'title' => $row['title'],
        'start' => $row['date']
    ];
}

echo json_encode($events);
?>