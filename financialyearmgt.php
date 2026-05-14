<?php
/**
 * Financial Years Management
 * Create and manage financial years
 */

include 'config.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$error = '';
$success = '';

// Get all financial years
$years_query = "SELECT * FROM financial_years ORDER BY year_name DESC";
$years_result = $conn->query($years_query);

// Add Financial Year
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_year'])) {
    $year_name = sanitize($_POST['year_name'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    
    if (empty($year_name) || empty($start_date) || empty($end_date)) {
        $error = 'All fields are required';
    } elseif (strtotime($start_date) >= strtotime($end_date)) {
        $error = 'Start date must be before end date';
    } else {
        // Check if year already exists
        $check_stmt = $conn->prepare("SELECT id FROM financial_years WHERE year_name = ?");
        $check_stmt->bind_param("s", $year_name);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $error = 'Financial year already exists';
        } else {
            $stmt = $conn->prepare("INSERT INTO financial_years (year_name, start_date, end_date) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $year_name, $start_date, $end_date);
            
            if ($stmt->execute()) {
                $success = 'Financial year created successfully';
                logAction('Add Financial Year', $year_name);
                $years_result = $conn->query($years_query);
            } else {
                $error = 'Error creating financial year: ' . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// Set Active Year
if (isset($_GET['set_active'])) {
    $year_id = intval($_GET['set_active']);
    
    // Deactivate all years
    $conn->query("UPDATE financial_years SET status = 'closed'");
    
    // Activate selected year
    $stmt = $conn->prepare("UPDATE financial_years SET status = 'active' WHERE id = ?");
    $stmt->bind_param("i", $year_id);
    
    if ($stmt->execute()) {
        $success = 'Financial year activated successfully';
        logAction('Set Active Financial Year', 'ID: ' . $year_id);
    }
    $stmt->close();
    $years_result = $conn->query($years_query);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Years - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .years-container {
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
        
        .form-group input {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group input:focus {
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
            padding: 15px 20px;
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
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-closed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn-set-active {
            background: #9370DB;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }
        
        .btn-set-active:hover {
            background: #7a5cc4;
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
        
        @media (max-width: 1024px) {
            .years-container {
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
            <h1> Financial Years Management</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="years-container">
            <!-- Add Year Form -->
            <div class="form-container">
                <h2>Create Financial Year</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Year Name (e.g., 2020-2021) </label>
                        <input type="text" name="year_name" placeholder="2020-2021" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Start Date </label>
                        <input type="date" name="start_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label>End Date </label>
                        <input type="date" name="end_date" required>
                    </div>
                    
                    <button type="submit" name="add_year" class="btn-primary">Create Financial Year</button>
                </form>
            </div>
            
            <!-- Financial Years List -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Financial Years</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Year Name</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($year = $years_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($year['year_name']); ?></strong></td>
                                <td><?php echo formatDate($year['start_date']); ?></td>
                                <td><?php echo formatDate($year['end_date']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $year['status']; ?>">
                                        <?php echo ucfirst($year['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($year['status'] !== 'active'): ?>
                                        <a href="financialyearmgt.php?set_active=<?php echo $year['id']; ?>" class="btn-set-active">
                                            Set Active
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #666; font-size: 12px;">Current</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>