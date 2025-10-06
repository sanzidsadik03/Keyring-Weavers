<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once('DBconnect.php');

if(!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'];
$message = '';

$is_admin = false;
$admin_check = mysqli_query($conn, "SELECT * FROM admin WHERE user_name='$username'");
if(mysqli_num_rows($admin_check) > 0) {
    $is_admin = true;
}


$wishlist_count = 0;
if(!$is_admin) {
    $wishlist_count_result = mysqli_query($conn, "SELECT COUNT(*) as total_items FROM wishlist WHERE c_user_name='$username'");
    $wishlist_count_row = mysqli_fetch_assoc($wishlist_count_result);
    $wishlist_count = $wishlist_count_row['total_items'] ?? 0;
}
if(isset($_POST['submit_custom'])) {
    $custom_name = mysqli_real_escape_string($conn, $_POST['custom_name']);
    $custom_phone = mysqli_real_escape_string($conn, $_POST['custom_phone']);
    $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group']);
    $quantity = intval($_POST['quantity']);
    
    
    $custom_price = 200; 
    $total_price = $custom_price * $quantity;
    $advance_amount = $total_price * 0.5; 
    
    
    $keychain_id_result = mysqli_query($conn, "SELECT MAX(id) as max_id FROM keychain");
    $keychain_row = mysqli_fetch_assoc($keychain_id_result);
    $keychain_id = ($keychain_row['max_id'] ?? 0) + 1;
    
    
    $keychain_sql = "INSERT INTO keychain (id) VALUES ($keychain_id)";
    mysqli_query($conn, $keychain_sql);
    
    
    $custom_made_sql = "INSERT INTO custom_made (id, name, phn, blood_grp) VALUES ($keychain_id, '$custom_name', '$custom_phone', '$blood_group')";
    mysqli_query($conn, $custom_made_sql);
    
    
    $cart_id_result = mysqli_query($conn, "SELECT MAX(cart_id) as max_cart_id FROM cart");
    $cart_id_row = mysqli_fetch_assoc($cart_id_result);
    $cart_id = ($cart_id_row['max_cart_id'] ?? 0) + 1;
    
    
    $cart_sql = "INSERT INTO cart (cart_id, qty, city, address, amount) VALUES ($cart_id, $quantity, NULL, NULL, $total_price)";
    mysqli_query($conn, $cart_sql);
   
    $_SESSION['preorder_data'] = json_encode([
        'cart_total' => $total_price,
        'advance_amount' => $advance_amount,
        'remaining_amount' => $total_price - $advance_amount,
        'status' => 'custom_order_initiated',
        'cart_id' => $cart_id,
        'keychain_id' => $keychain_id, 
        'item_details' => [
            'type' => 'custom_keychain',
            'custom_text' => $custom_name,
            'design' => 'personalized',
            'quantity' => $quantity,
            'instructions' => "Custom keyring with name: $custom_name, Phone: $custom_phone, Blood Group: $blood_group",
            'customer_name' => $custom_name,
            'customer_phone' => $custom_phone,
            'blood_group' => $blood_group
        ]
    ]);
    
   
    header("Location: Preorder_payment.php");
    exit();
}

$cart_count_result = mysqli_query($conn, "SELECT SUM(qty) as total_qty FROM cart_items WHERE c_user_name='$username'");
$cart_count_row = mysqli_fetch_assoc($cart_count_result);
$cart_count = $cart_count_row['total_qty'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Keyring Weavers - Custom Order</title>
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

.nav_link { 
    list-style:none; 
    margin:0; 
    padding:0; 
}

.nav_link li { 
    display:inline-block; 
    margin-left:25px; 
    vertical-align:middle; 
}

.nav_link a { 
    color:#FFCE1B; 
    text-decoration:none; 
    font-weight:bold; 
    transition:0.3s; 
}

.nav_link a:hover { 
    color:#FFD93D; 
}

.customize-container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 20px;
}

.customize-header {
    text-align: center;
    margin-bottom: 40px;
}

.customize-header h1 {
    color: #FFCE1B;
    font-size: 2.5em;
    margin-bottom: 10px;
}

.customize-header p {
    color: #ccc;
    font-size: 1.2em;
}

.price-info {
    background: #e2136e;
    color: #fff;
    padding: 15px;
    border-radius: 10px;
    text-align: center;
    margin: 20px 0;
    font-weight: bold;
}

.customize-form {
    background: #1e1e1e;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    color: #FFCE1B;
    font-weight: bold;
    margin-bottom: 8px;
    font-size: 1.1em;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #333;
    border-radius: 8px;
    background: #2a2a2a;
    color: #eee;
    font-size: 16px;
    transition: border-color 0.3s;
    box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #FFCE1B;
}

.form-group textarea {
    height: 80px;
    resize: vertical;
}

.color-options {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: 10px;
}

.color-option {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 3px solid #333;
    cursor: pointer;
    transition: transform 0.2s;
}

.color-option:hover {
    transform: scale(1.1);
}

.color-option.selected {
    border-color: #FFCE1B;
    transform: scale(1.1);
}


.submit-btn {
    background: linear-gradient(45deg, #e2136e, #d1125e);
    color: #fff;
    padding: 15px 40px;
    border: none;
    border-radius: 25px;
    font-size: 1.2em;
    font-weight: bold;
    cursor: pointer;
    transition: transform 0.3s;
    width: 100%;
    margin-top: 30px;
}

.submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(226, 19, 110, 0.3);
}

.message {
    background: #2a2a2a;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
    color: #FFCE1B;
    font-weight: bold;
}

.contact_box { 
    position:fixed; 
    bottom:20px; 
    left:20px; 
    background:#1e1e1e; 
    padding:15px 20px; 
    border-radius:10px; 
    display:flex; 
    flex-direction:column; 
    align-items:flex-end; 
    box-shadow:0 2px 10px rgba(0,0,0,0.5); 
}

.contact_box a { 
    color:#FFCE1B; 
    text-decoration:none; 
    margin:5px 0; 
    display:flex; 
    align-items:center; 
    font-weight:bold; 
    transition:0.3s; 
}

.contact_box a:hover { 
    color:#FFD93D; 
}

.contact_box a img { 
    height:20px; 
    width:20px; 
    margin-right:8px; 
}

@media(max-width:768px) {
    .form-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .customize-form {
        padding: 20px;
    }
    
    .customize-header h1 {
        font-size: 2em;
    }
}

@media(max-width:480px) {
    .customize-container {
        margin: 20px auto;
        padding: 10px;
    }
    
    .customize-form {
        padding: 15px;
    }
}
/* Wishlist navigation button */
.wishlist-nav-btn {
    position: fixed;
    bottom: 80px;
    right: 20px;
    background: #FFCE1B;
    color: #121212;
    padding: 12px 20px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.5);
    transition: 0.3s;
}
.wishlist-nav-btn:hover {
    background: #FFD93D;
    transform: translateY(-2px);
}
.wishlist-count {
    background: #e74c3c;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 12px;
    min-width: 18px;
    text-align: center;
}

</style>
</head>
<body>

<header>
    <div class="logo">
        <img src="images/keyringlogoo.jpg" alt="Keyring Weavers Logo">
        <div class="motto">Let Our Keyrings Match Your Vibe</div>
    </div>
    <ul class="nav_link">
        <li><a href="home.php">Home</a></li>
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
        <li><a href="cart.php">Cart(<span class="cart_count"><?php echo $cart_count; ?></span>)</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<main>
<div class="customize-container">
    <div class="customize-header">
        <h1>Custom Order</h1>
        <p>Create a personalized keyring with your name, phone number, and blood group</p>
        <div class="price-info">
            Fixed Price: 200 BDT per piece | Pay 50% Advance | Rest on Delivery
        </div>
        <div class="example-image">
            <img src="images/custom_template.jpg" alt="Custom Keyring Examples" style="max-width: 100%; height: auto; border-radius: 10px; margin-top: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
        </div>
    </div>

    <?php if($message): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>

    <form class="customize-form" method="POST" action="">
        <div class="form-grid">
            <div class="form-group">
                <label for="custom_name">Your Name *</label>
                <input type="text" id="custom_name" name="custom_name" required>
            </div>
            
            <div class="form-group">
                <label for="custom_phone">Phone Number *</label>
                <input type="tel" id="custom_phone" name="custom_phone" required>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="blood_group">Blood Group *</label>
                <select id="blood_group" name="blood_group" required>
                    <option value="">Select Blood Group</option>
                    <option value="A+">A+</option>
                    <option value="A-">A-</option>
                    <option value="B+">B+</option>
                    <option value="B-">B-</option>
                    <option value="AB+">AB+</option>
                    <option value="AB-">AB-</option>
                    <option value="O+">O+</option>
                    <option value="O-">O-</option>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" value="1" min="1" max="50" required>
            </div>
        </div>

        <button type="submit" name="submit_custom" class="submit-btn">
            Proceed to Payment
        </button>
    </form>
</div>
</main>

<div class="contact_box">
    <a href="tel:01754598338"><img src="images/phn.png" alt="Phone">01754598338</a>
    <a href="https://www.facebook.com/share/19PoSeTo3N/" target="_blank"><img src="images/fbb.png" alt="Facebook">Facebook</a>
</div>


<?php if(!$is_admin && $wishlist_count > 0): ?>
<a href="wishlist.php" class="wishlist-nav-btn">
    ♥ Wishlist
    <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
</a>
<?php endif; ?>

</body>
</html>