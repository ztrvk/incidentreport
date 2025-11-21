<?php
session_start();
require '../db.php';  // Adjust path if db.php is elsewhere

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = 'Please fill in both email and password.';
    } else {
        // Query the admins table
        $stmt = $conn->prepare("SELECT id, username, first_name, password FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password'])) {
            // Successful login: Set session and redirect
            $_SESSION['admin_id'] = $admin['id'];
            header("Location: admin-dashboard.php");
            exit();
        } else {
            $message = 'Invalid email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login - WatchTower</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Montserrat&display=swap');

body {
    margin: 0;
    font-family: 'Montserrat', sans-serif;
    background: #e0e0e0;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.card {
    background: #f8f8f8;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    display: flex;
    width: 900px;
    max-width: 95vw;
    padding: 40px 50px;
    gap: 40px;
    color: #000;
}

.left {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding-right: 10px;
}

.logo {
    width: 500px;height: 300px;
    margin-bottom: 24px;
}

.headline {
    font-size: 28px;
    font-weight: 600;
    margin-bottom: 15px;
    line-height: 1.2;
}

.subtext {
    font-weight: 400;
    font-size: 16px;
    color: #222;
    line-height: 1.5;
}

.right {
    flex: 1;
    background: #fff;
    border-radius: 12px;
    padding: 40px 35px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.07);
}

.form-title {
    font-weight: 700;
    font-size: 18px;
    margin-bottom: 25px;
}

form {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

input[type="email"],
input[type="password"] {
    padding: 12px 15px;
    border-radius: 12px;
    border: 1.4px solid #999;
    font-size: 15px;
    outline: none;
    font-weight: 500;
    font-family: 'Montserrat', sans-serif;
    transition: border-color 0.2s ease;
}

input:focus {
    border-color: #222;
}

input::placeholder {
    color: #6a6a6a;
}

button {
    margin-top: 20px;
    width: 120px;
    background-color: #555555;
    color: white;
    font-size: 17px;
    font-weight: 500;
    padding: 12px 0;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    align-self: flex-start;
}

button:hover {
    background-color: #222;
}

.bottom-text {
    margin-top: 12px;
    font-size: 13px;
    font-weight: 400;
}

.bottom-text a {
    color: black;
    text-decoration: underline;
}

.bottom-text a:hover {
    color: #222;
}

.error-message {
    color: #cc0000;
    font-size: 14px;
    margin-bottom: 12px;
}

@media (max-width: 850px) {
    .card { flex-direction: column; padding: 30px 20px; }
    .left, .right { width: 100%; padding: 0; }
    .right { margin-top: 35px; box-shadow: none; padding: 0; }
    button { width: 100%; }
}
</style>
</head>
<body>
<main class="card">
<section class="left">
  <div class="logo">
    <img src="../sq.png" alt="Watchtower Logo" style="width:500px; height:auto;">
  </div>
  <h1 class="headline">Admin Login</h1>
  <p class="subtext">
    Access your dashboard to manage incidents, users, and reports.
  </p>
</section>

<section class="right">
  <h2 class="form-title">Sign In</h2>
  <?php if ($message): ?>
    <p class="error-message"><?= htmlspecialchars($message) ?></p>
  <?php endif; ?>
  <form method="post" action="admin-login.php" novalidate>
    <input type="email" name="email" placeholder="Email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required />
    <input type="password" name="password" placeholder="Password" required />
    <button type="submit">Login</button>
  </form>

  <p class="bottom-text">Don't have an account? <a href="admin-register.php">Register Here</a></p>
  <p class="bottom-text" style="font-size:10px; margin-top:100px; margin-left:160px;">
    <a href="../index.php">Back to Homepage</a>
  </p>
</section>
</main>
</body>
</html>
