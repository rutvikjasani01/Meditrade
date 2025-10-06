<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date = $_POST['event_date'] ?? '';

    if ($title === '' || $description === '' || $event_date === '') {
        http_response_code(400);
        echo 'All fields are required.';
        exit;
    }

    $stmt = $mysqli->prepare("INSERT INTO events (title, description, event_date) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $description, $event_date);
    $stmt->execute();
    echo 'Event added successfully!';
}
?>
