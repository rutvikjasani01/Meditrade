<?php
// ✅ Show all errors (fixes white screen)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate & sanitize inputs
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $message = htmlspecialchars(trim($_POST['message']));

    if (!empty($name) && !empty($email) && !empty($message)) {
        // Save in text file
        $data = "Name: $name | Email: $email | Message: $message\n";
        file_put_contents("data.txt", $data, FILE_APPEND);

        // Save in CSV file
        $csv = fopen("data.csv", "a");
        fputcsv($csv, [$name, $email, $message]);
        fclose($csv);

        echo "<p style='color:green;'>Form submitted successfully!</p>";
    } else {
        echo "<p style='color:red;'>Please fill all fields!</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Form Submission Example</title>
</head>
<body style="font-family: Arial; margin: 50px;">
    <h2>Submit Your Details</h2>
    <form method="POST" action="">
        <label>Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Message:</label><br>
        <textarea name="message" rows="4" cols="40" required></textarea><br><br>

        <input type="submit" value="Submit">
    </form>

    <br><hr><br>

    <h3>Stored Data:</h3>
    <?php
    if (file_exists("data.txt")) {
        echo nl2br(file_get_contents("data.txt"));
    } else {
        echo "<p>No data yet.</p>";
    }
    ?>
</body>
</html>
