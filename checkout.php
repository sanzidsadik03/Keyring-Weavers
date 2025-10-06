<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once('DBconnect.php');

if(!isset($_SESSION['username'])){
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'];


$is_preorder_remaining = false;
$advance_paid = 0;
$advance_transaction_id = '';

if(isset($_SESSION['checkout_data'])) {
    $checkout_data = json_decode($_SESSION['checkout_data'], true);
    $is_preorder_remaining = $checkout_data['is_preorder_remaining'] ?? false;
    $advance_paid = $checkout_data['advance_paid'] ?? 0;
    $advance_transaction_id = $checkout_data['advance_transaction_id'] ?? '';
}

if(isset($_POST['checkout'])) {
    
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $city = trim($_POST['city']);
    $address = trim($_POST['address']);
    $payment_type = $_POST['payment_type'];

    
    if($is_preorder_remaining) {
        $payment_type = 'cash';
    }
    
    if(empty($name) || empty($phone) || empty($city) || empty($address) || empty($payment_type)) {
        die("<h2 style='color:red;'>Error: Please fill out all required fields.</h2><a href='cart.php'>Go Back</a>");
    }

    
    if($is_preorder_remaining) {
        
        $total_amount = $checkout_data['total_amount'];
    } else {
        
        $cart_total_sql = "SELECT SUM(ci.qty * p.price) as total_amount 
                           FROM cart_items ci 
                           JOIN products p ON ci.product_id = p.id 
                           WHERE ci.c_user_name='$username'";
        $cart_total_result = mysqli_query($conn, $cart_total_sql);
        $cart_total_row = mysqli_fetch_assoc($cart_total_result);
        $total_amount = $cart_total_row['total_amount'] ?? 0;
    }

    if($total_amount <= 0 && !$is_preorder_remaining) {
        die("<h2 style='color:red;'>Error: Your cart is empty.</h2><a href='cart.php'>Go Back</a>");
    }

    
    $payment_id_result = mysqli_query($conn, "SELECT MAX(id) as max_id FROM payment");
    $payment_row = mysqli_fetch_assoc($payment_id_result);
    $payment_id = ($payment_row['max_id'] ?? 0) + 1;

    $payment_sql = "INSERT INTO payment (id, type) VALUES ($payment_id, '$payment_type')";
    if(!mysqli_query($conn, $payment_sql)) {
        die("Error creating payment: " . mysqli_error($conn));
    }

    if($is_preorder_remaining) {
        
        $cart_id = $checkout_data['cart_id'];
        
        
        $update_cart_sql = "UPDATE cart SET city='$city', address='$address' WHERE cart_id=$cart_id";
        mysqli_query($conn, $update_cart_sql);
    } else {
        
        $cart_id_result = mysqli_query($conn, "SELECT MAX(cart_id) as max_cart_id FROM cart");
        $cart_id_row = mysqli_fetch_assoc($cart_id_result);
        $cart_id = ($cart_id_row['max_cart_id'] ?? 0) + 1;

        $cart_sql = "INSERT INTO cart (cart_id, qty, city, address, amount) VALUES ($cart_id, 1, '$city', '$address', $total_amount)";
        if(!mysqli_query($conn, $cart_sql)) {
            die("Error creating cart: " . mysqli_error($conn));
        }
    }

    
    $order_sql = "INSERT INTO orders (cart_id, p_id, c_user_name) VALUES ($cart_id, $payment_id, '$username')";
    if(!mysqli_query($conn, $order_sql)) {
        die("Error creating order: " . mysqli_error($conn));
    }

    
    $_SESSION['checkout_data'] = json_encode([
        'payment_id' => $payment_id,
        'cart_id' => $cart_id,
        'total_amount' => $total_amount,
        'payment_type' => $payment_type,
        'customer_name' => $name,
        'customer_phone' => $phone,
        'delivery_address' => "$city, $address",
        'is_preorder_remaining' => $is_preorder_remaining,
        'advance_paid' => $advance_paid,
        'advance_transaction_id' => $advance_transaction_id
    ]);

 
    header("Location: payment.php");
    exit();
} else {
    
    if(!$is_preorder_remaining) {
        header("Location: cart.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $is_preorder_remaining ? 'Complete Pre-Order' : 'Checkout'; ?> - Keyring Weavers</title>
<style>
body {
    margin:0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background:#121212;
    color:#eee;
}
header {
    background:#1e1e1e;
    padding:15px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position:sticky;
    top:0;
    z-index:100;
    box-shadow:0 2px 5px rgba(0,0,0,0.5);
}
header .logo {
    display:flex;
    align-items:center;
}
header .logo img {
    height:50px;
    margin-right:15px;
}
header .logo .motto {
    font-size:14px;
    color:#FFCE1B;
    letter-spacing:0.5px;
}
.nav_link { list-style:none; margin:0; padding:0; }
.nav_link li { display:inline-block; margin-left:25px; }
.nav_link a { color:#FFCE1B; text-decoration:none; font-weight:bold; }
.nav_link a:hover { color:#FFD93D; }

.checkout_container {
    padding:40px 20px;
    max-width:600px;
    margin:0 auto;
}

.preorder_info {
    background:#e2136e;
    color:#fff;
    padding:20px;
    border-radius:10px;
    margin-bottom:30px;
    text-align:center;
}

.preorder_info h3 {
    margin:0 0 15px 0;
    font-size:1.3em;
}

.payment_summary {
    background:#333;
    padding:20px;
    border-radius:10px;
    margin:20px 0;
}

.summary_row {
    display:flex;
    justify-content:space-between;
    margin:10px 0;
    padding:5px 0;
}

.summary_row.total {
    border-top:2px solid #555;
    padding-top:15px;
    font-weight:bold;
    font-size:18px;
    color:#FFCE1B;
}

.summary_row.advance {
    color:#27ae60;
    font-weight:bold;
}

/* Billing Address Box */
.billing_box {
    background:#1e1e1e;
    padding:25px 30px;
    border-radius:12px;
    margin-top:30px;
}
.billing_box h3 { color:#FFCE1B; text-align:center; margin-bottom:20px; }
.billing_box label { display:block; margin:10px 0 5px; }
.billing_box input, .billing_box select, .billing_box textarea {
    width:100%; padding:8px; border-radius:5px; border:none; background:#222; color:#eee;
    box-sizing:border-box;
}
.billing_box textarea {
    resize:vertical;
    min-height:60px;
}
.billing_box button {
    width:100%; margin-top:15px; background:#FFCE1B; color:#121212; cursor:pointer;
    padding:12px; border-radius:5px; border:none; font-weight:bold;
}
.billing_box button:hover { background:#FFD93D; }

.payment_method_note {
    background:#444;
    padding:15px;
    border-radius:8px;
    margin:10px 0;
    font-style:italic;
}

/* Responsive */
@media(max-width:768px){
    .checkout_container { padding:20px 10px; }
}
</style>
</head>
<body>

<header>
    <div class="logo">
        <img src="images/keyringlogoo.jpg" alt="Logo">
        <div class="motto">Let Our Keyrings Match Your Vibe</div>
    </div>
    <ul class="nav_link">
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
        <li><a href="home.php">Continue Shopping</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<div class="checkout_container">
    <?php if($is_preorder_remaining): ?>
    <div class="preorder_info">
        <h3>Complete Your Pre-Order</h3>
        <p>Complete your custom keyring order by confirming delivery details and payment method for the remaining amount.</p>
    </div>
    
    <div class="payment_summary">
        <h3 style="color:#FFCE1B; margin:0 0 15px 0;">Payment Summary</h3>
        <div class="summary_row advance">
            <span>Advance Paid (BKASH):</span>
            <span><?php echo number_format($advance_paid, 2); ?> ৳</span>
        </div>
        <div class="summary_row advance" style="font-size:12px; color:#ccc;">
            <span>Transaction ID:</span>
            <span><?php echo htmlspecialchars($advance_transaction_id); ?></span>
        </div>
        <div class="summary_row total">
            <span>Remaining Amount (Cash on Delivery):</span>
            <span><?php echo number_format($checkout_data['total_amount'], 2); ?> ৳</span>
        </div>
    </div>
    
    <?php else: ?>
    <h2 style="text-align:center;">Checkout</h2>
    <?php endif; ?>

    <div class="billing_box">
        <h3><?php echo $is_preorder_remaining ? 'Delivery Address' : 'Billing Address'; ?></h3>
        <form method="POST" action="">
            <label>Name:</label>
            <input type="text" name="name" value="<?php echo $is_preorder_remaining ? htmlspecialchars($checkout_data['customer_name']) : ''; ?>" required>
            <label>Phone:</label>
            <input type="text" name="phone" value="<?php echo $is_preorder_remaining ? htmlspecialchars($checkout_data['customer_phone']) : ''; ?>" required>
            <label>City:</label>
            <select name="city" required>
                <option value="">Select City</option>
                <option value="Dhaka">Dhaka</option>
                <option value="Chittagong">Chittagong</option>
                <option value="Sylhet">Sylhet</option>
                <option value="Rajshahi">Rajshahi</option>
                <option value="Khulna">Khulna</option>
                <option value="Barishal">Barishal</option>
                <option value="Rangpur">Rangpur</option>
                <option value="Mymensingh">Mymensingh</option>
                <option value="Cumilla">Cumilla</option>
                <option value="Gazipur">Gazipur</option>
                <option value="Narayanganj">Narayanganj</option>
                <option value="Tangail">Tangail</option>
                <option value="Jessore">Jessore</option>
                <option value="Bogura">Bogura</option>
                <option value="Dinajpur">Dinajpur</option>
                <option value="Pabna">Pabna</option>
                <option value="Faridpur">Faridpur</option>
                <option value="Kishoreganj">Kishoreganj</option>
                <option value="Narsingdi">Narsingdi</option>
                <option value="Munshiganj">Munshiganj</option>
            </select>
            <label>Full Address:</label>
            <textarea name="address" rows="3" placeholder="Enter your complete address including area, road, house number etc." required></textarea>
            
            <?php if($is_preorder_remaining): ?>
                <div class="payment_method_note">
                    <strong>Payment Method:</strong> Cash on Delivery (Fixed for pre-orders)<br>
                    <small>The remaining amount will be collected when your custom keyring is delivered.</small>
                </div>
                <input type="hidden" name="payment_type" value="cash">
            <?php else: ?>
                <label>Payment Method:</label>
                <select name="payment_type" required>
                    <option value="cash">Cash on Delivery</option>
                    <option value="mobile_banking">Mobile Banking</option>
                </select>
            <?php endif; ?>
            
            <button type="submit" name="checkout">
                <?php echo $is_preorder_remaining ? 'Complete Pre-Order' : 'Proceed to Checkout'; ?>
            </button>
        </form>
    </div>

</div>

</body>
</html>