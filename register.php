<?php
include("db.php");
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fname = trim($_POST['fname']);
    $mname = trim($_POST['mname']);
    $lname = trim($_POST['lname']);
    $fullname = $fname . " " . $mname . " " . $lname;
    $mobile = trim($_POST['mobile']);
    $email = trim($_POST['email']);
    $pass = $_POST['pass'];
    $cpass = $_POST['cpass'];

    // Server-side validations
    if (!preg_match("/^[a-zA-Z]+$/", $fname) || !preg_match("/^[a-zA-Z]+$/", $mname) || !preg_match("/^[a-zA-Z]+$/", $lname)) {
        $msg = "Names can contain only letters!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Please enter a valid email address!";
    } elseif (!preg_match("/^\d{10}$/", $mobile)) {
        $msg = "Mobile number must be exactly 10 digits!";
    } elseif ($pass !== $cpass) {
        $msg = "Password and Confirm Password do not match!";
    } else {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $file_type = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $file_size = $_FILES['photo']['size'];

            if (($file_type == "jpg" || $file_type == "jpeg" || $file_type == "png") && $file_size < 1048576) {
                $photo = file_get_contents($_FILES['photo']['tmp_name']);
                $hashedPass = password_hash($pass, PASSWORD_BCRYPT);

                $stmt = $conn->prepare("INSERT INTO users (f_name, m_name, l_name, mob, email, pass, photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $null = NULL;
                $stmt->bind_param("sssissb", $fname, $mname, $lname, $mobile, $email, $hashedPass, $null);
                $stmt->send_long_data(6, $photo);

                if ($stmt->execute()) {
                    $msg = "Registration Successful! Redirecting to Login...";
                    header("refresh:2;url=login.php");
                } else {
                    $msg = "Error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $msg = "Invalid photo format or file size > 1MB!";
            }
        } else {
            $msg = "Photo upload failed!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Registration</title>
    <style>
        body { font-family: Arial; background: linear-gradient(135deg, #e0f0ff, #d0e8ff); display:flex; justify-content:center; align-items:center; height:100vh;}
        .container { width: 400px; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
        h2 { text-align:center; color:#333; margin-bottom:20px; }
        input, button { width: 90%; padding: 12px; margin: 8px 0; border-radius:6px; border:1px solid #ccc; font-size:16px; }
        button { background-color:#007bff; color:#fff; border:none; cursor:pointer; font-size:16px; }
        button:hover { background-color:#0056b3; }
        .msg { color: red; text-align:center; font-weight:bold; margin-bottom:10px; }
        label.file-label { display:block; font-weight:bold; margin-top:10px; }
    </style>
    <script>
        function generateFullName() {
            let fname = document.getElementById("fname").value;
            let mname = document.getElementById("mname").value;
            let lname = document.getElementById("lname").value;
            document.getElementById("fullname").value = fname + " " + mname + " " + lname;
        }

        function validateForm() {
            let fname = document.getElementById("fname").value;
            let mname = document.getElementById("mname").value;
            let lname = document.getElementById("lname").value;
            let email = document.getElementById("email").value;
            let mobile = document.getElementById("mobile").value;
            let pass = document.getElementById("pass").value;
            let cpass = document.getElementById("cpass").value;

            let nameRegex = /^[a-zA-Z]+$/;
            if (!nameRegex.test(fname) || !nameRegex.test(mname) || !nameRegex.test(lname)) {
                alert("Names can contain only letters!");
                return false;
            }

            let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert("Enter a valid email address!");
                return false;
            }

            if (!/^\d{10}$/.test(mobile)) {
                alert("Mobile number must be exactly 10 digits!");
                return false;
            }

            if (pass !== cpass) {
                alert("Password and Confirm Password do not match!");
                return false;
            }

            return true;
        }
    </script>
</head>
<body>
<div class="container">
    <h2>Registration</h2>
    <?php if ($msg != "") echo "<p class='msg'>$msg</p>"; ?>
    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
        <input type="text" id="fname" name="fname" placeholder="First Name" oninput="generateFullName()" required>
        <input type="text" id="mname" name="mname" placeholder="Middle Name" oninput="generateFullName()" required>
        <input type="text" id="lname" name="lname" placeholder="Last Name" oninput="generateFullName()" required>
        <input type="text" id="fullname" placeholder="Full Name (auto)" readonly>

        <input type="text" id="mobile" name="mobile" placeholder="Mobile (10 digits)" required>
        <input type="email" id="email" name="email" placeholder="Email (Username)" required>
        <input type="password" id="pass" name="pass" placeholder="Password" required>
        <input type="password" id="cpass" name="cpass" placeholder="Confirm Password" required>

        <label class="file-label">Upload Passport Photo *</label>
        <input type="file" name="photo" accept=".jpg,.jpeg,.png" required>

        <button type="submit">Register</button>
    </form>
    <p style="text-align:center; margin-top:10px;">
        <a href="login.php">Already have an account? Login here</a>
    </p>
</div>
</body>
</html>
