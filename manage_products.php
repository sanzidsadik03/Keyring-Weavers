<?php
session_start();
require_once('DBconnect.php');

if(!isset($_SESSION['username'])){
    header("Location: index.php");
    exit();
}

$username = $_SESSION['username'];


$admin_check = mysqli_query($conn, "SELECT * FROM admin WHERE user_name='$username'");
if(mysqli_num_rows($admin_check) == 0){
    header("Location: index.php");
    exit();
}

$success_message = "";
$error_message = "";


if(isset($_POST['add_product'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $stock = intval($_POST['stock']);
    $price = floatval($_POST['price']);
    $product_type = $_POST['product_type'];
    $image_name = $_FILES['product_image']['name'];
    
    
    $image_upload_path = "";
    if(!empty($image_name)){
        $target_dir = "images/";
        $target_file = $target_dir . basename($image_name);
        if(move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)){
            $image_upload_path = $image_name;
        } else {
            $error_message = "Error uploading image.";
        }
    } else {
        $image_upload_path = "default.jpg";
    }
    
    if(empty($error_message) && $stock >= 0 && $price > 0){
     
        
        $product_sql = "INSERT INTO products (name, stock, price, image) VALUES ('$name', $stock, $price, '$image_upload_path')";
        if(mysqli_query($conn, $product_sql)){
            
            $product_id = mysqli_insert_id($conn);
            
            switch($product_type){
                case 'keyholder':
                    $type_value = mysqli_real_escape_string($conn, $_POST['type_detail']);
                    mysqli_query($conn, "INSERT INTO keyholder (id, type) VALUES ($product_id, '$type_value')");
                    break;

                case 'keychain':
                    $designs = mysqli_real_escape_string($conn, $_POST['designs']);
                    mysqli_query($conn, "INSERT INTO keychain (id) VALUES ($product_id)");
                    mysqli_query($conn, "INSERT INTO ready_made (id, designs) VALUES ($product_id, '$designs')");
                    break;

            }
            $success_message = "Product added successfully!";
        } else {
            $error_message = "Error adding product: " . mysqli_error($conn);
        }
    }
}


if(isset($_POST['update_product'])){
    $product_id = intval($_POST['update_product_id']);
    $name = mysqli_real_escape_string($conn, $_POST['update_name']);
	$stock = intval($_POST['update_stock']);
    $price = floatval($_POST['update_price']);
    $image_name = $_FILES['update_image']['name'];
    
    $image_sql_part = "";
    if(!empty($image_name)){
        $target_dir = "images/";
        $target_file = $target_dir . basename($image_name);
        if(move_uploaded_file($_FILES["update_image"]["tmp_name"], $target_file)){
            $image_sql_part = ", image='$image_name'";
        }
    }
    
    if($product_id > 0 && $stock >= 0 && $price > 0){
        $update_sql = "UPDATE products SET name='$name', stock=$stock, price=$price $image_sql_part WHERE id=$product_id";
        if(mysqli_query($conn, $update_sql)){
            $success_message = "Product updated successfully!";
        } else {
            $error_message = "Error updating product: " . mysqli_error($conn);
        }
    }
}


if(isset($_POST['delete_product'])){
    $product_id = intval($_POST['delete_product_id']);
    
    if($product_id > 0){
        $delete_sql = "DELETE FROM products WHERE id=$product_id";
        if(mysqli_query($conn, $delete_sql)){
            $success_message = "Product deleted successfully!";
        } else {
            $error_message = "Error deleting product: " . mysqli_error($conn);
        }
    }
}


$products_sql = "SELECT p.id, p.name, p.stock, p.price, p.image,
        CASE 
            WHEN rm.id IS NOT NULL THEN CONCAT('Ready Made - ', rm.designs)
            WHEN cm.id IS NOT NULL THEN CONCAT('Custom Made - ', cm.name)
            WHEN kh.id IS NOT NULL THEN CONCAT('Keyholder - ', COALESCE(kh.type, 'Standard'))
            WHEN kc.id IS NOT NULL THEN 'Keychain'
            ELSE 'Product'
        END as product_name,
        CASE 
            WHEN rm.id IS NOT NULL THEN 'ready_made'
            WHEN cm.id IS NOT NULL THEN 'custom_made'
            WHEN kh.id IS NOT NULL THEN 'keyholder'
            WHEN kc.id IS NOT NULL THEN 'keychain'
            ELSE 'basic'
        END as product_type
        FROM products p
        LEFT JOIN keychain kc ON p.id = kc.id
        LEFT JOIN keyholder kh ON p.id = kh.id
        LEFT JOIN ready_made rm ON p.id = rm.id
        LEFT JOIN custom_made cm ON p.id = cm.id
        ORDER BY p.id";
$products_result = mysqli_query($conn, $products_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Products - Keyring Weavers</title>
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

.container { max-width:1200px; margin:0 auto; padding:40px 20px; }
h1 { text-align:center; color:#FFCE1B; margin-bottom:30px; }

.form_section { background:#1e1e1e; padding:25px; border-radius:12px; margin:30px 0; }
.form_section h3 { color:#FFCE1B; margin-top:0; margin-bottom:20px; }

.form_grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:15px; margin:15px 0; }
.form_group { display:flex; flex-direction:column; margin-bottom:15px; }
.form_group label { margin-bottom:8px; font-weight:bold; color:#eee; }
.form_group input, .form_group select, .form_group textarea { 
    padding:10px; background:#333; border:1px solid #555; color:#fff; border-radius:6px; 
    font-size:14px;
}
.form_group input[type="file"] { background:#222; padding:8px; }

button { 
    padding:12px 20px; background:#FFCE1B; color:#121212; border:none; 
    border-radius:6px; cursor:pointer; font-weight:bold; font-size:14px; 
    transition:0.3s; margin:5px;
}
button:hover { background:#FFD93D; }
.btn_delete { background:#e74c3c; color:#fff; }
.btn_delete:hover { background:#c0392b; }
.btn_update { background:#27ae60; color:#fff; }
.btn_update:hover { background:#2ecc71; }

.products_table { width:100%; border-collapse:collapse; background:#1e1e1e; border-radius:12px; overflow:hidden; margin:20px 0; }
.products_table th, .products_table td { padding:12px; text-align:left; border-bottom:1px solid #333; }
.products_table th { background:#333; color:#FFCE1B; font-weight:bold; }
.products_table tr:last-child td { border-bottom:none; }
.products_table img { width:60px; height:60px; object-fit:cover; border-radius:6px; background:#333; }

.type_details { display:none; margin-top:15px; padding:15px; background:#333; border-radius:8px; }
.type_details.show { display:block; }

.success { background:#27ae60; color:#fff; padding:12px; border-radius:6px; margin:15px 0; text-align:center; }
.error { background:#e74c3c; color:#fff; padding:12px; border-radius:6px; margin:15px 0; text-align:center; }

.update_form { display:none; background:#333; padding:15px; border-radius:8px; margin:10px 0; }
.update_form.show { display:block; }

@media(max-width:768px){ 
    .nav_link li { margin-left:15px; } 
    header .logo .motto { font-size:12px; } 
    .form_grid { grid-template-columns:1fr; }
    .products_table { font-size:12px; }
    .products_table th, .products_table td { padding:8px; }
}
</style>
<script>
function showTypeDetails() {
    var type = document.getElementById('product_type').value;
    var details = document.getElementsByClassName('type_details');
    
    for(var i = 0; i < details.length; i++) {
        details[i].classList.remove('show');
    }
    
    var target = document.getElementById(type + '_details');
    if(target) {
        target.classList.add('show');
    }
}

function toggleUpdateForm(productId) {
    var form = document.getElementById('update_form_' + productId);
    if(form.classList.contains('show')) {
        form.classList.remove('show');
    } else {
        
        var allForms = document.getElementsByClassName('update_form');
        for(var i = 0; i < allForms.length; i++) {
            allForms[i].classList.remove('show');
        }
        form.classList.add('show');
    }
}
</script>
</head>
<body>

<header>
    <div class="logo">
        <img src="images/keyringlogoo.jpg" alt="Keyring Weavers Logo">
        <div class="motto">Let Our Keyrings Match Your Vibe</div>
    </div>
    <ul class="nav_link">
        <li>Hello Admin, <?php echo htmlspecialchars($_SESSION['username']); ?></li>
        <li><a href="admin_panel.php">← Back to Admin Panel</a></li>
        
        <li><a href="logout.php">Logout</a></li>
    </ul>
</header>

<div class="container">
    <h1>Manage Products</h1>

    <?php if(!empty($success_message)): ?>
        <div class="success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <?php if(!empty($error_message)): ?>
        <div class="error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="form_section">
        <h3>Add New Product</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form_grid">
                <div class="form_group">
                    <label>Product Name:</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form_group">
                    <label>Stock:</label>
                    <input type="number" name="stock" required min="0">
                </div>
                <div class="form_group">
                    <label>Price (৳):</label>
                    <input type="number" step="0.01" name="price" required min="0.01">
                </div>
                <div class="form_group">
                    <label>Product Type:</label>
                    <select name="product_type" id="product_type" onchange="showTypeDetails()" required>
                        <option value="">Select Type</option>
                        <option value="keyholder">Keyholder</option>
                        <option value="keychain">Keychain</option>
                    </select>
                </div>
                <div class="form_group">
                    <label>Product Image:</label>
                    <input type="file" name="product_image" accept="image/*">
                </div>
            </div>

            <div id="keyholder_details" class="type_details">
                <div class="form_group">
                    <label>Keyholder Type:</label>
                    <input type="text" name="type_detail" placeholder="e.g., Metal Car Holder">
                </div>
            </div>

            <div id="keychain_details" class="type_details">
                <div class="form_group">
                    <label>Designs:</label>
                    <input type="text" name="designs" placeholder="e.g., Classic Design">
                </div>
            </div>

            <button type="submit" name="add_product">Add Product</button>
        </form>
    </div>

    <div class="form_section">
        <h3>Existing Products</h3>
        <table class="products_table">
            <tr>
                <th>Image</th>
                <th>ID</th>
                <th>Product Name</th>
                <th>Price (৳)</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
            <?php while($product = mysqli_fetch_assoc($products_result)): ?>
            <tr>
                <td><img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="Product"></td>
                <td><?php echo $product['id']; ?></td>
                <td><?php echo htmlspecialchars($product['name']); ?></td>
                <td><?php echo number_format($product['price'], 2); ?></td>
                <td><?php echo $product['stock']; ?></td>
                <td>
                    <button type="button" onclick="toggleUpdateForm(<?php echo $product['id']; ?>)" class="btn_update">Update</button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this product?')">
                        <input type="hidden" name="delete_product_id" value="<?php echo $product['id']; ?>">
                        <button type="submit" name="delete_product" class="btn_delete">Delete</button>
                    </form>
                </td>
            </tr>
            <tr>
                <td colspan="6">
                    <div id="update_form_<?php echo $product['id']; ?>" class="update_form">
                        <h4 style="color:#FFCE1B; margin-top:0;">Update Product #<?php echo $product['id']; ?></h4>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="update_product_id" value="<?php echo $product['id']; ?>">
                            <div class="form_grid">
                                <div class="form_group">
                                    <label>Product Name:</label>
                                    <input type="text" name="update_name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                                </div>
                                <div class="form_group">
                                    <label>Price (৳):</label>
                                    <input type="number" step="0.01" name="update_price" value="<?php echo $product['price']; ?>" required>
                                </div>
                                <div class="form_group">
                                    <label>Stock:</label>
                                    <input type="number" name="update_stock" value="<?php echo $product['stock']; ?>" required>
                                </div>
                                <div class="form_group">
                                    <label>Update Image:</label>
                                    <input type="file" name="update_image" accept="image/*">
                                </div>
                            </div>
                            <button type="submit" name="update_product" class="btn_update">Save Changes</button>
                            <button type="button" onclick="toggleUpdateForm(<?php echo $product['id']; ?>)" style="background:#666;">Cancel</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

</body>
</html>