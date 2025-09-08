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

// Handle bulk clear request (reset tables back to vacant)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['clear_tables'])) {
    $table_numbers = $_POST['clear_tables'];

    foreach ($table_numbers as $table_number) {
        $table_number = intval($table_number);

        // 1️⃣ Delete all orders for this table
        $conn->query("DELETE FROM orders WHERE table_number = $table_number");

        // 2️⃣ Reset table status to vacant
        $conn->query("UPDATE tables SET status = 'vacant' WHERE table_number = $table_number");
    }

    header("Location: cashier.php"); // refresh
    exit;
}

// Fetch active tables with their latest order
$sql = "
    SELECT t.table_number, t.status, o.order_id, o.total_amount, o.order_status
    FROM tables t
    LEFT JOIN orders o ON t.table_number = o.table_number
    WHERE t.status IN ('pending_cashier', 'paid')
    ORDER BY t.table_number ASC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Cashier Panel</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; }
        h2 { text-align: center; }
        table { border-collapse: collapse; width: 90%; margin: auto; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background: #f4f4f4; }
        .clear-btn {
            padding: 10px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 20px auto;
            display: block;
        }
        .clear-btn:hover { background: #c0392b; }
        .status-pending { color: orange; font-weight: bold; }
        .status-paid { color: green; font-weight: bold; }
        .status-vacant { color: gray; }
    </style>
</head>
<body>
    <h2>Cashier Panel</h2>

    <form method="POST" action="">
        <table>
            <tr>
                <th>Select</th>
                <th>Table Number</th>
                <th>Order ID</th>
                <th>Status</th>
                <th>Total Amount (Rp)</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <?php
                        $statusClass = "status-vacant";
                        if ($row['status'] === 'pending_cashier') $statusClass = "status-pending";
                        elseif ($row['status'] === 'paid') $statusClass = "status-paid";
                    ?>
                    <tr>
                        <td><input type="checkbox" name="clear_tables[]" value="<?php echo $row['table_number']; ?>"></td>
                        <td><?php echo $row['table_number']; ?></td>
                        <td><?php echo $row['order_id'] ?: '-'; ?></td>
                        <td class="<?php echo $statusClass; ?>">
                            <?php echo ucfirst(str_replace("_", " ", $row['status'])); ?>
                        </td>
                        <td><?php echo $row['total_amount'] ? number_format($row['total_amount'], 0, ',', '.') : '-'; ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5">No active tables</td></tr>
            <?php endif; ?>
        </table>

        <?php if ($result->num_rows > 0): ?>
            <button type="submit" class="clear-btn" onclick="return confirm('Clear selected tables?')">Clear Selected Tables</button>
        <?php endif; ?>
    </form>
</body>
</html>
