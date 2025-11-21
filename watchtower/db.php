<?php
$servername = "localhost";
$username = "root";  // Set your DB username
$password = "";      // Set your DB password
$dbname = "watchtower_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}
?>
