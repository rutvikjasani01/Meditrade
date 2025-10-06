<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date = $_POST['event_date'] ?? '';

    if ($id <= 0 || $title === '' || $description === '' || $event_date === '') {
        http_response_code(400);
        echo 'Invalid input.';
        exit;
    }

    $stmt = $mysqli->prepare("UPDATE events SET title=?, description=?, event_date=? WHERE id=?");
    $stmt->bind_param("sssi", $title, $description, $event_date, $id);
    $stmt->execute();
    echo 'Event updated successfully!';
}
?>
