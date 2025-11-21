<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>WatchTower</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat&display=swap');
    body {
      margin: 0; padding: 0;
      font-family: 'Montserrat', sans-serif;
      background: linear-gradient(to right, #bbb, #eee);
      display: flex;
      flex-direction: column;
      height: 100vh;
      justify-content: center;
      align-items: center;
      text-align: center;
      color: black;
    }
    .logo {
      position: absolute;
      top: 20px;
      left: 20px;
      font-weight: 900;
      font-size: 24px;
      letter-spacing: 2px;
    }
    h1 {
      font-weight: 900;
      font-size: 48px;
      margin: 10px 0;
    }
    h2 {
      font-weight: 500;
      margin: 5px 0 20px 0;
    }
    p {
      font-weight: 400;
      margin-bottom: 40px;
    }
    .btn {
      border-radius: 25px;
      padding: 15px 40px;
      margin: 0 10px;
      font-weight: 400;
      font-size: 16px;
      cursor: pointer;
      border: 2px solid black;
      background-color: transparent;
      transition: all 0.3s ease;
    }
    .btn-primary {
      background-color: black;
      color: white;
      border: none;
    }
    .btn-primary:hover {
      background-color: #222;
    }
    .btn-outline:hover {
      background-color: black;
      color: white;
    }
    .btn-outline {
      background-color: transparent;
      color: black;
    }
    .btn-container {
      display: flex;
      justify-content: center;
    }

    /* MODAL STYLES */
    .modal-bg {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.55);
      backdrop-filter: blur(3px);
      justify-content: center;
      align-items: center;
      z-index: 999;
    }

    .modal-box {
      background: white;
      width: 350px;
      padding: 25px;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      text-align: center;
      animation: pop .22s ease-out;
    }

    @keyframes pop {
      from { transform: scale(0.85); opacity: 0; }
      to   { transform: scale(1); opacity: 1; }
    }

    .modal-box h2 {
      margin-bottom: 20px;
      font-size: 22px;
      font-weight: 700;
    }

    .modal-option {
      padding: 12px;
      background: black;
      color: white;
      border-radius: 12px;
      margin-bottom: 10px;
      cursor: pointer;
      transition: 0.2s;
      font-size: 16px;
      font-weight: 600;
    }

    .modal-option:hover {
      background: #333;
    }

    .close-btn {
      margin-top: 10px;
      background: transparent;
      border: none;
      cursor: pointer;
      font-size: 15px;
      color: black;
      text-decoration: underline;
    }
  </style>
</head>

<body>

  <div class="logo">WATCHTOWER</div>

  <h2>Report Incidents, Stay Informed</h2>
  <h1>KEEP YOUR COMMUNITY SAFE</h1>
  <p>Easily submit complaints or incidents to your Barangay or LGU and monitor updates in real time.</p>

  <div class="btn-container">
    <button class="btn btn-primary" onclick="openLoginModal()">Login</button>
    <button class="btn btn-outline" onclick="openRegisterModal()">Create an Account</button>
  </div>

  <!-- LOGIN MODAL -->
  <div class="modal-bg" id="loginModal">
    <div class="modal-box">
      <h2>Select Login Type</h2>
      <div class="modal-option" onclick="location.href='login.php?type=citizen'">Citizen Login</div>
      <div class="modal-option" onclick="location.href='admin/admin-login.php'">Admin Login</div>
      <div class="modal-option" onclick="location.href='lgu/lgu-login.php'">LGU Login</div>
      <button class="close-btn" onclick="closeLoginModal()">Cancel</button>
    </div>
  </div>

  <!-- REGISTER MODAL -->
  <div class="modal-bg" id="registerModal">
    <div class="modal-box">
      <h2>Select Account Type</h2>
      <div class="modal-option" onclick="location.href='register.php?type=citizen'">Citizen Account</div>
<div class="modal-option" onclick="location.href='admin/admin-register.php?type=admin'">Admin Account</div>
      <div class="modal-option" onclick="location.href='lgu/lgu-register.php'">LGU Account</div>
      <button class="close-btn" onclick="closeRegisterModal()">Cancel</button>
    </div>
  </div>

  <script>
    // LOGIN MODAL
    function openLoginModal() {
      document.getElementById('loginModal').style.display = 'flex';
    }
    function closeLoginModal() {
      document.getElementById('loginModal').style.display = 'none';
    }

    // REGISTER MODAL
    function openRegisterModal() {
      document.getElementById('registerModal').style.display = 'flex';
    }
    function closeRegisterModal() {
      document.getElementById('registerModal').style.display = 'none';
    }
  </script>

</body>
</html>
