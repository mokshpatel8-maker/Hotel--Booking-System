<?php
session_start();

require_once __DIR__ . "/../includes/auth_helper.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "hotel_booking_system"
);

if ($conn->connect_error) {
    die("Database connection failed");
}

$user_id = $_SESSION['user_id'];
$msg = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if ($current == "" || $new == "" || $confirm == "") {

        $msg = "Please fill all fields.";

    } elseif (strlen($new) < 6) {

        $msg = "New password must contain at least 6 characters.";

    } elseif ($new !== $confirm) {

        $msg = "New passwords do not match.";

    } else {

        /* Get current password */
        $stmt = $conn->prepare(
            "SELECT password_hash FROM users WHERE user_id = ?"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($current, $user['password_hash'])) {

            $msg = "Current password is incorrect.";

        } else {

            /* Update password */
            $hash = password_hash($new, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "UPDATE users
                 SET password_hash = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param("si", $hash, $user_id);

            if ($stmt->execute()) {
                $msg = "Password changed successfully.";
                $success = true;
            } else {
                $msg = "Unable to change password.";
            }

            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Change Password | Hotel Booking</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card {
    width: 100%;
    max-width: 430px;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 6px 25px rgba(0,0,0,.08);
}

h1 {
    color: #1e293b;
    margin-bottom: 8px;
}

.subtitle {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 25px;
}

.message {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 20px;
    background: <?= $success ? '#dcfce7' : '#fee2e2' ?>;
    color: <?= $success ? '#166534' : '#991b1b' ?>;
    font-size: 14px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 7px;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
}

input:focus {
    outline: none;
    border-color: #2563eb;
}

button {
    width: 100%;
    padding: 13px;
    border: 0;
    border-radius: 6px;
    background: #2563eb;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.links {
    text-align: center;
    margin-top: 20px;
    font-size: 14px;
}

.links a {
    color: #2563eb;
    text-decoration: none;
    margin: 0 6px;
}

</style>

</head>

<body>

<div class="card">

    <h1>Change Password</h1>

    <p class="subtitle">
        Keep your account secure with a strong password.
    </p>

    <?php if ($msg): ?>

        <div class="message">
            <?= htmlspecialchars($msg) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>Current Password</label>

            <input
                type="password"
                name="current_password"
                required
            >

        </div>

        <div class="form-group">

            <label>New Password</label>

            <input
                type="password"
                name="new_password"
                minlength="6"
                required
            >

        </div>

        <div class="form-group">

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="6"
                required
            >

        </div>

        <button type="submit">
            Update Password
        </button>

    </form>

    <div class="links">

        <a href="profile.php">Profile</a> |
        <a href="index.php">Home</a>

    </div>

</div>

</body>

</html>