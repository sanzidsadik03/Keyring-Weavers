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


if($is_admin) {
    header("Location: home.php");
    exit();
}


if(isset($_POST['remove_from_wishlist'])) {
    $product_id = intval($_POST['product_id']);
    mysqli_query($conn, "DELETE FROM wishlist WHERE c_user_name='$username' AND product_id=$product_id");
    echo "<script>alert('Product removed from wishlist!');</script>";
    header("Refresh:0");
}


if(isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity'] ?? 1);
    mysqli_query($conn, "INSERT INTO cart_items (c_user_name, product_id, qty) VALUES ('$username', $product_id, $quantity) 
                        ON DUPLICATE KEY UPDATE qty=qty+$quantity");
    echo "<script>alert('Product added to cart!');</script>";
    header("Refresh:0");
}


$sql = "SELECT w.id as wishlist_id, p.id, p.price, p.stock, p.image,
        COALESCE(rm.designs, cm.name, kh.type, 'Product') AS product_name,
        CASE 
            WHEN rm.id IS NOT NULL THEN 'Ready Made'
            WHEN cm.id IS NOT NULL THEN 'Custom Made'
            WHEN kh.id IS NOT NULL THEN 'Keyholder'
            ELSE 'Product'
        END as category
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        LEFT JOIN keychain kc ON p.id = kc.id
        LEFT JOIN keyholder kh ON p.id = kh.id
        LEFT JOIN ready_made rm ON p.id = rm.id
        LEFT JOIN custom_made cm ON p.id = cm.id
        WHERE w.c_user_name = '$username'
        ORDER BY w.id DESC";

$result = mysqli_query($conn, $sql);


$cart_count = 0;
$cart_count_result = mysqli_query($conn, "SELECT SUM(qty) as total_qty FROM cart_items WHERE c_user_name='$username'");
$cart_count_row = mysqli_fetch_assoc($cart_count_result);
$cart_count = $cart_count_row['total_qty'] ?? 0;


$wishlist_count_result = mysqli_query($conn, "SELECT COUNT(*) as total_items FROM wishlist WHERE c_user_name='$username'");
$wishlist_count_row = mysqli_fetch_assoc($wishlist_count_result);
$wishlist_count = $wishlist_count_row['total_items'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Wishlist - Keyring Weavers</title>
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

.wishlist-container { padding:40px 20px; max-width:1200px; margin:0 auto; }
.wishlist-header { text-align:center; margin-bottom:40px; }
.wishlist-header h1 { color:#FFCE1B; font-size:32px; margin-bottom:10px; }
.wishlist-header p { font-size:16px; color:#ccc; }

.wishlist-grid { display:flex; flex-wrap:wrap; gap:25px; justify-content:center; }
.wishlist-card { background:#1e1e1e; padding:20px; border-radius:12px; width:280px; text-align:center; transition:transform 0.2s; position:relative; }
.wishlist-card:hover { transform: scale(1.02); }
.wishlist-card img { width:100%; height:200px; object-fit:cover; border-radius:8px; background:#333; margin-bottom:15px; }
.wishlist-card h3 { margin:10px 0 8px 0; font-size:18px; color:#FFCE1B; }
.wishlist-card .price { font-size:20px; color:#4CAF50; margin:8px 0; font-weight:bold; }
.wishlist-card .stock { margin:8px 0; font-size:14px; color:#ccc; }
.wishlist-card .category { margin:8px 0; font-size:14px; color:#FFCE1B; background:#333; padding:4px 8px; border-radius:4px; display:inline-block; }

.quantity-selector { margin:15px 0; }
.quantity-selector label { display:block; margin-bottom:5px; font-size:14px; }
.quantity-selector input { width:60px; padding:6px; border:1px solid #333; border-radius:4px; background:#333; color:#eee; text-align:center; }

.wishlist-actions { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; margin-top:15px; }
.wishlist-btn { padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; transition:0.3s; text-decoration:none; display:inline-block; text-align:center; }
.add-to-cart-btn { background:#4CAF50; color:white; }
.add-to-cart-btn:hover { background:#45a049; }
.remove-btn { background:#e74c3c; color:white; }
.remove-btn:hover { background:#c0392b; }
.view-details-btn { background:#FFCE1B; color:#121212; }
.view-details-btn:hover { background:#FFD93D; }

.remove-wishlist-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: #e74c3c;
    border: none;
    color: white;
    font-size: 16px;
    cursor: pointer;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.3s;
}
.remove-wishlist-btn:hover {
    background: #c0392b;
    transform: scale(1.1);
}

.empty-wishlist { text-align:center; padding:60px 20px; }
.empty-wishlist h2 { color:#FFCE1B; margin-bottom:20px; }
.empty-wishlist p { color:#ccc; margin-bottom:30px; }
.empty-wishlist a { background:#FFCE1B; color:#121212; padding:12px 24px; border-radius:8px; text-decoration:none; font-weight:bold; transition:0.3s; }
.empty-wishlist a:hover { background:#FFD93D; }

.back-link { display:inline-block; margin-bottom:20px; color:#FFCE1B; text-decoration:none; font-weight:bold; padding:8px 16px; border:1px solid #FFCE1B; border-radius:6px; transition:0.3s; }
.back-link:hover { background:#FFCE1B; color:#121212; }

.contact_box { position:fixed; bottom:20px; right:20px; background:#1e1e1e; padding:15px 20px; border-radius:10px; display:flex; flex-direction:column; align-items:flex-end; box-shadow:0 2px 10px rgba(0,0,0,0.5); }
.contact_box a { color:#FFCE1B; text-decoration:none; margin:5px 0; display:flex; align-items:center; font-weight:bold; transition:0.3s; }
.contact_box a:hover { color:#FFD93D; }
.contact_box a img { height:20px; width:20px; margin-right:8px; }

@media(max-width:768px){ 
    .wishlist-card { width:45%; }
    .nav_link li { margin-left:15px; } 
    header .logo .motto { font-size:12px; }
    .wishlist-header h1 { font-size:28px; }
}
@media(max-width:480px){ 
    .wishlist-card { width:90%; }
    .nav_link li { display:block; margin:8px 0; }
    .wishlist-actions { flex-direction:column; }
    .wishlist-btn { width:100%; margin:2px 0; }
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
        <li><a href="customise.php">Custom Order</a></li>
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
        <li><a href="cart.php">Cart(<span class="cart_count"><?php echo $cart_count; ?></span>)</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<main>
<div class="wishlist-container">
    <a href="home.php" class="back-link">← Back to Home</a>
    
    <div class="wishlist-header">
        <h1>My Wishlist</h1>
        <p><?php echo $wishlist_count; ?> item<?php echo $wishlist_count != 1 ? 's' : ''; ?> in your wishlist</p>
    </div>

    <?php if(mysqli_num_rows($result) > 0): ?>
        <div class="wishlist-grid">
            <?php while($row = mysqli_fetch_assoc($result)): ?>
                <div class="wishlist-card">
                    <form method="POST" style="position: absolute; top: 15px; right: 15px; margin: 0;">
                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="remove_from_wishlist" onclick="return confirm('Remove this item from wishlist?')" class="remove-wishlist-btn" title="Remove from wishlist">
                            ×
                        </button>
                    </form>
                    
                    <img src="images/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['product_name']); ?>" />
                    <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>
                    <div class="price"><?php echo number_format($row['price'], 2); ?> ৳</div>
                    <div class="stock">Stock: <?php echo $row['stock']; ?> available</div>
                    <div class="category"><?php echo $row['category']; ?></div>
                    
                    <form method="POST">
                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                        <div class="quantity-selector">
                            <label for="quantity_<?php echo $row['id']; ?>">Quantity:</label>
                            <input type="number" name="quantity" id="quantity_<?php echo $row['id']; ?>" value="1" min="1" max="<?php echo $row['stock']; ?>">
                        </div>
                        
                        <div class="wishlist-actions">
                            <button type="submit" name="add_to_cart" class="wishlist-btn add-to-cart-btn">Add to Cart</button>
                            <a href="product.php?id=<?php echo $row['id']; ?>" class="wishlist-btn view-details-btn">View Details</a>
                        </div>
                    </form>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-wishlist">
            <h2>Your wishlist is empty</h2>
            <p>Discover amazing products and add them to your wishlist!</p>
            <a href="home.php">Browse Products</a>
        </div>
    <?php endif; ?>
</div>
</main>

<div class="contact_box">
    <a href="tel:01754598338"><img src="images/phn.png" alt="Phone">01754598338</a>
    <a href="https://www.facebook.com/share/19PoSeTo3N/" target="_blank"><img src="images/fbb.png" alt="Facebook">Facebook</a>
</div>

</body>
</html>