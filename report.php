<?php
session_start();
include "db.php";

// Check login
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// Handle logout
if(isset($_POST['logout'])){
    session_destroy();
    header("Location: login.php");
    exit();
}

// Handle delete request
if(isset($_GET['delete_id'])){
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM admission WHERE adm_id=?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header("Location: report.php");
    exit();
}

// Handle Export to Excel
if(isset($_POST['export_excel'])){
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=admission_report.xls");
    echo "Admission ID\tFull Name\tTitle\tMother\tGender\tAddress\tTaluka\tDistrict\tPin\tState\tMobile\tEmail\tAadhaar\tDOB\tAge\tReligion\tCaste Category\tCaste\tHandicap\n";

    $result = $conn->query("SELECT a.*, u.f_name, u.m_name, u.l_name, u.mob, u.email FROM admission a JOIN users u ON a.user_id=u.user_id");
    while($row = $result->fetch_assoc()){
        $fullname = $row['f_name']." ".$row['m_name']." ".$row['l_name'];
        $handicap = $row['handicap'] ? "Yes" : "No";
        echo $row['adm_id']."\t".$fullname."\t".$row['title']."\t".$row['mother']."\t".$row['gender']."\t".$row['addr']."\t".$row['taluka']."\t".$row['district']."\t".$row['pin']."\t".$row['state']."\t".$row['mob']."\t".$row['email']."\t".$row['aadhaar']."\t".$row['dob']."\t".$row['age']."\t".$row['religion']."\t".$row['caste_cate']."\t".$row['caste']."\t".$handicap."\n";
    }
    exit();
}

// Fetch all admissions
$result = $conn->query("SELECT a.*, u.f_name, u.m_name, u.l_name, u.mob, u.email FROM admission a JOIN users u ON a.user_id=u.user_id");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admission Report</title>
    <style>
        body{font-family:Arial; background:#f0f4ff;}
        .container{width:95%; margin:auto;}
        .admission-card{background:#fff; padding:20px; margin-bottom:20px; border-radius:8px; box-shadow:0 0 10px #999;}
        h3{margin-top:0; color:#007bff;}
        .field{margin-bottom:8px;}
        .field label{font-weight:bold; display:inline-block; width:150px;}
        img{max-width:120px; max-height:120px; border:1px solid #ccc; border-radius:4px; cursor:pointer;}
        .actions button{margin-right:5px; padding:6px 12px;}
        .logout-btn{background:#dc3545; color:#fff; padding:8px 16px; border:none; cursor:pointer; float:right; margin-bottom:20px;}
        .logout-btn:hover{background:#c82333;}
        /* Modal Styles */
        .modal{display:none; position:fixed; z-index:1000; padding-top:60px; left:0; top:0; width:100%; height:100%; overflow:auto; background:rgba(0,0,0,0.7);}
        .modal-content{margin:auto; display:block; max-width:90%; max-height:90%;}
        .close{position:absolute; top:20px; right:35px; color:#fff; font-size:40px; font-weight:bold; cursor:pointer;}
    </style>
</head>
<body>
<div class="container">
    <h2>Admission Report</h2>

    <!-- Logout Button -->
    <form method="post">
        <button type="submit" name="logout" class="logout-btn">Logout</button>
    </form>

    <form method="post" style="margin-bottom:20px;">
        <input type="submit" name="export_excel" value="Export to Excel">
    </form>

    <?php while($row = $result->fetch_assoc()):
        $fullname = $row['f_name']." ".$row['m_name']." ".$row['l_name'];
        $handicap = $row['handicap'] ? "Yes" : "No";
    ?>
    <div class="admission-card">
        <h3><?php echo $fullname; ?> (Admission ID: <?php echo $row['adm_id']; ?>)</h3>
        <div class="field"><label>Title:</label> <?php echo $row['title']; ?></div>
        <div class="field"><label>Mother:</label> <?php echo $row['mother']; ?></div>
        <div class="field"><label>Gender:</label> <?php echo $row['gender']; ?></div>
        <div class="field"><label>Address:</label> <?php echo $row['addr']; ?></div>
        <div class="field"><label>Taluka:</label> <?php echo $row['taluka']; ?></div>
        <div class="field"><label>District:</label> <?php echo $row['district']; ?></div>
        <div class="field"><label>Pin:</label> <?php echo $row['pin']; ?></div>
        <div class="field"><label>State:</label> <?php echo $row['state']; ?></div>
        <div class="field"><label>Mobile:</label> <?php echo $row['mob']; ?></div>
        <div class="field"><label>Email:</label> <?php echo $row['email']; ?></div>
        <div class="field"><label>Aadhaar:</label> <?php echo $row['aadhaar']; ?></div>
        <div class="field"><label>DOB:</label> <?php echo $row['dob']; ?></div>
        <div class="field"><label>Age:</label> <?php echo $row['age']; ?></div>
        <div class="field"><label>Religion:</label> <?php echo $row['religion']; ?></div>
        <div class="field"><label>Caste Category:</label> <?php echo $row['caste_cate']; ?></div>
        <div class="field"><label>Caste:</label> <?php echo $row['caste']; ?></div>
        <div class="field"><label>Handicap:</label> <?php echo $handicap; ?></div>

        <div class="field"><label>Caste Certificate:</label> 
            <?php if(!empty($row['caste_certi'])): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($row['caste_certi']); ?>" onclick="openModal(this)">
            <?php endif; ?>
        </div>
        <div class="field"><label>Marksheet:</label> 
            <?php if(!empty($row['marksheet'])): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($row['marksheet']); ?>" onclick="openModal(this)">
            <?php endif; ?>
        </div>
        <div class="field"><label>Signature:</label> 
            <?php if(!empty($row['sign'])): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($row['sign']); ?>" onclick="openModal(this)">
            <?php endif; ?>
        </div>

        <div class="actions">
            <a href="admission.php?edit_id=<?php echo $row['adm_id']; ?>"><button>Edit</button></a>
            <a href="report.php?delete_id=<?php echo $row['adm_id']; ?>" onclick="return confirm('Are you sure?')"><button>Delete</button></a>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Modal for image preview -->
<div id="imgModal" class="modal">
    <span class="close" onclick="closeModal()">&times;</span>
    <img class="modal-content" id="modalImg">
</div>

<script>
function openModal(img){
    document.getElementById("imgModal").style.display="block";
    document.getElementById("modalImg").src = img.src;
}
function closeModal(){
    document.getElementById("imgModal").style.display="none";
}
</script>
</body>
</html>
