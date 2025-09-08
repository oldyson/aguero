<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$
// Persist the last order id so other pages can display it when needed
if ($orderId > 0) {
  $_SESSION['last_order_id'] = $orderId;
}
$tableId = isset($_SESSION['table_id']) ? (int)$_SESSION['table_id'] : (isset($_COOKIE['table_id']) ? (int)$_COOKIE['table_id'] : 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Pesanan Terkirim</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Text:ital@0;1&family=Nata+Sans:wght@100..900&family=Outfit:wght@100..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/styles.css" />
  <style>
    .main-content { align-items: flex-start; justify-content: flex-start; }
  </style>
</head>
<body>
  <header class="navbar">
    <nav aria-label="Primary">
      <ul class="navbar-links">
        <li><a href="index.html">Home</a></li>
        <li><a href="#">About</a></li>
        <li><a href="#">Contacts</a></li>
        <li><a href="ordering.html">Ordering</a></li>
        <li><a href="kitchen.html">Kitchen</a></li>
      </ul>
    </nav>
  </header>

  <main class="main-content" role="main">
    <h1 class="headline">Pesanan terkirim</h1>
    <p>Nomor meja: <strong><?php echo htmlspecialchars((string)$tableId); ?></strong></p>
    <p>ID pesanan: <strong><?php echo htmlspecialchars((string)$orderId); ?></strong></p>
    <p>Terima kasih. Pesanan Anda telah diteruskan.</p>
    <p><a href="menu_selection.php?order_id=<?php echo urlencode((string)$orderId); ?>">Kembali ke menu</a></p>
  </main>
</body>
</html>


