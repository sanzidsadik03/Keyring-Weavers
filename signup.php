<?php
require_once('DBconnect.php');

$error_message = "";
$success_message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['username']) && isset($_POST['email']) && isset($_POST['password']) && 
        isset($_POST['confirm_password']) && isset($_POST['phone'])) {
        
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $phone = trim($_POST['phone']);
        
        
        if (empty($username) || empty($email) || empty($password) || empty($phone)) {
            $error_message = "All fields are required.";
        } elseif ($password !== $confirm_password) {
            $error_message = "Passwords do not match.";
        } elseif (strlen($password) < 6) {
            $error_message = "Password must be at least 6 characters long.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format.";
        } else {
            
            $check_sql = "SELECT * FROM users WHERE username = ? OR email = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "ss", $username, $email);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                $error_message = "Username or email already exists.";
            } else {
                
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                
                mysqli_autocommit($conn, FALSE);
                
                try {
                    
                    $user_sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
                    $user_stmt = mysqli_prepare($conn, $user_sql);
                    mysqli_stmt_bind_param($user_stmt, "sss", $username, $email, $hashed_password);
                    
                    if (mysqli_stmt_execute($user_stmt)) {
                        
                        $customer_sql = "INSERT INTO customer (user_name, name, phone) VALUES (?, ?, ?)";
                        $customer_stmt = mysqli_prepare($conn, $customer_sql);
                        $default_name = $username; // Use username as default name
                        mysqli_stmt_bind_param($customer_stmt, "sss", $username, $default_name, $phone);
                        
                        if (mysqli_stmt_execute($customer_stmt)) {
                            mysqli_commit($conn);
                            $success_message = "Registration successful! You can now login.";
                        } else {
                            throw new Exception("Failed to create customer profile.");
                        }
                    } else {
                        throw new Exception("Failed to create user account.");
                    }
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $error_message = $e->getMessage();
                }
                
                mysqli_autocommit($conn, TRUE);
            }
        }
    } else {
        $error_message = "All fields are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up - Keyring Weavers</title>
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
.signup_box {
    background:#1e1e1e;
    padding:40px;
    border-radius:12px;
    text-align:center;
    width:350px;
    box-shadow:0 5px 15px rgba(0,0,0,0.5);
}
.signup_box img {
    width:120px;
    margin-bottom:20px;
}
.signup_box h1 {
    margin-bottom:10px;
    color:#FFCE1B;
}
.signup_box p.motto {
    margin-bottom:25px;
    font-size:14px;
    color:#FFD93D;
}
.signup_box input[type="text"],
.signup_box input[type="email"],
.signup_box input[type="tel"],
.signup_box input[type="password"] {
    width:100%;
    padding:10px;
    margin:10px 0;
    border-radius:6px;
    border:none;
    background:#333;
    color:#fff;
    font-size:14px;
}
.signup_box input[type="submit"] {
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
.signup_box input[type="submit"]:hover {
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
.success_message {
    background:#28a745;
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

<div class="signup_box">
    <img src="images/keyringlogoo.jpg" alt="Keyring Weavers Logo">
    <h1>Sign Up</h1>
    <p class="motto">Let Our Keyrings Match Your Vibe</p>

    <?php if (!empty($error_message)): ?>
        <div class="error_message"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="success_message">
            <?php echo htmlspecialchars($success_message); ?><br>
            <a href="index.php">Go to Login</a>
        </div>
    <?php endif; ?>

    <?php if (empty($success_message)): ?>
    <form method="POST" action="signup.php">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="tel" name="phone" placeholder="Phone Number" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <input type="submit" value="Sign Up">
    </form>

    <div class="signup_link">
        <p>Already have an account? <a href="index.php">Login here</a></p>
    </div>
    <?php endif; ?>
</div>

</body>
</html>
