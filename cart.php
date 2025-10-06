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

if(isset($_POST['update_qty'])){
    $product_id = intval($_POST['product_id']);
    $qty = intval($_POST['qty']);
    if($qty > 0){
        mysqli_query($conn, "UPDATE cart_items SET qty=$qty WHERE c_user_name='$username' AND product_id=$product_id");
    }
    echo "<script>window.location='cart.php';</script>";
}


if(isset($_POST['remove_from_cart'])){
    $product_id = intval($_POST['remove_product_id']);
    mysqli_query($conn, "DELETE FROM cart_items WHERE c_user_name='$username' AND product_id=$product_id");
    echo "<script>window.location='cart.php';</script>";
}


$sql = "SELECT ci.product_id, ci.qty, p.price, p.image,
        CASE 
            WHEN rm.id IS NOT NULL THEN rm.designs
            WHEN cm.id IS NOT NULL THEN cm.name
            WHEN kh.id IS NOT NULL THEN kh.type
            WHEN kc.id IS NOT NULL THEN 'Keychain'
            ELSE 'Product'
        END as product_name
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        LEFT JOIN keychain kc ON p.id = kc.id
        LEFT JOIN keyholder kh ON p.id = kh.id
        LEFT JOIN ready_made rm ON p.id = rm.id
        LEFT JOIN custom_made cm ON p.id = cm.id
        WHERE ci.c_user_name='$username'";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Cart</title>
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

.cart_container {
    padding:40px 20px;
    max-width:900px;
    margin:0 auto;
}
.cart_table {
    width:100%;
    border-collapse: collapse;
}
.cart_table th, .cart_table td {
    padding:10px;
    border-bottom:1px solid #444;
    text-align:center;
}
.cart_table img { width:80px; height:80px; object-fit:cover; border-radius:8px; }
input[type=number] { width:60px; padding:5px; border-radius:5px; border:none; text-align:center; }
button { padding:8px 12px; border-radius:5px; border:none; cursor:pointer; }
.update_btn { background:#FFCE1B; color:#121212; }
.update_btn:hover { background:#FFD93D; }
.remove_btn { background:#e74c3c; color:#fff; }
.remove_btn:hover { background:#ff5656; }

/* Billing Address Box */
.billing_box {
    background:#1e1e1e;
    padding:25px 30px;
    border-radius:12px;
    margin-top:30px;
    max-width:500px;
    margin-left:auto;
    margin-right:auto;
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
}
.billing_box button:hover { background:#FFD93D; }

/* Responsive */
@media(max-width:768px){
    .cart_table img { width:60px; height:60px; }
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
        <img src="images/keyringlogoo.jpg" alt="Logo">
        <div class="motto">Let Our Keyrings Match Your Vibe</div>
    </div>
    <ul class="nav_link">
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
        <li><a href="home.php">Continue Shopping</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<div class="cart_container">
<h2 style="text-align:center;">Your Cart</h2>

<?php if(mysqli_num_rows($result) > 0): ?>
<table class="cart_table">
    <tr>
        <th>Image</th>
        <th>Name</th>
        <th>Price</th>
        <th>Quantity</th>
        <th>Subtotal</th>
        <th>Action</th>
    </tr>
    <?php 
    $total = 0;
    while($row = mysqli_fetch_assoc($result)):
        $subtotal = $row['price'] * $row['qty'];
        $total += $subtotal;
    ?>
    <tr>
        <td><img src="images/<?php echo htmlspecialchars($row['image']); ?>" alt=""></td>
        <td><?php echo htmlspecialchars($row['product_name']); ?></td>
        <td><?php echo number_format($row['price'],2); ?> ৳</td>
        <td>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                <input type="number" name="qty" value="<?php echo $row['qty']; ?>" min="1">
                <button type="submit" name="update_qty" class="update_btn">Update</button>
            </form>
        </td>
        <td><?php echo number_format($subtotal,2); ?> ৳</td>
        <td>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="remove_product_id" value="<?php echo $row['product_id']; ?>">
                <button type="submit" name="remove_from_cart" class="remove_btn">Remove</button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
    <tr>
        <td colspan="4" style="text-align:right; font-weight:bold;">Total:</td>
        <td colspan="2" style="font-weight:bold;"><?php echo number_format($total,2); ?> ৳</td>
    </tr>
</table>

<div class="billing_box">
    <h3>Billing Address</h3>
    <form method="POST" action="checkout.php">
        <label>Name:</label>
        <input type="text" name="name" required>
        <label>Phone:</label>
        <input type="text" name="phone" required>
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
        <label>Payment Method:</label>
        <select name="payment_type" required>
            <option value="cash">Cash on Delivery</option>
            <option value="mobile_banking">Mobile Banking</option>
        </select>
        <button type="submit" name="checkout">Proceed to Checkout</button>
    </form>
</div>

<?php else: ?>
<p style="text-align:center; margin-top:20px;">Your cart is empty! Add products first.</p>
<?php endif; ?>
</div>

<?php if(!$is_admin && $wishlist_count > 0): ?>
<a href="wishlist.php" class="wishlist-nav-btn">
    ♥ Wishlist
    <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
</a>
<?php endif; ?>
</body>
</html>