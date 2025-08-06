<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}
require 'db.php';
$conn->query("
    CREATE TABLE IF NOT EXISTS targets (
        user_id INT NOT NULL,
        month VARCHAR(7) NOT NULL,
        expense_target DECIMAL(10, 2) DEFAULT 0,
        PRIMARY KEY (user_id, month)
    )
");
$user_id = $_SESSION['user_id'];
$selectedMonth = date('Y-m'); // Default to current month
if (isset($_GET['start']) && $_GET['start'] !== '') {
    $selectedMonth = substr($_GET['start'], 0, 7); // Extract "YYYY-MM"
}


$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;
$dateFilter = "";

if ($start_date && $end_date) {
    $dateFilter = "AND date BETWEEN '$start_date' AND '$end_date'";
}


$start = $_GET['start'] ?? null;
$end = $_GET['end'] ?? null;

if ($start && $end) {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE user_id = ? AND date BETWEEN ? AND ?");
    $stmt->bind_param("iss", $user_id, $start, $end);
} else {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

// Calculate totals
$incomeTotal = 0;
$expenseTotal = 0;
$expenses = [];
// Fetch targets for selected month
$targetStmt = $conn->prepare("SELECT * FROM targets WHERE user_id = ? AND month = ?");
$targetStmt->bind_param("is", $user_id, $selectedMonth);
$targetStmt->execute();
$targetResult = $targetStmt->get_result();
$targets = $targetResult->fetch_assoc();

$categoryFilter = $_GET['category'] ?? 'all';
$query = "SELECT * FROM expenses WHERE user_id = ?";
$params = [$user_id];
$types = "i";

// Add date filter if start and end are set
if ($start && $end) {
    $query .= " AND date BETWEEN ? AND ?";
    $params[] = $start;
    $params[] = $end;
    $types .= "ss";
}

// Add category filter if not 'all'
if ($categoryFilter !== 'all') {
    $query .= " AND category = ?";
    $params[] = $categoryFilter;
    $types .= "s";
}

// Prepare and execute
$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $category = strtolower(trim($row['category']));
    
    if ($categoryFilter === 'all' || $categoryFilter === $category) {
        $expenses[] = $row;

        if ($category === 'income') {
            $incomeTotal += (float)$row['amount'];
        } elseif ($category === 'expense') {
            $expenseTotal += (float)$row['amount'];
        }
    }
}
$balance = $incomeTotal - $expenseTotal;


// Fetch targets for selected month
$targetStmt = $conn->prepare("SELECT * FROM targets WHERE user_id = ? AND month = ?");
$targetStmt->bind_param("is", $user_id, $selectedMonth);
$targetStmt->execute();
$targetResult = $targetStmt->get_result();
$targets = $targetResult->fetch_assoc();

?>
<!DOCTYPE html>
<html>
    <!-- FullCalendar CSS & JS -->
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js'></script>

<head>
  <title>Dashboard</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/heatmap.js@2.0.5/build/heatmap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/heatmap.js@2.0.5/build/heatmap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
  
</head>
<body>
<h2>Welcome to the Dashboard, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>

<form action="add_expense.php" method="post" enctype="multipart/form-data">
  <input type="text" name="title" placeholder="Title" required>
  <input type="number" name="amount" step="0.01" placeholder="Amount" required>
  <input type="date" name="date">
  <select name="category" required>
    <option value="">Select Category</option>
    <option value="expense">Expense</option>
    <option value="income">Income</option>
  </select>
  <input type="file" name="receipt">
  <button type="submit">Add Expense</button>


<div class="summary-cards">
  <div class="card income">
    <h3>Total Income</h3>
    <?= number_format($incomeTotal, 2) ?>
  </div>
  <div class="card expense">
    <h3>Total Expenses</h3>
    <?= number_format($expenseTotal, 2) ?>
  </div>
  <div class="card balance">
    <h3>Balance</h3>
    <?= number_format($balance, 2) ?>
  </div>
</div>
<?php if ($targets): ?>
<div class="summary-cards">
  <div class="card target">
    <h3>Expense Target</h3>
    ₹<?= number_format($targets['expense_target'], 2) ?>
  </div>
</div>
<?php endif; ?>
<?php
if ($targets) {
    $target = $targets['expense_target'];
    $percentUsed = ($expenseTotal / $target) * 100;

    if ($percentUsed >= 100) {
        echo "<div style='background-color: #ffcccc; color: red; padding: 15px; margin: 10px 0; border: 2px solid red; border-radius: 8px;'>
                ⚠️ Alert: Your expenses (₹" . number_format($expenseTotal, 2) . ") have exceeded your target (₹" . number_format($target, 2) . ").
              </div>";
    } elseif ($percentUsed >= 80) {
        echo "<div style='background-color: #fff3cd; color: #856404; padding: 15px; margin: 10px 0; border: 2px solid #ffeeba; border-radius: 8px;'>
                ⚠️ Warning: You have used " . number_format($percentUsed, 1) . "% of your expense target (₹" . number_format($target, 2) . ").
              </div>";
    }
}
?>



<h3>Your Expenses</h3>
<form method="get" style="margin-bottom: 20px;">
  <label for="start">Start Date:</label>
  <input type="date" id="start" name="start" value="<?= htmlspecialchars($_GET['start'] ?? '') ?>">
  <label for="end">End Date:</label>
  <input type="date" id="end" name="end" value="<?= htmlspecialchars($_GET['end'] ?? '') ?>" >
  <button type="submit">Filter</button>
</form>


<form action="set_target.php" method="POST">
    <input type="month" name="target_month" required>
    <input type="number" name="expense_target" step="0.01" placeholder="Expense Target (₹)" required>
    <button type="submit">Set Target</button>
</form>



<table>
<thead>
  <tr>
    <th>Title</th>
    <th>Amount</th>
    <th>Date</th>
    <th style="position: relative;">
    <div onclick="toggleDropdown()" style="cursor: pointer; font-weight: bold;">Category ▼</div>
    <form method="get" id="categoryFilterForm" style="display: none; position: absolute; top: 100%; left: 0; z-index: 10;">
      <select name="category" onchange="document.getElementById('categoryFilterForm').submit()">
        <option value="all" <?= ($_GET['category'] ?? 'all') === 'all' ? 'selected' : '' ?>>All</option>
        <option value="income" <?= ($_GET['category'] ?? '') === 'income' ? 'selected' : '' ?>>Income</option>
        <option value="expense" <?= ($_GET['category'] ?? '') === 'expense' ? 'selected' : '' ?>>Expense</option>
      </select>
      <input type="hidden" name="start" value="<?= htmlspecialchars($_GET['start'] ?? '') ?>">
      <input type="hidden" name="end" value="<?= htmlspecialchars($_GET['end'] ?? '') ?>">
    </form>
    </th>
    <th>Actions</th>
  </tr>
</thead>
    <tbody>
        <?php foreach ($expenses as $expense): ?>
        <tr>
            <td><?= htmlspecialchars($expense['title']) ?></td>
            <td><?= number_format($expense['amount'], 2) ?></td>
            <td><?= $expense['date'] ?></td>
            <td><?= ucfirst($expense['category']) ?></td>
            <td>
                <a href="edit_expense.php?id=<?= $expense['id'] ?>">✏️</a>
                <a href="delete_expense.php?id=<?= $expense['id'] ?>" onclick="return confirm('Delete this?')">🗑️</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<h3>Visualizations</h3>
<div class="tabs">
  <button class="tab-btn" onclick="showTab('pie')">Pie Chart</button>
  <button class="tab-btn" onclick="showTab('bar')">Bar Graph</button>
  <button class="tab-btn" onclick="showTab('line')">Line Plot</button>
  <button class="tab-btn" onclick="showTab('donut')">Donut Chart</button>
  <button class="tab-btn" onclick="showTab('histogram')">Histogram</button>
  <button class="tab-btn" onclick="showTab('scatter')">Scatter Plot</button>
  <button class="tab-btn" onclick="showTab('heatmap')">Heatmap</button>
</div>



<div class="chart-container">
<canvas id="pie" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
<canvas id="bar" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
<canvas id="line" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
<canvas id="donut" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
<canvas id="histogram" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
<canvas id="scatter" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
<canvas id="heatmap" class="chart-tab" width="300" height="300" style="display:none;"></canvas>
</div>


<button onclick="toggleDarkMode()">Toggle Dark Mode</button>
<script src="script.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-chart-matrix@1.1.0/dist/chartjs-chart-matrix.min.js"></script>
<script>
  const data = <?= json_encode($expenses); ?>;

  const titles = data.map(e => e.title);
  const amounts = data.map(e => parseFloat(e.amount));
  const categories = data.map(e => e.category);

  const ctx = id => document.getElementById(id);

  // Generate unique colors per data point
  const generateColors = count => {
    const baseColors = [
      '#e74c3c', '#3498db', '#2ecc71', '#f1c40f', '#9b59b6',
      '#1abc9c', '#e67e22', '#34495e', '#d35400', '#7f8c8d',
      '#c0392b', '#2980b9', '#27ae60', '#f39c12', '#8e44ad'
    ];
    return Array.from({ length: count }, (_, i) => baseColors[i % baseColors.length]);
  };

  const colors = generateColors(amounts.length);

  const createChart = (id, type, extra = {}) => {
    return new Chart(ctx(id), {
      type: type,
      data: {
        labels: titles,
        datasets: [{
          label: 'Amount',
          data: amounts,
          backgroundColor: colors,
          borderColor: '#000',
          ...extra
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: {
            display: type !== 'bar' && type !== 'line'
          }
        }
      }
    });
  };

  createChart('pie', 'pie');
  createChart('bar', 'bar');
  createChart('line', 'line', { fill: false, tension: 0.1 });
  createChart('donut', 'doughnut');

  // Histogram
  const histogramBuckets = [0, 0, 0, 0, 0, 0];
  amounts.forEach(amount => {
    if (amount < 1000) histogramBuckets[0]++;
    else if (amount < 2000) histogramBuckets[1]++;
    else if (amount < 3000) histogramBuckets[2]++;
    else if (amount < 4000) histogramBuckets[3]++;
    else if (amount < 5000) histogramBuckets[4]++;
    else histogramBuckets[5]++;
  });

  new Chart(ctx('histogram'), {
    type: 'bar',
    data: {
      labels: ['0-999', '1000-1999', '2000-2999', '3000-3999', '4000-4999', '5000+'],
      datasets: [{
        label: 'Frequency',
        data: histogramBuckets,
        backgroundColor: generateColors(histogramBuckets.length)
      }]
    },
    options: {
      scales: {
        x: { title: { display: true, text: 'Amount Range' } },
        y: { beginAtZero: true, title: { display: true, text: 'Count' } }
      }
    }
  });

  // Scatter Plot
  new Chart(ctx('scatter'), {
    type: 'scatter',
    data: {
      datasets: [{
        label: 'Expense vs Index',
        data: amounts.map((a, i) => ({ x: i + 1, y: a })),
        backgroundColor: 'blue'
      }]
    },
    options: {
      scales: {
        x: { title: { display: true, text: 'Index' } },
        y: { title: { display: true, text: 'Amount' } }
      }
    }
  });

  // Heatmap
  new Chart(ctx('heatmap'), {
    type: 'matrix',
    data: {
      datasets: [{
        label: 'Heatmap',
        data: amounts.map((val, i) => ({
          x: (i % 5) + 1,
          y: Math.floor(i / 5) + 1,
          v: val
        })),
        backgroundColor(ctx) {
          const value = ctx.dataset.data[ctx.dataIndex].v;
          const alpha = Math.min(1, value / 10000);
          return `rgba(255, 99, 132, ${alpha})`;
        },
        width: 50,
        height: 50
      }]
    },
    options: {
      scales: {
        x: { display: false },
        y: { display: false }
      }
    }
  });
</script>

<script>
  function toggleDropdown() {
    const form = document.getElementById('categoryFilterForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
  }

  document.addEventListener('click', function(e) {
    const form = document.getElementById('categoryFilterForm');
    const categoryHeader = form.previousElementSibling;
    if (!form.contains(e.target) && !categoryHeader.contains(e.target)) {
      form.style.display = 'none';
    }
  });
</script>
<script>
function showTab(id) {
  const tabs = document.querySelectorAll('.chart-tab');
  tabs.forEach(tab => tab.style.display = 'none');
  
  const selected = document.getElementById(id);
  if (selected) selected.style.display = 'block';
}

// Optionally: show the first chart (e.g. pie) by default
document.addEventListener("DOMContentLoaded", () => {
  showTab('pie');
});
</script>

<br>
<form action="logout.php" method="post" style="display:inline;">
    <button type="submit" style="padding: 8px 16px; background-color: #ff4d4d; color: white; border: none; border-radius: 4px; cursor: pointer;">
        Logout
    </button>
</form>

</body>
</html>
