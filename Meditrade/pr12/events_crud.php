<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ----------- Database Connection -----------
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "event_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// ----------- Create Database & Table if Not Exists -----------
$conn->query("CREATE DATABASE IF NOT EXISTS event_db");
$conn->select_db($dbname);

$conn->query("CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    date DATE NOT NULL,
    status ENUM('Open','Closed') DEFAULT 'Open'
)");

// ----------- Handle Add Event -----------
if (isset($_POST['add'])) {
    $title = htmlspecialchars(trim($_POST['title']));
    $description = htmlspecialchars(trim($_POST['description']));
    $date = $_POST['date'];
    $status = $_POST['status'];

    if ($title && $description && $date && $status) {
        $stmt = $conn->prepare("INSERT INTO events (title, description, date, status) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $title, $description, $date, $status);
        $stmt->execute();
        $stmt->close();
        $msg = "Event added successfully!";
    } else {
        $msg = "Please fill all fields";
    }
}

// ----------- Handle Delete Event -----------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM events WHERE id=$id");
}

// ----------- Handle Update Event -----------
if (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $title = htmlspecialchars(trim($_POST['title']));
    $description = htmlspecialchars(trim($_POST['description']));
    $date = $_POST['date'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE events SET title=?, description=?, date=?, status=? WHERE id=?");
    $stmt->bind_param("ssssi", $title, $description, $date, $status, $id);
    $stmt->execute();
    $stmt->close();
    $msg = "Event updated successfully!";
}

// ----------- Fetch All Events -----------
$result = $conn->query("SELECT * FROM events ORDER BY date DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Event Management CRUD</title>
</head>
<body style="font-family: Arial; margin: 50px;">
<h2>Event Management System</h2>

<?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

<h3>Add Event</h3>
<form method="POST" action="">
    <input type="hidden" name="id" value="">
    <label>Title:</label><br>
    <input type="text" name="title" required><br><br>

    <label>Description:</label><br>
    <textarea name="description" rows="4" cols="40" required></textarea><br><br>

    <label>Date:</label><br>
    <input type="date" name="date" required><br><br>

    <label>Status:</label><br>
    <select name="status">
        <option value="Open">Open</option>
        <option value="Closed">Closed</option>
    </select><br><br>

    <input type="submit" name="add" value="Add Event">
</form>

<br><hr><br>

<h3>Event List</h3>
<table border="1" cellpadding="8">
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Description</th>
        <th>Date</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    <?php
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()){
            echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['title']}</td>
                <td>{$row['description']}</td>
                <td>{$row['date']}</td>
                <td>{$row['status']}</td>
                <td>
                    <a href='?delete={$row['id']}' onclick=\"return confirm('Delete this event?')\">Delete</a>
                </td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='6'>No events found</td></tr>";
    }
    ?>
</table>

</body>
</html>
