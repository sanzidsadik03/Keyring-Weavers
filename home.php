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

$is_admin = false;
$admin_check = mysqli_query($conn, "SELECT * FROM admin WHERE user_name='$username'");
if(mysqli_num_rows($admin_check) > 0) {
    $is_admin = true;
}


if(isset($_POST['add_to_cart']) && !$is_admin){
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity'] ?? 1);
    mysqli_query($conn, "INSERT INTO cart_items (c_user_name, product_id, qty) VALUES ('$username', $product_id, $quantity) 
                        ON DUPLICATE KEY UPDATE qty=qty+$quantity");
    echo "<script>alert('Product added to cart!');</script>";
    header("Refresh:0");
}


if(isset($_POST['toggle_wishlist']) && !$is_admin) {
    $product_id = intval($_POST['product_id']);
    
    
    $check_wishlist = mysqli_query($conn, "SELECT id FROM wishlist WHERE c_user_name='$username' AND product_id=$product_id");
    
    if(mysqli_num_rows($check_wishlist) > 0) {
        
        mysqli_query($conn, "DELETE FROM wishlist WHERE c_user_name='$username' AND product_id=$product_id");
        echo "<script>alert('Product removed from wishlist!');</script>";
    } else {
        
        mysqli_query($conn, "INSERT INTO wishlist (c_user_name, product_id) VALUES ('$username', $product_id)");
        echo "<script>alert('Product added to wishlist!');</script>";
    }
    header("Refresh:0");
}

$sql = "SELECT p.id, p.name, p.price, p.stock, p.image,
        CASE 
            WHEN rm.id IS NOT NULL THEN 'Ready Made'
            WHEN cm.id IS NOT NULL THEN 'Custom Made'
            WHEN kh.id IS NOT NULL THEN 'Keyholder'
            ELSE 'Product'
        END as category
        FROM products p
        LEFT JOIN keychain kc ON p.id = kc.id
        LEFT JOIN keyholder kh ON p.id = kh.id
        LEFT JOIN ready_made rm ON p.id = rm.id
        LEFT JOIN custom_made cm ON p.id = cm.id";

$result = mysqli_query($conn, $sql);


$wishlist_items = [];
if(!$is_admin) {
    $wishlist_result = mysqli_query($conn, "SELECT product_id FROM wishlist WHERE c_user_name='$username'");
    while($row = mysqli_fetch_assoc($wishlist_result)) {
        $wishlist_items[] = $row['product_id'];
    }
}

$cart_count = 0;
$wishlist_count = 0;
if(!$is_admin) {
    $cart_count_result = mysqli_query($conn, "SELECT SUM(qty) as total_qty FROM cart_items WHERE c_user_name='$username'");
    $cart_count_row = mysqli_fetch_assoc($cart_count_result);
    $cart_count = $cart_count_row['total_qty'] ?? 0;
    
    $wishlist_count_result = mysqli_query($conn, "SELECT COUNT(*) as total_items FROM wishlist WHERE c_user_name='$username'");
    $wishlist_count_row = mysqli_fetch_assoc($wishlist_count_result);
    $wishlist_count = $wishlist_count_row['total_items'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Keyring Weavers - Products</title>
<style>
body { margin:0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#121212; color:#eee; }
header { background:#1e1e1e; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; position:sticky; top:0; z-index:100; box-shadow:0 2px 5px rgba(0,0,0,0.5); }
header .logo { display:flex; align-items:center; }
header .logo img { height:50px; margin-right:15px; }
header .logo .motto { font-size:14px; color:#FFCE1B; letter-spacing:0.5px; }
.nav_link { list-style:none; margin:0; padding:0; }
.nav_link li { display:inline-block; margin-left:25px; vertical-align:middle; }
.nav_link a { color:#FFCE1B; text-decoration:none; font-weight:bold; transition:0.3s; }
.nav_link a:hover { color:#FFD93D; }

.products { padding:40px 20px; text-align:center; }
.product_grid { display:flex; flex-wrap:wrap; gap:25px; justify-content:center; }
.product_card { background:#1e1e1e; padding:20px; border-radius:12px; width:220px; text-align:center; transition:transform 0.2s; position:relative; }
.product_card:hover { transform: scale(1.05); }
.product_card img { width:100%; height:180px; object-fit:cover; border-radius:8px; background:#333; }
.product_card h3 { margin:10px 0 5px 0; font-size:16px; }
.product_card p { margin:5px 0; font-size:14px; }
.product_card button { padding:8px 12px; margin-top:8px; cursor:pointer; background:#FFCE1B; border:none; color:#121212; border-radius:6px; transition:0.3s; }
.product_card button:hover { background:#FFD93D; }

.contact_box { position:fixed; bottom:20px; left:20px; background:#1e1e1e; padding:15px 20px; border-radius:10px; display:flex; flex-direction:column; align-items:flex-end; box-shadow:0 2px 10px rgba(0,0,0,0.5); }
.contact_box a { color:#FFCE1B; text-decoration:none; margin:5px 0; display:flex; align-items:center; font-weight:bold; transition:0.3s; }
.contact_box a:hover { color:#FFD93D; }
.contact_box a img { height:20px; width:20px; margin-right:8px; }

.product_card .action-btn {
   display:inline-block;
   width:120px;
   padding:8px 0;
   background:#FFCE1B;
   color:#121212;
   text-decoration:none;
   border:none;
   border-radius:6px;
   font-weight:bold;
   cursor:pointer;
   transition:0.3s;
   text-align:center
}
.product_card .action-btn:hover {
  background:#FFD93D;
}

/* Wishlist heart button */
.wishlist-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    transition: 0.3s;
    z-index: 10;
}
.wishlist-btn.in-wishlist {
    color: #e74c3c;
}
.wishlist-btn:not(.in-wishlist) {
    color: #ccc;
}
.wishlist-btn:hover {
    transform: scale(1.2);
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

/* Quantity selector styling */
.quantity-form {
    display: flex;
    align-items: center;
    gap: 5px;
    margin: 8px 0;
    justify-content: center;
}

.quantity-label {
    font-size: 12px;
    color: #FFCE1B;
    font-weight: bold;
}

.quantity-input {
    width: 50px;
    padding: 4px;
    border: 1px solid #333;
    border-radius: 4px;
    background: #333;
    color: #eee;
    text-align: center;
    font-size: 12px;
}

@media(max-width:768px){ .product_card { width:45%; } .nav_link li { margin-left:15px; } header .logo .motto { font-size:12px; } }
@media(max-width:480px){ .product_card { width:90%; } .nav_link li { display:block; margin:8px 0; } }
</style>
</head>
<body>

<header>
    <div class="logo">
        <img src="images/keyringlogoo.jpg" alt="Keyring Weavers Logo">
        <div class="motto">Let Our Keyrings Match Your Vibe</div>
    </div>
    <ul class="nav_link">
        <?php if(!$is_admin): ?>
            <li><a href="customise.php">Custom Order</a></li>
        <?php endif; ?>
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?><?php echo $is_admin ? ' (Admin)' : ''; ?></li>
        <?php if(!$is_admin): ?>
            <li><a href="cart.php">Cart(<span class="cart_count"><?php echo $cart_count; ?></span>)</a></li>
        <?php endif; ?>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<main>
<section class="products">
<h2>Our Products</h2>
<div class="product_grid">
<?php if(mysqli_num_rows($result) > 0): ?>
    <?php while($row = mysqli_fetch_assoc($result)): ?>
        <div class="product_card">
            <?php if(!$is_admin): ?>
                <form method="POST" style="position: absolute; top: 15px; right: 15px; margin: 0;">
                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                    <button type="submit" name="toggle_wishlist" class="wishlist-btn <?php echo in_array($row['id'], $wishlist_items) ? 'in-wishlist' : ''; ?>">
                        ♥
                    </button>
                </form>
            <?php endif; ?>
            <img src="images/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" />
            <h3><?php echo htmlspecialchars($row['name']); ?></h3>
            <p>Price: <?php echo number_format($row['price'], 2); ?> ৳</p>
            <p>Stock: <?php echo $row['stock']; ?></p>
            <p>Category: <?php echo $row['category']; ?></p>
            
            <?php if(!$is_admin): ?>
                <form method="POST" class="quantity-form">
                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                    <label class="quantity-label" for="quantity_<?php echo $row['id']; ?>">Qty:</label>
                    <input type="number" name="quantity" id="quantity_<?php echo $row['id']; ?>" value="1" min="1" max="<?php echo $row['stock']; ?>" class="quantity-input">
                    <button type="submit" name="add_to_cart">Add to Cart</button>
                </form>
                <a href="product.php?id=<?php echo $row['id']; ?>#reviews" class="action-btn">Reviews</a>
            <?php else: ?>
                <a href="product.php?id=<?php echo $row['id']; ?>" class="action-btn">View Details</a>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>No products found.</p>
<?php endif; ?>
</div>
</section>
</main>


<?php if(!$is_admin && $wishlist_count > 0): ?>
<a href="wishlist.php" class="wishlist-nav-btn">
    ♥ Wishlist
    <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
</a>
<?php endif; ?>

<div class="contact_box">
    <a href="tel:01754598338"><img src="images/phn.png" alt="Phone">01754598338</a>
    <a href="https://www.facebook.com/share/19PoSeTo3N/" target="_blank"><img src="images/fbb.png" alt="Facebook">Facebook</a>
</div>

</body>
</html>