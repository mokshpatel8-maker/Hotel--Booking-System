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

/* Dashboard Statistics */
$users    = $conn->query("SELECT COUNT(*) total FROM users")->fetch_assoc()['total'];
$hotels   = $conn->query("SELECT COUNT(*) total FROM hotels")->fetch_assoc()['total'];
$rooms    = $conn->query("SELECT COUNT(*) total FROM rooms")->fetch_assoc()['total'];
$bookings = $conn->query("SELECT COUNT(*) total FROM bookings")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:Arial,sans-serif;
    background:#f4f6f9;
}

.navbar{
    background:#1e293b;
    color:#fff;
    padding:18px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.navbar a{
    color:#fff;
    text-decoration:none;
    margin-left:20px;
}

.container{
    padding:30px;
}

.title{
    margin-bottom:25px;
}

.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
}

.card{
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
    text-decoration:none;
    color:inherit;
    display:block;
    transition:transform .2s, box-shadow .2s;
}

.card:hover{
    transform:translateY(-3px);
    box-shadow:0 6px 16px rgba(0,0,0,.12);
}

.card h2{
    color:#2563eb;
    font-size:32px;
    margin-bottom:10px;
}

.card p{
    color:#64748b;
    font-weight:bold;
}

.quick-links{
    margin-top:35px;
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
}

.quick-links a{
    display:inline-block;
    margin:10px;
    padding:10px 18px;
    background:#2563eb;
    color:#fff;
    text-decoration:none;
    border-radius:6px;
}

.quick-links a:hover{
    background:#1d4ed8;
}

</style>

</head>
<body>

<div class="navbar">

    <h2>Admin Panel</h2>

    <div>
        Welcome,
        <?= htmlspecialchars(isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin') ?>

        <a href="../user/home.php">Website Home</a>
        <a href="users.php">Users</a>
        <a href="hotels.php">Hotels</a>
        <a href="rooms.php">Rooms</a>
        <a href="bookings.php">Bookings</a>
        <a href="payments.php">Payments</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
    </div>

</div>

<div class="container">

    <div class="title">
        <h1>Dashboard</h1>
        <p>Hotel Booking System Overview</p>
    </div>

    <div class="cards">

        <a href="users.php" class="card">
            <h2><?= $users ?></h2>
            <p>Total Users</p>
        </a>

        <a href="hotels.php" class="card">
            <h2><?= $hotels ?></h2>
            <p>Total Hotels</p>
        </a>

        <a href="rooms.php" class="card">
            <h2><?= $rooms ?></h2>
            <p>Total Rooms</p>
        </a>

        <a href="bookings.php" class="card">
            <h2><?= $bookings ?></h2>
            <p>Total Bookings</p>
        </a>

    </div>

    <div class="quick-links">

        <h3>Quick Actions</h3>

        <a href="users.php">Users</a>
        <a href="hotels.php">Hotels</a>
        <a href="rooms.php">Rooms</a>
        <a href="bookings.php">Bookings</a>
        <a href="payments.php">Payments</a>
        <a href="reports.php">Reports</a>

    </div>

</div>

</body>
</html>

<?php $conn->close(); ?>