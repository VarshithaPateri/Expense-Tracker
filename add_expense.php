<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $title = $_POST['title'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $category = $_POST['category'] ?? '';
    $date = $_POST['date'] ?? '';
    $receipt = '';

    // Handle file upload if exists
    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
        $targetDir = "uploads/";
        $receipt = basename($_FILES["receipt"]["name"]);
        $targetFilePath = $targetDir . $receipt;
        move_uploaded_file($_FILES["receipt"]["tmp_name"], $targetFilePath);
    }

    $stmt = $conn->prepare("INSERT INTO expenses (user_id, title, amount, category, date, receipt) 
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isdsss", $user_id, $title, $amount, $category, $date, $receipt);

    if ($stmt->execute()) {
        echo "<script>alert('Expense added successfully'); window.location.href='dashboard.php';</script>";
    } else {
        echo "<script>alert('Failed to add expense'); window.location.href='dashboard.php';</script>";
    }
}
?>
