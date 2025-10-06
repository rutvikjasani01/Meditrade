<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ----------- Database Connection -----------
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "meditrade_db";

// Connect to MySQL
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// ----------- Create Table if Not Exists -----------
$conn->query("CREATE TABLE IF NOT EXISTS users1 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
)");

// ----------- Insert Dummy User if Table Empty -----------
$result = $conn->query("SELECT COUNT(*) AS total FROM users1");
$row = $result->fetch_assoc();
if ($row['total'] == 0) {
    $conn->query("INSERT INTO users1 (name, email, password) VALUES ('Admin User', 'admin@meditrade.com', 'admin123')");
}

// ----------- Handle Login -----------
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email && $password) {
        $stmt = $conn->prepare("SELECT * FROM users1 WHERE email=? AND password=? LIMIT 1");
        $stmt->bind_param("ss", $email, $password); // for demo; use hashed passwords in real apps
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows == 1) {
            $user = $res->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['last_activity'] = time();
            header("Location: ?page=dashboard");
            exit;
        } else {
            $error = "Invalid email or password";
        }
        $stmt->close();
    } else {
        $error = "Please enter email and password";
    }
}

// ----------- Handle Logout -----------
if (isset($_GET['action']) && $_GET['action'] == "logout") {
    session_unset();
    session_destroy();
    header("Location: meditrade_login.php");
    exit;
}

// ----------- Session Timeout & Access Control -----------
$timeout_duration = 600; // 10 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    session_unset();
    session_destroy();
}
$_SESSION['last_activity'] = time();

// ----------- Determine Page -----------
$page = isset($_GET['page']) ? $_GET['page'] : "login";
if ($page == "dashboard" && !isset($_SESSION['user_id'])) {
    header("Location: meditrade_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Meditrade Login System</title>
</head>
<body style="font-family: Arial; margin: 50px;">

<?php if ($page == "login"): ?>
    <h2>Login to Meditrade</h2>
    <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST" action="">
        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <input type="submit" name="login" value="Login">
    </form>

<?php elseif ($page == "dashboard"): ?>
    <h2>Welcome, <?php echo $_SESSION['user_name']; ?>!</h2>
    <p>This is your protected dashboard.</p>
    <a href="?action=logout">Logout</a>
<?php endif; ?>

</body>
</html>
