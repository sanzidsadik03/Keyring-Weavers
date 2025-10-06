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

if(isset($_POST['start_preorder']) && isset($_POST['cart_total'])) {
    $cart_total = floatval($_POST['cart_total']);
    $advance_amount = $cart_total * 0.5; 
    
    $_SESSION['preorder_data'] = json_encode([
        'cart_total' => $cart_total,
        'advance_amount' => $advance_amount,
        'remaining_amount' => $cart_total - $advance_amount,
        'status' => 'initiated'
    ]);
} elseif(!isset($_SESSION['preorder_data'])) {
    header("Location: cart.php");
    exit();
}

$preorder_data = json_decode($_SESSION['preorder_data'], true);
$cart_total = $preorder_data['cart_total'];
$advance_amount = $preorder_data['advance_amount'];
$remaining_amount = $preorder_data['remaining_amount'];

if(isset($_POST['submit_preorder_details'])) {
    $item_type = $_POST['item_type'];
    $custom_text = trim($_POST['custom_text']);
    $design_preference = $_POST['design_preference'];
    $quantity = intval($_POST['quantity']);
    $special_instructions = trim($_POST['special_instructions']);
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    
    $preorder_data['item_details'] = [
        'type' => $item_type,
        'custom_text' => $custom_text,
        'design' => $design_preference,
        'quantity' => $quantity,
        'instructions' => $special_instructions,
        'customer_name' => $customer_name,
        'customer_phone' => $customer_phone
    ];
    $preorder_data['status'] = 'details_submitted';
    
    $_SESSION['preorder_data'] = json_encode($preorder_data);
}

if(isset($_POST['process_preorder_payment'])) {
    $bkash_number = trim($_POST['bkash_number']);
    $transaction_id = trim($_POST['transaction_id']);
    
    if(empty($bkash_number) || empty($transaction_id)) {
        $error_message = "Please provide BKASH number and transaction ID.";
    } else {
        $payment_id_result = mysqli_query($conn, "SELECT MAX(id) as max_id FROM payment");
        $payment_row = mysqli_fetch_assoc($payment_id_result);
        $payment_id = ($payment_row['max_id'] ?? 0) + 1;
        
        $payment_sql = "INSERT INTO payment (id, type) VALUES ($payment_id, 'mobile_banking')";
        mysqli_query($conn, $payment_sql);
        
        $order_sql = "INSERT INTO orders (cart_id, p_id, c_user_name) VALUES ({$preorder_data['cart_id']}, $payment_id, '$username')";
        mysqli_query($conn, $order_sql);
        
        $_SESSION['checkout_data'] = json_encode([
            'payment_id' => $payment_id + 1,
            'cart_id' => $preorder_data['cart_id'],
            'total_amount' => $remaining_amount,
            'payment_type' => 'cash',
            'customer_name' => $preorder_data['item_details']['customer_name'],
            'customer_phone' => $preorder_data['item_details']['customer_phone'],
            'delivery_address' => "Pre-order remaining payment",
            'is_preorder_remaining' => true,
            'advance_paid' => $advance_amount,
            'advance_transaction_id' => $transaction_id
        ]);
        
        unset($_SESSION['preorder_data']);
        
        header("Location: checkout.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Pre-Order Payment - Keyring Weavers</title>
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

.container { max-width:800px; margin:0 auto; background:#1e1e1e; padding:30px; border-radius:15px; }
h1 { color:#FFCE1B; margin:0 0 20px 0; text-align:center; }
.preorder_badge { background:#e2136e; color:#fff; padding:8px 15px; border-radius:20px; font-size:14px; display:inline-block; margin:10px 0; }
.amount_summary { background:#333; padding:20px; border-radius:10px; margin:20px 0; }
.amount_row { display:flex; justify-content:space-between; margin:10px 0; }
.amount_row.advance { color:#e2136e; font-weight:bold; font-size:18px; border-top:2px solid #555; padding-top:10px; }

.form_section { background:#333; padding:25px; border-radius:10px; margin:20px 0; }
.form_section h3 { color:#FFCE1B; margin-top:0; }
.form_group { margin:15px 0; }
.form_group label { display:block; margin-bottom:8px; font-weight:bold; }
.form_group input, .form_group select, .form_group textarea { 
    width:100%; padding:10px; background:#222; border:1px solid #555; 
    color:#fff; border-radius:5px; box-sizing:border-box; 
}
.form_group textarea { height:80px; resize:vertical; }
.form_grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:15px; }

button { padding:12px 24px; background:#FFCE1B; color:#121212; border:none; 
         border-radius:5px; cursor:pointer; font-size:16px; width:100%; margin:10px 0; font-weight:bold; }
button:hover { background:#FFD93D; }
.preorder_btn { background:#e2136e; color:#fff; }
.preorder_btn:hover { background:#d1125e; }

.bkash_info { background:#e2136e; color:#fff; padding:20px; border-radius:8px; margin:15px 0; }
.error { background:#e74c3c; padding:10px; border-radius:5px; margin:10px 0; }
.timeline { background:#444; padding:20px; border-radius:8px; margin:20px 0; }
.timeline h4 { color:#FFCE1B; margin-top:0; }
.timeline_step { margin:10px 0; padding-left:25px; position:relative; }
.timeline_step:before { content:'✓'; position:absolute; left:0; color:#27ae60; font-weight:bold; }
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
    <h1>Pre-Order Custom Items</h1>
    <div class="preorder_badge">Custom PRE-ORDER - 50% ADVANCE</div>

    <div class="amount_summary">
        <div class="amount_row">
            <span>Total Estimated Cost:</span>
            <span><?php echo number_format($cart_total, 2); ?> ৳</span>
        </div>
        <div class="amount_row advance">
            <span>Advance Payment (50%):</span>
            <span><?php echo number_format($advance_amount, 2); ?> ৳</span>
        </div>
        <div class="amount_row">
            <span>Balance on Delivery:</span>
            <span><?php echo number_format($remaining_amount, 2); ?> ৳</span>
        </div>
    </div>

    <?php if(isset($error_message)): ?>
        <div class="error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <?php if(!isset($preorder_data['status']) || $preorder_data['status'] == 'initiated'): ?>
    <div class="form_section">
        <h3>Custom Item Details</h3>
        <form method="POST">
            <div class="form_grid">
                <div class="form_group">
                    <label>Item Type:</label>
                    <select name="item_type" required>
                        <option value="">Select Item Type</option>
                        <option value="keychain">Custom Keychain</option>
                        <option value="keyholder">Custom Keyholder</option>
                        <option value="combo">Keychain + Keyholder Set</option>
                    </select>
                </div>
                <div class="form_group">
                    <label>Quantity:</label>
                    <input type="number" name="quantity" value="1" min="1" max="50" required>
                </div>
            </div>
            
            <div class="form_group">
                <label>Custom Text/Name to Print:</label>
                <input type="text" name="custom_text" placeholder="Enter custom text (e.g., name, quote)" maxlength="50">
            </div>
            
            <div class="form_group">
                <label>Design Preference:</label>
                <select name="design_preference" required>
                    <option value="">Select Design Style</option>
                    <option value="minimalist">Minimalist</option>
                    <option value="colorful">Colorful/Vibrant</option>
                    <option value="vintage">Vintage Style</option>
                    <option value="modern">Modern/Trendy</option>
                    <option value="custom">I'll provide my own design</option>
                </select>
            </div>
            
            <div class="form_grid">
                <div class="form_group">
                    <label>Your Name:</label>
                    <input type="text" name="customer_name" required>
                </div>
                <div class="form_group">
                    <label>Phone Number:</label>
                    <input type="text" name="customer_phone" placeholder="01XXXXXXXXX" required>
                </div>
            </div>
            
            <div class="form_group">
                <label>Special Instructions:</label>
                <textarea name="special_instructions" placeholder="Any specific requirements, colors, design ideas, etc."></textarea>
            </div>
            
            <button type="submit" name="submit_preorder_details" class="preorder_btn">
                Continue to Payment
            </button>
        </form>
    </div>
    
    <?php elseif($preorder_data['status'] == 'custom_order_initiated'): ?>
    <div class="form_section">
        <h3>Custom Order Summary</h3>
        <div style="background:#222; padding:15px; border-radius:8px; margin-bottom:20px;">
            <p><strong>Item:</strong> Personalized Keychain</p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($preorder_data['item_details']['customer_name']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($preorder_data['item_details']['customer_phone']); ?></p>
            <p><strong>Blood Group:</strong> <?php echo htmlspecialchars($preorder_data['item_details']['blood_group']); ?></p>
            <p><strong>Quantity:</strong> <?php echo $preorder_data['item_details']['quantity']; ?></p>
            <p><strong>Total Amount:</strong> <?php echo number_format($cart_total, 2); ?> ৳</p>
        </div>
        
        <div class="bkash_info">
            <h4>BKASH Payment Instructions:</h4>
            <p>1. Open your BKASH app</p>
            <p>2. Send Money to: <strong>01754598338</strong></p>
            <p>3. Amount: <strong><?php echo number_format($advance_amount, 2); ?> BDT</strong></p>
            <p>4. Reference: <strong>CUSTOM-<?php echo time(); ?></strong></p>
            <p>5. Enter transaction details below</p>
        </div>
        
        <form method="POST">
            <div class="form_group">
                <label>Your BKASH Number:</label>
                <input type="text" name="bkash_number" placeholder="01XXXXXXXXX" required>
            </div>
            
            <div class="form_group">
                <label>Transaction ID (TrxID):</label>
                <input type="text" name="transaction_id" placeholder="Enter TrxID from BKASH SMS" required>
            </div>
            
            <button type="submit" name="process_preorder_payment" class="preorder_btn">
                Complete Advance Payment (<?php echo number_format($advance_amount, 2); ?> BDT)
            </button>
        </form>
        
        <div style="background:#444; padding:15px; border-radius:8px; margin-top:20px;">
            <h4 style="color:#FFCE1B; margin-top:0;">Next Step:</h4>
            <p>After completing advance payment, you'll be redirected to confirm cash-on-delivery for the remaining amount (<?php echo number_format($remaining_amount, 2); ?> ৳).</p>
        </div>
    </div>

    <?php elseif($preorder_data['status'] == 'details_submitted'): ?>
    <div class="form_section">
        <h3>Complete Advance Payment</h3>
        <p style="margin-bottom:20px;">Pay 50% advance now via BKASH. Remaining amount will be collected on delivery.</p>
        
        <div class="bkash_info">
            <h4>BKASH Payment Instructions:</h4>
            <p>1. Open your BKASH app</p>
            <p>2. Send Money to: <strong>01754598338</strong></p>
            <p>3. Amount: <strong><?php echo number_format($advance_amount, 2); ?> ৳</strong></p>
            <p>4. Reference: <strong>PREORDER-<?php echo time(); ?></strong></p>
            <p>5. Enter transaction details below</p>
        </div>
        
        <form method="POST">
            <div class="form_group">
                <label>Your BKASH Number:</label>
                <input type="text" name="bkash_number" placeholder="01XXXXXXXXX" required>
            </div>
            
            <div class="form_group">
                <label>Transaction ID (TrxID):</label>
                <input type="text" name="transaction_id" placeholder="Enter TrxID from BKASH SMS" required>
            </div>
            
            <button type="submit" name="process_preorder_payment" class="preorder_btn">
                Complete Payment (<?php echo number_format($advance_amount, 2); ?> ৳)
            </button>
        </form>
        
        <div style="background:#444; padding:15px; border-radius:8px; margin-top:20px;">
            <h4 style="color:#FFCE1B; margin-top:0;">Next Step:</h4>
            <p>After completing advance payment, you'll be redirected to confirm cash-on-delivery for the remaining amount (<?php echo number_format($remaining_amount, 2); ?> ৳).</p>
        </div>
    </div>
    
    <div class="form_section">
        <h3>Your Order Summary</h3>
        <div style="background:#222; padding:15px; border-radius:8px;">
            <p><strong>Item:</strong> <?php echo ucfirst($preorder_data['item_details']['type']); ?></p>
            <p><strong>Quantity:</strong> <?php echo $preorder_data['item_details']['quantity']; ?></p>
            <p><strong>Custom Text:</strong> <?php echo htmlspecialchars($preorder_data['item_details']['custom_text']); ?></p>
            <p><strong>Design:</strong> <?php echo ucfirst($preorder_data['item_details']['design']); ?></p>
            <?php if(!empty($preorder_data['item_details']['instructions'])): ?>
            <p><strong>Instructions:</strong> <?php echo nl2br(htmlspecialchars($preorder_data['item_details']['instructions'])); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="timeline">
        <h4>Production Timeline</h4>
        <div class="timeline_step">Advance payment confirmation (Today)</div>
        <div class="timeline_step">Design review & approval (1-2 days)</div>
        <div class="timeline_step">Custom production begins (Day 3)</div>
        <div class="timeline_step">Quality check & finishing (Day 6-7)</div>
        <div class="timeline_step">Ready for delivery (Day 7-10)</div>
    </div>

</div>

</body>
</html>