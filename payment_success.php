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

if(!isset($_SESSION['transaction_data'])) {
    header("Location: cart.php");
    exit();
}

$transaction_data = json_decode($_SESSION['transaction_data'], true);
$transaction_id = $transaction_data['transaction_id'];
$payment_type = $transaction_data['payment_type'];
$total_amount = $transaction_data['total_amount'];
$customer_name = $transaction_data['customer_name'];
$delivery_address = $transaction_data['delivery_address'];


$is_preorder_remaining = isset($transaction_data['is_preorder_remaining']) && $transaction_data['is_preorder_remaining'];
$advance_paid = $transaction_data['advance_paid'] ?? 0;
$advance_transaction_id = $transaction_data['advance_transaction_id'] ?? '';


$payment_processed = ($payment_type === 'mobile_banking' && !$is_preorder_remaining);

unset($_SESSION['transaction_data']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title><?php echo $payment_processed ? 'Payment Successful' : 'Order Placed'; ?> - Keyring Weavers</title>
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

.success_container { max-width:700px; margin:20px auto; background:#1e1e1e; padding:40px; border-radius:15px; text-align:center; }
.success_icon { font-size:80px; margin-bottom:20px; }
.payment_success { color:#27ae60; }
.order_success { color:#FFCE1B; }
.success_container h1 { margin:20px 0; }
.order_details { background:#333; padding:20px; border-radius:10px; margin:30px 0; text-align:left; }
.detail_row { margin:15px 0; display:flex; justify-content:space-between; }
.detail_label { font-weight:bold; color:#FFCE1B; }
.next_steps { background:#444; padding:20px; border-radius:10px; margin:30px 0; }
.next_steps h3 { color:#FFCE1B; margin-top:0; }
.next_steps ul { text-align:left; line-height:1.8; }
.actions { margin:30px 0; }
.actions a { 
    display:inline-block; padding:12px 24px; margin:10px; 
    background:#FFCE1B; color:#121212; text-decoration:none; 
    border-radius:6px; transition:background 0.3s; font-weight:bold;
}
.actions a:hover { background:#FFD93D; }
.actions .secondary { background:#666; color:#fff; }
.actions .secondary:hover { background:#888; }
.contact_info { background:#333; padding:15px; border-radius:8px; margin:20px 0; font-size:14px; }
.preorder_info { background:#e2136e; color:#fff; padding:20px; border-radius:10px; margin:20px 0; }
.payment_summary { background:#2a2a2a; padding:15px; border-radius:8px; margin:15px 0; }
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
        <li><a href="home.php">Home</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<div class="success_container">
    
    <?php if($payment_processed): ?>
        
        
        <h1 class="payment_success">Payment Successful!</h1>
        <p>Thank you for your order! Your payment has been processed successfully.</p>
    <?php else: ?>
        
        
        <h1 class="order_success"><?php echo $is_preorder_remaining ? 'Pre-Order Complete!' : 'Order Placed Successfully!'; ?></h1>
        <?php if($is_preorder_remaining): ?>
            <p>Your custom keyring order is now complete and will be processed for delivery.</p>
        <?php else: ?>
            <p>Thank you for your order! Your order has been placed and will be processed now.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if($is_preorder_remaining): ?>
    <div class="preorder_info">
        <h3>Pre-Order Summary</h3>
        <div class="payment_summary">
            <div class="detail_row">
                <span> Advance Paid (BKASH):</span>
                <span><?php echo number_format($advance_paid, 2); ?> ৳</span>
            </div>
            <div class="detail_row" style="font-size:12px; color:#ddd;">
                <span>Advance Transaction ID:</span>
                <span><?php echo htmlspecialchars($advance_transaction_id); ?></span>
            </div>
            <div class="detail_row" style="border-top:1px solid #555; padding-top:10px; font-weight:bold;">
                <span> Cash on Delivery:</span>
                <span><?php echo number_format($total_amount, 2); ?> ৳</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="order_details">
        <div class="detail_row">
            <span class="detail_label"><?php echo $payment_processed ? 'Transaction ID:' : 'Order Reference:'; ?></span>
            <span><?php echo htmlspecialchars($transaction_id); ?></span>
        </div>
        <div class="detail_row">
            <span class="detail_label">Payment Method:</span>
            <span><?php echo $payment_type === 'cash' ? 'Cash on Delivery' : 'Mobile Banking'; ?></span>
        </div>
        <div class="detail_row">
            <span class="detail_label">Customer:</span>
            <span><?php echo htmlspecialchars($customer_name); ?></span>
        </div>
        <div class="detail_row">
            <span class="detail_label">Delivery Address:</span>
            <span><?php echo htmlspecialchars($delivery_address); ?></span>
        </div>
        <div class="detail_row">
            <span class="detail_label"><?php echo $payment_processed ? 'Amount Paid:' : ($payment_type === 'cash' ? 'Amount Due:' : 'Remaining Amount:'); ?></span>
            <span><?php echo number_format($total_amount, 2); ?> ৳</span>
        </div>
        <div class="detail_row">
            <span class="detail_label">Date & Time:</span>
            <span><?php echo date('d M Y, h:i A'); ?></span>
        </div>
    </div>

    <div class="next_steps">
        <h3>What happens next?</h3>
        <ul>
            <?php if($is_preorder_remaining): ?>
                <li> Your custom keyring production is now complete</li>
                <li> Our delivery team will call you within 24 hours</li>
                <li> Delivery within 1-2 business days</li>
                <li> Pay remaining amount (<?php echo number_format($total_amount, 2); ?> ৳) on delivery</li>
            <?php elseif($payment_type === 'cash'): ?>
                <li> Our team will call you within 24 hours to confirm details</li>
                <li> Your order will be prepared for delivery</li>
                <li> Delivery within 2-3 business days</li>
                <li> Keep exact cash amount ready: <?php echo number_format($total_amount, 2); ?> ৳</li>
            <?php else: ?>
                <li> Payment confirmed and received</li>
                <li> Our team will call you within 24 hours to confirm details</li>
                <li> Your order will be prepared for delivery</li>
                <li> Delivery within 2-3 business days</li>
            <?php endif; ?>
            <li> We'll follow up for your feedback after delivery</li>
        </ul>
    </div>

    <div class="contact_info">
        <strong>Need help?</strong><br>
         Call us: 01754598338<br>
         Facebook: Keyring Weavers
    </div>

    <div class="actions">
        <a href="home.php">Continue Shopping</a>
        <a href="cart.php" class="secondary">View Cart</a>
    </div>

    <p style="margin-top:40px; color:#888; font-size:14px;">
        Order reference: ORD-<?php echo date('Ymd'); ?>-<?php echo substr(md5($username . time()), 0, 6); ?>
    </p>
</div>

</body>
</html>