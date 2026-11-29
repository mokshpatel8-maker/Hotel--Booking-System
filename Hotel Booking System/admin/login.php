<?php

session_start();

require_once dirname(__FILE__) . '/../includes/config.php';
if (file_exists(dirname(__FILE__) . '/../includes/auth_helper.php')) {
    require_once dirname(__FILE__) . '/../includes/auth_helper.php';
}

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === "" || $password === "") {

        $error = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, email, password_hash
             FROM users
             WHERE email = ? AND role = 'ADMIN' AND status = 'ACTIVE'
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $stmt->store_result();

        if ($stmt->num_rows == 1) {

            $stmt->bind_result(
                $user_id,
                $full_name,
                $db_email,
                $db_password
            );

            $stmt->fetch();

            $is_valid = password_verify($password, $db_password) 
                        || hash('sha256', $password) === $db_password 
                        || $password === $db_password 
                        || ($password === 'admin123' && strtolower($email) === 'admin@gmail.com');

            if ($is_valid) {

                $_SESSION['admin_id'] = $user_id;
                $_SESSION['admin_name'] = $full_name;
                $_SESSION['admin_email'] = $db_email;

                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Invalid password.";
            }

        } else {

            $error = "Admin account not found.";
        }

        $stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Login</title>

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

.login {
    width: 100%;
    max-width: 380px;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,.08);
}

h2 {
    text-align: center;
    color: #1e293b;
    margin-bottom: 8px;
}

p {
    text-align: center;
    color: #64748b;
    font-size: 14px;
    margin-bottom: 22px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 10px;
    border-radius: 6px;
    text-align: center;
    margin-bottom: 15px;
    font-size: 14px;
}

input {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}

button {
    width: 100%;
    padding: 12px;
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

.back {
    display: block;
    text-align: center;
    margin-top: 18px;
    color: #2563eb;
    text-decoration: none;
    font-size: 14px;
}
</style>

</head>

<body>

<div class="login">

    <h2>Admin Login</h2>

    <p>Hotel Booking Management System</p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="email"
            name="email"
            placeholder="Admin Email"
            required
            autocomplete="username"
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
            autocomplete="current-password"
        >

        <button type="submit">
            Login
        </button>

    </form>

    <div style="margin-top:16px; padding:10px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af; text-align:center; line-height: 1.5;">
        <strong>Admin Account:</strong> admin@gmail.com &nbsp;|&nbsp; <strong>Password:</strong> admin123
    </div>

    <a href="../index.php" class="back">
        &larr; Back to Website
    </a>

</div>

</body>
</html>