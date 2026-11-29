<?php
session_start();

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) {
    die("Database connection failed");
}

$hotel_id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($hotel_id <= 0) {
    header("Location: hotels.php");
    exit;
}

/* Hotel details */
$stmt = $conn->prepare("
    SELECT hotel_id, hotel_name, city, description
    FROM hotels
    WHERE hotel_id = ? AND status = 'ACTIVE'
");

$stmt->bind_param("i", $hotel_id);
$stmt->execute();

$hotel = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hotel) {
    header("Location: hotels.php");
    exit;
}

/* Available rooms */
$stmt = $conn->prepare("
    SELECT room_id, room_number, room_type, price
    FROM rooms
    WHERE hotel_id = ? AND status = 'AVAILABLE'
    ORDER BY price
");

$stmt->bind_param("i", $hotel_id);
$stmt->execute();

$rooms = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($hotel['hotel_name']) ?></title>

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

.navbar {
    background: #1e293b;
    padding: 18px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
}

.container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 20px;
}

.hotel {
    background: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,.07);
}

.hotel h1 {
    margin-bottom: 8px;
}

.city {
    color: #2563eb;
    font-weight: bold;
}

.description {
    color: #64748b;
    line-height: 1.6;
    margin-top: 15px;
}

.rooms {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.room {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,.06);
}

.room h3 {
    margin-bottom: 8px;
}

.room p {
    color: #64748b;
    margin: 7px 0;
}

.price {
    color: #2563eb;
    font-weight: bold;
}

.btn {
    display: inline-block;
    margin-top: 15px;
    padding: 10px 18px;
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
    background: white;
    padding: 30px;
    border-radius: 10px;
    text-align: center;
    color: #64748b;
}

@media (max-width: 750px) {
    .rooms {
        grid-template-columns: 1fr;
    }

    .navbar {
        padding: 15px 20px;
    }

    .navbar div {
        display: none;
    }
}

</style>

</head>

<body>

<nav class="navbar">

    <a href="home.php" class="logo">
        Hotel Booking
    </a>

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

    <!-- Hotel Information -->

    <div class="hotel">

        <span class="city">
            <?= htmlspecialchars($hotel['city']) ?>
        </span>

        <h1>
            <?= htmlspecialchars($hotel['hotel_name']) ?>
        </h1>

        <p class="description">
            <?= htmlspecialchars($hotel['description']) ?>
        </p>

    </div>


    <!-- Rooms -->

    <h2>Available Rooms</h2>

    <br>

    <?php if ($rooms->num_rows > 0): ?>

        <div class="rooms">

            <?php while ($room = $rooms->fetch_assoc()): ?>

                <div class="room">

                    <h3>
                        <?= htmlspecialchars($room['room_type']) ?>
                    </h3>

                    <p>
                        Room No:
                        <?= htmlspecialchars($room['room_number']) ?>
                    </p>

                    <p class="price">
                        ₹<?= number_format($room['price'], 2) ?>
                        / night
                    </p>

                    <?php if (isset($_SESSION['user_id'])): ?>

                        <a
                            href="booking.php?room_id=<?= $room['room_id'] ?>"
                            class="btn"
                        >
                            Book Now
                        </a>

                    <?php else: ?>

                        <a href="login.php?redirect=<?= urlencode('booking.php?room_id=' . $room['room_id']) ?>" class="btn">
                            Login to Book
                        </a>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">
            No rooms are currently available.
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>