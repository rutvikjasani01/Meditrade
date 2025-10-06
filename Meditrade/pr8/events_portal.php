<?php
// ----------------- Show all errors -----------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ----------------- Start session -----------------
session_start();

// ----------------- Database settings -----------------
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'meditrade_events_db';

// ----------------- Connect to MySQL -----------------
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
if ($mysqli->connect_errno) {
    die("DB Connection failed: " . $mysqli->connect_error);
}

// ----------------- Create database + table if not exists -----------------
if (!$mysqli->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    die("DB creation error: " . $mysqli->error);
}
$mysqli->select_db($DB_NAME);

$table_sql = "
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    event_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
if (!$mysqli->query($table_sql)) {
    die("Table creation error: " . $mysqli->error);
}

// ----------------- Handle form submission -----------------
if (isset($_POST['add_event'])) {
    $title = $mysqli->real_escape_string($_POST['title']);
    $description = $mysqli->real_escape_string($_POST['description']);
    $event_date = $_POST['event_date'];

    if ($title && $description && $event_date) {
        if(!$mysqli->query("INSERT INTO events (title, description, event_date) VALUES ('$title','$description','$event_date')")){
            die("Insert error: " . $mysqli->error);
        }
        $success = "Event added successfully!";
    } else {
        $error = "Please fill all fields!";
    }
}

// ----------------- Fetch latest 5 events -----------------
$events_result = $mysqli->query("SELECT * FROM events ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Meditrade Events Portal</title>
<style>
body{font-family:Arial;margin:30px;}
table{border-collapse:collapse;width:100%;}
table, th, td{border:1px solid #ddd;}
th, td{padding:8px;text-align:left;}
h2{margin-top:40px;}
</style>
</head>
<body>

<h1>Meditrade Events Portal</h1>

<h2>Add New Event</h2>
<?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
<?php if(isset($success)) echo "<p style='color:green;'>$success</p>"; ?>
<form method="POST" action="">
    <label>Title:</label><br>
    <input type="text" name="title" required><br><br>
    
    <label>Description:</label><br>
    <textarea name="description" required></textarea><br><br>
    
    <label>Event Date:</label><br>
    <input type="date" name="event_date" required><br><br>
    
    <input type="submit" name="add_event" value="Add Event">
</form>

<h2>Latest 5 Events</h2>
<table>
<tr>
<th>ID</th><th>Title</th><th>Description</th><th>Event Date</th><th>Created At</th>
</tr>
<?php
if($events_result->num_rows>0){
    while($event=$events_result->fetch_assoc()){
        echo "<tr>
        <td>{$event['id']}</td>
        <td>".htmlspecialchars($event['title'])."</td>
        <td>".htmlspecialchars($event['description'])."</td>
        <td>{$event['event_date']}</td>
        <td>{$event['created_at']}</td>
        </tr>";
    }
} else {
    echo "<tr><td colspan='5'>No events found</td></tr>";
}
?>
</table>

</body>
</html>
