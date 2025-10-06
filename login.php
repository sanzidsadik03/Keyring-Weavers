<?php
session_start();
require_once('DBconnect.php');

if(isset($_POST['username']) && isset($_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    
    $sql = "SELECT * FROM user WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

       
        if(password_verify($password, $user['pass']) || $password === $user['pass']) {
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            
            $admin_check_sql = "SELECT * FROM admin WHERE user_name = '$username'";
            $admin_result = mysqli_query($conn, $admin_check_sql);

            if(mysqli_num_rows($admin_result) > 0) {
                $_SESSION['user_type'] = 'admin';
            } else {
                $_SESSION['user_type'] = 'customer';
            }

            header("Location: home.php");
            exit();
        } else {
            header("Location: index.php?error=invalid");
            exit();
        }
    } else {
        header("Location: index.php?error=invalid");
        exit();
    }
} else {
    header("Location: index.php?error=invalid");
    exit();
}
?>