<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $expense_id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $expense_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $expense = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];
    $category = $_POST['category'];

    $stmt = $conn->prepare("UPDATE expenses SET title=?, amount=?, date=?, category=? WHERE id=? AND user_id=?");
    $stmt->bind_param("sdssii", $title, $amount, $date, $category, $_GET['id'], $_SESSION['user_id']);
    $stmt->execute();

    header("Location: dashboard.php");
    exit();
}
?>

<h2>Edit Expense</h2>
<h2>Edit Expense</h2>
<form method="post">
    <input type="text" name="title" value="<?= $expense['title'] ?>" required><br>
    <input type="number" name="amount" value="<?= $expense['amount'] ?>" required><br>
    <input type="date" name="date" value="<?= $expense['date'] ?>" required><br>
    <select name="category" required>
        <option value="Expense" <?= $expense['category'] == 'Expense' ? 'selected' : '' ?>>Expense</option>
        <option value="Income" <?= $expense['category'] == 'Income' ? 'selected' : '' ?>>Income</option>
    </select>

    <button type="submit">Update Expense</button>
</form>
