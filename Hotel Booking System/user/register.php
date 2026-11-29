<?php
session_start();

require_once __DIR__ . "/../includes/auth_helper.php";

$redirect = !empty($_GET['redirect']) ? $_GET['redirect'] : (!empty($_POST['redirect']) ? $_POST['redirect'] : '');
if (preg_match('/^(?:https?:|\/\/)/i', $redirect)) {
    $redirect = '';
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) {
    die("Database connection failed");
}

$msg = "";
$name = "";
$email = "";
$phone = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name     = isset($_POST["name"]) ? trim($_POST["name"]) : "";
    $email    = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $phone    = isset($_POST["phone"]) ? trim($_POST["phone"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";
    $confirm  = isset($_POST["confirm"]) ? $_POST["confirm"] : "";

    if ($name == "" || $email == "" || $phone == "" ||
        $password == "" || $confirm == "") {

        $msg = "Please fill all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $msg = "Enter a valid email address.";

    } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {

        $msg = "Enter a valid 10-digit phone number.";

    } elseif (strlen($password) < 6) {

        $msg = "Password must contain at least 6 characters.";

    } elseif ($password !== $confirm) {

        $msg = "Passwords do not match.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {

            $msg = "Email is already registered.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, phone, password_hash, role, status)
                VALUES (?, ?, ?, ?, 'USER', 'ACTIVE')"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $phone,
                $hash
            );

            if ($stmt->execute()) {
                $target = "login.php?registered=1" . ($redirect ? "&redirect=" . urlencode($redirect) : "");
                header("Location: " . $target);
                exit;
            }

            $msg = "Registration failed.";
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register | Hotel Booking</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.container {
    width: 100%;
    max-width: 430px;
    padding: 20px;
}

.card {
    background: #fff;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,.08);
}

h1 {
    text-align: center;
    color: #1e293b;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #64748b;
    font-size: 14px;
    margin-bottom: 25px;
}

.message {
    background: #fee2e2;
    color: #b91c1c;
    padding: 11px;
    border-radius: 6px;
    text-align: center;
    font-size: 14px;
    margin-bottom: 18px;
}

.form-group {
    margin-bottom: 16px;
}

label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 6px;
    color: #334155;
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
    border: none;
    border-radius: 6px;
    background: #2563eb;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 5px;
}

button:hover {
    background: #1d4ed8;
}

.login {
    text-align: center;
    margin-top: 20px;
    font-size: 14px;
    color: #64748b;
}

.login a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}

.home {
    text-align: center;
    margin-top: 12px;
}

.home a {
    color: #64748b;
    text-decoration: none;
    font-size: 13px;
}

</style>

</head>

<body>

<div class="container">

    <div class="card">

        <h1>Create Account</h1>

        <p class="subtitle">
            Register for our Hotel Booking System
        </p>

        <?php if ($msg): ?>
            <div class="message">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?php if ($redirect): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Full Name</label>
                <input
                    type="text"
                    name="name"
                    placeholder="Enter your full name"
                    value="<?= htmlspecialchars($name) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input
                    type="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input
                    type="text"
                    name="phone"
                    placeholder="10 digit phone number"
                    maxlength="10"
                    value="<?= htmlspecialchars($phone) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Minimum 6 characters"
                    minlength="6"
                    required
                >
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input
                    type="password"
                    name="confirm"
                    placeholder="Confirm your password"
                    minlength="6"
                    required
                >
            </div>

            <button type="submit">
                Create Account
            </button>

        </form>

        <div class="login">
            Already have an account?
            <a href="login.php<?= $redirect ? '?redirect=' . urlencode($redirect) : '' ?>">Login</a>
        </div>

        <div class="home">
            <a href="home.php">← Back to Home</a>
        </div>

    </div>

</div>

</body>
</html>