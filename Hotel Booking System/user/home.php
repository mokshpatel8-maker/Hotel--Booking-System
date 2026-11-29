<?php
session_start();

require_once __DIR__ . '/../includes/config.php';

// Get active hotels
$sql = "SELECT hotel_id, hotel_name, description, address, city,
               state, star_rating, contact_no
        FROM hotels
        WHERE status = 'ACTIVE'
        ORDER BY star_rating DESC, hotel_id DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Home | Hotel Booking System</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f8fafc;
    color: #1e293b;
}

/* Navbar */

.navbar {
    background: #1e293b;
    padding: 18px 8%;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.logo {
    color: white;
    text-decoration: none;
    font-size: 22px;
    font-weight: bold;
}

.navbar a {
    color: white;
    text-decoration: none;
    margin-left: 22px;
    font-size: 14px;
}

.navbar a:hover {
    color: #60a5fa;
}

/* Hero */

.hero {
    min-height: 430px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 40px 20px;

    background:
        linear-gradient(
            rgba(15, 23, 42, .75),
            rgba(15, 23, 42, .75)
        ),
        url("../assets/images/hotel.jpg");

    background-size: cover;
    background-position: center;
}

.hero-content {
    color: white;
    max-width: 700px;
}

.hero h1 {
    font-size: 46px;
    margin-bottom: 15px;
}

.hero p {
    color: #e2e8f0;
    font-size: 17px;
    line-height: 1.6;
}

.btn {
    display: inline-block;
    margin-top: 25px;
    padding: 13px 25px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
}

.btn:hover {
    background: #1d4ed8;
}

/* Hotels */

.container {
    max-width: 1100px;
    margin: 50px auto;
    padding: 0 20px;
}

.section-title {
    text-align: center;
    margin-bottom: 30px;
}

.section-title h2 {
    font-size: 30px;
    margin-bottom: 8px;
}

.section-title p {
    color: #64748b;
}

/* Cards */

.hotels {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.hotel-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 5px 18px rgba(0,0,0,.07);
    display: flex;
    flex-direction: column;
}

.hotel-image {
    height: 180px;
    background: #dbeafe;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 45px;
}

.hotel-content {
    padding: 20px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.hotel-content h3 {
    margin-bottom: 8px;
    color: #0f172a;
}

.city {
    color: #2563eb;
    font-size: 13px;
    font-weight: bold;
}

.hotel-content p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.5;
    margin-top: 10px;
    flex-grow: 1;
}

.view {
    display: inline-block;
    margin-top: 15px;
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}

.view:hover {
    text-decoration: underline;
}

/* Footer */

footer {
    background: #1e293b;
    color: #cbd5e1;
    text-align: center;
    padding: 25px;
    margin-top: 50px;
    font-size: 13px;
}

/* Responsive */

@media (max-width: 800px) {

    .hotels {
        grid-template-columns: 1fr 1fr;
    }

    .hero h1 {
        font-size: 36px;
    }
}

@media (max-width: 600px) {

    .navbar {
        flex-direction: column;
        gap: 15px;
    }

    .navbar div {
        text-align: center;
    }

    .navbar a {
        margin: 5px;
    }

    .hotels {
        grid-template-columns: 1fr;
    }

    .hero h1 {
        font-size: 30px;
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
        <a href="booking.php">Book Room</a>

        <?php if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role'] ?? '') === 'ADMIN')): ?>

            <a href="my-booking.php">My Bookings</a>
            <a href="../admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Panel</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>

        <?php elseif (isset($_SESSION['user_id'])): ?>

            <a href="my-booking.php">My Bookings</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>

        <?php else: ?>

            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
            <a href="../admin/login.php">Admin</a>

        <?php endif; ?>

    </div>

</nav>


<!-- Hero -->

<section class="hero">

    <div class="hero-content">

        <h1>
            Find Your Perfect Stay
        </h1>

        <p>
            Discover comfortable hotels, beautiful rooms,
            and convenient stays at the best destinations.
        </p>

        <a href="hotels.php" class="btn">
            Explore Hotels
        </a>

    </div>

</section>


<!-- Hotels -->

<section class="container">

    <div class="section-title">

        <h2>
            Featured Hotels
        </h2>

        <p>
            Explore our latest available hotels.
        </p>

    </div>


    <div class="hotels">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($hotel = $result->fetch_assoc()): ?>

                <div class="hotel-card">

                    <div class="hotel-image">
                        &#127976;
                    </div>

                    <div class="hotel-content">

                        <span class="city">
                            <?= htmlspecialchars($hotel['city']) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($hotel['hotel_name']) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars(
                                substr($hotel['description'] ?? '', 0, 100)
                            ) ?>...
                        </p>

                        <a
                            href="hotel-details.php?id=<?= $hotel['hotel_id'] ?>"
                            class="view"
                        >
                            View Hotel &rarr;
                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p style="text-align:center; grid-column: 1 / -1; color:#64748b;">
                No hotels available at the moment.
            </p>

        <?php endif; ?>

    </div>

</section>


<!-- Footer -->

<footer>

    &copy; <?= date("Y") ?> Hotel Booking System. All rights reserved.

</footer>

</body>

</html>
<?php
if (isset($conn) && $conn) {
    $conn->close();
}
?>