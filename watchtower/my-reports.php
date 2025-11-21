<?php
session_start();
require 'db.php';


// Fetch all reports for the logged-in user
$user_id = $_SESSION['user_id'] ?? 0;
$reports = [];

if ($user_id) {
    $stmt = $conn->prepare("SELECT * FROM incidents WHERE user_id = ? ORDER BY datetime DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}


// Determine selected report
$selected_report_id = $_GET['report_id'] ?? null;
$selected_report = null;
$photos = [];

if ($selected_report_id) {
    $stmt = $conn->prepare("SELECT * FROM incidents WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $selected_report_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $selected_report = $res->fetch_assoc();

    $stmt = $conn->prepare("SELECT * FROM incident_photos WHERE incident_id = ?");
    $stmt->bind_param("i", $selected_report_id);
    $stmt->execute();
    $photo_res = $stmt->get_result();
    while ($row = $photo_res->fetch_assoc()) {
        $photos[] = $row;
    }
}



// Fetch user info (for profile pic and name)
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
// For active sidebar
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Reports</title>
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

body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    display: flex;
    min-height: 100vh;
    background: #f2f2f2;
}

/* SIDEBAR */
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
.sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.sidebar a {
    padding: 12px 20px;
    text-decoration: none;
    color: #333;
    font-weight: 500;
    border-left: 4px solid transparent;
    transition: all 0.2s;
}
.sidebar a:hover, .sidebar a.active {
    background: #f0f0f0;
    border-left: 4px solid #007bff;
    color: #007bff;
}

/* MAIN CONTENT */
.container {
    display: flex;
    flex: 1;
    gap: 20px;
    padding: 20px;
    box-sizing: border-box;
}
.column {
    background: #fff;
    border-radius: 15px;
    padding: 20px;
    overflow-y: auto;
}
.left { flex: 1; max-width: 300px; }
.right { flex: 2; }

h2 { margin-top: 0; margin-bottom: 15px; font-size: 22px; text-align: center; }

.report-preview { border-bottom: 1px solid #ddd; padding: 10px 0; }
.report-preview:last-child { border-bottom: none; }

.label { font-weight: 600; }

.view-btn {
    padding: 6px 12px;
    background: #222;
    color: #fff;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
}
.view-btn:hover { background: #000; }

.details-section {
    margin-bottom: 20px;
    border: 1px solid #ccc;
    padding: 15px;
    border-radius: 10px;
}

.details-section h3 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 18px;
    border-bottom: 1px solid #ddd;
    padding-bottom: 5px;
}

.details-grid {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.details-grid div {
    flex: 1 1 200px;
    min-width: 200px;
}

.timeline { border-left: 3px solid #222; padding-left: 10px; margin-left: 5px; }
.timeline div { margin-bottom: 10px; }

.photo-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 10px;
}

/* Responsive */
@media (max-width: 1100px) {
    body { flex-direction: column; }
    .sidebar { width: 100%; flex-direction: row; overflow-x: auto; }
    .sidebar nav { flex-direction: row; gap: 10px; }
    .container { flex-direction: column; padding: 10px; }
    .left, .right { max-width: 100%; }
}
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
<!-- MAIN CONTENT -->
<div class="container">

    <!-- LEFT COLUMN: List -->
    <div class="column left">
        <h2>All Reports</h2>
        <?php foreach ($reports as $report): ?>
            <div class="report-preview">
                <div><span class="label">Report No:</span> #<?= $report['id'] ?></div>
                <div><span class="label">Category:</span> <?= htmlspecialchars($report['category']) ?></div>
                <div><span class="label">Date Submitted:</span> <?= date('M d, Y', strtotime($report['datetime'])) ?></div>
                <div><span class="label">Status:</span> <?= $report['status'] ?? 'In Progress' ?></div>
                <a href="?report_id=<?= $report['id'] ?>" class="view-btn">View Details</a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- RIGHT COLUMN: Details -->
    <div class="column right">
        <h2>Incident Report Details</h2>

        <?php if ($selected_report): ?>
            
            <!-- FIRST ROW: Report Info + Category Info -->
            <div class="details-section details-grid">
                <div>
                    <div><span class="label">Report No.:</span> #<?= $selected_report['id'] ?></div>
                    <div><span class="label">Status:</span> <?= $selected_report['status'] ?? 'In Progress' ?></div>
                    <div><span class="label">Submitted:</span> <?= date('M d, Y', strtotime($selected_report['datetime'])) ?></div>
                </div>
                <div>
                    <div><span class="label">Category:</span> <?= htmlspecialchars($selected_report['category']) ?></div>
                    <div><span class="label">Date:</span> <?= date('M d, Y', strtotime($selected_report['datetime'])) ?></div>
                    <div><span class="label">Time:</span> <?= date('h:i A', strtotime($selected_report['datetime'])) ?></div>
                    <div><span class="label">Location:</span> <?= htmlspecialchars($selected_report['location']) ?></div>
                </div>
            </div>

            <!-- DESCRIPTION & PHOTOS -->
            <div class="details-section" style="display:flex; gap:20px; flex-wrap:wrap;">
                <div style="flex:1 1 300px; min-width:300px;">
                    <h3>Description</h3>
                    <p><?= nl2br(htmlspecialchars($selected_report['description'])) ?></p>
                </div>
                <div style="flex:1 1 300px; min-width:300px;">
                    <h3>Photos</h3>
                    <?php if (!empty($photos)): ?>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(100px,1fr)); gap:10px;">
                            <?php foreach ($photos as $photo): ?>
                                <div style="width:100%; aspect-ratio:1/1; border:1px solid #ccc; border-radius:10px; overflow:hidden;">
                                    <img src="uploads/<?= htmlspecialchars($photo['file_path']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p>No photos uploaded.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TIMELINE -->
            <div class="details-section">
                <h3>Timeline & Updates</h3>
                <div class="timeline">
                    <div>Report Submitted: <?= date('M d, Y - h:i A', strtotime($selected_report['datetime'])) ?></div>
                    <div>Reviewed by Staff: 12-5-25 5:00 PM</div>
                    <div>Officer Assigned: PO2 Dela Cruz</div>
                    <div>In Progress: 12-5-25 5:20 PM</div>
                    <div>Resolved: 12-6-25 8:00 PM</div>
                </div>
            </div>

            <!-- ASSIGNED OFFICER -->
            <div class="details-section">
                <h3>Assigned Officer</h3>
                <div><span class="label">Name:</span> Officer Juan Dela Cruz</div>
                <div><span class="label">Contact:</span> 09123456789</div>
                <div><span class="label">Role:</span> Barangay Peacekeeping Team</div>
            </div>

        <?php else: ?>
            <p>Select a report from the left to view details.</p>
        <?php endif; ?>

    </div>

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
<script>
function openLogoutModal() {
    document.getElementById("logoutModal").style.display = "flex";
}

function closeLogoutModal() {
    document.getElementById("logoutModal").style.display = "none";
}
</script>

</body>
</html>
