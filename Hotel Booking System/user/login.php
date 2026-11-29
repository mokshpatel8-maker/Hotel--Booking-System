<?php
session_start();

require_once __DIR__ . "/../includes/auth_helper.php";

$redirect = !empty($_GET['redirect']) ? $_GET['redirect'] : (!empty($_POST['redirect']) ? $_POST['redirect'] : 'home.php');
if (preg_match('/^(?:https?:|\/\/)/i', $redirect)) {
    $redirect = 'home.php';
}

if (isset($_SESSION['user_id'])) {
    header("Location: " . $redirect);
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) {
    die("Database connection failed");
}

$msg = "";
$success_msg = "";

if (isset($_GET['registered'])) {
    $success_msg = "Account created successfully! Please log in.";
}

$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";

    if ($email === "" || $password === "") {
        $msg = "Please enter email and password.";
    } else {

        $stmt = $conn->prepare("
            SELECT user_id, full_name, password_hash, role, status
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if (
            $user &&
            password_verify($password, $user["password_hash"])
        ) {
            if (strtoupper($user["status"]) !== "ACTIVE") {
                $msg = "Your account is " . strtolower($user["status"]) . ". Please contact support.";
            } else {
                session_regenerate_id(true);

                $_SESSION["user_id"]   = $user["user_id"];
                $_SESSION["user_name"] = $user["full_name"];
                $_SESSION["role"]      = $user["role"];

                if (strtoupper($user["role"]) === "ADMIN") {
                    $_SESSION["admin_id"]   = $user["user_id"];
                    $_SESSION["admin_name"] = $user["full_name"];
                }

                header("Location: " . $redirect);
                exit;
            }
        } else {
            $msg = "Invalid email or password.";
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

<title>Login | Hotel Booking</title>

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

.card {
    width: 100%;
    max-width: 400px;
    background: white;
    padding: 32px;
    border-radius: 12px;
    box-shadow: 0 6px 25px rgba(0,0,0,.08);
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
    color: #991b1b;
    padding: 11px;
    border-radius: 6px;
    text-align: center;
    font-size: 14px;
    margin-bottom: 18px;
}

.group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 7px;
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

.register {
    text-align: center;
    margin-top: 20px;
    color: #64748b;
    font-size: 14px;
}

.register a,
.home a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}

.home {
    text-align: center;
    margin-top: 12px;
    font-size: 13px;
}

</style>

</head>

<body>

<div class="card">

    <h1>Welcome Back</h1>

    <p class="subtitle">
        Login to your Hotel Booking account
    </p>

    <?php if ($success_msg): ?>
        <div style="background:#dcfce7; color:#15803d; padding:11px; border-radius:6px; text-align:center; font-size:14px; margin-bottom:18px; border:1px solid #bbf7d0;">
            <?= htmlspecialchars($success_msg) ?>
        </div>
    <?php endif; ?>

    <?php if ($msg): ?>
        <div class="message">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

        <div class="group">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                value="<?= htmlspecialchars($email) ?>"
                required
                autocomplete="email"
            >

        </div>

        <div class="group">

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >

        </div>

        <button type="submit">
            Login
        </button>

    </form>

    <div style="margin-top:16px; padding:10px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af; text-align:center; line-height: 1.5;">
        <strong>Demo Account:</strong> user@gmail.com &nbsp;|&nbsp; <strong>Password:</strong> user123
    </div>

    <div class="register">
        Don't have an account?
        <a href="register.php<?= !empty($redirect) && $redirect !== 'home.php' ? '?redirect=' . urlencode($redirect) : '' ?>">Register</a>
    </div>

    <div class="home" style="display: flex; justify-content: center; gap: 15px;">
        <a href="home.php">← Back to Home</a>
        <a href="../admin/login.php">Admin Login</a>
    </div>

</div>

</body>
</html>
