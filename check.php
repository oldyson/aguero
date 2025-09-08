<?php
// Database connection
$servername = "localhost";
$username   = "root";      // default MAMP user
$password   = "root";      // default MAMP password (sometimes empty)
$dbname     = "aguero";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Query menus table - get all fields
$sql = "SELECT * FROM menus";
$result = $conn->query($sql);

// Prepare data
$menus = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $menus[] = $row;
    }
}

// Return JSON
header('Content-Type: application/json');
echo json_encode($menus, JSON_PRETTY_PRINT);

$conn->close();
