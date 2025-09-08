<?php
// Accepts POST with quantities[menu_id] to create order_items with quantities for the current table/order.
// Then clears session/cookies and redirects to confirmation.

// Session
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Basic input validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: menu_selection.php');
  exit;
}

// Ensure session/cookies for access exist
if (empty($_SESSION['table_id'])) {
  if (!empty($_COOKIE['table_id'])) {
    $_SESSION['table_id'] = (int)$_COOKIE['table_id'];
  }
}

$tableId = isset($_SESSION['table_id']) ? (int)$_SESSION['table_id'] : null;
if ($tableId === null) {
  header('Location: ordering.html');
  exit;
}

// Quantities array: [menu_id => qty]
$quantities = isset($_POST['quantities']) && is_array($_POST['quantities']) ? $_POST['quantities'] : [];

$servername = 'localhost';
$username   = 'root';
$password   = 'root';
$dbname     = 'aguero';

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  $conn = new mysqli($servername, $username, $password, $dbname);
  $conn->set_charset('utf8mb4');

  // Ensure orders and order_items tables exist
  $conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $conn->query("CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (order_id),
    CONSTRAINT fk_order_items_order_id FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  // Create an order row for this submission (decoupled from initial table submit)
  $stmt = $conn->prepare('INSERT INTO orders (table_id) VALUES (?)');
  $stmt->bind_param('i', $tableId);
  $stmt->execute();
  $orderId = $conn->insert_id;
  $stmt->close();

  // Insert items with quantities (ignore zero or negative)
  $hasItems = false;
  if (!empty($quantities)) {
    $stmtItem = $conn->prepare('INSERT INTO order_items (order_id, menu_id, quantity) VALUES (?, ?, ?)');
    foreach ($quantities as $menuId => $qty) {
      $menuIdInt = (int)$menuId;
      $quantityInt = max(0, (int)$qty);
      if ($menuIdInt > 0 && $quantityInt > 0) {
        $stmtItem->bind_param('iii', $orderId, $menuIdInt, $quantityInt);
        $stmtItem->execute();
        $hasItems = true;
      }
    }
    $stmtItem->close();
  }

  $conn->close();

  // If no items, redirect back with message
  if (!$hasItems) {
    $msg = urlencode('Belum ada jumlah menu yang dipilih');
    header('Location: menu_selection.php?error=' . $msg);
    exit;
  }

  // Clear access (optional): keep table so user can add more, but remove gate
  // If you want to force re-enter table number for a new order, uncomment clears below
  // unset($_SESSION['can_access_menu']);
  // setcookie('can_access_menu', '', time() - 3600, '/');

  // Redirect to confirmation
  header('Location: order_confirm.php?order_id=' . urlencode((string)$orderId));
  exit;
} catch (Throwable $e) {
  // On error, fall back to menu page with a simple message
  $msg = urlencode('Gagal menyimpan pesanan: ' . $e->getMessage());
  header('Location: menu_selection.php?error=' . $msg);
  exit;
}


