<?php
header('Content-Type: application/json');
// Ensure PHP warnings/notices don't leak HTML into the response
error_reporting(E_ALL);
ini_set('display_errors', '0');

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode([
        'error' => 'PHP error',
        'details' => $errstr . ' in ' . $errfile . ':' . $errline
    ]);
    exit;
});

set_exception_handler(function($e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Unhandled exception',
        'details' => $e->getMessage()
    ]);
    exit;
});

// Start session to mark that the user can access the menu page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username   = "root"; // default MAMP user
$password   = "root"; // default MAMP password (sometimes empty)
$dbname     = "aguero";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$tableNumberRaw = isset($_POST['table-number']) ? trim($_POST['table-number']) : null;
if ($tableNumberRaw === null || $tableNumberRaw === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing table-number']);
    exit;
}

if (!ctype_digit($tableNumberRaw)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid table-number']);
    exit;
}

$tableNumber = (int)$tableNumberRaw;
if ($tableNumber < 1 || $tableNumber > 99) {
    http_response_code(400);
    echo json_encode(['error' => 'table-number must be between 1 and 99']);
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Connection failed: ' . $conn->connect_error]);
    exit;
}

// Ensure proper charset
if (!$conn->set_charset('utf8mb4')) {
    http_response_code(500);
    echo json_encode(['error' => 'Error setting charset: ' . $conn->error]);
    exit;
}

// Create the `orders` table if it does not exist
$createSql = "CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  table_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!$conn->query($createSql)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to ensure table exists: ' . $conn->error]);
    $conn->close();
    exit;
}

// Change the table name here if needed. Assumes a table `orders` with column `table_id` exists.
$stmt = $conn->prepare("INSERT INTO orders (table_id) VALUES (?)");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
    $conn->close();
    exit;
}

$stmt->bind_param("i", $tableNumber);
$ok = $stmt->execute();
if (!$ok) {
    http_response_code(500);
    echo json_encode(['error' => 'Insert failed: ' . $stmt->error]);
} else {
    // Mark session so the user can access the menu page, and remember the table number
    $_SESSION['can_access_menu'] = true;
    $_SESSION['table_id'] = $tableNumber;
    $_SESSION['order_id'] = $conn->insert_id;
    // Also set cookies to survive session loss/refresh/new tab
    setcookie('can_access_menu', '1', time() + 3600, '/');
    setcookie('table_id', (string)$tableNumber, time() + 3600, '/');
    setcookie('order_id', (string)$_SESSION['order_id'], time() + 3600, '/');
    echo json_encode(['success' => true, 'insert_id' => $conn->insert_id, 'order_id' => $_SESSION['order_id'], 'table_id' => $tableNumber]);
}

$stmt->close();
$conn->close();


