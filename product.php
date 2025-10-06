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


mysqli_query($conn, "CREATE TABLE IF NOT EXISTS product_reviews (
    id INT(11) NOT NULL AUTO_INCREMENT,
    product_id INT(11) NOT NULL,
    c_user_name VARCHAR(50) NOT NULL,
    rating TINYINT(1) NOT NULL,
    comments TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY pr_product_id (product_id),
    KEY pr_user_name (c_user_name),
    CONSTRAINT pr_product_fk FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT pr_customer_fk FOREIGN KEY (c_user_name) REFERENCES customer(user_name) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");


if(isset($_POST['submit_review']) && !$is_admin){
    $product_id = intval($_POST['product_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $rating = max(1, min(5, $rating));
    $comments = trim($_POST['comments'] ?? '');
    $safe_comments = mysqli_real_escape_string($conn, $comments);

    if($product_id > 0 && $rating >= 1 && $rating <= 5){
        mysqli_query($conn, "INSERT INTO product_reviews (product_id, c_user_name, rating, comments) VALUES ($product_id, '$username', $rating, '$safe_comments')");
        echo "<script>alert('Thank you for your review!');</script>";
        header("Location: product.php?id=".$product_id);
        exit();
    }
}


if(isset($_POST['delete_review']) && !$is_admin){
    $review_id = intval($_POST['review_id'] ?? 0);
    if($review_id > 0){
        $delete_query = mysqli_query($conn, "DELETE FROM product_reviews WHERE id = $review_id AND c_user_name = '$username'");
        if(mysqli_affected_rows($conn) > 0){
            echo "<script>alert('Review deleted successfully!');</script>";
        } else {
            echo "<script>alert('Error deleting review or you do not have permission.');</script>";
        }
    }
    header("Location: product.php?id=".intval($_POST['product_id']));
    exit();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;


$wishlist_items = [];
if(!$is_admin) {
    $wishlist_result = mysqli_query($conn, "SELECT product_id FROM wishlist WHERE c_user_name='$username'");
    while($row = mysqli_fetch_assoc($wishlist_result)) {
        $wishlist_items[] = $row['product_id'];
    }
}

if($product_id > 0) {
    $sql = "SELECT p.id, p.price, p.stock, p.image,
            COALESCE(rm.designs, cm.name, kh.type, 'Product') AS product_name,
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
            LEFT JOIN custom_made cm ON p.id = cm.id
            WHERE p.id = $product_id";
    
    $result = mysqli_query($conn, $sql);
    $product = mysqli_fetch_assoc($result);

    $rating_row = ['avg_rating' => null, 'total_reviews' => 0];
    $rating_res = mysqli_query($conn, "SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total_reviews FROM product_reviews WHERE product_id = $product_id");
    if($rating_res){
        $rating_row = mysqli_fetch_assoc($rating_res);
    }

    $reviews_result = mysqli_query($conn, "SELECT id, c_user_name, rating, comments, created_at FROM product_reviews WHERE product_id = $product_id ORDER BY created_at DESC LIMIT 10");
} else {
    $sql = "SELECT p.id, p.price, p.stock, p.image,
            COALESCE(rm.designs, cm.name, kh.type, 'Product') AS product_name,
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
<title><?php echo isset($product) ? htmlspecialchars($product['product_name']) . ' - ' : ''; ?>Keyring Weavers - Products</title>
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

/* Single Product View Styles */
.single_product { max-width:800px; margin:0 auto; padding:40px 20px; }
.product_detail { display:flex; gap:40px; background:#1e1e1e; padding:30px; border-radius:12px; position:relative; }
.product_image { flex:1; }
.product_image img { width:100%; height:400px; object-fit:cover; border-radius:8px; background:#333; }
.product_info { flex:1; padding:20px 0; }
.product_info h1 { font-size:28px; margin-bottom:15px; color:#FFCE1B; }
.product_info .price { font-size:24px; color:#4CAF50; margin:15px 0; }
.product_info .stock { font-size:16px; margin:10px 0; }
.product_info .category { font-size:16px; color:#FFCE1B; margin:10px 0; }
.quantity_selector { margin:20px 0; }
.quantity_selector label { display:block; margin-bottom:5px; }
.quantity_selector input { width:80px; padding:8px; border:1px solid #333; border-radius:4px; background:#333; color:#eee; text-align:center; }
.add_to_cart_btn { background:#FFCE1B; color:#121212; padding:12px 24px; border:none; border-radius:6px; font-size:16px; font-weight:bold; cursor:pointer; transition:0.3s; margin-top:15px; }
.add_to_cart_btn:hover { background:#FFD93D; }

.back_link { display:inline-block; margin-bottom:20px; color:#FFCE1B; text-decoration:none; font-weight:bold; }
.back_link:hover { color:#FFD93D; }

.contact_box { position:fixed; bottom:20px; left:20px; background:#1e1e1e; padding:15px 20px; border-radius:10px; display:flex; flex-direction:column; align-items:flex-end; box-shadow:0 2px 10px rgba(0,0,0,0.5); }
.contact_box a { color:#FFCE1B; text-decoration:none; margin:5px 0; display:flex; align-items:center; font-weight:bold; transition:0.3s; }
.contact_box a:hover { color:#FFD93D; }
.contact_box a img { height:20px; width:20px; margin-left:8px; }

/* Wishlist heart button */
.wishlist-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: none;
    border: none;
    font-size: 24px;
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

@media(max-width:768px){ 
    .product_card { width:45%; } 
    .nav_link li { margin-left:15px; } 
    header .logo .motto { font-size:12px; } 
    .product_detail { flex-direction:column; gap:20px; }
    .product_image img { height:300px; }
}
@media(max-width:480px){ 
    .product_card { width:90%; } 
    .nav_link li { display:block; margin:8px 0; } 
    .product_detail { padding:20px; }
    .product_info h1 { font-size:24px; }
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
        <li>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?><?php echo $is_admin ? ' (Admin)' : ''; ?></li>
        <?php if(!$is_admin): ?>
            <li><a href="cart.php">Cart(<span class="cart_count"><?php echo $cart_count; ?></span>)</a></li>
        <?php endif; ?>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<main>
<?php if(isset($product) && $product): ?>
    <section class="single_product">
        <a href="product.php" class="back_link">← Back to All Products</a>
        
        <div class="product_detail">
            <?php if(!$is_admin): ?>
                <form method="POST" style="position: absolute; top: 15px; right: 15px; margin: 0;">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <button type="submit" name="toggle_wishlist" class="wishlist-btn <?php echo in_array($product['id'], $wishlist_items) ? 'in-wishlist' : ''; ?>">
                        ♥
                    </button>
                </form>
            <?php endif; ?>
            <div class="product_image">
                <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" />
            </div>
            <div class="product_info">
                <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>
                <p class="price">Price: <?php echo number_format($product['price'], 2); ?> ৳</p>
                <p class="stock">Stock: <?php echo $product['stock']; ?> available</p>
                <p class="category">Category: <?php echo $product['category']; ?></p>
                
                <?php if(!$is_admin): ?>
                <form method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <div class="quantity_selector">
                        <label for="quantity">Quantity:</label>
                        <input type="number" name="quantity" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    </div>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" name="add_to_cart" class="add_to_cart_btn">Add to Cart</button>
                        <a href="#write-review" class="add_to_cart_btn" style="text-decoration:none; display:inline-block;">Write a Review</a>
                        <a href="#reviews" class="add_to_cart_btn" style="text-decoration:none; display:inline-block;">See Reviews</a>
                    </div>
                </form>
                <?php else: ?>
                <div style="margin-top:20px; padding:15px; background:#333; border-radius:8px;">
                    <p style="margin:0; color:#FFCE1B; font-weight:bold;">Admin View - Cart and Review functions disabled</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin-top:20px; background:#1e1e1e; padding:20px; border-radius:12px;">
            <h3 style="margin:0 0 10px 0;">Ratings</h3>
            <?php if(!empty($rating_row['total_reviews'])): ?>
                <p style="margin:0 0 8px 0;">Average Rating: <strong><?php echo $rating_row['avg_rating']; ?>/5</strong> (<?php echo $rating_row['total_reviews']; ?> reviews)</p>
            <?php else: ?>
                <p style="margin:0 0 8px 0;">No ratings yet.</p>
            <?php endif; ?>
        </div>

        <?php if(!$is_admin): ?>
        <div id="write-review" style="margin-top:20px; background:#1e1e1e; padding:20px; border-radius:12px;">
            <h3 style="margin:0 0 10px 0;">Write a Review</h3>
            <form method="POST">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <div style="margin:10px 0;">
                    <label for="rating">Rating (1-5):</label>
                    <input type="number" name="rating" id="rating" min="1" max="5" value="5" style="width:80px; padding:8px; border:1px solid #333; border-radius:4px; background:#333; color:#eee; text-align:center;">
                </div>
                <div style="margin:10px 0;">
                    <label for="comments">Comments:</label>
                    <textarea name="comments" id="comments" rows="4" style="width:100%; padding:10px; border:1px solid #333; border-radius:6px; background:#333; color:#eee;"></textarea>
                </div>
                <button type="submit" name="submit_review" class="add_to_cart_btn">Submit Review</button>
            </form>
        </div>
        <?php endif; ?>

        <div id="reviews" style="margin-top:20px; background:#1e1e1e; padding:20px; border-radius:12px;">
            <h3 style="margin:0 0 10px 0;">Recent Reviews</h3>
            <?php if(isset($reviews_result) && mysqli_num_rows($reviews_result) > 0): ?>
                <?php while($rev = mysqli_fetch_assoc($reviews_result)): ?>
                    <div style="padding:12px 0; border-bottom:1px solid #333;">
                        <div style="display:flex; justify-content:space-between;">
                            <strong><?php echo htmlspecialchars($rev['c_user_name']); ?></strong>
                            <div>
                                <span><?php echo date('M d, Y', strtotime($rev['created_at'])); ?></span>
                                <?php if(!$is_admin && $rev['c_user_name'] == $username): ?>
                                    <form method="POST" style="display:inline; margin-left:10px;">
                                        <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                        <button type="submit" name="delete_review" onclick="return confirm('Are you sure you want to delete your review?')" style="padding:4px 8px; background:#e74c3c; color:#fff; border:none; border-radius:4px; font-size:12px; cursor:pointer;">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="color:#FFCE1B; margin:4px 0;">Rating: <?php echo str_repeat('★', intval($rev['rating'])); ?><?php echo str_repeat('☆', 5 - intval($rev['rating'])); ?></div>
                        <?php if(!empty($rev['comments'])): ?>
                            <div><?php echo nl2br(htmlspecialchars($rev['comments'])); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No reviews yet. <?php echo !$is_admin ? 'Be the first to review!' : ''; ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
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
                    <img src="images/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['product_name']); ?>" />
                    <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>
                    <p>Price: <?php echo number_format($row['price'], 2); ?> ৳</p>
                    <p>Stock: <?php echo $row['stock']; ?></p>
                    <p>Category: <?php echo $row['category']; ?></p>
                    <div style="display:flex; gap:10px; justify-content:center; align-items:center; flex-wrap:wrap; margin-top:8px;">
                        <a href="product.php?id=<?php echo $row['id']; ?>" style="display:inline-block; padding:8px 12px; background:#FFCE1B; color:#121212; text-decoration:none; border-radius:6px; font-weight:bold;">View Details</a>
                        <?php if(!$is_admin): ?>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="add_to_cart" style="padding:8px 12px; cursor:pointer; background:#FFCE1B; border:none; color:#121212; border-radius:6px; font-weight:bold;">Add to Cart</button>
                        </form>
                        <a href="product.php?id=<?php echo $row['id']; ?>#reviews" style="display:inline-block; padding:8px 12px; background:#FFCE1B; color:#121212; text-decoration:none; border-radius:6px; font-weight:bold;">Reviews</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No products found.</p>
        <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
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