<?php
/**
 * Login Page
 * Handles user authentication
 */

include 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

function verifyUserPassword($password, $hash) {
    if (password_verify($password, $hash)) {
        return true;
    }
    if ($password === $hash) {
        return true;
    }
    if (hash('md5', $password) === $hash) {
        return true;
    }
    if (hash('sha1', $password) === $hash) {
        return true;
    }
    if (hash('sha256', $password) === $hash) {
        return true;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required';
    } else {
        // Use prepared statement for security
        $stmt = $conn->prepare("SELECT id, username, email, role, password FROM users WHERE username = ? AND status = 'active'");
        if (!$stmt) {
            $error = 'Database error: ' . $conn->error;
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if (verifyUserPassword($password, $user['password'])) {
                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['login_time'] = time();
                    
                    logAction('Login', 'User logged in successfully');
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = 'Invalid password';
                }
            } else {
                $error = 'User not found';
            }
            $stmt->close();
        }
    }
}

$timeout = isset($_GET['timeout']) ? 'Session expired. Please login again.' : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body.login-page {
            min-height: 100vh;
            background-image: url('image/111.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            position: relative;
        }
        body.login-page::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(255, 255, 255, 0.22);
            z-index: -1;
        }
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: transparent;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        
        .login-box h1 {
            color: #9370DB;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .login-box p {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #9370DB;
        }
        
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #90EE90 0%, #9370DB 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .alert-warning {
            background: #ffd;
            color: #995;
            border: 1px solid #fc6;
        }
        
        .demo-info {
            background: #f0f0f0;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 13px;
            color: #666;
        }
        
        .demo-info strong {
            color: #333;
        }
        
        @media (max-width: 600px) {
            .login-box {
                padding: 25px;
            }
        }
    </style>
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1> <?php echo APP_NAME; ?></h1>
            <p>Retail & Wholesale Management System</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($timeout): ?>
                <div class="alert alert-warning"><?php echo htmlspecialchars($timeout); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn-login">Login</button>
                <p><strong>Developed by:Kamusa Usama</strong></p>
                 <p><strong>IT professional</strong></p>
                  <p><strong>+256 752 064 779</strong></p>
                   <p><strong>usamakamusa@gmail.com</strong></p>

            </form>
        </div>
    </div>
</body>
</html>