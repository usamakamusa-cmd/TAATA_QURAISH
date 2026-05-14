<?php
/**
 * Main Dashboard
 * Displays overview, statistics, and alerts
 */

include 'config.php';
redirectIfNotLoggedIn();

$financial_year_id = getActiveFinancialYear();

// Get Dashboard Statistics
$stats = [];

// Total Stock Value
$query = "SELECT COALESCE(SUM(current_quantity * buying_price), 0) as total_stock_value,
                 COALESCE(SUM(current_quantity * selling_price), 0) as total_selling_value
          FROM products WHERE status = 'active'";
$result = $conn->query($query);
$stats['stock'] = $result->fetch_assoc();

// Monthly Sales
$current_month = date('Y-m');
$query = "SELECT COALESCE(SUM(total_amount), 0) as monthly_sales,
                 COALESCE(COUNT(id), 0) as transactions
          FROM sales 
          WHERE DATE_FORMAT(sale_date, '%Y-%m') = ? 
          AND financial_year_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("si", $current_month, $financial_year_id);
$stmt->execute();
$stats['sales'] = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Total Expenses
$query = "SELECT COALESCE(SUM(amount), 0) as total_expenses
          FROM expenses 
          WHERE DATE_FORMAT(expense_date, '%Y-%m') = ? 
          AND financial_year_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("si", $current_month, $financial_year_id);
$stmt->execute();
$stats['expenses'] = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Calculate Net Profit
$net_profit = $stats['sales']['monthly_sales'] - $stats['expenses']['total_expenses'];

// Low Stock Alert
$low_stock_query = "SELECT id, product_name, current_quantity, low_stock_threshold 
                    FROM products 
                    WHERE current_quantity < low_stock_threshold 
                    AND status = 'active'
                    ORDER BY current_quantity ASC";
$low_stock_result = $conn->query($low_stock_query);

// Year-over-Year Profit
$query = "SELECT DATE_FORMAT(sale_date, '%Y-%m') as month,
                 COALESCE(SUM(total_amount), 0) as monthly_total
          FROM sales 
          WHERE financial_year_id = ?
          GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
          ORDER BY sale_date DESC
          LIMIT 12";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$monthly_data = $stmt->get_result();
$months = [];
$totals = [];
while ($row = $monthly_data->fetch_assoc()) {
    $months[] = $row['month'];
    $totals[] = $row['monthly_total'];
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #9370DB;
        }
        
        .stat-card.success {
            border-left-color: #90EE90;
        }
        
        .stat-card.warning {
            border-left-color: #FFA500;
        }
        
        .stat-card.danger {
            border-left-color: #FF6B6B;
        }
        
        .stat-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }
        
        .stat-value.positive {
            color: #90EE90;
        }
        
        .stat-value.negative {
            color: #FF6B6B;
        }
        
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .alert-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .alert-item {
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 5px;
            background: #ffe;
            border-left: 4px solid #FFA500;
        }
        
        .alert-item:last-child {
            margin-bottom: 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f5f5f5;
            font-weight: bold;
            color: #333;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="sidebar">
        <?php include 'includes/sidebar.php'; ?>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1> Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="stat-card success">
                <div class="stat-label">Stock Value</div>
                <div class="stat-value"><?php echo formatCurrency($stats['stock']['total_stock_value']); ?></div>
                <small>Cost Price Total</small>
            </div>
            
            <div class="stat-card success">
                <div class="stat-label">Monthly Sales</div>
                <div class="stat-value"><?php echo formatCurrency($stats['sales']['monthly_sales']); ?></div>
                <small><?php echo $stats['sales']['transactions']; ?> Transactions</small>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-label">Monthly Expenses</div>
                <div class="stat-value"><?php echo formatCurrency($stats['expenses']['total_expenses']); ?></div>
                <small>All Categories</small>
            </div>
            
            <div class="stat-card <?php echo $net_profit >= 0 ? 'success' : 'danger'; ?>">
                <div class="stat-label">Net Profit</div>
                <div class="stat-value <?php echo $net_profit >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo formatCurrency($net_profit); ?>
                </div>
                <small><?php echo $net_profit >= 0 ? 'Profitable' : 'Loss Detected'; ?></small>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="chart-container">
            <h3>Monthly Sales Trend (Last 12 Months)</h3>
            <canvas id="salesChart"></canvas>
        </div>
        
        <!-- Low Stock Alerts -->
        <div class="alert-box">
            <h3>Low Stock Alert</h3>
            <?php if ($low_stock_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Current Stock</th>
                            <th>Threshold</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $low_stock_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo $item['current_quantity']; ?> units</td>
                                <td><?php echo $item['low_stock_threshold']; ?> units</td>
                                <td>
                                    <span style="color: #FF6B6B; font-weight: bold;">
                                         Restock Needed
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #666; padding: 20px; text-align: center;">✅ All products have sufficient stock</p>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Monthly Sales Chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_reverse($months)); ?>,
                datasets: [{
                    label: 'Monthly Sales',
                    data: <?php echo json_encode(array_reverse($totals)); ?>,
                    borderColor: '#9370DB',
                    backgroundColor: 'rgba(147, 112, 219, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#90EE90',
                    pointBorderColor: '#9370DB',
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'UGX ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>