<?php
/**
 * Reports & Analytics Page
 * Generate comprehensive reports
 */

include 'config.php';
redirectIfNotLoggedIn();

$financial_year_id = getActiveFinancialYear();
$error = '';

// Get selected filter
$filter_year = isset($_GET['year']) ? intval($_GET['year']) : $financial_year_id;
$filter_month = isset($_GET['month']) ? sanitize($_GET['month']) : date('Y-m');

// Get financial years for dropdown
$years_query = "SELECT id, year_name FROM financial_years ORDER BY year_name DESC";
$years_list = $conn->query($years_query);

// Monthly Profit & Loss Report
$pl_query = "SELECT 
                DATE_FORMAT(sale_date, '%Y-%m') as month,
                COALESCE(SUM(s.total_amount), 0) as total_sales,
                COALESCE(SUM(s.quantity_sold * p.buying_price), 0) as total_cost,
                COALESCE(SUM(e.amount), 0) as total_expenses
            FROM sales s
            JOIN products p ON s.product_id = p.id
            LEFT JOIN expenses e ON DATE_FORMAT(e.expense_date, '%Y-%m') = DATE_FORMAT(s.sale_date, '%Y-%m')
            WHERE s.financial_year_id = ?
            GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
            ORDER BY sale_date DESC
            LIMIT 12";
            
$stmt = $conn->prepare($pl_query);
$stmt->bind_param("i", $filter_year);
$stmt->execute();
$pl_report = $stmt->get_result();
$stmt->close();

// Product Profit Report
$product_profit_query = "SELECT 
                            p.id,
                            p.product_name,
                            p.category,
                            p.buying_price,
                            p.selling_price,
                            COALESCE(SUM(s.quantity_sold), 0) as total_sold,
                            COALESCE(SUM(s.quantity_sold * p.buying_price), 0) as total_cost,
                            COALESCE(SUM(s.total_amount), 0) as total_revenue,
                            COALESCE(SUM(s.total_amount) - SUM(s.quantity_sold * p.buying_price), 0) as profit
                        FROM products p
                        LEFT JOIN sales s ON p.id = s.product_id AND s.financial_year_id = ?
                        WHERE p.status = 'active'
                        GROUP BY p.id
                        ORDER BY profit DESC";

$stmt = $conn->prepare($product_profit_query);
$stmt->bind_param("i", $filter_year);
$stmt->execute();
$product_profit = $stmt->get_result();
$stmt->close();

// Category Performance
$category_query = "SELECT 
                        p.category,
                        COALESCE(SUM(s.quantity_sold), 0) as items_sold,
                        COALESCE(SUM(s.total_amount), 0) as revenue,
                        COALESCE(SUM(s.quantity_sold * p.buying_price), 0) as cost,
                        COALESCE(SUM(s.total_amount) - SUM(s.quantity_sold * p.buying_price), 0) as profit
                    FROM products p
                    LEFT JOIN sales s ON p.id = s.product_id AND s.financial_year_id = ?
                    WHERE p.status = 'active'
                    GROUP BY p.category
                    ORDER BY revenue DESC";

$stmt = $conn->prepare($category_query);
$stmt->bind_param("i", $filter_year);
$stmt->execute();
$category_performance = $stmt->get_result();
$stmt->close();

// Summary Statistics
$summary_query = "SELECT 
                    COALESCE(SUM(s.total_amount), 0) as total_sales,
                    COALESCE(SUM(s.quantity_sold * p.buying_price), 0) as total_cost,
                    COALESCE(SUM(e.amount), 0) as total_expenses,
                    COALESCE(COUNT(DISTINCT s.id), 0) as total_transactions
                FROM sales s
                JOIN products p ON s.product_id = p.id
                LEFT JOIN expenses e ON e.financial_year_id = ?
                WHERE s.financial_year_id = ?";

$stmt = $conn->prepare($summary_query);
$stmt->bind_param("ii", $filter_year, $filter_year);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Calculate Net Profit
$net_profit = $summary['total_sales'] - $summary['total_cost'] - $summary['total_expenses'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-group label {
            font-weight: bold;
            color: #333;
            font-size: 13px;
        }
        
        .filter-group select {
            padding: 8px 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
        }
        
        .filter-group select:focus {
            outline: none;
            border-color: #9370DB;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
        }
        
        .summary-card.sales {
            border-left-color: #90EE90;
        }
        
        .summary-card.cost {
            border-left-color: #FFA500;
        }
        
        .summary-card.expenses {
            border-left-color: #FF6B6B;
        }
        
        .summary-card.profit {
            border-left-color: #9370DB;
        }
        
        .summary-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .summary-value {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }
        
        .summary-value.positive {
            color: #90EE90;
        }
        
        .summary-value.negative {
            color: #FF6B6B;
        }
        
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .table-header {
            padding: 20px;
            padding-bottom: 0;
        }
        
        .table-header h3 {
            margin: 0 0 15px 0;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 20px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: linear-gradient(135deg, #90EE90 0%, #9370DB 100%);
            color: white;
            font-weight: bold;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .text-right {
            text-align: right;
        }
        
        .profit-positive {
            color: #90EE90;
            font-weight: bold;
        }
        
        .profit-negative {
            color: #FF6B6B;
            font-weight: bold;
        }
        
        @media (max-width: 1024px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }
            
            .filters {
                flex-direction: column;
            }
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
            <h1> Reports & Analytics</h1>
        </div>
        
        <!-- Filters -->
        <div class="filters">
            <div class="filter-group">
                <label>Financial Year</label>
                <select onchange="location.href='reportandanalysis.php?year=' + this.value;">
                    <?php
                    $years_list->data_seek(0);
                    while ($year = $years_list->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $year['id']; ?>" <?php echo $year['id'] == $filter_year ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($year['year_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card sales">
                <div class="summary-label">Total Sales</div>
                <div class="summary-value"><?php echo formatCurrency($summary['total_sales']); ?></div>
                <small><?php echo $summary['total_transactions']; ?> Transactions</small>
            </div>
            
            <div class="summary-card cost">
                <div class="summary-label">Cost of Goods Sold</div>
                <div class="summary-value"><?php echo formatCurrency($summary['total_cost']); ?></div>
            </div>
            
            <div class="summary-card expenses">
                <div class="summary-label">Total Expenses</div>
                <div class="summary-value"><?php echo formatCurrency($summary['total_expenses']); ?></div>
            </div>
            
            <div class="summary-card profit">
                <div class="summary-label">Net Profit/Loss</div>
                <div class="summary-value <?php echo $net_profit >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo formatCurrency($net_profit); ?>
                </div>
                <small><?php echo $net_profit >= 0 ? '✅ Profitable' : '❌ Loss'; ?></small>
            </div>
        </div>
        
        <!-- Monthly P&L Chart -->
        <div class="chart-container">
            <h3>Monthly Profit & Loss Trend</h3>
            <canvas id="plChart"></canvas>
        </div>
        
        <!-- Product Profit Report -->
        <div class="table-container">
            <div class="table-header">
                <h3>Product Profitability Report</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                        <th>Cost</th>
                        <th>Profit</th>
                        <th>Margin %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $product_profit->fetch_assoc()): 
                        $margin = $product['total_revenue'] > 0 ? ($product['profit'] / $product['total_revenue']) * 100 : 0;
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($product['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($product['category']); ?></td>
                            <td><?php echo $product['total_sold']; ?></td>
                            <td><?php echo formatCurrency($product['total_revenue']); ?></td>
                            <td><?php echo formatCurrency($product['total_cost']); ?></td>
                            <td class="<?php echo $product['profit'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                <?php echo formatCurrency($product['profit']); ?>
                            </td>
                            <td><?php echo number_format($margin, 2); ?>%</td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Category Performance -->
        <div class="table-container">
            <div class="table-header">
                <h3>Category Performance</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Items Sold</th>
                        <th>Revenue</th>
                        <th>Cost</th>
                        <th>Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cat = $category_performance->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($cat['category']); ?></strong></td>
                            <td><?php echo $cat['items_sold']; ?></td>
                            <td><?php echo formatCurrency($cat['revenue']); ?></td>
                            <td><?php echo formatCurrency($cat['cost']); ?></td>
                            <td class="<?php echo $cat['profit'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                <?php echo formatCurrency($cat['profit']); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Monthly P&L Table -->
        <div class="table-container">
            <div class="table-header">
                <h3>Monthly Profit & Loss Details</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Total Sales</th>
                        <th>Cost of Goods</th>
                        <th>Gross Profit</th>
                        <th>Expenses</th>
                        <th>Net Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $pl_report->data_seek(0);
                    while ($month = $pl_report->fetch_assoc()): 
                        $gross_profit = $month['total_sales'] - $month['total_cost'];
                        $net_profit_month = $gross_profit - $month['total_expenses'];
                    ?>
                        <tr>
                            <td><strong><?php echo formatDate($month['month'] . '-01'); ?></strong></td>
                            <td><?php echo formatCurrency($month['total_sales']); ?></td>
                            <td><?php echo formatCurrency($month['total_cost']); ?></td>
                            <td class="profit-positive"><?php echo formatCurrency($gross_profit); ?></td>
                            <td><?php echo formatCurrency($month['total_expenses']); ?></td>
                            <td class="<?php echo $net_profit_month >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                <?php echo formatCurrency($net_profit_month); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Monthly P&L Chart
        <?php
        $pl_report->data_seek(0);
        $months_pl = [];
        $net_profits = [];
        while ($row = $pl_report->fetch_assoc()) {
            $months_pl[] = formatDate($row['month'] . '-01');
            $net_profits[] = ($row['total_sales'] - $row['total_cost'] - $row['total_expenses']);
        }
        ?>
        
        const ctxPL = document.getElementById('plChart').getContext('2d');
        const plChart = new Chart(ctxPL, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_reverse($months_pl)); ?>,
                datasets: [{
                    label: 'Net Profit',
                    data: <?php echo json_encode(array_reverse($net_profits)); ?>,
                    backgroundColor: function(context) {
                        return context.raw >= 0 ? 'rgba(144, 238, 144, 0.7)' : 'rgba(255, 107, 107, 0.7)';
                    },
                    borderColor: function(context) {
                        return context.raw >= 0 ? '#90EE90' : '#FF6B6B';
                    },
                    borderWidth: 2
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