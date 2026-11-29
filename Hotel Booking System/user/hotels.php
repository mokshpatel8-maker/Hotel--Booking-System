<?php
session_start();

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) {
    die("Database connection failed");
}

$city = trim(isset($_GET['city']) ? $_GET['city'] : '');

if ($city !== '') {
    $stmt = $conn->prepare("
        SELECT hotel_id, hotel_name, city, description
        FROM hotels
        WHERE status = 'ACTIVE' AND (city LIKE ? OR hotel_name LIKE ?)
        ORDER BY hotel_name
    ");
    $searchTerm = "%" . $city . "%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT hotel_id, hotel_name, city, description
        FROM hotels
        WHERE status = 'ACTIVE'
        ORDER BY hotel_name
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hotels | Hotel Booking</title>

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
    padding: 18px 8%;
    display: flex;
    justify-content: space-between;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
}

.container {
    max-width: 1100px;
    margin: 45px auto;
    padding: 20px;
}

.heading {
    text-align: center;
    margin-bottom: 30px;
}

.heading p {
    color: #64748b;
    margin-top: 8px;
}

.hotels {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 5px 18px rgba(0,0,0,.07);
}

.card h2 {
    margin: 8px 0;
}

.city {
    color: #2563eb;
    font-size: 14px;
    font-weight: bold;
}

.card p {
    color: #64748b;
    line-height: 1.5;
    margin-top: 10px;
}

.btn {
    display: inline-block;
    margin-top: 18px;
    padding: 10px 16px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

.btn:hover {
    background: #1d4ed8;
}

.empty {
    text-align: center;
    color: #64748b;
    background: white;
    padding: 30px;
    border-radius: 10px;
}

@media (max-width: 800px) {
    .hotels {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 550px) {
    .hotels {
        grid-template-columns: 1fr;
    }

    nav div {
        display: none;
    }
}
</style>
</head>

<body>

<nav>
    <a href="home.php" class="logo">Hotel Booking</a>

    <div>
        <a href="home.php">Home</a>
        <a href="hotels.php">Hotels</a>

        <?php if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role']) === 'ADMIN')): ?>
            <a href="../admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Panel</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        <?php elseif (isset($_SESSION['user_id'])): ?>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
            <a href="../admin/login.php">Admin</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">

    <div class="heading">
        <h1>Our Hotels</h1>
        <p>Find the perfect hotel for your stay.</p>
    </div>

    <?php if ($result->num_rows > 0): ?>

        <div class="hotels">

            <?php while ($hotel = $result->fetch_assoc()): ?>

                <div class="card">

                    <span class="city">
                        <?= htmlspecialchars($hotel['city']) ?>
                    </span>

                    <h2>
                        <?= htmlspecialchars($hotel['hotel_name']) ?>
                    </h2>

                    <p>
                        <?= htmlspecialchars($hotel['description']) ?>
                    </p>

                    <a
                        href="hotel-details.php?id=<?= $hotel['hotel_id'] ?>"
                        class="btn"
                    >
                        View Hotel
                    </a>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">
         hotels are currently available.
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php $conn->close(); ?>