<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$host = "localhost";
$user = "root";
$password = "";             
$database = "hotel_booking_system";  

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Get active hotels
$sql = "SELECT hotel_id, hotel_name, description, address, city,
               state, star_rating, contact_no
        FROM hotels
        WHERE status = 'ACTIVE'
        ORDER BY star_rating DESC";

$result = $conn->query($sql);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hotel Booking System</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f5f5;
        }

        /* Navbar */
        .navbar {
            background: #1f2937;
            color: white;
            padding: 18px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 25px;
            font-size: 16px;
        }

        .nav-links a:hover {
            color: #fbbf24;
        }

        /* Hero */
        .hero {
            min-height: 400px;
            background: linear-gradient(
                rgba(0,0,0,0.55),
                rgba(0,0,0,0.55)
            ),
            url("images/hotel.jpg");

            background-size: cover;
            background-position: center;

            display: flex;
            align-items: center;
            justify-content: center;

            text-align: center;
            color: white;
        }

        .hero-content h1 {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .hero-content p {
            font-size: 20px;
            margin-bottom: 30px;
        }

        /* Search Box */
        .search-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 85%;
            max-width: 900px;
            margin: -40px auto 40px;
            position: relative;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .search-form {
            display: flex;
            gap: 15px;
        }

        .search-form input,
        .search-form button {
            padding: 13px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        .search-form input {
            flex: 1;
        }

        .search-form button {
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
            padding-left: 25px;
            padding-right: 25px;
        }

        .search-form button:hover {
            background: #1d4ed8;
        }

        /* Hotels */
        .container {
            width: 90%;
            max-width: 1200px;
            margin: auto;
        }

        .section-title {
            text-align: center;
            font-size: 32px;
            margin-bottom: 30px;
            color: #1f2937;
        }

        .hotel-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            padding-bottom: 50px;
        }

        .hotel-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,0.12);
        }

        .hotel-image {
            width: 100%;
            height: 190px;
            object-fit: cover;
        }

        .hotel-info {
            padding: 20px;
        }

        .hotel-info h3 {
            color: #1f2937;
            margin-bottom: 10px;
        }

        .hotel-info p {
            color: #666;
            margin-bottom: 8px;
        }

        .rating {
            color: #f59e0b;
            font-weight: bold;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 10px 18px;
            border-radius: 5px;
            text-decoration: none;
            margin-top: 10px;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        /* Footer */
        footer {
            background: #1f2937;
            color: white;
            text-align: center;
            padding: 25px;
        }

        @media(max-width: 700px) {
            .navbar {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }

            .hero-content h1 {
                font-size: 35px;
            }

            .search-form {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<!-- ================= NAVBAR ================= -->

<nav class="navbar">

    <div class="logo">
        Hotel Booking System
    </div>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="user/hotels.php">Hotels</a>
        <?php if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role']) === 'ADMIN')): ?>
            <a href="admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Panel</a>
            <a href="user/profile.php">Profile</a>
            <a href="user/logout.php">Logout</a>
        <?php elseif (!empty($_SESSION['user_id'])): ?>
            <a href="user/profile.php">Profile</a>
            <a href="user/logout.php">Logout</a>
        <?php else: ?>
            <a href="user/login.php">Login</a>
            <a href="user/register.php">Register</a>
            <a href="admin/login.php">Admin</a>
        <?php endif; ?>
    </div>

</nav>


<!-- ================= HERO SECTION ================= -->

<section class="hero">

    <div class="hero-content">

        <h1>Find Your Perfect Hotel</h1>

        <p>
            Book comfortable rooms at the best hotels
        </p>

        <a href="user/hotels.php" class="btn">
            Explore Hotels
        </a>

    </div>

</section>


<!-- ================= SEARCH ================= -->

<div class="search-box">

    <form action="user/hotels.php" method="GET" class="search-form">

        <input
            type="text"
            name="city"
            placeholder="Enter city"
            required
        >

        <input
            type="date"
            name="check_in"
            required
        >

        <input
            type="date"
            name="check_out"
            required
        >

        <input
            type="number"
            name="guests"
            placeholder="Guests"
            min="1"
            value="1"
            required
        >

        <button type="submit">
            Search
        </button>

    </form>

</div>


<!-- ================= HOTELS ================= -->

<div class="container">

    <h2 class="section-title">
        Featured Hotels
    </h2>

    <div class="hotel-container">

        <?php

        if ($result && $result->num_rows > 0) {

            while ($hotel = $result->fetch_assoc()) {

        ?>

            <div class="hotel-card">

                <img
                    src="images/hotel-default.jpg"
                    class="hotel-image"
                    alt="Hotel"
                >

                <div class="hotel-info">

                    <h3>
                        <?php echo htmlspecialchars($hotel['hotel_name']); ?>
                    </h3>

                    <p>
                        <?php echo htmlspecialchars($hotel['city']); ?>,
                        <?php echo htmlspecialchars($hotel['state']); ?>
                    </p>

                    <p>
                        <?php echo htmlspecialchars($hotel['address']); ?>
                    </p>

                    <p class="rating">
                        ★ <?php echo htmlspecialchars($hotel['star_rating']); ?>/5
                    </p>

                    <a
                        href="user/hotel-details.php?id=<?php echo $hotel['hotel_id']; ?>"
                        class="btn"
                    >
                        View Hotel
                    </a>

                </div>

            </div>

        <?php

            }

        } else {

            echo "<p>No hotels available at the moment.</p>";

        }

        ?>

    </div>

</div>


<footer>

    <p>
        &copy; <?php echo date("Y"); ?>
        Hotel Booking System
    </p>

    <p>
        All Rights Reserved.
    </p>

</footer>


</body>
</html>

<?php
$conn->close();
?>