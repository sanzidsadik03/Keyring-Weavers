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


if(isset($_POST['show_manage'])){
    header("Location: manage_products.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <style>
        .manage_btn { 
            padding:12px 24px; 
            background:#FFCE1B; 
            color:#121212; 
            border:none; 
            border-radius:6px; 
            font-weight:bold; 
            cursor:pointer; 
            transition:0.3s;
            font-size:16px;
        }
        .manage_btn:hover { background:#FFD93D; }
    </style>
</head>
<body>
    <?php include("home.php"); ?>
    
    <div style="margin:20px; text-align:center;">
        <form action="admin_panel.php" method="post">
            <button type="submit" name="show_manage" class="manage_btn">Manage Products</button>
        </form>
    </div>

</body>
</html>
</body>
</html>