<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('You must be logged in to submit a report.'); window.location='login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info (for profile pic and name)
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'] ?? '';
    if ($category === 'Other' && !empty(trim($_POST['other_category']))) {
        $category = trim($_POST['other_category']);
    }

    $datetime = $_POST['datetime'] ?? '';
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';

    $lat = $_POST['pin_lat'] !== "" ? $_POST['pin_lat'] : 0;
    $lng = $_POST['pin_lng'] !== "" ? $_POST['pin_lng'] : 0;

    $stmt = $conn->prepare("INSERT INTO incidents (user_id, category, datetime, location, latitude, longitude, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssdds", $user_id, $category, $datetime, $location, $lat, $lng, $description);

    if ($stmt->execute()) {
        $incident_id = $stmt->insert_id;

        if (!file_exists("uploads")) mkdir("uploads", 0777, true);

        // Handle multiple photos (max 5)
        if (!empty($_FILES['photos']['name'][0])) {
            $totalFiles = count($_FILES['photos']['name']);
            if ($totalFiles > 5) {
                echo "<script>alert('You can upload a maximum of 5 photos.'); window.history.back();</script>";
                exit;
            }

            for ($i = 0; $i < $totalFiles; $i++) {
                $tmpName = $_FILES['photos']['tmp_name'][$i];
                $originalName = basename($_FILES['photos']['name'][$i]);
                $fileName = time() . '_' . $i . '_' . $originalName;
                $targetPath = "uploads/" . $fileName;

                if (move_uploaded_file($tmpName, $targetPath)) {
                    $imgStmt = $conn->prepare("INSERT INTO incident_photos (incident_id, file_path) VALUES (?, ?)");
                    $imgStmt->bind_param("is", $incident_id, $fileName);
                    $imgStmt->execute();
                }
            }
        }

        echo "<script>alert('Incident Report Submitted Successfully!'); window.location='my-reports.php';</script>";
        exit;
    } else {
        echo "<script>alert('Error submitting report: " . $conn->error . "');</script>";
    }
}

// Determine active page for sidebar
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Submit Incident Report</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap">
<style>
    /* Logout Modal Background */
.logout-modal {
    display: none;
    position: fixed;
    z-index: 1000;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    justify-content: center;
    align-items: center;
}

/* Modal Box */
.logout-modal-content {
    background: white;
    padding: 25px 30px;
    border-radius: 15px;
    width: 350px;
    text-align: center;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
    animation: pop 0.25s ease-out;
}

@keyframes pop {
    from { transform: scale(0.8); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.logout-buttons {
    margin-top: 20px;
    display: flex;
    justify-content: space-around;
}

.cancel-btn {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    background: #aaa;
    color: white;
    font-size: 15px;
    cursor: pointer;
}

.cancel-btn:hover {
    background: #888;
}

.logout-btn {
    padding: 10px 20px;
    border-radius: 8px;
    background: #e63946;
    color: white;
    font-size: 15px;
    text-decoration: none;
}

.logout-btn:hover {
    background: #c82333;
}

html, body { margin:0; padding:0; font-family:'Poppins',sans-serif; background:#cfcfcf; display:flex; min-height:100vh; }
.sidebar {
    width: 220px;
    background: white;
    display: flex;
    flex-direction: column;
    padding: 20px 0;
    box-shadow: 2px 0 10px rgba(0,0,0,0.05);
}
.sidebar-pic {
    height: 80px;
    width: 80px;
    margin: 0 auto 20px auto;
    border-radius: 50%;
    overflow: hidden;
    cursor: pointer;
}
.sidebar-pic img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.sidebar nav { display:flex; flex-direction:column; gap:10px; }
.sidebar a {
    padding:12px 20px;
    text-decoration:none;
    color:#333;
    font-weight:500;
    border-left:4px solid transparent;
    transition: all 0.2s;
}
.sidebar a:hover { background:#f0f0f0; border-left:4px solid #007bff; color:#007bff; }
.sidebar a.active { background:#f0f0f0; border-left:4px solid #007bff; color:#007bff; }

.container { flex:1; display:flex; flex-direction:column; padding:20px; gap:10px; width: 1200px; }

.column { background:#ddd; border-radius:18px; padding:25px; display:flex; flex-direction:column; flex:1; }
h1 { text-align:center; margin-bottom:20px; }
label { font-weight:500; margin-bottom:5px; display:block; }
input[type=text], input[type=datetime-local], textarea, input[type=file] { width:100%; padding:10px; margin-bottom:15px; border-radius:10px; border:1px solid #aaa; box-sizing:border-box; font-size:14px; }
textarea { height:100px; resize:none; }
.btn-group { display:flex; gap:10px; margin-top:10px; }
.submit-btn, .nav-btn { background:#222; color:#fff; padding:8px 20px; border:none; border-radius:12px; font-size:16px; cursor:pointer; flex:1; text-align:center; text-decoration:none; }
.submit-btn:hover, .nav-btn:hover { background:#000; }
.category-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:10px; }
.radio-group label { display:flex; align-items:center; gap:5px; }
#otherInput { flex:1; }
.map-box { flex:1; border-radius:15px; overflow:hidden; margin-bottom:15px; height:300px; }

/* Layout: columns side by side */
.form-flex { display:flex; gap:10px; width:100%; flex:1; }

/* Responsive */
@media(max-width:900px){.container{flex-direction:column;}.form-flex{flex-direction:column;}.sidebar{width:100%;flex-direction:row;overflow-x:auto;} .sidebar nav{flex-direction:row;gap:10px;}}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <?php 
    // Sidebar profile pic (default if none)
    $sidebar_pic = (!empty($user['profile_pic']) && file_exists("uploads/".$user['profile_pic'])) 
                   ? "uploads/".$user['profile_pic'] 
                   : "user.png"; 
    ?>
    <div class="sidebar-pic" onclick="location.href='edit-profile.php'">
        <img src="<?= htmlspecialchars($sidebar_pic) ?>" alt="Profile">
    </div>

    <nav>
        <a href="dashboard.php" class="<?= $currentPage=='dashboard.php'?'active':'' ?>">Dashboard</a>
        <a href="submit-incident.php" class="<?= $currentPage=='submit-incident.php'?'active':'' ?>">Submit New Report</a>
        <a href="my-reports.php" class="<?= $currentPage=='my-reports.php'?'active':'' ?>">View My Reports</a>
        <a href="edit-profile.php" class="<?= $currentPage=='edit-profile.php'?'active':'' ?>">Edit Profile</a>
        <a href="#">Notifications</a>
      <a href="#" onclick="openLogoutModal()">Logout</a>

    </nav>
</div>

<!-- MAIN FORM CONTENT -->
<div class="container">
<form action="" method="POST" enctype="multipart/form-data" class="form-flex">

    <!-- LEFT COLUMN -->
    <div class="column">
        <h1>Incident Details</h1>

        <div class="radio-group">
            <div class="category-grid">
                <label><input type="radio" name="category" value="Garbage Issue" required> Garbage Issue</label>
                <label><input type="radio" name="category" value="Noise Complaint"> Noise Complaint</label>
                <label><input type="radio" name="category" value="Vandalism"> Vandalism</label>
                <label><input type="radio" name="category" value="Road Obstruction"> Road Obstruction</label>
                <label><input type="radio" name="category" value="Safety Hazard: Fire"> Safety Hazard: Fire</label>
                <label><input type="radio" name="category" value="Safety Hazard: Electrical"> Safety Hazard: Electrical</label>
                <label><input type="radio" name="category" value="Safety Hazard: Structural"> Safety Hazard: Structural</label>
                <label><input type="radio" name="category" value="Theft"> Theft</label>
                <label><input type="radio" name="category" value="Power Outage"> Power Outage</label>
                <label><input type="radio" name="category" value="Flood"> Flood</label>
                <label><input type="radio" name="category" value="Illegal Gambling"> Illegal Gambling</label>
                <label><input type="radio" name="category" value="Destruction of Property"> Destruction of Property</label>
                <label>
                    <input type="radio" name="category" value="Other" id="otherRadio"> Other:
                    <input type="text" name="other_category" id="otherInput" placeholder="Specify other incident" style="display:none;">
                </label>
            </div>
        </div>

        <label>Date & Time of Incident</label>
        <input type="datetime-local" name="datetime" required>

        <label>Description</label>
        <textarea name="description" required placeholder="Provide details about the incident..."></textarea>
    </div>

    <!-- RIGHT COLUMN -->
    <div class="column">
        <h1>Pin Location & Upload</h1>
        <div class="map-box" id="map"></div>

        <label>Location</label>
        <input type="text" name="location" placeholder="Type location...">

        <input type="hidden" name="pin_lat" id="pin_lat">
        <input type="hidden" name="pin_lng" id="pin_lng">

        <label>Upload Photos (Max 5)</label>
        <input type="file" name="photos[]" accept="image/*" multiple>

        <button type="submit" class="submit-btn">Submit Report</button>
    </div>

</form>
</div>
<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="logout-modal">
    <div class="logout-modal-content">
        <h2>Are you sure you want to logout?</h2>
        <p>You will need to login again to continue.</p>

        <div class="logout-buttons">
            <button class="cancel-btn" onclick="closeLogoutModal()">Cancel</button>
            <a href="index.php" class="logout-btn">Logout</a>
        </div>
    </div>
</div>

<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY"></script>
<script>
const map = new google.maps.Map(document.getElementById('map'), {
    center: {lat:12.8797, lng:121.7740},
    zoom:6
});

let marker;
map.addListener('click', function(event) {
    const lat = event.latLng.lat();
    const lng = event.latLng.lng();
    if(marker) marker.setPosition(event.latLng);
    else marker = new google.maps.Marker({position:event.latLng, map:map});
    document.getElementById('pin_lat').value = lat;
    document.getElementById('pin_lng').value = lng;
});

// Show/hide Other input
const otherRadio = document.getElementById('otherRadio');
const otherInput = document.getElementById('otherInput');
otherRadio.addEventListener('change', () => { otherInput.style.display = 'inline-block'; });
document.querySelectorAll('input[name="category"]').forEach(radio => {
    if(radio !== otherRadio) radio.addEventListener('change', () => { otherInput.style.display = 'none'; });
});


function openLogoutModal() {
    document.getElementById("logoutModal").style.display = "flex";
}

function closeLogoutModal() {
    document.getElementById("logoutModal").style.display = "none";
}


</script>

</body>
</html>
