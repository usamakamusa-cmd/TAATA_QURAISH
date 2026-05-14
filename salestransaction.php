<?php
/**
 * Sales Management Page
 * Record sales transactions
 */

include 'config.php';
redirectIfNotLoggedIn();

$financial_year_id = getActiveFinancialYear();
$error = '';
$success = '';

// Get products
$products_query = "SELECT id, product_name, selling_price, current_quantity FROM products WHERE status = 'active' ORDER BY product_name";
$products_result = $conn->query($products_query);

// Record Sales
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['record_sale'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $quantity_sold = intval($_POST['quantity_sold'] ?? 0);
    $sale_date = sanitize($_POST['sale_date'] ?? date('Y-m-d'));
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');
    
    if ($product_id <= 0 || $quantity_sold <= 0) {
        $error = 'Product and quantity are required';
    } else {
        // Get product details
        $product_stmt = $conn->prepare("SELECT selling_price, current_quantity FROM products WHERE id = ?");
        $product_stmt->bind_param("i", $product_id);
        $product_stmt->execute();
        $product = $product_stmt->get_result()->fetch_assoc();
        $product_stmt->close();
        
        if (!$product) {
            $error = 'Product not found';
        } elseif ($quantity_sold > $product['current_quantity']) {
            $error = 'Insufficient stock. Available: ' . $product['current_quantity'];
        } else {
            $total_amount = $quantity_sold * $product['selling_price'];
            $cashier_id = $_SESSION['user_id'] ?? null;
            
            // Insert sale
            $stmt = $conn->prepare("INSERT INTO sales (product_id, quantity_sold, selling_price, total_amount, sale_date, financial_year_id, cashier_id, payment_method) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iidsisss", $product_id, $quantity_sold, $product['selling_price'], $total_amount, $sale_date, $financial_year_id, $cashier_id, $payment_method);
            
            if ($stmt->execute()) {
                // Update product stock
                $update_stmt = $conn->prepare("UPDATE products SET current_quantity = current_quantity - ? WHERE id = ?");
                $update_stmt->bind_param("ii", $quantity_sold, $product_id);
                $update_stmt->execute();
                $update_stmt->close();
                
                $success = 'Sale recorded successfully - ' . formatCurrency($total_amount);
                logAction('Record Sale', 'Product ID: ' . $product_id . ', Quantity: ' . $quantity_sold);
            } else {
                $error = 'Error recording sale: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get sales history
$sales_history_query = "SELECT s.*, p.product_name FROM sales s 
                        JOIN products p ON s.product_id = p.id 
                        WHERE s.financial_year_id = ?
                        ORDER BY s.sale_date DESC
                        LIMIT 50";
$stmt = $conn->prepare($sales_history_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$sales_history = $stmt->get_result();
$stmt->close();

// Get monthly sales
$monthly_sales_query = "SELECT DATE_FORMAT(sale_date, '%Y-%m') as month,
                               SUM(total_amount) as total,
                               COUNT(*) as transactions
                        FROM sales 
                        WHERE financial_year_id = ?
                        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
                        ORDER BY month DESC
                        LIMIT 12";
$stmt = $conn->prepare($monthly_sales_query);
$stmt->bind_param("i", $financial_year_id);
$stmt->execute();
$monthly_sales = $stmt->get_result();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .sales-container {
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
        .form-group select {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #9370DB;
            box-shadow: 0 0 5px rgba(147, 112, 219, 0.3);
        }
        
        .price-info {
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 13px;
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
        
        .sales-tables {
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
        
        .payment-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .payment-cash {
            background: #d4edda;
            color: #155724;
        }
        
        .payment-card {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .payment-cheque {
            background: #fff3cd;
            color: #856404;
        }
        
        .payment-online {
            background: #e2e3e5;
            color: #383d41;
        }
        
        @media (max-width: 1024px) {
            .sales-container {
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
            <h1> Sales Management</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="sales-container">
            <!-- Record Sale Form -->
            <div class="form-container">
                <h2>Record New Sale</h2>
                <form method="POST" id="saleForm">
                    <div class="form-group">
                        <label>Product </label>
                        <select name="product_id" id="product_id" required onchange="updatePriceInfo()">
                            <option value=""> Select Product </option>
                            <?php 
                            $products_result->data_seek(0);
                            while ($product = $products_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $product['id']; ?>" 
                                        data-price="<?php echo $product['selling_price']; ?>"
                                        data-stock="<?php echo $product['current_quantity']; ?>">
                                    <?php echo htmlspecialchars($product['product_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="price-info">
                        <div>Selling Price: <strong id="price_display">UGX 0</strong></div>
                        <div>Available Stock: <strong id="stock_display">0 units</strong></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantity Sold (Units) </label>
                        <input type="number" name="quantity_sold" id="quantity_sold" min="1" required onchange="calculateTotal()">
                    </div>
                    
                    <div class="price-info">
                        <div style="font-size: 16px;">Total Amount: <strong id="total_display" style="color: #9370DB; font-size: 18px;">UGX 0</strong></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method </label>
                        <select name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="cheque">Cheque</option>
                            <option value="online">Online Transfer</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Sale Date *</label>
                        <input type="date" name="sale_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <button type="submit" name="record_sale" class="btn-primary">Record Sale</button>
                </form>
            </div>
            
            <!-- Sales History & Monthly Summary -->
            <div class="sales-tables">
                <!-- Monthly Sales Summary -->
                <div class="table-container">
                    <div class="table-header">
                        <h3>Monthly Sales Summary</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Total Sales</th>
                                <th>Transactions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($month = $monthly_sales->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo formatDate($month['month'] . '-01'); ?></td>
                                    <td><strong><?php echo formatCurrency($month['total']); ?></strong></td>
                                    <td><?php echo $month['transactions']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Sales -->
                <div class="table-container">
                    <div class="table-header">
                        <h3>Recent Sales (Last 50)</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($sale = $sales_history->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                                    <td><?php echo $sale['quantity_sold']; ?> units</td>
                                    <td><?php echo formatCurrency($sale['selling_price']); ?></td>
                                    <td><strong><?php echo formatCurrency($sale['total_amount']); ?></strong></td>
                                    <td>
                                        <span class="payment-badge payment-<?php echo $sale['payment_method']; ?>">
                                            <?php echo ucfirst($sale['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($sale['sale_date']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function updatePriceInfo() {
            const select = document.getElementById('product_id');
            const option = select.options[select.selectedIndex];
            const price = parseFloat(option.dataset.price) || 0;
            const stock = parseInt(option.dataset.stock) || 0;
            
            document.getElementById('price_display').textContent = 'UGX ' + price.toLocaleString('en-UG', {minimumFractionDigits: 2});
            document.getElementById('stock_display').textContent = stock + ' units';
            
            calculateTotal();
        }
        
        function calculateTotal() {
            const price = parseFloat(document.getElementById('product_id').options[document.getElementById('product_id').selectedIndex].dataset.price) || 0;
            const quantity = parseInt(document.getElementById('quantity_sold').value) || 0;
            const total = price * quantity;
            
            document.getElementById('total_display').textContent = 'UGX ' + total.toLocaleString('en-UG', {minimumFractionDigits: 2});
        }
    </script>
</body>
</html>