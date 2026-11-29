<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) {
    die("Database connection failed");
}

$id = $_SESSION['admin_id'];
$msg = "";

/* Update profile */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name  = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    $stmt = $conn->prepare("
        UPDATE users
        SET full_name = ?, email = ?, phone = ?
        WHERE user_id = ? AND role = 'ADMIN'
    ");

    $stmt->bind_param("sssi", $name, $email, $phone, $id);

    if ($stmt->execute()) {
        $_SESSION['admin_name'] = $name;
        $msg = "Profile updated successfully.";
    }

    $stmt->close();
}

/* Get profile */
$stmt = $conn->prepare("
    SELECT full_name, email, phone
    FROM users
    WHERE user_id = ? AND role = 'ADMIN'
");

$stmt->bind_param("i", $id);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Profile</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7fa;
    color: #1e293b;
}

nav {
    background: #1e293b;
    color: white;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
}

.container {
    max-width: 500px;
    margin: 50px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,.07);
}

h1 {
    margin-bottom: 8px;
}

.subtitle {
    color: #64748b;
    margin-bottom: 25px;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.group {
    margin-bottom: 17px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 6px;
}

input {
    width: 100%;
    padding: 12px;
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

.links {
    text-align: center;
    margin-top: 20px;
}

.links a {
    color: #2563eb;
    text-decoration: none;
    margin: 0 8px;
}

</style>

</head>

<body>

<nav>

    <strong>Admin Panel</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>


<div class="container">

<div class="card">

    <h1>Admin Profile</h1>

    <p class="subtitle">
        Manage your administrator account.
    </p>

    <?php if ($msg): ?>

        <div class="success">
            <?= htmlspecialchars($msg) ?>
        </div>

    <?php endif; ?>


    <form method="POST">

        <div class="group">

            <label>Full Name</label>

            <input
                type="text"
                name="full_name"
                value="<?= htmlspecialchars($admin['full_name']) ?>"
                required
            >

        </div>


        <div class="group">

            <label>Email</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($admin['email']) ?>"
                required
            >

        </div>


        <div class="group">

            <label>Phone</label>

            <input
                type="text"
                name="phone"
                value="<?= htmlspecialchars(isset($admin['phone']) ? $admin['phone'] : '') ?>"
            >

        </div>


        <button type="submit">
            Update Profile
        </button>

    </form>


    <div class="links">

        <a href="change-password.php">
            Change Password
        </a>

        <a href="dashboard.php">
            Dashboard
        </a>

    </div>

</div>

</div>

</body>
</html>