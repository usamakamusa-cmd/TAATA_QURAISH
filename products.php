<?php
/**
 * Products Management Page
 * Add, Edit, Delete Products
 */

include 'config.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$action = $_GET['action'] ?? 'list';
$product_id = $_GET['id'] ?? null;
$error = '';
$success = '';

// Get all products
$products_query = "SELECT * FROM products ORDER BY product_name ASC";
$products_result = $conn->query($products_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name = sanitize($_POST['product_name'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $buying_price = floatval($_POST['buying_price'] ?? 0);
    $selling_price = floatval($_POST['selling_price'] ?? 0);
    $low_stock_threshold = intval($_POST['low_stock_threshold'] ?? 10);
    
    if (empty($product_name) || empty($category) || $buying_price <= 0 || $selling_price <= 0) {
        $error = 'All fields are required with valid values';
    } elseif ($selling_price < $buying_price) {
        $error = 'Selling price must be greater than or equal to buying price';
    } else {
        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO products (product_name, category, buying_price, selling_price, low_stock_threshold) 
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssddi", $product_name, $category, $buying_price, $selling_price, $low_stock_threshold);
            
            if ($stmt->execute()) {
                $success = 'Product added successfully';
                logAction('Add Product', $product_name);
                // Refresh products list
                $products_result = $conn->query($products_query);
                $action = 'list';
            } else {
                $error = 'Error adding product: ' . $stmt->error;
            }
            $stmt->close();
        } elseif ($action === 'edit' && $product_id) {
            $stmt = $conn->prepare("UPDATE products SET product_name = ?, category = ?, buying_price = ?, selling_price = ?, low_stock_threshold = ? 
                                   WHERE id = ?");
            $stmt->bind_param("ssddii", $product_name, $category, $buying_price, $selling_price, $low_stock_threshold, $product_id);
            
            if ($stmt->execute()) {
                $success = 'Product updated successfully';
                logAction('Edit Product', $product_name);
                $products_result = $conn->query($products_query);
                $action = 'list';
            } else {
                $error = 'Error updating product: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Delete Product
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        logAction('Delete Product', 'ID: ' . $delete_id);
        $success = 'Product deleted successfully';
    }
    $stmt->close();
    $products_result = $conn->query($products_query);
}

// Get product for editing
$edit_product = null;
if ($action === 'edit' && $product_id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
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
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #90EE90 0%, #9370DB 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .btn-secondary {
            background: #ddd;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #ccc;
        }
        
        .btn-danger {
            background: #FF6B6B;
            color: white;
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .btn-edit {
            background: #FFA500;
            color: white;
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .products-table {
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
            padding: 15px;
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
        
        .profit-positive {
            color: #90EE90;
            font-weight: bold;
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
        
        .action-buttons {
            display: flex;
            gap: 5px;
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
            <h1> Products Management</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($action === 'list'): ?>
            <!-- Add Product Button -->
            <div style="margin-bottom: 20px;">
                <a href="products.php?action=add" class="btn btn-primary">+ Add New Product</a>
            </div>
            
            <!-- Products Table -->
            <div class="products-table">
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Buying Price</th>
                            <th>Selling Price</th>
                            <th>Profit/Item</th>
                            <th>Current Stock</th>
                            <th>Stock Value</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($product = $products_result->fetch_assoc()): 
                            if ($product['status'] === 'inactive') continue;
                            $profit_per_item = $product['selling_price'] - $product['buying_price'];
                            $stock_value = $product['current_quantity'] * $product['buying_price'];
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($product['product_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td><?php echo formatCurrency($product['buying_price']); ?></td>
                                <td><?php echo formatCurrency($product['selling_price']); ?></td>
                                <td class="profit-positive"><?php echo formatCurrency($profit_per_item); ?></td>
                                <td><?php echo $product['current_quantity']; ?> units</td>
                                <td><?php echo formatCurrency($stock_value); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-edit">Edit</a>
                                        <a href="products.php?delete_id=<?php echo $product['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this product?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        
        <?php else: ?>
            <!-- Add/Edit Form -->
            <div class="form-container">
                <h2><?php echo $action === 'add' ? 'Add New Product' : 'Edit Product'; ?></h2>
                
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name </label>
                            <input type="text" name="product_name" 
                                   value="<?php echo htmlspecialchars($edit_product['product_name'] ?? ''); ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category </label>
                            <input type="text" name="category" 
                                   value="<?php echo htmlspecialchars($edit_product['category'] ?? ''); ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label>Buying Price (UGX) </label>
                            <input type="number" step="0.01" name="buying_price" 
                                   value="<?php echo $edit_product['buying_price'] ?? ''; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label>Selling Price (UGX) </label>
                            <input type="number" step="0.01" name="selling_price" 
                                   value="<?php echo $edit_product['selling_price'] ?? ''; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label>Low Stock Threshold</label>
                            <input type="number" name="low_stock_threshold" 
                                   value="<?php echo $edit_product['low_stock_threshold'] ?? '10'; ?>">
                        </div>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $action === 'add' ? 'Add Product' : 'Update Product'; ?>
                        </button>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        
        <?php endif; ?>
    </div>
</body>
</html>