<?php
/**
 * One-time admin seeder script.
 * Run once to create the demo admin user, then delete this file.
 */

include 'config.php';

$allowedHosts = ['127.0.0.1', '::1'];
$remote = $_SERVER['REMOTE_ADDR'] ?? 'cli';
if (php_sapi_name() !== 'cli' && !in_array($remote, $allowedHosts, true)) {
    http_response_code(403);
    die('Access denied. Run this script locally only.');
}

$username = 'admin';
$password = 'admin123';
$email = 'admin@example.com';
$role = 'admin';
$status = 'active';

$result = $conn->query("SHOW TABLES LIKE 'users'");
if (!$result || $result->num_rows === 0) {
    die('The users table does not exist. Create the database and table first.');
}

$check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
$check->bind_param('s', $username);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    $check->bind_result($existingId);
    $check->fetch();
    $check->close();

    $update = $conn->prepare("UPDATE users SET password = ?, email = ?, role = ?, status = ? WHERE id = ?");
    if (!$update) {
        die('Update failed: ' . $conn->error);
    }
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $update->bind_param('ssssi', $hashedPassword, $email, $role, $status, $existingId);
    if ($update->execute()) {
        echo 'Admin user updated to default admin/admin123 successfully. Please login using these credentials.';
        $update->close();
        exit;
    }
    die('Update failed: ' . $update->error);
}
$check->close();

$columns = [];
$columnResult = $conn->query('SHOW COLUMNS FROM users');
while ($columnResult && $row = $columnResult->fetch_assoc()) {
    $columns[] = $row['Field'];
}

$insertFields = [];
$placeholders = [];
$values = [];
$types = '';

$mapping = [
    'username' => $username,
    'email' => $email,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'role' => $role,
    'status' => $status,
];

foreach ($mapping as $field => $value) {
    if (in_array($field, $columns, true)) {
        $insertFields[] = $field;
        $placeholders[] = '?';
        $values[] = $value;
        $types .= 's';
    }
}

if (empty($insertFields)) {
    die('No valid user columns found in users table.');
}

$sql = 'INSERT INTO users (' . implode(', ', $insertFields) . ') VALUES (' . implode(', ', $placeholders) . ')';
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}

$params = array_merge([$types], $values);
$bindNames = [];
foreach ($params as $key => $value) {
    $bindNames[$key] = &$params[$key];
}
call_user_func_array([$stmt, 'bind_param'], $bindNames);

if ($stmt->execute()) {
    echo "Demo admin user created successfully.\n";
    echo "Username: {$username}\n";
    echo "Password: {$password}\n";
    echo "Please delete seed_admin.php after running it.\n";
} else {
    echo 'Insert failed: ' . $stmt->error;
}

$stmt->close();
