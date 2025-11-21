<?php
session_start();
require '../db.php';  // Adjust path if needed


// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit();
}


// Fetch admin info
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT id, username, first_name FROM admins WHERE id = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();


if (!$admin) {
    session_unset();
    session_destroy();
    header("Location: admin-login.php");
    exit();
}


// Dashboard metrics with corrected statuses
$total_incidents_query = $conn->query("SELECT COUNT(*) as total FROM incidents");
if (!$total_incidents_query) {
    die("Query failed: " . $conn->error);
}
$total_incidents = $total_incidents_query->fetch_assoc()['total'];


$pending_incidents_query = $conn->query("SELECT COUNT(*) as total FROM incidents WHERE status='Pending Review'");
if (!$pending_incidents_query) {
    die("Query failed: " . $conn->error);
}
$pending_incidents = $pending_incidents_query->fetch_assoc()['total'];


$resolved_incidents_query = $conn->query("SELECT COUNT(*) as total FROM incidents WHERE status='Resolved'");
if (!$resolved_incidents_query) {
    die("Query failed: " . $conn->error);
}
$resolved_incidents = $resolved_incidents_query->fetch_assoc()['total'];


$rejected_incidents_query = $conn->query("SELECT COUNT(*) as total FROM incidents WHERE status='Rejected'");
if (!$rejected_incidents_query) {
    die("Query failed: " . $conn->error);
}
$rejected_incidents = $rejected_incidents_query->fetch_assoc()['total'];


// Active page for sidebar
$currentPage = basename($_SERVER['PHP_SELF']);


// Sidebar profile picture (default if none; admins might not have profile pics, so use a default)
$sidebar_pic = "admin.png";  // Replace with actual path if admins have profile pics


// Fetch recent activities (latest 5 incidents)
$recentActivity = [];
$activityStmt = $conn->prepare("
    SELECT i.id, i.category, i.datetime, i.status, u.first_name AS reporter_name
    FROM incidents i
    JOIN users u ON i.user_id = u.id
    ORDER BY i.id DESC LIMIT 5
");
$activityStmt->execute();
$result = $activityStmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recentActivity[] = [
        'title' => $row['category'] . " (" . $row['status'] . ") - Reported by " . $row['reporter_name'],
        'date' => $row['datetime'],
        'id' => $row['id']
    ];
}


// Fetch recent incidents for overview
$incidents_result = $conn->query("
    SELECT i.id, i.category, i.datetime AS incident_date, i.location, i.status, u.first_name AS reporter_name
    FROM incidents i
    JOIN users u ON i.user_id = u.id
    ORDER BY i.datetime DESC LIMIT 10
");
if (!$incidents_result) {
    die("Query failed: " . $conn->error);
}


// Fetch users for notify form
$users_result = $conn->query("SELECT id, first_name, last_name, email FROM users ORDER BY first_name");
if (!$users_result) {
    die("Query failed: " . $conn->error);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - WatchTower</title>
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
.left-column { 
    flex:2; 
    display:flex; 
    flex-direction:column; 
    gap:20px; 
    min-width:0;          /* allow children to use full width */
}
.right-column { flex:1; display:flex; flex-direction:column; gap:20px; }


/* Cards */
.welcome-box, .action-card, .stats-container, .incident-overview, .side-box, .notify-form { 
    background:white; 
    border-radius:20px; 
    box-shadow:0 4px 10px rgba(0,0,0,0.08); 
    padding:20px; 
}


/* Welcome */
.welcome-box h1 { font-size:36px; margin:0 0 10px; font-weight:600; }
.welcome-box p { font-size:16px; color:#444; }


/* Action row */
.action-row { display:flex; gap:15px; }
.action-card { flex:1; height:120px; display:flex; flex-direction:column; justify-content:center; align-items:center; cursor:pointer; font-weight:500; font-size:16px; }
.action-card img { width:90px; height:80px; margin-bottom:8px; }


/* Stats & incident overview */
.stats-container { display:flex; gap:10px; flex-wrap:wrap; }
.stats-box { flex:1; min-width:100px; text-align:center; padding:15px; border-radius:14px; border:1px solid #e9e9e9; background:linear-gradient(180deg,#ffffff,#f6f6f6); }
.stats-number { font-size:32px; font-weight:700; margin-top:5px; }


/* Incident overview: UPDATED to maximize horizontal space */
.incident-overview {
    background:white;
    border-radius:20px;
    box-shadow:0 4px 10px rgba(0,0,0,0.08);
    padding:12px 12px;   /* reduced padding */
    width:100%;          /* fill left column */
    overflow-x:auto;     /* allow horizontal scroll if needed */
}

.incident-overview strong { display:block; margin-bottom:10px; }

.incident-overview table { 
    width:100%; 
    border-collapse:collapse; 
    margin-top:10px; 
    table-layout:auto;       /* let columns expand based on content */
}
.incident-overview table th, .incident-overview table td { 
    border:1px solid #e6e6e6; 
    padding:8px; 
    text-align:left; 
    font-size:14px; 
}
.incident-overview table th { background:#f0f0f0; font-weight:600; }

.btn { padding:5px 10px; border:none; border-radius:5px; cursor:pointer; font-size:12px; }
.btn-view { background:#3498db; color:white; }
.btn-approve { background:#2ecc71; color:white; }
.btn-reject { background:#e74c3c; color:white; }


/* Notify form */
.notify-form form { display:flex; flex-direction:column; gap:10px; }
.notify-form label { font-weight:500; }
.notify-form select, .notify-form textarea { padding:8px; border-radius:8px; border:1px solid #ccc; font-size:14px; }
.notify-form button { padding:10px; background:#007bff; color:white; border:none; border-radius:8px; cursor:pointer; font-size:16px; }
.notify-form button:hover { background:#0056b3; }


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
    <div class="sidebar-pic" onclick="location.href='admin-settings.php'">  <!-- Assuming admin profile edit -->
        <img src="<?= htmlspecialchars($sidebar_pic) ?>" alt="Admin Profile">
    </div>


    <nav>
        <a href="admin-dashboard.php" class="<?= $currentPage=='admin-dashboard.php'?'active':'' ?>">Dashboard</a>
        <a href="incidents.php" class="<?= $currentPage=='incidents.php'?'active':'' ?>">Incident Reports</a>
        <a href="categories.php" class="<?= $currentPage=='categories.php'?'active':'' ?>">Categories</a>
        <a href="users.php" class="<?= $currentPage=='users.php'?'active':'' ?>">Users</a>
        <a href="analytics.php" class="<?= $currentPage=='analytics.php'?'active':'' ?>">Analytics</a>
        <a href="settings.php" class="<?= $currentPage=='settings.php'?'active':'' ?>">Settings</a>
        <a href="#" onclick="openLogoutModal()">Logout</a>
    </nav>
</div>


<div class="main-content">


    <!-- LEFT COLUMN -->
    <div class="left-column">
        <div class="welcome-box">
            <h1>Welcome back, <?= htmlspecialchars($admin['first_name']) ?>!</h1>
            <p>Manage incidents, users, and reports to keep the community safe.</p>
        </div>


        <div class="action-row">
            <div class="action-card" onclick="location.href='incidents.php'">
                <img src="manage-incidents.png" alt="Manage Incidents">Manage Incidents
            </div>
            <div class="action-card" onclick="location.href='users.php'">
                <img src="view-users.png" alt="View Users">View Users
            </div>
            <div class="action-card" onclick="location.href='analytics.php'">
                <img src="analytics.png" alt="Analytics">Analytics
            </div>
            <div class="action-card" onclick="location.href='settings.php'">
                <img src="settings.png" alt="Settings">Settings
            </div>
        </div>


        <div class="stats-container">
            <div class="stats-box">
                Total Incidents<div class="stats-number"><?= htmlspecialchars($total_incidents) ?></div>
            </div>
            <div class="stats-box">
                Pending<div class="stats-number"><?= htmlspecialchars($pending_incidents) ?></div>
            </div>
            <div class="stats-box">
                Resolved<div class="stats-number"><?= htmlspecialchars($resolved_incidents) ?></div>
            </div>
            <div class="stats-box">
                Rejected<div class="stats-number"><?= htmlspecialchars($rejected_incidents) ?></div>
            </div>
        </div>


        <div class="incident-overview">
            <strong>📋 Incident Overview</strong>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Date & Time</th>
                        <th>Location</th>
                        <th>Reported By</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($incident = $incidents_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $incident['id']; ?></td>
                        <td><?php echo htmlspecialchars($incident['category']); ?></td>
                        <td><?php echo $incident['incident_date']; ?></td>
                        <td><?php echo htmlspecialchars($incident['location']); ?></td>
                        <td><?php echo htmlspecialchars($incident['reporter_name']); ?></td>
                        <td><?php echo $incident['status']; ?></td>
                        <td>
                            <button class="btn btn-view">View</button>
                            <button class="btn btn-approve">Approve</button>
                            <button class="btn btn-reject">Reject</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>


    <!-- RIGHT COLUMN -->
    <div class="right-column">
        <div class="side-box">
            <h3>⏰ Recent Reports</h3>
            <?php if(!empty($recentActivity)): ?>
                <?php foreach ($recentActivity as $i => $activity): ?>
                    <div class="activity-item">
                        <strong><?= $i+1 ?></strong>
                        <?= htmlspecialchars($activity['title']) ?><br>
                        <small>Report ID: <?= $activity['id'] ?> | 
                            <a href="incidents.php?view=<?= $activity['id'] ?>">View Details</a>
                        </small>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="activity-item">No recent reports.</div>
            <?php endif; ?>
        </div>


        <div class="notify-form">
            <h3>📢 Notify Citizen</h3>
            <form action="send-notification.php" method="post">  <!-- Adjust action to your handler -->
                <label for="user_id">Select Citizen:</label>
                <select name="user_id" id="user_id" required>
                    <option value="all">-- Select All Users --</option>
                    <?php while($user = $users_result->fetch_assoc()): ?>
                        <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')') ?></option>
                    <?php endwhile; ?>
                </select>
                <label for="message">Message:</label>
                <textarea name="message" id="message" rows="4" placeholder="Enter notification message..." required></textarea>
                <button type="submit">Send Notification</button>
            </form>
        </div>


        <div class="side-box">
            <h3>📘 Admin Help</h3>
            <ol>
                <li>How to Review Incident Reports</li>
                <li>Managing User Accounts</li>
                <li>Generating Analytics Reports</li>
                <li>Contact Support</li>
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
            <a href="admin-login.php" class="logout-btn">Logout</a>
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
