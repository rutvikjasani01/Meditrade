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
$dbname = "student_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// ----------- Create Database & Table if Not Exists -----------
$conn->query("CREATE DATABASE IF NOT EXISTS student_db");
$conn->select_db($dbname);

$conn->query("CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    age INT NOT NULL
)");

// ----------- Handle Insert -----------
if (isset($_POST['add'])) {
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $age = (int)$_POST['age'];

    if ($name && $email && $age) {
        $stmt = $conn->prepare("INSERT INTO students (name,email,age) VALUES (?,?,?)");
        $stmt->bind_param("ssi", $name, $email, $age);
        if ($stmt->execute()) {
            $msg = "Student added successfully!";
        } else {
            $msg = "Error: " . $conn->error;
        }
        $stmt->close();
    } else {
        $msg = "Please fill all fields";
    }
}

// ----------- Handle Delete -----------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM students WHERE id=$id");
}

// ----------- Handle Search -----------
$search = "";
if (isset($_GET['search'])) {
    $search = htmlspecialchars(trim($_GET['search']));
    $stmt = $conn->prepare("SELECT * FROM students WHERE name LIKE ? ORDER BY id DESC");
    $search_param = "%$search%";
    $stmt->bind_param("s", $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM students ORDER BY id DESC");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student CRUD System</title>
</head>
<body style="font-family: Arial; margin: 50px;">
<h2>Student Management</h2>

<?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

<h3>Add Student</h3>
<form method="POST" action="">
    <label>Name:</label><br>
    <input type="text" name="name" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Age:</label><br>
    <input type="number" name="age" required><br><br>

    <input type="submit" name="add" value="Add Student">
</form>

<br><hr><br>

<h3>Search Student</h3>
<form method="GET" action="">
    <input type="text" name="search" placeholder="Enter name to search" value="<?php echo $search; ?>">
    <input type="submit" value="Search">
</form>

<h3>Student List</h3>
<table border="1" cellpadding="8">
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Age</th>
        <th>Action</th>
    </tr>
    <?php
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()){
            echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['name']}</td>
                <td>{$row['email']}</td>
                <td>{$row['age']}</td>
                <td><a href='?delete={$row['id']}' onclick=\"return confirm('Are you sure?')\">Delete</a></td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='5'>No records found</td></tr>";
    }
    ?>
</table>

</body>
</html>
