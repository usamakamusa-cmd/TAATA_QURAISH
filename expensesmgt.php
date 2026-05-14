<?php
/**
 * Expenses Management Page
 * Record and track expenses
 */

include 'config.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$financial_year_id = getActiveFinancialYear();
$error = '';
$success = '';

$expense_categories = [
    'Water Bills' => 'water',
    'Electricity' => 'electricity',
    'Worker Salaries' => 'salary',
    'Taxes' => 'taxes',
    'Rent' => 'rent',
    'Maintenance' => 'maintenance',
    'Supplies' => 'supplies',
    'Transportation' => 'transportation',
    'Other' => 'other'
];

// Add Expense
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_expense'])) {
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $expense_date = sanitize($_POST['expense_date'] ?? date('Y-m-d'));
    
    if (empty($category) || $amount <= 0) {
        $error = 'Category and amount are required';
    } else {
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("INSERT INTO expenses (category, description, amount, expense_date, financial_year_id, created_by) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsii", $category, $description, $amount, $expense_date, $financial_year_id, $user_id);
        
        if ($stmt->execute()) {
            $success = 'Expense recorded successfully - ' . formatCurrency($amount);
            logAction('Add Expense', 'Category: ' . $category . ', Amount: ' . $amount);
        } else {
            $error = 'Error adding expense: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Get expense summary
$summary_query = "SELECT category, SUM(amount) as total, COUNT(*) as count 
                  FROM expenses 
                  WHERE financial_year_id = ?
                  GROUP BY category
                  ORDER BY total DESC";
$stmt = $conn->prepare($summary_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$expense_summary = $stmt->get_result();
$stmt->close();

// Get monthly expenses
$monthly_query = "SELECT DATE_FORMAT(expense_date, '%Y-%m') as month,
                         SUM(amount) as total
                  FROM expenses 
                  WHERE financial_year_id = ?
                  GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
                  ORDER BY month DESC
                  LIMIT 12";
$stmt = $conn->prepare($monthly_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$monthly_expenses = $stmt->get_result();
$stmt->close();

// Get recent expenses
$recent_query = "SELECT * FROM expenses 
                 WHERE financial_year_id = ?
                 ORDER BY expense_date DESC
                 LIMIT 50";
$stmt = $conn->prepare($recent_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$recent_expenses = $stmt->get_result();
$stmt->close();

// Total expenses this year
$total_query = "SELECT SUM(amount) as total FROM expenses WHERE financial_year_id = ?";
$stmt = $conn->prepare($total_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$total_expenses = $total_result['total'] ?? 0;
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses Management - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .expenses-container {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 30px;
        }
        
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }
        
        .form-group label {
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #9370DB;
            box-shadow: 0 0 5px rgba(147, 112, 219, 0.3);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #90EE90 0%, #9370DB 100%);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .expense-tables {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }
        
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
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
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border-left: 4px solid #FFA500;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #FF6B6B;
        }
        
        @media (max-width: 1024px) {
            .expenses-container {
                grid-template-columns: 1fr;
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
            <h1> Expenses Management</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <!-- Total Expenses Box -->
        <div class="stat-box">
            <div style="color: #666; font-size: 13px; text-transform: uppercase; font-weight: bold; margin-bottom: 10px;">Total Expenses This Year</div>
            <div class="stat-value"><?php echo formatCurrency($total_expenses); ?></div>
        </div>
        
        <div class="expenses-container">
            <!-- Add Expense Form -->
            <div class="form-container">
                <h2>Record New Expense</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Category </label>
                        <select name="category" required>
                            <option value=""> Select Category </option>
                            <?php foreach ($expense_categories as $label => $value): ?>
                                <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Amount (UGX) </label>
                        <input type="number" step="0.01" name="amount" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Date </label>
                        <input type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="4" style="resize: vertical;"></textarea>
                    </div>
                    
                    <button type="submit" name="add_expense" class="btn-primary">Record Expense</button>
                </form>
            </div>
            
            <!-- Expense Data -->
            <div class="expense-tables">
                <!-- Category Summary -->
                <div class="table-container">
                    <div class="table-header">
                        <h3>Expense by Category</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Total Amount</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($cat = $expense_summary->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?></strong></td>
                                    <td><?php echo formatCurrency($cat['total']); ?></td>
                                    <td><?php echo $cat['count']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Expenses -->
                <div class="table-container">
                    <div class="table-header">
                        <h3>Recent Expenses</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($expense = $recent_expenses->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo ucfirst(str_replace('_', ' ', $expense['category'])); ?></strong></td>
                                    <td><?php echo htmlspecialchars($expense['description'] ?? 'N/A'); ?></td>
                                    <td><?php echo formatCurrency($expense['amount']); ?></td>
                                    <td><?php echo formatDate($expense['expense_date']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>