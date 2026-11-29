<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) {
    die("Database connection failed");
}

$id = $_SESSION['user_id'];
$msg = "";

/* Update Profile */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    if ($name == "" || $email == "" || $phone == "") {
        $msg = "Please fill all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Invalid email address.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE users SET full_name=?, email=?, phone=? WHERE user_id=?"
        );

        $stmt->bind_param("sssi", $name, $email, $phone, $id);

        if ($stmt->execute()) {
            $msg = "Profile updated successfully.";
            $_SESSION['user_name'] = $name;
        } else {
            $msg = "Unable to update profile.";
        }

        $stmt->close();
    }
}

/* Get User */
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, role, status
     FROM users WHERE user_id=?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Profile | Hotel Booking</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #333;
}

.navbar {
    background: #1e293b;
    padding: 18px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    color: white;
    font-size: 22px;
    font-weight: bold;
    text-decoration: none;
}

.navbar a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
}

.container {
    max-width: 600px;
    margin: 50px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,.08);
}

h1 {
    margin-bottom: 8px;
    color: #1e293b;
}

.subtitle {
    color: #777;
    margin-bottom: 25px;
}

.message {
    background: #e8f7ee;
    color: #16803c;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #2563eb;
}

button {
    width: 100%;
    padding: 13px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.account-info {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.account-info p {
    margin: 8px 0;
    color: #666;
}

.links {
    margin-top: 20px;
    text-align: center;
}

.links a {
    color: #2563eb;
    text-decoration: none;
    margin: 0 8px;
}

@media (max-width: 600px) {

    .navbar {
        padding: 15px 20px;
    }

    .navbar div {
        display: none;
    }

    .container {
        margin: 25px auto;
    }

    .card {
        padding: 22px;
    }
}

</style>

</head>

<body>

<!-- Navbar -->

<nav class="navbar">

    <a href="home.php" class="logo">
        Hotel Booking
    </a>

    <div>
        <a href="home.php">Home</a>
        <a href="hotels.php">Hotels</a>
        <?php if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role']) === 'ADMIN')): ?>
            <a href="../admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Panel</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
    </div>

</nav>


<!-- Profile -->

<div class="container">

    <div class="card">

        <h1>My Profile</h1>

        <p class="subtitle">
            Update your personal information
        </p>


        <?php if ($msg): ?>

            <div class="message">
                <?= htmlspecialchars($msg) ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-group">

                <label>Full Name</label>

                <input
                    type="text"
                    name="name"
                    value="<?= htmlspecialchars($user['full_name']) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($user['email']) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>Phone Number</label>

                <input
                    type="text"
                    name="phone"
                    value="<?= htmlspecialchars($user['phone']) ?>"
                    maxlength="10"
                    required
                >

            </div>


            <button type="submit">
                Save Changes
            </button>

        </form>


        <div class="account-info">

            <p>
                <strong>Account Type:</strong>
                <?= htmlspecialchars($user['role']) ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?= htmlspecialchars($user['status']) ?>
            </p>

        </div>


        <div class="links">

            <a href="change-password.php">
                Change Password
            </a>

            |

            <a href="my-bookings.php">
                My Bookings
            </a>

        </div>

    </div>

</div>

</body>
</html>