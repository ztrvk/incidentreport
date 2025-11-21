<?php
session_start();
require 'db.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $email = trim($_POST['email']);
  $password = $_POST['password'];

  if (!empty($email) && !empty($password)) {
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
      $user = $result->fetch_assoc();

      if (password_verify($password, $user['password'])) {

        // 🔥 REQUIRED FIXES — STORE USER ID
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $email;

        header("Location: dashboard.php");
        exit();
      } else {
        $message = "Incorrect password.";
      }
    } else {
      $message = "Email not found.";
    }
    $stmt->close();
  } else {
    $message = 'Please fill all fields.';
  }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Login - Watchtower</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins&display=swap');

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(to bottom, #b0b0b0, #eee);
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      color: #000;
    }

    .container {
      display: flex;
      max-width: 900px;
      width: 90%;
      background: transparent;
      gap: 2rem;
      align-items: center;
      justify-content: center;
    }

    .left {
      flex: 1;
      text-align: center;
      user-select: none;
    }

    .left h2 {
      font-weight: 500;
      font-size: 26px;
      margin-bottom: 1rem;
    }

    .logo {
      width: 180px;
      margin: 0 auto 25px;
      user-select: none;
      pointer-events: none;
    }

    .logo img {
      display: block;
      margin: 0 auto;
      max-width: 180px;
      height: auto;
    }

    .right {
      flex: 1;
      background: #fff;
      padding: 3rem 2.5rem;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgb(0 0 0 / 0.1);
      max-width: 400px;
    }

    .right h3 {
      font-weight: 500;
      font-size: 22px;
      margin-bottom: 30px;
      text-align: left;
    }

    form {
      display: flex;
      flex-direction: column;
    }

    label {
      display: block;
      font-size: 14px;
      margin-bottom: 6px;
      font-weight: 400;
    }

    input[type=email],
    input[type=password] {
      font-family: 'Poppins', sans-serif;
      font-size: 16px;
      padding: 8px 36px 8px 10px;
      border: none;
      border-bottom: 1.5px solid black;
      outline: none;
      margin-bottom: 20px;
      background: transparent;
    }

    .password-wrapper {
      position: relative;
      margin-bottom: 5px;
    }

    .toggle-password {
      position: absolute;
      right: 10px;
      top: 8px;
      cursor: pointer;
      width: 20px;
      height: 20px;
      fill: black;
      user-select: none;
    }

    .error-message {
      color: red;
      font-size: 14px;
      margin-bottom: 20px;
      user-select: none;
    }

    .forgot-link {
      font-size: 13px;
      color: black;
      text-decoration: underline;
      cursor: pointer;
      margin-bottom: 20px;
      user-select: none;
      width: fit-content;
    }

    button {
      background-color: #222;
      color: white;
      border: none;
      border-radius: 20px;
      padding: 12px 0;
      font-size: 18px;
      font-weight: 400;
      cursor: pointer;
      transition: background-color 0.3s ease;
      user-select: none;
    }

    button:hover {
      background-color: #444;
    }

    .register-link {
      margin-top: 18px;
      font-size: 13px;
      font-weight: 400;
      color: #222;
      text-align: center;
      user-select: none;
    }

    .register-link a {
      color: black;
      text-decoration: underline;
      cursor: pointer;
    }

    .register-link a:hover {
      color: #444;
    }

    @media screen and (max-width: 850px) {
      .container {
        flex-direction: column;
      }
      .left {
        margin-bottom: 2rem;
      }
      .right {
        max-width: 100%;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="left" aria-label="Welcome Section">
      <h2>Welcome to Watchtower!</h2>
      <div class="logo" aria-hidden="true">
        <img src="sq.png" alt="Watchtower Logo" />
      </div>
    </div>

    <div class="right" aria-label="Login Form Section">
      <h3>Login to Your Account</h3>
      <?php if ($message): ?>
        <div class="error-message" role="alert"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>
      <form method="post" action="login.php" novalidate>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Email" required autocomplete="email" />

        <label for="password">Password</label>
        <div class="password-wrapper">
          <input type="password" id="password" name="password" placeholder="Password" required autocomplete="current-password" />
          <svg class="toggle-password" id="togglePassword" viewBox="0 0 24 24" tabindex="0" aria-label="Toggle password visibility" role="button" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 4.5c-7.73 0-11 7.5-11 7.5s3.27 7.5 11 7.5 11-7.5 11-7.5-3.27-7.5-11-7.5zm0 12c-2.485 0-4.5-2.015-4.5-4.5S9.515 7.5 12 7.5 16.5 9.515 16.5 12s-2.015 4.5-4.5 4.5zm0-7.5c-1.657 0-3 1.343-3 3s1.343 3 3 3 3-1.343 3-3-1.343-3-3-3z"/>
          </svg>
        </div>
        <a href="#" class="forgot-link">Forgot Password?</a>
        <button type="submit">Sign In</button>
      </form>

      <div class="register-link">[Don't have an account? <a href="register.php">Register Now</a>]</div>
    </div>
  </div>

  <script>
    // Toggle password visibility
    const togglePassword = document.querySelector('#togglePassword');
    const passwordInput = document.querySelector('#password');

    togglePassword.addEventListener('click', () => {
      const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordInput.setAttribute('type', type);

      if(type === 'text'){
        togglePassword.innerHTML = '<path d="M12 6C7 6 3.73 10.27 3.73 10.27s2.84 3.73 8.27 3.73 8.27-3.73 8.27-3.73S17 6 12 6zM12 16c-2.75 0-5-2.25-5-5s2.25-5 5-5 5 2.25 5 5-2.25 5-5 5z"/><circle cx="12" cy="11" r="2"/>';
      } else {
        togglePassword.innerHTML = '<path d="M12 4.5c-7.73 0-11 7.5-11 7.5s3.27 7.5 11 7.5 11-7.5 11-7.5-3.27-7.5-11-7.5zm0 12c-2.485 0-4.5-2.015-4.5-4.5S9.515 7.5 12 7.5 16.5 9.515 16.5 12s-2.015 4.5-4.5 4.5zm0-7.5c-1.657 0-3 1.343-3 3s1.343 3 3 3 3-1.343 3-3-1.343-3-3-3z"/>';
      }
    });

    togglePassword.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        togglePassword.click();
      }
    });
  </script>
</body>
</html>
