<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>HotelBook - Hotel Booking System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f9fa;
        }

        .navbar {
            background: #ffffff;
            box-shadow: 0 2px 10px #ddd;
        }

        .navbar-brand {
            font-size: 24px;
            font-weight: bold;
            color: #2563eb !important;
        }

        .navbar-brand i {
            color: #20c997;
        }

        .nav-link {
            color: #333 !important;
            font-weight: 500;
            margin: 0 5px;
        }

        .nav-link:hover {
            color: #2563eb !important;
        }

        .btn-login {
            border: 1px solid #2563eb;
            color: #2563eb;
        }

        .btn-register {
            background: #2563eb;
            color: white;
        }

        .btn-register:hover {
            background: #1d4ed8;
            color: white;
        }
    </style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg sticky-top">

    <div class="container">

        <a class="navbar-brand" href="index.php">
            <i class="fa-solid fa-hotel"></i>
            HotelBook
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto align-items-center">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="hotels.php">
                        Hotels
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="rooms.php">
                        Rooms
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="about.php">
                        About
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="contact.php">
                        Contact
                    </a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>

                    <li class="nav-item">
                        <a class="nav-link" href="my-bookings.php">
                            My Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-register ms-2"
                           href="logout.php">
                            Logout
                        </a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="btn btn-login ms-2"
                           href="login.php">
                            Login
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-register ms-2"
                           href="register.php">
                            Register
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>


<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>