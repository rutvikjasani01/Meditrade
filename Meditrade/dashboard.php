<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html>
<head><title>Dashboard</title></head>
<body>
<h1>Welcome, <?php echo $username; ?>!</h1>
<p>This is the dashboard (only visible when logged in).</p>
<a href="logout.php">Logout</a>
<?php
require 'config.php';
$sql = "SELECT title, description, event_date FROM events ORDER BY event_date DESC LIMIT 5";
$result = $mysqli->query($sql);
echo "<h2>Latest Events</h2>";
while ($row = $result->fetch_assoc()) {
    echo "<div>";
    echo "<h3>" . htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') . "</h3>";
    echo "<p>" . htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8') . "</p>";
    echo "<p>Date: " . htmlspecialchars($row['event_date'], ENT_QUOTES, 'UTF-8') . "</p>";
    echo "</div><hr>";
}
?>
</body>
</html>
