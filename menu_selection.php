<?php
// Gate access: require session flag set by submit_table.php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
// Try restoring from cookies if session is missing
if (empty($_SESSION['can_access_menu']) || empty($_SESSION['table_id'])) {
  if (!empty($_COOKIE['can_access_menu']) && !empty($_COOKIE['table_id'])) {
    $_SESSION['can_access_menu'] = true;
    $_SESSION['table_id'] = (int)$_COOKIE['table_id'];
  }
}
// If still not available, redirect
if (empty($_SESSION['can_access_menu']) || empty($_SESSION['table_id'])) {
  header('Location: ordering.html');
  exit;
}
// Basic HTML page that shows latest table_id from `orders` and lists `menus` with checkboxes

// DB connection (same defaults as other files)
$servername = "localhost";
$username   = "root"; // default MAMP user
$password   = "root"; // default MAMP password (sometimes empty)
$dbname     = "aguero";

// Do not leak PHP notices to page (but collect them into $errorMessage)
error_reporting(E_ALL);
ini_set('display_errors', '0');

$latestTableId = null;
$incomingOrderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : (isset($_SESSION['last_order_id']) ? (int)$_SESSION['last_order_id'] : null);
$menus = [];
$errorMessage = null;

set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$errorMessage) {
  $msg = 'PHP error: ' . $errstr . ' in ' . basename($errfile) . ':' . $errline;
  $errorMessage = $errorMessage ? ($errorMessage . ' | ' . $msg) : $msg;
  return true; // prevent default handler
});
set_exception_handler(function($e) use (&$errorMessage) {
  $msg = 'Exception: ' . $e->getMessage();
  $errorMessage = $errorMessage ? ($errorMessage . ' | ' . $msg) : $msg;
});

try {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  $conn = new mysqli($servername, $username, $password, $dbname);
  $conn->set_charset('utf8mb4');

  // Ensure orders table exists (safe-guard)
  $conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  // Prefer session table_id, fallback to latest from DB
  if (!empty($_SESSION['table_id'])) {
    $latestTableId = (int)$_SESSION['table_id'];
  } else {
    $result = $conn->query('SELECT table_id FROM orders ORDER BY created_at DESC LIMIT 1');
    if ($row = $result->fetch_assoc()) {
      $latestTableId = (int)$row['table_id'];
    }
    $result->free();
  }

  // Fetch menus
  $result = $conn->query("SELECT * FROM menus");
  while ($row = $result->fetch_assoc()) {
    $menus[] = $row;
  }
  $result->free();

  $conn->close();
} catch (Throwable $e) {
  $errorMessage = 'Terjadi kesalahan: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Pilih Menu</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Text:ital@0;1&family=Nata+Sans:wght@100..900&family=Outfit:wght@100..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/styles.css" />
  <style>
    /* Page-specific overrides */
    .main-content { align-items: flex-start; justify-content: flex-start; }
    .headline { text-align: left; font-size: clamp(14px, 4vw, 36px); }
    .menu-list { list-style: none; padding: 0; margin: 16px 0; }
    .menu-item { display: flex; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px solid #eee; }
    .menu-name { font-weight: 600; font-size: 1rem !important; }
    .menu-price { color: #666; margin-left: auto; }
    .actions { margin-top: 16px; }
    /* Quantity controls compact and equal-sized */
    .qty-controls { display: flex; align-items: center; gap: 2px; margin-right: 12px; }
    .qty-btn { width: 18px; height: 18px; padding: 0 !important; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; line-height: 1; font-size: 11px; border: 1px solid #bbb !important; background: #e5e5e5; border-radius: 3px; cursor: pointer; color: #000000; }
    .qty-btn:hover { background: #e5e5e5; border-color: #bbb; }
    .qty-btn:active { transform: none; }
    .qty-input { width: 18px !important; height: 18px !important; box-sizing: border-box; text-align: center; padding: 0 !important; font-size: 15px !important; line-height: 1; border: 1px solid #bbb !important; border-radius: 3px !important; background: #ffffff; }
    .qty-input::-webkit-outer-spin-button, .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .qty-input[type=number] { -moz-appearance: textfield; }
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
    <h1 class="headline">Pilih Menu</h1>

    <?php if ($errorMessage): ?>
      <p><?php echo $errorMessage; ?></p>
    <?php endif; ?>

    <?php if ($incomingOrderId !== null && $incomingOrderId > 0): ?>
      <p>ID pesanan: <strong><?php echo htmlspecialchars((string)$incomingOrderId); ?></strong></p>
    <?php endif; ?>

    <p>
      <?php if ($latestTableId !== null): ?>
        Nomor meja: <strong><?php echo htmlspecialchars((string)$latestTableId); ?></strong>
      <?php else: ?>
        Nomor meja: <strong>Tidak ada</strong>
      <?php endif; ?>
    </p>

    <?php if (!empty($menus)): ?>
      <form id="menuForm" method="POST" action="place_order.php">
        <ul class="menu-list">
          <?php foreach ($menus as $menu): ?>
            <?php
              $menuId = isset($menu['id']) ? (string)$menu['id'] : '';
              $menuName = isset($menu['name']) ? $menu['name'] : (isset($menu['title']) ? $menu['title'] : (isset($menu['menu_name']) ? $menu['menu_name'] : 'Menu #' . $menuId));
              $menuPrice = isset($menu['price']) ? $menu['price'] : null;
            ?>
            <li class="menu-item" data-menu-id="<?php echo htmlspecialchars($menuId); ?>">
              <div class="qty-controls">
                <button type="button" class="qty-btn" data-action="decrease" aria-label="Kurangi">−</button>
                <input type="number" inputmode="numeric" min="0" step="1" class="qty-input" name="quantities[<?php echo htmlspecialchars($menuId); ?>]" value="0" />
                <button type="button" class="qty-btn" data-action="increase" aria-label="Tambah">+</button>
              </div>
              <span class="menu-name"><?php echo htmlspecialchars($menuName); ?></span>
              <?php if ($menuPrice !== null): ?>
                <span class="menu-price">Rp <?php echo htmlspecialchars((string)$menuPrice); ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="actions">
          <button type="submit">Order!</button>
        </div>
      </form>
    <?php else: ?>
      <p>Tidak ada menu tersedia.</p>
    <?php endif; ?>
  </main>

  <script>
    (function() {
      const form = document.getElementById('menuForm');
      let isSubmitted = false;

      // Quantity controls (+/-)
      document.querySelectorAll('.menu-item').forEach(function(item) {
        const input = item.querySelector('.qty-input');
        item.querySelectorAll('.qty-btn').forEach(function(btn) {
          btn.addEventListener('click', function() {
            const action = btn.getAttribute('data-action');
            const current = parseInt(input.value || '0', 10) || 0;
            if (action === 'increase') {
              input.value = String(current + 1);
            } else if (action === 'decrease') {
              input.value = String(Math.max(0, current - 1));
            }
            input.dispatchEvent(new Event('change'));
          });
        });
      });

      function totalQuantitySelected() {
        let total = 0;
        document.querySelectorAll('.qty-input').forEach(function(el) {
          const n = parseInt(el.value || '0', 10) || 0;
          total += n;
        });
        return total;
      }

      // Prevent submit if all quantities are zero; mark submitted if valid
      form?.addEventListener('submit', function(e) {
        if (totalQuantitySelected() === 0) {
          e.preventDefault();
          alert('Belum ada jumlah menu yang dipilih');
          return;
        }
        isSubmitted = true;
      });

      function hasUnsentData() {
        return !isSubmitted && totalQuantitySelected() > 0;
      }

      // Warn on refresh/close if there are quantities not submitted yet
      window.addEventListener('beforeunload', function(e) {
        if (hasUnsentData()) {
          e.preventDefault();
          e.returnValue = '';
        }
      });

      // Clear quantities on explicit page reload so data is not retained
      window.addEventListener('pageshow', function() {
        if (!isSubmitted) {
          try {
            const navEntry = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
            const isReload = navEntry ? navEntry.type === 'reload' : (performance.navigation && performance.navigation.type === 1);
            if (isReload) {
              form?.reset();
              document.querySelectorAll('.qty-input').forEach(function(el) { el.value = '0'; });
            }
          } catch (_) {
            form?.reset();
            document.querySelectorAll('.qty-input').forEach(function(el) { el.value = '0'; });
          }
        }
      });

      // Avoid browser autofill restoring old state
      form?.setAttribute('autocomplete', 'off');
    })();
  </script>
</body>
</html>


