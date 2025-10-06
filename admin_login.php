<?php
session_start();
require_once('DBconnect.php');

$error = '';

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];


    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' LIMIT 1");
    if(mysqli_num_rows($query) > 0){
        $row = mysqli_fetch_assoc($query);
   
        if(password_verify($password, $row['password'])){
         
            $admin_check = mysqli_query($conn, "SELECT * FROM admin WHERE user_name='$username' LIMIT 1");
            if(mysqli_num_rows($admin_check) > 0){
                $_SESSION['username'] = $username;
                $_SESSION['user_type'] = 'admin';
                header("Location: admin_panel.php"); 
                exit();
            } else {
                $_SESSION['username'] = $username;
                $_SESSION['user_type'] = 'user';
                header("Location: home.php"); 
                exit();
            }
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>
