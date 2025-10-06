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
