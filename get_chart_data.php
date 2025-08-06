<?php
session_start();
require 'db.php';

$user_id = $_SESSION['user'];
$sql = "SELECT category, SUM(amount) as total FROM expenses WHERE user_id = $user_id GROUP BY category";
$result = $conn->query($sql);

$data = ['labels' => [], 'amounts' => []];
while ($row = $result->fetch_assoc()) {
    $data['labels'][] = $row['category'];
    $data['amounts'][] = $row['total'];
}

echo json_encode($data);
?>
<?php
session_start();
require 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;

$query = "SELECT 
            DATE_FORMAT(date, '%Y-%m') AS month, 
            SUM(CASE WHEN category != 'Income' THEN amount ELSE 0 END) AS total_expense
          FROM expenses 
          WHERE user_id = ?
          GROUP BY month 
          ORDER BY month";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = [
        'month' => $row['month'],
        'expense' => (float)$row['total_expense']
    ];
}

echo json_encode($data);
?>
