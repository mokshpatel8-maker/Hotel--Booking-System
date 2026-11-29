<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) die("Database connection failed");

/* Statistics */
$users = $conn->query("
    SELECT COUNT(*) c FROM users WHERE role='USER'
")->fetch_assoc()['c'];

$hotels = $conn->query("
    SELECT COUNT(*) c FROM hotels
")->fetch_assoc()['c'];

$bookings = $conn->query("
    SELECT COUNT(*) c FROM bookings
")->fetch_assoc()['c'];

$paid = $conn->query("
    SELECT COUNT(*) c FROM payments WHERE payment_status='PAID'
")->fetch_assoc()['c'];

$revenue = $conn->query("
    SELECT COALESCE(SUM(amount),0) total
    FROM payments
    WHERE payment_status='PAID'
")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reports | Admin</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}

body{
    font-family:Arial,sans-serif;
    background:#f5f7fa;
    color:#1e293b;
}

nav{
    background:#1e293b;
    color:#fff;
    padding:18px 7%;
    display:flex;
    justify-content:space-between;
}

nav a{
    color:#fff;
    text-decoration:none;
    margin-left:18px;
}

.container{
    max-width:1100px;
    margin:35px auto;
    padding:20px;
}

h1{margin-bottom:25px}

.grid{
    display:grid;
    grid-template-columns:repeat(5,1fr);
    gap:18px;
}

.card{
    background:#fff;
    padding:25px 15px;
    text-align:center;
    border-radius:10px;
    box-shadow:0 4px 15px rgba(0,0,0,.06);
}

.card h2{
    color:#2563eb;
    font-size:30px;
    margin-bottom:8px;
}

.card p{
    color:#64748b;
    font-weight:bold;
}

.revenue{
    margin-top:25px;
    background:#fff;
    padding:30px;
    border-radius:10px;
    box-shadow:0 4px 15px rgba(0,0,0,.06);
}

.revenue h2{
    color:#16a34a;
}

@media(max-width:800px){
    .grid{grid-template-columns:repeat(2,1fr)}
}

@media(max-width:500px){
    .grid{grid-template-columns:1fr}
    nav div{display:none}
}
</style>
</head>

<body>

<nav>

    <strong>Admin Panel</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="users.php">Users</a>
        <a href="hotels.php">Hotels</a>
        <a href="rooms.php">Rooms</a>
        <a href="bookings.php">Bookings</a>
        <a href="payments.php">Payments</a>
        <a href="reports.php">Reports</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>

<div class="container">

<h1>Reports</h1>

<div class="grid">

    <div class="card">
        <h2><?= $users ?></h2>
        <p>Users</p>
    </div>

    <div class="card">
        <h2><?= $hotels ?></h2>
        <p>Hotels</p>
    </div>

    <div class="card">
        <h2><?= $bookings ?></h2>
        <p>Bookings</p>
    </div>

    <div class="card">
        <h2><?= $paid ?></h2>
        <p>Paid Payments</p>
    </div>

    <div class="card">
        <h2>₹<?= number_format($revenue,2) ?></h2>
        <p>Total Revenue</p>
    </div>

</div>

<div class="revenue">

    <h2>Revenue Summary</h2>

    <br>

    <p>
        Total revenue generated from successful payments:
        <strong>₹<?= number_format($revenue,2) ?></strong>
    </p>

</div>

</div>

</body>
</html>

<?php $conn->close(); ?>