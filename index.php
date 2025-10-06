<?php
session_start();
require_once('DBconnect.php');

$error_message = "";


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $user_type = $_POST['user_type']; 

    if (empty($username) || empty($password)) {
        $error_message = "Please enter both username and password.";
    } else {
        
        $stmt = mysqli_prepare($conn, "SELECT username, password FROM users WHERE username=?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                
                if ($user_type == 'admin') {
                    
                    $admin_check = mysqli_query($conn, "SELECT * FROM admin WHERE user_name='$username'");
                    if (mysqli_num_rows($admin_check) > 0) {
                        $_SESSION['username'] = $username;
                        header("Location: admin_panel.php");
                        exit();
                    } else {
                        $error_message = "You are not an admin.";
                    }
                } else {
                    
                    $_SESSION['username'] = $username;
                    header("Location: home.php");
                    exit();
                }
            } else {
                $error_message = "Incorrect password.";
            }
        } else {
            $error_message = "Username not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Keyring Weavers</title>
<style>
body {
    margin:0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background:#121212;
    color:#eee;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}
.login_box {
    background:#1e1e1e;
    padding:40px;
    border-radius:12px;
    text-align:center;
    width:350px;
    box-shadow:0 5px 15px rgba(0,0,0,0.5);
}
.login_box img {
    width:120px;
    margin-bottom:20px;
}
.login_box h1 {
    margin-bottom:10px;
    color:#FFCE1B;
}
.login_box p.motto {
    margin-bottom:25px;
    font-size:14px;
    color:#FFD93D;
}
.login_box input[type="text"],
.login_box input[type="password"],
.login_box select {
    width:100%;
    padding:10px;
    margin:10px 0;
    border-radius:6px;
    border:none;
    background:#333;
    color:#fff;
    font-size:14px;
}
.login_box input[type="submit"] {
    width:100%;
    padding:10px;
    margin-top:15px;
    border:none;
    border-radius:6px;
    background:#FFCE1B;
    color:#121212;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
}
.login_box input[type="submit"]:hover {
    background:#FFD93D;
}
.error_message {
    background:#ff4d4d;
    color:#fff;
    padding:10px;
    border-radius:6px;
    margin-bottom:10px;
    font-size:14px;
}
.signup_link {
    margin-top:15px;
    font-size:14px;
}
.signup_link a {
    color:#FFCE1B;
    text-decoration:none;
}
.signup_link a:hover {
    color:#FFD93D;
}
</style>
</head>
<body>

<div class="login_box">
    <img src="images/keyringlogoo.jpg" alt="Keyring Weavers Logo">
    <h1>Keyring Weavers</h1>
    <p class="motto">Let Our Keyrings Match Your Vibe</p>

    <?php if(!empty($error_message)): ?>
        <div class="error_message"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="user_type" required>
            <option value="customer">Customer</option>
            <option value="admin">Admin</option>
        </select>
        <input type="submit" value="Login">
    </form>

    <div class="signup_link">
        <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
    </div>
</div>

</body>
</html>
