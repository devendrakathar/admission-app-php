
<?php
session_start();
include "db.php";

// Check login
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

// Check if we are in edit mode (from report page)
$edit_id = $_GET['edit_id'] ?? null;

// Fetch registration data
$userData = [];
$stmt = $conn->prepare("SELECT f_name, m_name, l_name, mob, email FROM users WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows==1){
    $userData = $result->fetch_assoc();
}
$stmt->close();

// Fetch admission data
$admissionData = [];
if($edit_id){
    // Load admission by adm_id for editing
    $stmt2 = $conn->prepare("SELECT * FROM admission WHERE adm_id=?");
    $stmt2->bind_param("i", $edit_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    if($result2->num_rows==1){
        $admissionData = $result2->fetch_assoc();
    }
    $stmt2->close();
} else {
    // Check if user already submitted form
    $stmt2 = $conn->prepare("SELECT * FROM admission WHERE user_id=?");
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    if($result2->num_rows==1){
        // Already submitted, redirect to report
        header("Location: report.php");
        exit();
    }
    $stmt2->close();
}

// Handle form submission
if($_SERVER["REQUEST_METHOD"]=="POST"){
    $title = $_POST['title'];
    $fname = $_POST['fname'];
    $mname = $_POST['mname'];
    $lname = $_POST['lname'];
    $fullname = $fname." ".$mname." ".$lname;
    $mother = $_POST['mother'];
    $gender = $_POST['gender'];
    $addr = $_POST['addr'];
    $taluka = $_POST['taluka'];
    $district = $_POST['district'];
    $pin = $_POST['pin'];
    $state = $_POST['state'];
    $aadhaar = $_POST['aadhaar'];
    $dob = $_POST['dob'];
    $age = $_POST['age'];
    $religion = $_POST['religion'];
    $caste_cate = $_POST['caste_cate'];
    $caste = $_POST['caste'];
    $handicap = isset($_POST['handicap']) ? 1 : 0;

    // Files
    $caste_certi = file_get_contents($_FILES['caste_certi']['tmp_name'] ?? '');
    $marksheet = file_get_contents($_FILES['marksheet']['tmp_name'] ?? '');
    $sign = file_get_contents($_FILES['sign']['tmp_name'] ?? '');

    if($edit_id){
        // Update existing record
        $stmt = $conn->prepare("UPDATE admission SET title=?, mother=?, gender=?, addr=?, taluka=?, district=?, pin=?, state=?, aadhaar=?, dob=?, religion=?, caste_cate=?, caste=?, handicap=?, caste_certi=?, marksheet=?, sign=? WHERE adm_id=?");
        $stmt->bind_param(
            "ssssssissssssibbbi",
            $title, $mother, $gender, $addr, $taluka, $district, $pin, $state, $aadhaar, $dob,
            $religion, $caste_cate, $caste, $handicap, $caste_certi, $marksheet, $sign, $edit_id
        );
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO admission (title, mother, gender, addr, taluka, district, pin, state, aadhaar, dob, religion, caste_cate, caste, handicap, caste_certi, marksheet, sign, user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param(
            "ssssssissssssibbbi",
            $title, $mother, $gender, $addr, $taluka, $district, $pin, $state, $aadhaar, $dob,
            $religion, $caste_cate, $caste, $handicap, $caste_certi, $marksheet, $sign, $user_id
        );
    }

    $stmt->send_long_data(14, $caste_certi);
    $stmt->send_long_data(15, $marksheet);
    $stmt->send_long_data(16, $sign);

    if($stmt->execute()){
        $msg = "Admission saved successfully!";
        header("Location: report.php");
        exit();
    } else {
        $msg = "Error: ".$stmt->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admission Form</title>
    <style>
        body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #dbe9ff, #f0f4ff);
    margin: 0;
    padding: 40px 0;
}

.container {
    width: 700px;
    margin: auto;
    background: #ffffff;
    padding: 30px 40px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    transition: 0.3s ease-in-out;
}

.container:hover {
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
}

h2 {
    text-align: center;
    color: #333;
    margin-bottom: 20px;
    font-size: 26px;
    letter-spacing: 0.5px;
}

label {
    font-weight: 600;
    margin-top: 12px;
    display: block;
    color: #444;
}

input, select, textarea, button {
    width: 100%;
    padding: 10px 12px;
    margin: 8px 0 15px 0;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 15px;
    box-sizing: border-box;
    transition: all 0.3s ease;
}

input:focus, select:focus, textarea:focus {
    border-color: #007bff;
    outline: none;
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
}

textarea {
    resize: vertical;
    min-height: 80px;
}

button {
    background: #007bff;
    color: #fff;
    font-size: 16px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    border-radius: 8px;
    padding: 12px;
    transition: background 0.3s ease, transform 0.2s;
}

button:hover {
    background: #0056b3;
    transform: translateY(-2px);
}

button:active {
    transform: translateY(0px);
}

a {
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

a:hover {
    opacity: 0.9;
}

.msg {
    color: green;
    font-weight: 600;
    text-align: center;
    margin-bottom: 15px;
}

    </style>
    <script>
        function setFullName(){
            let fname=document.getElementById("fname").value;
            let mname=document.getElementById("mname").value;
            let lname=document.getElementById("lname").value;
            document.getElementById("fullname").value=fname+" "+mname+" "+lname;
        }
        function setGenderByTitle(){
            let title=document.getElementById("title").value;
            if(title==="Mr.") document.getElementById("gender").value="Male";
            else if(title==="Mrs.") document.getElementById("gender").value="Female";
        }
        function calculateAge(){
            let dob=document.getElementById("dob").value;
            if(dob){
                let birth=new Date(dob);
                let today=new Date();
                let age=today.getFullYear()-birth.getFullYear();
                let m=today.getMonth()-birth.getMonth();
                if(m<0 || (m===0 && today.getDate()<birth.getDate())) age--;
                document.getElementById("age").value=age;
            }
        }
    </script>
</head>
<body>
<div class="container">
    <h2>Admission Form</h2>
    <?php if($msg!="") echo "<p class='msg'>$msg</p>"; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Title *</label>
        <select id="title" name="title" onchange="setGenderByTitle()" required>
            <option value="">Select</option>
            <option value="Mr." <?php if(($admissionData['title']??'')=='Mr.') echo "selected"; ?>>Mr.</option>
            <option value="Mrs." <?php if(($admissionData['title']??'')=='Mrs.') echo "selected"; ?>>Mrs.</option>
        </select>

        <label>First Name *</label>
        <input type="text" id="fname" name="fname" value="<?php echo $userData['f_name']??'';?>" oninput="setFullName()" required>

        <label>Middle Name *</label>
        <input type="text" id="mname" name="mname" value="<?php echo $userData['m_name']??'';?>" oninput="setFullName()" required>

        <label>Last Name *</label>
        <input type="text" id="lname" name="lname" value="<?php echo $userData['l_name']??'';?>" oninput="setFullName()" required>

        <label>Full Name</label>
        <input type="text" id="fullname" value="<?php echo ($userData['f_name']??'').' '.($userData['m_name']??'').' '.($userData['l_name']??''); ?>" readonly>

        <label>Gender *</label>
        <input type="text" id="gender" name="gender" value="<?php echo $admissionData['gender']??'';?>" readonly>

        <label>Mother Name *</label>
        <input type="text" name="mother" value="<?php echo $admissionData['mother']??'';?>" required>

        <label>Address *</label>
        <textarea name="addr" required><?php echo $admissionData['addr']??'';?></textarea>

        <label>Taluka *</label>
        <input type="text" name="taluka" value="<?php echo $admissionData['taluka']??'';?>" required>

        <label>District *</label>
        <input type="text" name="district" value="<?php echo $admissionData['district']??'';?>" required>

        <label>Pin *</label>
        <input type="text" name="pin" value="<?php echo $admissionData['pin']??'';?>" required>

        <label>State *</label>
        <input type="text" name="state" value="<?php echo $admissionData['state']??'';?>" required>

        <label>Aadhaar *</label>
        <input type="text" name="aadhaar" value="<?php echo $admissionData['aadhaar']??'';?>" required>

        <label>Date of Birth *</label>
        <input type="date" id="dob" name="dob" value="<?php echo $admissionData['dob']??'';?>" onchange="calculateAge()" required>

        <label>Age</label>
        <input type="text" id="age" name="age" value="<?php echo $admissionData['age']??'';?>" readonly>

        <label>Religion *</label>
        <input type="text" name="religion" value="<?php echo $admissionData['religion']??'';?>" required>

        <label>Caste Category *</label>
        <input type="text" name="caste_cate" value="<?php echo $admissionData['caste_cate']??'';?>" required>

        <label>Caste *</label>
        <input type="text" name="caste" value="<?php echo $admissionData['caste']??'';?>" required>

        <label>Caste Certificate</label>
        <input type="file" name="caste_certi">

        <label>Marksheet *</label>
        <input type="file" name="marksheet" required>

        <label>Signature *</label>
        <input type="file" name="sign" required>

        <label>Physically Handicapped</label>
        <input type="checkbox" name="handicap" <?php if(($admissionData['handicap']??0)==1) echo "checked"; ?>>

        <?php if($edit_id): ?>
    <a href="report.php" style="display:inline-block; padding:10px 20px; margin-bottom:10px; background:#6c757d; color:#fff; text-decoration:none; border-radius:5px;">Back to Report</a>
<?php endif; ?>

        <button type="submit">Submit</button>
    </form>
</div>
</body>
</html>
