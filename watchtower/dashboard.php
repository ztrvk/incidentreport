<?php
session_start();
require 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('You must be logged in.'); window.location='login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch incident counts
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) AS totalReports,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) AS inProgress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved
    FROM incidents
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$counts = $stmt->get_result()->fetch_assoc();

$totalReports = $counts['totalReports'] ?? 0;
$pending = $counts['pending'] ?? 0;
$inProgress = $counts['inProgress'] ?? 0;
$resolved = $counts['resolved'] ?? 0;

// Active page for sidebar
$currentPage = basename($_SERVER['PHP_SELF']);

// Sidebar profile picture
$sidebar_pic = (!empty($user['profile_pic']) && file_exists("uploads/".$user['profile_pic'])) 
               ? "uploads/".$user['profile_pic'] 
               : "user.png";

// Fetch recent activities (latest 5 incidents by report ID descending)
$recentActivity = [];
$activityStmt = $conn->prepare("SELECT id, category, datetime, status FROM incidents WHERE user_id = ? ORDER BY id DESC LIMIT 5");
$activityStmt->bind_param("i", $user_id);
$activityStmt->execute();
$result = $activityStmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recentActivity[] = [
        'title' => $row['category'] . " (" . $row['status'] . ")",
        'date' => $row['datetime'],
        'id' => $row['id']
    ];
}

// Fetch notifications for the logged-in user (DB-based)
$notifications = [];
$notifStmt = $conn->prepare("SELECT message, sent_at FROM notifications WHERE user_id = ? ORDER BY sent_at DESC LIMIT 5");
$notifStmt->bind_param("i", $user_id);
$notifStmt->execute();
$result = $notifStmt->get_result();
while ($row = $result->fetch_assoc()) {
    $notifications[] = htmlspecialchars($row['message']) . " (Sent: " . $row['sent_at'] . ")";
}
$notifStmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

body { font-family:'Inter',sans-serif; margin:0; padding:0; display:flex; min-height:100vh; background:#f4f4f4; }

/* SIDEBAR */
.sidebar { width:220px; background:white; display:flex; flex-direction:column; padding:20px 0; box-shadow:2px 0 10px rgba(0,0,0,0.05);}
.sidebar-pic { height:80px; width:80px; margin:0 auto 20px auto; border-radius:50%; overflow:hidden; cursor:pointer; }
.sidebar-pic img { width:100%; height:100%; object-fit:cover; }
.sidebar nav { display:flex; flex-direction:column; gap:10px; }
.sidebar a { padding:12px 20px; text-decoration:none; color:#333; font-weight:500; border-left:4px solid transparent; transition:all 0.2s; }
.sidebar a:hover { background:#f0f0f0; border-left:4px solid #007bff; color:#007bff; }
.sidebar a.active { background:#f0f0f0; border-left:4px solid #007bff; color:#007bff; font-weight:600; }

/* MAIN CONTENT */
.main-content { flex:1; display:flex; gap:20px; padding:40px; }

/* LEFT & RIGHT COLUMNS */
.left-column { flex:2; display:flex; flex-direction:column; gap:20px; }
.right-column { flex:1; display:flex; flex-direction:column; gap:20px; }

/* Cards */
.welcome-box, .action-card, .stats-container, .notifications, .side-box { background:white; border-radius:20px; box-shadow:0 4px 10px rgba(0,0,0,0.08); padding:20px; }

/* Welcome */
.welcome-box h1 { font-size:36px; margin:0 0 10px; font-weight:600; }
.welcome-box p { font-size:16px; color:#444; }

/* Action row */
.action-row { display:flex; gap:15px; }
.action-card { flex:1; height:120px; display:flex; flex-direction:column; justify-content:center; align-items:center; cursor:pointer; font-weight:500; font-size:16px; }
.action-card img { width:90px; height:80px; margin-bottom:8px; }

/* Stats & notifications */
.stats-container { display:flex; gap:10px; flex-wrap:wrap; }
.stats-box { flex:1; min-width:100px; text-align:center; padding:15px; border-radius:14px; border:1px solid #e9e9e9; background:linear-gradient(180deg,#ffffff,#f6f6f6); }
.stats-number { font-size:32px; font-weight:700; margin-top:5px; }

.notifications strong { display:block; margin-bottom:10px; }
.notif-item { padding:8px; border-radius:10px; border:1px solid #e6e6e6; margin-bottom:8px; background:#fff; font-size:14px; }

/* Recent activity & help */
.activity-item { padding:12px; border-radius:12px; border:1px solid #e6e6e6; margin-bottom:8px; background:linear-gradient(180deg,#fff,#fbfbfb); font-size:14px; }

@media(max-width:1100px){
    .main-content { flex-direction:column; padding:20px; }
    .action-row { flex-direction:column; }
}
</style>
</head>
<body>

<div class="sidebar">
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

<div class="main-content">

    <!-- LEFT COLUMN -->
    <div class="left-column">
        <div class="welcome-box">
            <h1>Welcome back, <?= htmlspecialchars($_SESSION['user'] ?? $user['first_name']) ?>!</h1>
            <p>Monitor your reports, stay updated, and help keep your community safe.</p>
        </div>

        <div class="action-row">
            <div class="action-card" onclick="location.href='submit-incident.php'">
                <img src="subrep.png" alt="Submit">Submit New Report
            </div>
            <div class="action-card" onclick="location.href='my-reports.php'">
                <img src="view.png" alt="My Reports">View My Reports
            </div>
            <div class="action-card" onclick="location.href='edit-profile.php'">
                <img src="edprof.png" alt="Profile">Edit Profile
            </div>
        </div>

        <div class="stats-container">
            <div class="stats-box">
                Total Reports<div class="stats-number"><?= htmlspecialchars($totalReports) ?></div>
            </div>
            <div class="stats-box">
                Pending<div class="stats-number"><?= htmlspecialchars($pending) ?></div>
            </div>
            <div class="stats-box">
                In Progress<div class="stats-number"><?= htmlspecialchars($inProgress) ?></div>
            </div>
            <div class="stats-box">
                Resolved<div class="stats-number"><?= htmlspecialchars($resolved) ?></div>
            </div>
        </div>

        <div class="notifications">
            <strong>🔔 Notifications</strong>
            <?php if (!empty($notifications)): ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="notif-item"><?= htmlspecialchars($n) ?></div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="notif-item">No new notifications.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div class="right-column">
      <div class="side-box">
    <h3>⏰ Recent Activity</h3>
    <?php if(!empty($recentActivity)): ?>
        <?php foreach ($recentActivity as $i => $activity): ?>
            <div class="activity-item">
                <strong><?= $i+1 ?></strong>
                <?= htmlspecialchars($activity['title']) ?><br>
                <small>Report ID: <?= $activity['id'] ?> | 
                    <a href="my-reports.php?report_id=<?= $activity['id'] ?>">View Details</a>
                </small>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="activity-item">No recent activity.</div>
    <?php endif; ?>
</div>


        <div class="side-box">
            <h3>📘 Need Help?</h3>
            <ol>
                <li>How to Submit a Report</li>
                <li>Understanding Report Status</li>
                <li>Contact Barangay Support</li>
            </ol>
        </div>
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
