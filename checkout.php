<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "cherki";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get order_id from URL
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Fetch order details
$sql_order = "SELECT * FROM orders WHERE order_id = $order_id";
$order_res = $conn->query($sql_order);
$order = $order_res->fetch_assoc();

// Fetch order items
$sql_items = "SELECT oi.quantity, oi.price, m.name 
              FROM order_items oi
              JOIN menus m ON oi.menu_id = m.menu_id
              WHERE oi.order_id = $order_id";
$items_res = $conn->query($sql_items);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Summary</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; 
            margin: 0; 
            padding: 20px; 
            background: #f9f9f9; 
            color: #333; 
            line-height: 1.6;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            padding: 20px 0;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        h1 { 
            font-size: 1.5rem; 
            color: #27ae60;
            margin-bottom: 8px;
        }
        
        h2 { 
            font-size: 1.2rem; 
            color: #7f8c8d;
            font-weight: normal;
        }
        
        .order-items { 
            margin: 20px 0; 
        }
        
        .item-card {
            background: #fff;
            padding: 16px;
            margin-bottom: 8px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }
        
        .item-info {
            flex: 1;
            text-align: left;
        }
        
        .item-info h3 { 
            margin: 0 0 6px 0; 
            font-size: 1.1rem; 
            color: #2c3e50;
        }
        
        .item-info p { 
            margin: 0; 
            font-size: 0.9rem; 
            color: #7f8c8d; 
        }
        
        .item-price { 
            text-align: right; 
            font-weight: bold; 
            font-size: 1rem; 
            color: #2c3e50;
            min-width: 100px;
        }
        
        .total-box {
            background: #e8f5e9;
            border: 1px solid #c8e6c9;
            border-radius: 12px;
            padding: 20px;
            margin: 25px 0;
            text-align: center;
        }
        
        .total { 
            font-size: 1.4rem; 
            font-weight: bold; 
            color: #2c3e50;
            margin: 0 0 8px 0;
        }
        
        .pay-note { 
            font-size: 1rem; 
            color: #388e3c; 
            margin: 0;
        }
        
        .button-container {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        button {
            padding: 16px 25px;
            font-size: 1rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            flex: 1;
            max-width: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .back-button {
            background: #3498db;
            color: white;
        }
        
        .back-button:hover { 
            background: #2980b9; 
        }
        
        .print-button {
            background: #f1f1f1;
            color: #2c3e50;
            border: 1px solid #ddd;
        }
        
        .print-button:hover {
            background: #e0e0e0;
        }

        /* Mobile adjustments */
        @media screen and (max-width: 600px) {
            body {
                padding: 15px;
            }
            
            .header {
                padding: 15px;
            }
            
            h1 {
                font-size: 1.3rem;
            }
            
            h2 {
                font-size: 1.1rem;
            }
            
            .item-card { 
                flex-direction: column; 
                align-items: flex-start; 
                padding: 14px;
            }
            
            .item-price { 
                margin-top: 10px; 
                width: 100%; 
                text-align: left; 
                padding-top: 10px;
                border-top: 1px dashed #eee;
            }
            
            .total-box { 
                padding: 16px; 
            }
            
            .total {
                font-size: 1.3rem;
            }
            
            .button-container {
                flex-direction: column;
                gap: 12px;
            }
            
            button {
                max-width: 100%;
                padding: 14px;
            }
        }
        
        /* Animation for success */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header, .item-card, .total-box {
            animation: fadeIn 0.5s ease-out;
        }
        
        .item-card {
            animation-delay: 0.1s;
        }
        
        .total-box {
            animation-delay: 0.2s;
        }
        
        /* Print styles */
        @media print {
            button {
                display: none;
            }
            
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✅ Order #<?php echo $order_id; ?> Created Successfully!</h1>
            <h2>Table #<?php echo $order['table_number']; ?></h2>
        </div>

        <?php if ($items_res->num_rows > 0): ?>
            <div class="order-items">
                <?php 
                $total = 0;
                while ($row = $items_res->fetch_assoc()): 
                    $subtotal = $row['quantity'] * $row['price'];
                    $total += $subtotal;
                ?>
                    <div class="item-card">
                        <div class="item-info">
                            <h3><?php echo $row['name']; ?></h3>
                            <p>Qty: <?php echo $row['quantity']; ?> × Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></p>
                        </div>
                        <div class="item-price">
                            Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="total-box">
                <p class="total">Total Amount: Rp <?php echo number_format($total, 0, ',', '.'); ?></p>
                <p class="pay-note">Please pay at the cashier</p>
            </div>
        <?php else: ?>
            <p style="text-align:center;">No items found for this order.</p>
        <?php endif; ?>

        <div class="button-container">
            <form action="menu.php">
                <input type="hidden" name="table_number" value="<?php echo $order['table_number']; ?>">
                <button type="submit" class="back-button">⬅ Back to Menu</button>
            </form>
            
            <button onclick="window.print()" class="print-button">🖨️ Print Receipt</button>
        </div>
    </div>

    <script>
        // Add animation to page elements
        document.addEventListener('DOMContentLoaded', function() {
            // Focus management for better accessibility
            const backButton = document.querySelector('.back-button');
            if (backButton) {
                setTimeout(() => {
                    backButton.focus();
                }, 500);
            }
        });
    </script>
</body>
</html>