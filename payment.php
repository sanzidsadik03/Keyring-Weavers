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

if(!isset($_SESSION['checkout_data'])) {
    header("Location: cart.php");
    exit();
}

$checkout_data = json_decode($_SESSION['checkout_data'], true);
$payment_type = $checkout_data['payment_type'];
$total_amount = $checkout_data['total_amount'];
$payment_id = $checkout_data['payment_id'];
$cart_id = $checkout_data['cart_id'];
$customer_name = $checkout_data['customer_name'];
$customer_phone = $checkout_data['customer_phone'];
$delivery_address = $checkout_data['delivery_address'];


$is_preorder_remaining = $checkout_data['is_preorder_remaining'] ?? false;
$advance_paid = $checkout_data['advance_paid'] ?? 0;
$advance_transaction_id = $checkout_data['advance_transaction_id'] ?? '';

if(isset($_POST['process_payment'])) {
    $payment_status = 'pending';
    $transaction_id = null;
    
    if($payment_type === 'mobile_banking') {
        
        $bkash_number = trim($_POST['bkash_number']);
        $transaction_id = trim($_POST['transaction_id']);
        
        if(empty($bkash_number) || empty($transaction_id)) {
            $error_message = "Please provide BKASH number and transaction ID.";
        } else {
            
            $update_payment = "UPDATE payment SET type='mobile_banking' WHERE id=$payment_id";
            mysqli_query($conn, $update_payment);
            
            $success_message = "BKASH payment received! Transaction ID: $transaction_id";
        }
    } else {
        
        $payment_status = 'confirmed';
        $transaction_id = 'COD_' . time() . '_' . rand(1000, 9999);
        $success_message = $is_preorder_remaining ? "Pre-order completed! Remaining amount will be collected on delivery." : "Order confirmed! Pay cash on delivery.";
    }
    
    if(isset($success_message)) {
        
        if(!$is_preorder_remaining) {
            mysqli_query($conn, "DELETE FROM cart_items WHERE c_user_name='$username'");
        }
        
        unset($_SESSION['checkout_data']);
        
        $_SESSION['transaction_data'] = json_encode([
            'transaction_id' => $transaction_id,
            'payment_type' => $payment_type,
            'total_amount' => $total_amount,
            'customer_name' => $customer_name,
            'delivery_address' => $delivery_address,
            'is_preorder_remaining' => $is_preorder_remaining,
            'advance_paid' => $advance_paid,
            'advance_transaction_id' => $advance_transaction_id
        ]);
        
        header("Location: payment_success.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title><?php echo $payment_type === 'cash' ? 'Complete Order' : 'Payment'; ?> - Keyring Weavers</title>
<style>
body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#121212; color:#fff; margin:0; padding:20px; }
header { background:#1e1e1e; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; position:sticky; top:0; z-index:100; box-shadow:0 2px 5px rgba(0,0,0,0.5); border-radius:10px; margin-bottom:20px; }
header .logo { display:flex; align-items:center; }
header .logo img { height:50px; margin-right:15px; }
header .logo .motto { font-size:14px; color:#FFCE1B; letter-spacing:0.5px; }
.nav_link { list-style:none; margin:0; padding:0; }
.nav_link li { display:inline-block; margin-left:25px; vertical-align:middle; }
.nav_link a { color:#FFCE1B; text-decoration:none; font-weight:bold; transition:0.3s; }
.nav_link a:hover { color:#FFD93D; }

.container { max-width:700px; margin:0 auto; background:#1e1e1e; padding:30px; border-radius:15px; }
h1 { color:#FFCE1B; margin:0 0 20px 0; text-align:center; }
.payment_summary { background:#333; padding:20px; border-radius:8px; margin:20px 0; }
.summary_row { display:flex; justify-content:space-between; margin:10px 0; }
.total_row { border-top:2px solid #555; padding-top:10px; font-weight:bold; font-size:18px; color:#FFCE1B; }
.advance_row { color:#27ae60; font-weight:bold; }
.payment_methods { margin:20px 0; }
.method_section { background:#333; padding:20px; border-radius:8px; margin:15px 0; }
.method_section h3 { color:#FFCE1B; margin-top:0; }
.form_group { margin:15px 0; }
.form_group label { display:block; margin-bottom:5px; font-weight:bold; }
.form_group input, .form_group select { 
    width:100%; padding:10px; background:#222; border:1px solid #555; 
    color:#fff; border-radius:5px; box-sizing:border-box; 
}
button { padding:12px 24px; background:#FFCE1B; color:#121212; border:none; 
         border-radius:5px; cursor:pointer; font-size:16px; width:100%; margin:10px 0; font-weight:bold; }
button:hover { background:#FFD93D; }
.btn_secondary { background:#666; }
.btn_secondary:hover { background:#888; }
.error { background:#e74c3c; padding:10px; border-radius:5px; margin:10px 0; }
.success { background:#27ae60; padding:10px; border-radius:5px; margin:10px 0; }
.bkash_info { background:#e2136e; color:#fff; padding:15px; border-radius:8px; margin:10px 0; }
.instructions { background:#444; padding:15px; border-radius:5px; margin:10px 0; font-size:14px; }
.preorder_info { background:#e2136e; color:#fff; padding:15px; border-radius:8px; margin:15px 0; }
.cash_order { background:#FFCE1B; color:#121212; padding:15px; border-radius:8px; margin:15px 0; }
</style>
</head>
<body>

<header>
    <div class="logo">
        <img src="images/keyringlogoo.jpg" alt="Keyring Weavers Logo">
        <div class="motto">Let Our Keyrings Match Your Vibe</div>
    </div>
    <ul class="nav_link">
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
        <li><a href="cart.php">Back to Cart</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<div class="container">
    <?php if($payment_type === 'cash'): ?>
        <h1><?php echo $is_preorder_remaining ? 'Complete Pre-Order' : 'Complete Order'; ?></h1>
    <?php else: ?>
        <h1>Complete Payment</h1>
    <?php endif; ?>

    <?php if($is_preorder_remaining): ?>
    <div class="preorder_info">
        <h4>Pre-Order Final Step</h4>
        <p>Your advance payment has been received. Complete your custom keyring order by confirming delivery details.</p>
    </div>
    <?php endif; ?>

    
    <div class="payment_summary">
        <h3><?php echo $payment_type === 'cash' ? 'Order Summary' : 'Payment Summary'; ?></h3>
        <div class="summary_row">
            <span>Customer:</span>
            <span><?php echo htmlspecialchars($customer_name); ?></span>
        </div>
        <div class="summary_row">
            <span>Delivery Address:</span>
            <span><?php echo htmlspecialchars($delivery_address); ?></span>
        </div>
        <?php if($is_preorder_remaining): ?>
        <div class="summary_row advance_row">
            <span>Advance Paid (BKASH):</span>
            <span><?php echo number_format($advance_paid, 2); ?> ৳</span>
        </div>
        <div class="summary_row advance_row" style="font-size:12px; color:#ccc;">
            <span>Transaction ID:</span>
            <span><?php echo htmlspecialchars($advance_transaction_id); ?></span>
        </div>
        <?php endif; ?>
        <div class="summary_row">
            <span>Payment Method:</span>
            <span><?php echo $payment_type === 'cash' ? 'Cash on Delivery' : 'Mobile Banking'; ?></span>
        </div>
        <div class="summary_row total_row">
            <span><?php echo $is_preorder_remaining ? 'Remaining Amount:' : ($payment_type === 'cash' ? 'Amount Due:' : 'Total Amount:'); ?></span>
            <span><?php echo number_format($total_amount, 2); ?> ৳</span>
        </div>
    </div>

    <?php if(isset($error_message)): ?>
        <div class="error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    
    <form method="POST">
        
        <?php if($payment_type === 'mobile_banking'): ?>
        
        <div class="method_section">
            <h3>BKASH Payment</h3>
            <div class="bkash_info">
                <h4>Payment Instructions:</h4>
                <p>1. Open your BKASH app</p>
                <p>2. Send Money to: <strong>01754598338</strong></p>
                <p>3. Amount: <strong><?php echo number_format($total_amount, 2); ?> ৳</strong></p>
                <p>4. Reference: <strong>Order-<?php echo $cart_id; ?></strong></p>
                <p>5. Enter transaction details below</p>
            </div>
            
            <div class="form_group">
                <label>Your BKASH Number:</label>
                <input type="text" name="bkash_number" placeholder="01XXXXXXXXX" required>
            </div>
            
            <div class="form_group">
                <label>Transaction ID (TrxID):</label>
                <input type="text" name="transaction_id" placeholder="Enter transaction ID from BKASH" required>
            </div>
        </div>
        
        <?php elseif($payment_type === 'cash'): ?>
        
        <div class="method_section">
            <h3>Cash on Delivery</h3>
            <?php if($is_preorder_remaining): ?>
            <div class="instructions">
                <p>Your custom keyring order is ready for final delivery!</p>
                <p>Keep exact remaining amount ready: <strong><?php echo number_format($total_amount, 2); ?> ৳</strong></p>
                <p>Our delivery person will contact you within 24 hours for final delivery</p>
                <p>Contact: 01754598338</p>
            </div>
            <?php else: ?>
            <div class="instructions">
                <p>Your order is ready for cash on delivery!</p>
                <p>Please keep exact amount ready: <strong><?php echo number_format($total_amount, 2); ?> ৳</strong></p>
                <p>Our delivery person will contact you within 24 hours</p>
                <p>Contact: 01754598338</p>
            </div>
            <?php endif; ?>
        </div>
        
        <?php endif; ?>
        
        <button type="submit" name="process_payment">
            <?php 
            if($payment_type === 'cash' && $is_preorder_remaining): 
                echo 'Complete Pre-Order';
            elseif($payment_type === 'cash'): 
                echo 'Confirm Order';
            else: 
                echo 'Complete Payment';
            endif; 
            ?>
        </button>
    </form>
    
    <a href="cart.php" style="display:inline-block; text-align:center; margin-top:15px; color:#FFCE1B; text-decoration:none;">
        ← Back to Cart
    </a>
</div>

</body>
</html>