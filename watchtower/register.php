<?php
session_start();
require 'db.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $first_name = trim($_POST['first_name']);
  $last_name = trim($_POST['last_name']);
  $contact_no = trim($_POST['contact_no']);
  $address = trim($_POST['address']);
  $email = trim($_POST['email']);
  $password = $_POST['password'];
  $confirm_password = $_POST['confirm_password'];

  if ($first_name && $last_name && $contact_no && $address && $email && $password && $confirm_password) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $message = 'Invalid email address.';
    } elseif ($password !== $confirm_password) {
      $message = "Passwords don't match.";
    } else {
      // Check if email already exists
      $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
      $stmt->bind_param("s", $email);
      $stmt->execute();
      $stmt->store_result();

      if ($stmt->num_rows > 0) {
        $message = 'Email already registered.';
      } else {
        $stmt->close();
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert user into database, adding first_name, last_name, contact_no, address fields
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, first_name, last_name, contact_no, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
        // Using email as username internally for now; or you can choose another unique identifier
        $username = $email;
        $stmt->bind_param("sssssss", $username, $email, $hashed_password, $first_name, $last_name, $contact_no, $address);

        if ($stmt->execute()) {
          $_SESSION['user'] = $username;
          header("Location: index.php");
          exit();
        } else {
          $message = 'Error during registration.';
        }
      }
      $stmt->close();
    }
  } else {
    $message = 'Please fill in all fields.';
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Create Account - Watchtower</title>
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
      user-select: none;
    }

    .card {
      background: #f8f8f8;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
      display: flex;
      width: 1000px;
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
      pointer-events: none;
      user-select: none;
    }

    .logo svg {
      display: block;
      width: 100%;
      height: auto;
    }

    .headline {
      font-size: 28px;
      font-weight: 600;
      margin-bottom: 15px;
      line-height: 1.2;
      user-select: text;
    }

    .subtext {
      font-weight: 400;
      font-size: 16px;
      color: #222;
      user-select: text;
      line-height: 1.5;
    }

    .right {
      flex: 1;
      background: #fff;
      border-radius: 12px;
      padding: 40px 35px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.07);
      user-select: none;
    }

    .form-title {
      font-weight: 700;
      font-size: 18px;
      margin-bottom: 25px;
      user-select: text;
    }

    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .row {
      display: flex;
      gap: 15px;
      user-select: none;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
      flex: 1;
      padding: 12px 15px;
      border-radius: 12px;
      border: 1.4px solid #999;
      font-size: 15px;
      outline: none;
      font-weight: 500;
      font-family: 'Montserrat', sans-serif;
      transition: border-color 0.2s ease;
      user-select: text;
    }

    input[type="text"]:focus,
    input[type="email"]:focus,
    input[type="password"]:focus {
      border-color: #222;
    }
    
    input::placeholder {
      color: #6a6a6a;
      font-weight: 400;
      user-select: none;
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
      user-select: none;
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
      user-select: text;
    }

    .bottom-text a {
      color: black;
      text-decoration: underline;
      cursor: pointer;
      user-select: text;
    }

    .bottom-text a:hover {
      color: #222;
    }

    .error-message {
      color: #cc0000;
      font-size: 14px;
      margin-bottom: 12px;
      user-select: text;
    }

    /* Responsive */
    @media (max-width: 850px) {
      .card {
        flex-direction: column;
        padding: 30px 20px;
      }
      .left, .right {
        width: 100%;
        padding: 0;
      }
      .right {
        margin-top: 35px;
        box-shadow: none;
        padding: 0;
      }
      button {
        width: 100%;
      }
      .row {
        flex-direction: column;
      }
    }
  </style>
</head>
<body>
  <main class="card" role="main">


<section class="left">
  <div class="logo" aria-hidden="true">
    <img src="sq.png" alt="Watchtower Logo" style="width:500px; height:auto; pointer-events:none; user-select:none;" />
  </div>

  <h1 class="headline">Get Started with Us</h1>
  <p class="subtext">
    Easily submit complaints or incidents to your Barangay or LGU and monitor updates in real time.
  </p>
</section>


    <section class="right" aria-label="Registration form section">
      <h2 class="form-title">Create your Account</h2>
      <?php if ($message): ?>
        <p class="error-message" role="alert"><?= htmlspecialchars($message) ?></p>
      <?php endif; ?>
      <form method="post" action="register.php" novalidate>
        <div class="row">
          <input type="text" name="first_name" placeholder="First Name" value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>" required />
          <input type="text" name="last_name" placeholder="Last Name" value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>" required />
        </div>
        <input type="text" name="contact_no" placeholder="Contact No." value="<?= isset($_POST['contact_no']) ? htmlspecialchars($_POST['contact_no']) : '' ?>" required />
        <input type="text" name="address" placeholder="Address" value="<?= isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '' ?>" required />
        <input type="email" name="email" placeholder="Email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required />
        <input type="password" name="password" placeholder="Password" required />
        <input type="password" name="confirm_password" placeholder="Confirm Password" required />
        <button type="submit">Sign Up</button>
      </form>
      <p class="bottom-text">Already a member? <a href="login.php">Sign In Here</a></p>
    </section>
  </main>
</body>
</html>
