<?php
session_start();
require 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('You must be logged in.'); window.location='login.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$picMessage = '';

// Fetch current user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle text/profile update form
if (isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name'] ?? $user['first_name']);
    $last_name  = trim($_POST['last_name'] ?? $user['last_name']);
    $email      = trim($_POST['email'] ?? $user['email']);
    $contact_no = trim($_POST['contact_no'] ?? $user['contact_no']);
    $password   = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!empty($password) && $password !== $confirm_password) {
        $message = "Passwords do not match!";
    } else {
        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, contact_no=?, password=? WHERE id=?");
            $stmt->bind_param("sssssi", $first_name, $last_name, $email, $contact_no, $password_hash, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, contact_no=? WHERE id=?");
            $stmt->bind_param("ssssi", $first_name, $last_name, $email, $contact_no, $user_id);
        }
        if ($stmt->execute()) {
            $message = "Profile updated successfully!";
            $_SESSION['user'] = $first_name . ' ' . $last_name;
        } else {
            $message = "Error updating profile: " . $conn->error;
        }
    }
    // Refresh user data
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

// Handle profile picture upload separately
if (isset($_POST['update_picture'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $fileName = "profile_" . $user_id . "." . $ext;
        $target = "uploads/" . $fileName;
        if (!file_exists("uploads")) mkdir("uploads", 0777, true);
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target)) {
            $stmt = $conn->prepare("UPDATE users SET profile_pic=? WHERE id=?");
            $stmt->bind_param("si", $fileName, $user_id);
            if ($stmt->execute()) {
                $picMessage = "Profile picture updated!";
            } else {
                $picMessage = "Error updating picture: " . $conn->error;
            }
        } else {
            $picMessage = "Failed to upload image.";
        }
    } else {
        $picMessage = "No file selected.";
    }
    // Refresh user data
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

// Sidebar picture
$sidebar_pic = (!empty($user['profile_pic']) && file_exists("uploads/".$user['profile_pic'])) 
               ? "uploads/".$user['profile_pic'] 
               : "user.png";

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profile</title>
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

body { font-family: 'Inter', sans-serif; margin:0; padding:0; display:flex; min-height:100vh; background:#f4f4f4; }
.sidebar { width: 220px; background:white; display:flex; flex-direction:column; padding:20px 0; box-shadow:2px 0 10px rgba(0,0,0,0.05); }
.sidebar-pic { height: 80px; width: 80px; margin: 0 auto 20px auto; border-radius:50%; overflow:hidden; cursor:pointer; }
.sidebar-pic img { width:100%; height:100%; object-fit:cover; }
.sidebar nav { display:flex; flex-direction:column; gap:10px; }
.sidebar a { padding:12px 20px; text-decoration:none; color:#333; font-weight:500; border-left:4px solid transparent; transition:all 0.2s; }
.sidebar a:hover { background:#f0f0f0; border-left:4px solid #007bff; color:#007bff; }
.sidebar a.active { background:#f0f0f0; border-left:4px solid #007bff; color:#007bff; }
.main-container { flex:1; padding:30px; display:flex; flex-wrap:wrap; gap:20px; }
.edit-box { background:white; padding:30px; border-radius:18px; box-shadow:0 4px 10px rgba(0,0,0,0.06); flex:1; min-width:300px; }
.edit-box h1 { margin-top:0; text-align:center; font-weight:600; }
label { display:block; margin-bottom:5px; font-weight:500; }
input[type=text], input[type=email], input[type=password], input[type=file] { width:100%; padding:10px; margin-bottom:15px; border-radius:10px; border:1px solid #aaa; box-sizing:border-box; font-size:14px; }
.submit-btn { background:#222; color:#fff; padding:12px 20px; border:none; border-radius:12px; font-size:16px; cursor:pointer; width:100%; }
.submit-btn:hover { background:#000; }
.message { margin-bottom:15px; text-align:center; font-weight:500; color:green; }
.error { color:red; }
.profile-pic { width:200px; height:200px; border-radius:50%; object-fit:cover; margin:0 auto 15px; display:block; }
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

<div class="main-container">

    <!-- Left Column: Edit Info -->
    <div class="edit-box">
        <h1>Edit Profile</h1>
        <?php if ($message): ?>
            <div class="message <?= strpos($message,'Error')!==false?'error':'' ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="update_profile" value="1">
            <label>First Name</label>
            <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>

            <label>Last Name</label>
            <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>

            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

            <label>Contact Number</label>
            <input type="text" name="contact_no" value="<?= htmlspecialchars($user['contact_no']) ?>" required>

            <label>New Password (leave blank to keep current)</label>
            <input type="password" name="password">

            <label>Confirm Password</label>
            <input type="password" name="confirm_password">

            <button type="submit" class="submit-btn">Update Profile</button>
        </form>
    </div>

    <!-- Right Column: Profile Picture -->
    <div class="edit-box">
        <h1>Profile Picture</h1>
        <?php if ($picMessage): ?>
            <div class="message <?= strpos($picMessage,'Error')!==false?'error':'' ?>"><?= htmlspecialchars($picMessage) ?></div>
        <?php endif; ?>
        <img src="<?= htmlspecialchars($sidebar_pic) ?>" alt="Profile Picture" class="profile-pic">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="update_picture" value="1">
            <label>Change Profile Picture</label>
            <input type="file" name="profile_pic" accept="image/*">
            <button type="submit" class="submit-btn">Upload Picture</button>
        </form>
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
