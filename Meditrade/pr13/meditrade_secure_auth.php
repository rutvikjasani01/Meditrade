<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<?php
// meditrade_secure_auth.php
// Single-file secure register + login example
// Place in C:\xampp\htdocs\meditrade_secure_auth.php and open in browser

// ----------------- show all errors (prevents white screen) -----------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ----------------- start session -----------------
session_start();

// ----------------- DATABASE SETTINGS -----------------
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';          // change if you have a password
$DB_NAME = 'meditrade_secure_db';

// ----------------- connect to MySQL (mysqli) -----------------
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
if ($mysqli->connect_errno) {
    die("DB Connection failed: " . $mysqli->connect_error);
}

// ----------------- create DB + table if they don't exist -----------------
$mysqli->query("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$mysqli->select_db($DB_NAME);

$create_table_sql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
if (!$mysqli->query($create_table_sql)) {
    die("Error creating users table: " . $mysqli->error);
}

// ----------------- helper: sanitize input -----------------
function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ----------------- validation helpers -----------------
function valid_name($name) {
    // allow letters, spaces, dot and hyphen
    return preg_match("/^[a-zA-Z .'-]{2,100}$/", $name);
}
function valid_password($pw) {
    // at least 8 chars; adjust complexity as needed
    return strlen($pw) >= 8;
}
function valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// ----------------- process Registration -----------------
$reg_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $pw1   = $_POST['password'] ?? '';
    $pw2   = $_POST['password_confirm'] ?? '';

    // server-side validation
    if (!$name || !$email || !$pw1 || !$pw2) {
        $reg_msg = "All fields are required.";
    } elseif (!valid_name($name)) {
        $reg_msg = "Invalid name. Use only letters, spaces, . ' - and length 2-100.";
    } elseif (!valid_email($email)) {
        $reg_msg = "Invalid email address.";
    } elseif ($pw1 !== $pw2) {
        $reg_msg = "Passwords do not match.";
    } elseif (!valid_password($pw1)) {
        $reg_msg = "Password must be at least 8 characters.";
    } else {
        // check if email exists
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $reg_msg = "Email already registered. Try logging in.";
        } else {
            // hash password securely
            $hash = password_hash($pw1, PASSWORD_DEFAULT);
            $ins = $mysqli->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $name, $email, $hash);
            if ($ins->execute()) {
                $reg_msg = "Registration successful. You can now login.";
            } else {
                $reg_msg = "Registration failed: " . $mysqli->error;
            }
            $ins->close();
        }
        $stmt->close();
    }
}

// ----------------- process Login -----------------
$login_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = clean($_POST['email'] ?? '');
    $pw    = $_POST['password'] ?? '';

    if (!$email || !$pw) {
        $login_msg = "Email and password are required.";
    } elseif (!valid_email($email)) {
        $login_msg = "Invalid email format.";
    } else {
        // prepared statement to fetch user
        $stmt = $mysqli->prepare("SELECT id, name, password FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($pw, $user['password'])) {
                // successful login
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['last_activity'] = time();
                header("Location: ?page=dashboard");
                exit;
            } else {
                $login_msg = "Invalid credentials.";
            }
        } else {
            $login_msg = "Invalid credentials.";
        }
        $stmt->close();
    }
}

// ----------------- handle logout -----------------
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: meditrade_secure_auth.php");
    exit;
}

// ----------------- session timeout -----------------
$timeout_seconds = 1800; // 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_seconds)) {
    session_unset();
    session_destroy();
}
$_SESSION['last_activity'] = time();

// ----------------- protect dashboard -----------------
$page = $_GET['page'] ?? 'home';
if ($page === 'dashboard' && !isset($_SESSION['user_id'])) {
    header("Location: meditrade_secure_auth.php");
    exit;
}

// ----------------- small HTML UI -----------------
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Meditrade Secure Auth (single-file)</title>
    <style>
        body{font-family: Arial, sans-serif; margin: 30px; max-width:900px;}
        form{border:1px solid #ddd; padding:15px; margin-bottom:20px; border-radius:6px;}
        label{display:block; margin-top:8px;}
        input[type=text], input[type=email], input[type=password]{width:100%; padding:8px; box-sizing:border-box;}
        .msg{padding:10px; border-radius:4px; margin-bottom:12px;}
        .success{background:#e6ffed; border:1px solid #a6f0b2;}
        .error{background:#ffe6e6; border:1px solid #f0a6a6;}
        .nav{margin-bottom:20px;}
    </style>
</head>
<body>

<h1>Meditrade — Secure Registration & Login</h1>

<div class="nav">
    <?php if (isset($_SESSION['user_id'])): ?>
        Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?> |
        <a href="?page=dashboard">Dashboard</a> |
        <a href="?action=logout">Logout</a>
    <?php else: ?>
        <a href="?">Home</a> |
        <a href="#register">Register</a> |
        <a href="#login">Login</a>
    <?php endif; ?>
</div>

<?php if ($page === 'dashboard' && isset($_SESSION['user_id'])): ?>
    <h2>Protected Dashboard</h2>
    <p>Welcome <?php echo htmlspecialchars($_SESSION['user_name']); ?> — you are logged in.</p>
    <p>Last login time: <?php echo date('Y-m-d H:i:s', $_SESSION['last_activity'] ?? time()); ?></p>

<?php else: ?>

    <!-- Registration Form -->
    <h2 id="register">Register</h2>
    <?php if ($reg_msg): ?>
        <div class="msg <?php echo (strpos($reg_msg,'successful')!==false)?'success':'error'; ?>">
            <?php echo htmlspecialchars($reg_msg); ?>
        </div>
    <?php endif; ?>
    <form method="post" action="">
        <input type="hidden" name="action" value="register">
        <label for="rname">Name</label>
        <input id="rname" type="text" name="name" required placeholder="Full name">

        <label for="remail">Email</label>
        <input id="remail" type="email" name="email" required placeholder="you@example.com">

        <label for="rpassword">Password (min 8 chars)</label>
        <input id="rpassword" type="password" name="password" required>

        <label for="rpasswordc">Confirm Password</label>
        <input id="rpasswordc" type="password" name="password_confirm" required>

        <br><br>
        <button type="submit">Register</button>
    </form>

    <!-- Login Form -->
    <h2 id="login">Login</h2>
    <?php if ($login_msg): ?>
        <div class="msg error"><?php echo htmlspecialchars($login_msg); ?></div>
    <?php endif; ?>
    <form method="post" action="">
        <input type="hidden" name="action" value="login">
        <label for="lemail">Email</label>
        <input id="lemail" type="email" name="email" required>

        <label for="lpassword">Password</label>
        <input id="lpassword" type="password" name="password" required>

        <br><br>
        <button type="submit">Login</button>
    </form>

<?php endif; ?>

<hr>
<p style="font-size:0.9em;color:#666;">DB: <strong><?php echo htmlspecialchars($DB_NAME); ?></strong> — uses prepared statements & password_hash().</p>
</body>
</html>
