<?php
/**
 * Stock Management Page
 * Add stock, track history
 */

include 'config.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$financial_year_id = getActiveFinancialYear();
$error = '';
$success = '';

// Get products for dropdown
$products_query = "SELECT id, product_name FROM products WHERE status = 'active' ORDER BY product_name";
$products_result = $conn->query($products_query);

// Add Stock
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 0);
    $supplier_name = sanitize($_POST['supplier_name'] ?? '');
    $stock_date = sanitize($_POST['stock_date'] ?? date('Y-m-d'));
    $notes = sanitize($_POST['notes'] ?? '');
    
    if ($product_id <= 0 || $quantity <= 0) {
        $error = 'Product and quantity are required';
    } else {
        // Insert stock record
        $stmt = $conn->prepare("INSERT INTO stock (product_id, quantity_added, supplier_name, stock_date, financial_year_id, notes) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissss", $product_id, $quantity, $supplier_name, $stock_date, $financial_year_id, $notes);
        
        if ($stmt->execute()) {
            // Update product quantity
            $update_stmt = $conn->prepare("UPDATE products SET current_quantity = current_quantity + ? WHERE id = ?");
            $update_stmt->bind_param("ii", $quantity, $product_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            $success = 'Stock added successfully';
            logAction('Add Stock', 'Product ID: ' . $product_id . ', Quantity: ' . $quantity);
        } else {
            $error = 'Error adding stock: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Get stock history
$stock_history_query = "SELECT s.*, p.product_name, p.current_quantity 
                        FROM stock s 
                        JOIN products p ON s.product_id = p.id 
                        WHERE s.financial_year_id = ?
                        ORDER BY s.stock_date DESC";
$stmt = $conn->prepare($stock_history_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$stock_history = $stmt->get_result();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .container {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 30px;
        }
        
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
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
        
        .history-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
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
        
        @media (max-width: 1024px) {
            .container {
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
            <h1> Stock Management</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="container">
            <!-- Add Stock Form -->
            <div class="form-container">
                <h2>Add New Stock</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Product </label>
                        <select name="product_id" required>
                            <option value="">Select Product</option>
                            <?php 
                            $products_result->data_seek(0);
                            while ($product = $products_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $product['id']; ?>">
                                    <?php echo htmlspecialchars($product['product_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantity (Units) </label>
                        <input type="number" name="quantity" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Supplier Name</label>
                        <input type="text" name="supplier_name">
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Date</label>
                        <input type="date" name="stock_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" rows="3" style="resize: vertical;"></textarea>
                    </div>
                    
                    <button type="submit" name="add_stock" class="btn-primary">Add Stock</button>
                </form>
            </div>
            
            <!-- Stock History -->
            <div class="history-table">
                <h2 style="padding: 20px; padding-bottom: 0;">Stock History</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity Added</th>
                            <th>Current Stock</th>
                            <th>Supplier</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($record = $stock_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['product_name']); ?></td>
                                <td><strong>+<?php echo $record['quantity_added']; ?></strong></td>
                                <td><?php echo $record['current_quantity']; ?> units</td>
                                <td><?php echo htmlspecialchars($record['supplier_name'] ?? 'N/A'); ?></td>
                                <td><?php echo formatDate($record['stock_date']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>