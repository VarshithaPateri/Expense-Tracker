fetch('get_chart_data.php')
  .then(res => res.json())
  .then(data => {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx, {
      type: 'pie',
      data: {
        labels: data.labels,
        datasets: [{
          label: 'Expenses by Category',
          data: data.amounts,
          backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545']
        }]
      }
    });
  });

// Calendar
document.addEventListener('DOMContentLoaded', function () {
  const calendarEl = document.getElementById('calendar');
  if (calendarEl) {
    const calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      events: 'get_calendar_data.php',
      height: 'auto'
    });
    calendar.render();
  }
});
function toggleDarkMode() {
  document.body.classList.toggle('dark-mode');
}
document.addEventListener('DOMContentLoaded', function () {
  const selectedMonth = document.getElementById("month").value;

  fetch(`get_chart_data.php?month=${selectedMonth}`)
    .then(res => res.json())
    .then(data => {
      const labels = data.map(d => d.category);
      const amounts = data.map(d => parseFloat(d.total));

      // PIE Chart
      new Chart(document.getElementById('pieChart'), {
        type: 'pie',
        data: {
          labels: labels,
          datasets: [{
            data: amounts,
            backgroundColor: ['#4caf50', '#f44336', '#2196f3', '#ff9800']
          }]
        }
      });

      // BAR Chart
      new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Amount',
            data: amounts,
            backgroundColor: '#2196f3'
          }]
        }
      });

      // LINE Chart
      new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: {
          labels: labels,
          datasets: [{
            label: 'Amount',
            data: amounts,
            fill: false,
            borderColor: '#4caf50',
            tension: 0.1
          }]
        }
      });
    });
});

function predictExpenses(data, monthsToPredict = 3) {
    const expenses = data.map((d, i) => ({ x: i + 1, y: d.expense }));
    const n = expenses.length;

    let sumX = 0, sumY = 0, sumXY = 0, sumXX = 0;

    expenses.forEach(point => {
        sumX += point.x;
        sumY += point.y;
        sumXY += point.x * point.y;
        sumXX += point.x * point.x;
    });

    const a = (n * sumXY - sumX * sumY) / (n * sumXX - sumX * sumX);
    const b = (sumY - a * sumX) / n;

    const predictions = [];
    for (let i = 1; i <= monthsToPredict; i++) {
        const nextX = expenses.length + i;
        const predictedY = a * nextX + b;
        predictions.push({
            month: `Future ${i}`,
            expense: parseFloat(predictedY.toFixed(2))
        });
    }

    return predictions;
}

fetch('get_chart_data.php')
    .then(res => res.json())
    .then(data => {
        const predictedData = predictExpenses(data, 3);

        const allLabels = data.map(d => d.month).concat(predictedData.map(p => p.month));
        const actualExpenses = data.map(d => d.expense);
        const predictedExpenses = new Array(data.length).fill(null).concat(predictedData.map(p => p.expense));

        const ctx = document.getElementById('expenseComparisonChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: allLabels,
                datasets: [
                    {
                        label: 'Actual Expenses',
                        data: actualExpenses,
                        borderColor: 'blue',
                        fill: false,
                        tension: 0.3
                    },
                    {
                        label: 'Predicted Expenses',
                        data: predictedExpenses,
                        borderColor: 'red',
                        borderDash: [5, 5],
                        fill: false,
                        tension: 0.3
                    }
                ]
            },
            options: {
                plugins: {
                    title: {
                        display: true,
                        text: 'Actual vs Predicted Expenses'
                    },
                    legend: {
                        display: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    });
