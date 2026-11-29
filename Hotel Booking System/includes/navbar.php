<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg bg-white shadow-sm sticky-top">

    <div class="container">

        <!-- LOGO -->

        <a class="navbar-brand fw-bold text-primary"
           href="index.php">

            <i class="fa-solid fa-hotel text-success"></i>
            HotelBook

        </a>


        <!-- MOBILE BUTTON -->

        <button class="navbar-toggler"
                data-bs-toggle="collapse"
                data-bs-target="#menu">

            <span class="navbar-toggler-icon"></span>

        </button>


        <!-- MENU -->

        <div class="collapse navbar-collapse" id="menu">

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
                        <a class="nav-link"
                           href="my-bookings.php">
                            My Bookings
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-danger btn-sm ms-2"
                           href="logout.php">
                            Logout
                        </a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="btn btn-outline-primary btn-sm ms-2"
                           href="login.php">
                            Login
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm ms-2"
                           href="register.php">
                            Register
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>