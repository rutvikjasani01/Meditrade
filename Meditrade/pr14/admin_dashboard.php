<?php
// ----------------- show all errors -----------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ----------------- start session -----------------
session_start();

// ----------------- DATABASE SETTINGS -----------------
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';          
$DB_NAME = 'meditrade_admin_db';

// ----------------- connect to MySQL -----------------
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
if ($mysqli->connect_errno) {
    die("DB Connection failed: " . $mysqli->connect_error);
}

// ----------------- create DB + table if not exists -----------------
$mysqli->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$mysqli->select_db($DB_NAME);

$create_table_sql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    role ENUM('admin','user') DEFAULT 'user',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
if (!$mysqli->query($create_table_sql)) {
    die("Error creating users table: " . $mysqli->error);
}

// ----------------- insert default admin if table empty -----------------
$res = $mysqli->query("SELECT COUNT(*) as total FROM users");
$row = $res->fetch_assoc();
if ($row['total'] == 0) {
    $mysqli->query("INSERT INTO users (name,email,role,status) VALUES 
        ('Admin User','admin@meditrade.com','admin','active')");
}

// ----------------- admin login simulation -----------------
// In real app, replace with secure login
if (!isset($_SESSION['admin_logged_in'])) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_name'] = "Admin User";
}

// ----------------- handle delete -----------------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $mysqli->query("DELETE FROM users WHERE id=$id");
}

// ----------------- handle status toggle -----------------
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $res = $mysqli->query("SELECT status FROM users WHERE id=$id LIMIT 1");
    if ($res && $res->num_rows == 1) {
        $user = $res->fetch_assoc();
        $new_status = ($user['status']=='active') ? 'inactive' : 'active';
        $mysqli->query("UPDATE users SET status='$new_status' WHERE id=$id");
    }
}

// ----------------- fetch all users -----------------
$result = $mysqli->query("SELECT * FROM users ORDER BY id ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard</title>
    <style>
        body{font-family: Arial; margin:30px;}
        table{border-collapse: collapse; width:100%;}
        table, th, td{border:1px solid #ddd;}
        th, td{padding:8px; text-align:left;}
        a{margin-right:10px;}
        .active{color:green; font-weight:bold;}
        .inactive{color:red; font-weight:bold;}
    </style>
</head>
<body>

<h1>Admin Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?> | <a href="?logout=1">Logout</a></p>

<h2>User List</h2>
<table>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    <?php
    if ($result->num_rows > 0) {
        while($user = $result->fetch_assoc()) {
            echo "<tr>
                <td>{$user['id']}</td>
                <td>".htmlspecialchars($user['name'])."</td>
                <td>".htmlspecialchars($user['email'])."</td>
                <td>{$user['role']}</td>
                <td class='{$user['status']}'>{$user['status']}</td>
                <td>
                    <a href='?delete={$user['id']}' onclick=\"return confirm('Delete this user?')\">Delete</a>
                    <a href='?toggle_status={$user['id']}'>Toggle Status</a>
                </td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='6'>No users found</td></tr>";
    }
    ?>
</table>

</body>
</html>
