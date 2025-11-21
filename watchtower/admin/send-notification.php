<?php
session_start();
require '../db.php';  // Adjust path to your db.php

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id'] ?? 0); // 0 means all users
    $notification_message = trim($_POST['message'] ?? '');

    if (empty($notification_message)) {
        $message = 'Please enter a message.';
    } else {
        if ($user_id === 0) {
            // Send to all users
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) SELECT id, ? FROM users");
            $stmt->bind_param("s", $notification_message);
        } else {
            // Send to a specific user
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $notification_message);
        }

        if ($stmt->execute()) {
            $message = 'Notification sent successfully!';
        } else {
            $message = 'Failed to send notification: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Redirect back to dashboard with message
$_SESSION['notification_message'] = $message;
header("Location: admin-dashboard.php");
exit();
?>
