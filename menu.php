<?php
// Database connection
$servername = "localhost";
$username = "root";   // default MAMP
$password = "root";   // default MAMP
$dbname = "cherki";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get table_number from URL
$table_number = isset($_GET['table_number']) ? intval($_GET['table_number']) : 0;

// Handle checkout submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Create order first (using table_number instead of table_id)
    $sql_order = "INSERT INTO orders (table_number, order_status) VALUES ($table_number, 'pending_cashier')";
    if ($conn->query($sql_order) === TRUE) {
        $order_id = $conn->insert_id;
        $total_amount = 0;

        // Insert ordered items
        foreach ($_POST['quantity'] as $menu_id => $qty) {
            $qty = intval($qty);
            if ($qty > 0) {
                // Get price from menus table
                $res_price = $conn->query("SELECT price FROM menus WHERE menu_id = $menu_id");
                if ($res_price && $res_price->num_rows > 0) {
                    $row_price = $res_price->fetch_assoc();
                    $price = $row_price['price'];

                    // Insert into order_items
                    $sql_item = "INSERT INTO order_items (order_id, menu_id, quantity, price) 
                                 VALUES ($order_id, $menu_id, $qty, $price)";
                    $conn->query($sql_item);

                    // Add to total
                    $total_amount += ($qty * $price);
                }
            }
        }

        // Update order with total amount
        $conn->query("UPDATE orders SET total_amount = $total_amount WHERE order_id = $order_id");
        header("Location: checkout.php?order_id=$order_id");
        exit();
    } else {
        echo "<h3 style='color:red;text-align:center;'>❌ Error: " . $conn->error . "</h3>";
    }
}

// Fetch menu items
$sql = "SELECT * FROM menus WHERE is_available = 1";
$result = $conn->query($sql);

// Store menu prices in an array for JavaScript access
$menu_prices = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $menu_prices[$row['menu_id']] = $row['price'];
    }
    // Reset pointer for later use
    $result->data_seek(0);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Selection</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 20px; 
            background: #f9f9f9; 
            color: #333; 
            padding-bottom: 80px; /* space for sticky button */
        }
        h2 { 
            text-align: center; 
            margin-bottom: 20px; 
            font-size: 22px; 
            color: #2c3e50;
        }
        form { 
            max-width: 700px; 
            margin: auto; 
        }

        .menu-item {
            background: #fff;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .menu-info { flex: 1 1 60%; }
        .menu-info h3 { margin: 0 0 5px 0; font-size: 18px; color: #2c3e50; }
        .menu-info p { margin: 0; font-size: 14px; color: #7f8c8d; }
        .menu-action { 
            flex: 1 1 35%; 
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }
        .menu-action .price {
            font-weight: bold;
            color: #2c3e50;
            font-size: 16px;
            margin-bottom: 8px;
        }
        
        /* Quantity controls */
        .quantity-controls {
            display: flex;
            align-items: center;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            overflow: hidden;
            background: #f8f8f8;
            height: 32px;
        }
        .quantity-btn {
            width: 30px;
            height: 32px;
            color: white;
            border: none;
            font-size: 16px;
            font-weight: normal;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .quantity-btn.increase {
            background: #5D6D7E; /* Soft black/dark gray */
        }
        .quantity-btn.decrease {
            background: #E6B0AA; /* Soft red */
        }
        .quantity-btn:hover {
            opacity: 0.85;
        }
        .quantity-input {
            width: 36px;
            height: 32px;
            text-align: center;
            border: none;
            border-left: 1px solid #e0e0e0;
            border-right: 1px solid #e0e0e0;
            font-size: 15px;
            background: white;
            color: #2c3e50;
            -moz-appearance: textfield;
        }
        .quantity-input::-webkit-outer-spin-button,
        .quantity-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Sticky Checkout section */
        .sticky-checkout {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: #fff;
            padding: 15px;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.08);
            z-index: 1000;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
        }
        .total-amount {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
        }
        .total-amount span {
            color: #4CAF50;
            margin-left: 8px;
            font-weight: 700;
        }
        .sticky-checkout button {
            padding: 12px 25px;
            font-size: 16px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
            font-weight: 500;
            min-width: 140px;
        }
        .sticky-checkout button:hover {
            background: #45a049;
        }

        /* Mobile adjustments */
        @media screen and (max-width: 600px) {
            body {
                padding-bottom: 90px; /* Space for sticky button on mobile */
            }
            h2 { font-size: 20px; }
            .menu-item { 
                flex-direction: column; 
                align-items: flex-start; 
                padding: 12px; 
            }
            .menu-action { 
                text-align: left; 
                margin-top: 10px; 
                width: 100%;
                display: flex;
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }
            
            .sticky-checkout {
                flex-direction: column;
                gap: 12px;
                padding: 12px;
            }
            .total-amount {
                font-size: 16px;
                order: 2;
            }
            .sticky-checkout button {
                font-size: 15px;
                padding: 14px 18px;
                width: 90%;
                order: 1;
            }
        }
    </style>
</head>
<body>

<h2>Menu for Table #<?php echo $table_number; ?></h2>

<form method="POST" action="" id="order-form">
    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="menu-item">
                <div class="menu-info">
                    <h3><?php echo $row['name']; ?></h3>
                    <p><?php echo $row['description']; ?></p>
                </div>
                <div class="menu-action">
                    <div class="price">Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></div>
                    <div class="quantity-controls">
                        <button type="button" class="quantity-btn decrease" data-menu-id="<?php echo $row['menu_id']; ?>">-</button>
                        <input type="number" name="quantity[<?php echo $row['menu_id']; ?>]" 
                               id="quantity-<?php echo $row['menu_id']; ?>" 
                               class="quantity-input" min="0" value="0" readonly>
                        <button type="button" class="quantity-btn increase" data-menu-id="<?php echo $row['menu_id']; ?>">+</button>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center;">No menu available.</p>
    <?php endif; ?>
</form>

<!-- Sticky Checkout section with total amount -->
<div class="sticky-checkout">
    <div class="total-amount">Total: <span id="total-amount">Rp 0</span></div>
    <button type="submit" form="order-form">Checkout</button>
</div>

<script>
// Store menu prices for JavaScript calculation
const menuPrices = <?php echo json_encode($menu_prices); ?>;

// Function to format currency
function formatCurrency(amount) {
    return 'Rp ' + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// Function to calculate and update total
function updateTotal() {
    let total = 0;
    
    // Loop through all quantity inputs
    document.querySelectorAll('.quantity-input').forEach(input => {
        const menuId = input.id.replace('quantity-', '');
        const quantity = parseInt(input.value) || 0;
        const price = menuPrices[menuId] || 0;
        
        total += quantity * price;
    });
    
    // Update the total display
    document.getElementById('total-amount').textContent = formatCurrency(total);
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize total amount
    updateTotal();
    
    // Add event listeners to all quantity buttons
    document.querySelectorAll('.quantity-btn').forEach(button => {
        button.addEventListener('click', function() {
            const menuId = this.getAttribute('data-menu-id');
            const input = document.getElementById('quantity-' + menuId);
            let value = parseInt(input.value) || 0;
            
            if (this.classList.contains('increase')) {
                value++;
            } else if (this.classList.contains('decrease') && value > 0) {
                value--;
            }
            
            input.value = value;
            updateTotal(); // Update total after changing quantity
        });
    });
});

document.getElementById('order-form').addEventListener('submit', function(event) {
    let hasItem = false;

    document.querySelectorAll('.quantity-input').forEach(input => {
        if (parseInt(input.value) > 0) {
            hasItem = true;
        }
    });

    if (!hasItem) {
        event.preventDefault(); // stop submission
        alert("⚠️ Please select at least one menu item before checkout!");
    }
});

</script>

</body>
</html>