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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $table_number = intval($_POST['table_number']);

    // (Optional) check if this table_number exists in tables table
    $res = $conn->query("SELECT * FROM tables WHERE table_number = $table_number LIMIT 1");
    if ($res && $res->num_rows > 0) {
        // Update table status to 'pending_cashier'
        $conn->query("UPDATE tables SET status = 'pending_cashier' WHERE table_number = $table_number");
    
        // Redirect to menu.php with table_number in URL
        header("Location: menu.php?table_number=$table_number");
        exit();
    } else {
        $error = "⚠️ Table number not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Table Number</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; 
            background: linear-gradient(135deg, #f9f9f9 0%, #e6f5e6 100%);
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh;
            padding: 20px;
        }
        
        .container { 
            background: #fff; 
            padding: 30px; 
            border-radius: 16px; 
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); 
            text-align: center;
            width: 100%;
            max-width: 400px;
        }
        
        .logo {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        h2 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.75rem;
        }
        
        p {
            color: #7f8c8d;
            margin-bottom: 25px;
            font-size: 1.1rem;
        }
        
        .input-container {
            position: relative;
            margin: 20px 0;
        }
        
        input[type="number"] { 
            padding: 18px 20px;
            font-size: 1.25rem; 
            width: 100%;
            text-align: center; 
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            transition: all 0.3s;
            font-weight: 600;
            color: #2c3e50;
            -moz-appearance: textfield;
        }
        
        input[type="number"]:focus {
            border-color: #4CAF50;
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.2);
        }
        
        /* Hide number input arrows */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        button { 
            padding: 18px 25px; 
            font-size: 1.2rem; 
            background: #4CAF50; 
            color: white; 
            border: none; 
            border-radius: 12px; 
            cursor: pointer;
            width: 100%;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(76, 175, 80, 0.2);
        }
        
        button:hover, button:focus {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(76, 175, 80, 0.3);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .error { 
            color: #e74c3c; 
            margin-top: 15px; 
            padding: 12px;
            background: #fdeded;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        
        /* Mobile-specific adjustments */
        @media screen and (max-width: 480px) {
            body {
                padding: 15px;
                align-items: flex-start;
                padding-top: 40px;
            }
            
            .container {
                padding: 25px 20px;
                border-radius: 14px;
            }
            
            .logo {
                font-size: 2.5rem;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            p {
                font-size: 1rem;
                margin-bottom: 20px;
            }
            
            input[type="number"] {
                padding: 16px;
                font-size: 1.1rem;
            }
            
            button {
                padding: 16px;
                font-size: 1.1rem;
            }
        }
        
        /* Animation for error message */
        @keyframes shake {
            0%, 100% {transform: translateX(0);}
            15%, 45%, 75% {transform: translateX(-10px);}
            30%, 60%, 90% {transform: translateX(10px);}
        }
        
        .shake {
            animation: shake 0.6s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">🍽️</div>
        <h2>Welcome to Hitam Manis</h2>
        <p>Please enter your table number to begin ordering</p>
        <form method="POST" action="" id="tableForm">
            <div class="input-container">
                <input type="number" name="table_number" required min="1" placeholder="Table number">
            </div>
            <button type="submit">Continue to Menu</button>
        </form>
        <?php if (!empty($error)) echo "<div class='error' id='errorMsg'>$error</div>"; ?>
    </div>

    <script>
        // Add shake animation to form when there's an error
        document.addEventListener('DOMContentLoaded', function() {
            const errorMsg = document.getElementById('errorMsg');
            const form = document.getElementById('tableForm');
            const input = document.querySelector('input[name="table_number"]');
            
            if (errorMsg) {
                form.classList.add('shake');
                setTimeout(() => {
                    form.classList.remove('shake');
                }, 600);
                
                // Focus on input field when there's an error
                input.focus();
            }
            
            // Focus on input when page loads
            input.focus();
            
            // Prevent form submission on Enter key in input field
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    document.querySelector('button[type="submit"]').click();
                }
            });
        });
    </script>
</body>
</html>