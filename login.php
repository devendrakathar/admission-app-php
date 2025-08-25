<?php
session_start();
include("db.php");

$msg = "";

// Generate captcha on page load
if (empty($_SESSION['captcha'])) {
    $_SESSION['captcha'] = substr(str_shuffle("ABCDEFGHJKLMNPQRSTUVWXYZ23456789"), 0, 6);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $pass = $_POST['pass'];
    $captcha = $_POST['captcha'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Please enter a valid email address!";
    } elseif ($captcha !== $_SESSION['captcha']) {
        $msg = "Invalid Captcha!";
    } else {
        $stmt = $conn->prepare("SELECT user_id, pass FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
            $stmt->bind_result($user_id, $hashedPass);
            $stmt->fetch();

            if (password_verify($pass, $hashedPass)) {
                $_SESSION['user_id'] = $user_id;
                $_SESSION['email'] = $email;

                unset($_SESSION['captcha']); // regenerate captcha for next time
                header("Location: admission.php");
                exit();
            } else {
                $msg = "Invalid Password!";
            }
        } else {
            $msg = "User not found!";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #e0f0ff, #d0e8ff);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            width: 400px;
            background: #fff;
            padding: 30px 25px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            text-align: center;
        }
        h2 {
            margin-bottom: 25px;
            color: #333;
        }
        input[type="email"], input[type="password"], input[type="text"] {
            width: 90%;
            padding: 12px;
            margin: 8px 0 15px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background-color: #0056b3;
        }
        .msg {
            color: red;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .captcha-box {
            font-weight: bold;
            font-size: 20px;
            letter-spacing: 3px;
            background: #eee;
            text-align: center;
            padding: 10px;
            margin: 10px 0;
            border-radius: 6px;
        }
        .links {
            margin-top: 15px;
        }
        .links a {
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Login</h2>
    <?php if ($msg != "") echo "<p class='msg'>$msg</p>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Username (Email)" required>
        <input type="password" name="pass" placeholder="Password" required>

        <div class="captcha-box">
            <?php echo $_SESSION['captcha']; ?>
        </div>
        <input type="text" name="captcha" placeholder="Enter Captcha" required>

        <button type="submit">Login</button>
    </form>
    <div class="links">
        <p><a href="register.php">Don't have an account? Register here</a></p>
        <p><a href="login.php">Refresh Captcha</a></p>
    </div>
</div>
</body>
</html>
