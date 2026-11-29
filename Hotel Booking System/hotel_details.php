<?php
/**
 * Hotel Booking System - Hotel Details Page
 * File: hotel_details.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
if (file_exists(__DIR__ . '/includes/config.php')) {
    require_once __DIR__ . '/includes/config.php';
} elseif (file_exists(__DIR__ . '/config/db.php')) {
    require_once __DIR__ . '/config/db.php';
} else {
    $conn = new mysqli('localhost', 'root', '', 'hotel_booking_system');
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
}

$hotel_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : 0);

if ($hotel_id <= 0) {
    header("Location: user/hotels.php");
    exit;
}

$success_msg = "";
$error_msg   = "";

// Handle Review Submission
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $error_msg = "Please log in to submit a review.";
    } else {
        $user_id     = (int)$_SESSION['user_id'];
        $rating      = isset($_POST['rating']) ? (int)$_POST['rating'] : 5;
        $review_text = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

        if ($rating < 1 || $rating > 5) {
            $error_msg = "Please choose a valid rating between 1 and 5 stars.";
        } elseif (empty($review_text)) {
            $error_msg = "Please share a short review comment.";
        } else {
            $stmtRev = $conn->prepare("
                INSERT INTO hotel_reviews (hotel_id, user_id, rating, review_text, status)
                VALUES (?, ?, ?, ?, 'VISIBLE')
            ");
            if ($stmtRev) {
                $stmtRev->bind_param("iiis", $hotel_id, $user_id, $rating, $review_text);
                if ($stmtRev->execute()) {
                    $success_msg = "Thank you! Your review has been submitted successfully.";
                } else {
                    $error_msg = "Unable to submit your review. Please try again.";
                }
                $stmtRev->close();
            } else {
                $error_msg = "Database error: " . $conn->error;
            }
        }
    }
}

// Fetch Hotel Details
$stmt = $conn->prepare("
    SELECT hotel_id, hotel_name, description, address, city, state, country, pincode,
           contact_no, email, star_rating, status
    FROM hotels
    WHERE hotel_id = ? AND status = 'ACTIVE'
    LIMIT 1
");
$stmt->bind_param("i", $hotel_id);
$stmt->execute();
$hotel = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hotel) {
    http_response_code(404);
}

// Fetch Available Rooms with Room Types details
$rooms = array();
if ($hotel) {
    $stmtRooms = $conn->prepare("
        SELECT r.room_id, r.room_number, r.floor_no, r.status,
               COALESCE(r.room_type, rt.type_name, 'Standard Room') AS room_type,
               COALESCE(r.price, r.price_per_night, rt.base_price, 1500.00) AS price,
               COALESCE(rt.max_guests, 2) AS max_guests,
               COALESCE(rt.amenities, 'High-Speed Wi-Fi, Air Conditioning, TV, Room Service') AS amenities,
               COALESCE(r.description, rt.description, 'Comfortable and elegantly furnished room with modern conveniences.') AS description
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
        WHERE r.hotel_id = ? AND r.status = 'AVAILABLE'
        ORDER BY price ASC, r.room_number ASC
    ");
    if ($stmtRooms) {
        $stmtRooms->bind_param("i", $hotel_id);
        $stmtRooms->execute();
        $roomRes = $stmtRooms->get_result();
        while ($row = $roomRes->fetch_assoc()) {
            $rooms[] = $row;
        }
        $stmtRooms->close();
    }
}

// Fetch Hotel Reviews
$reviews = array();
$avg_rating = $hotel ? (float)$hotel['star_rating'] : 4.0;
$total_reviews = 0;

if ($hotel) {
    $stmtRevs = $conn->prepare("
        SELECT hr.review_id, hr.rating, hr.review_text, hr.created_at,
               COALESCE(u.full_name, 'Verified Guest') AS user_name
        FROM hotel_reviews hr
        LEFT JOIN users u ON hr.user_id = u.user_id
        WHERE hr.hotel_id = ? AND hr.status = 'VISIBLE'
        ORDER BY hr.created_at DESC
    ");
    if ($stmtRevs) {
        $stmtRevs->bind_param("i", $hotel_id);
        $stmtRevs->execute();
        $revRes = $stmtRevs->get_result();
        $totalRatingSum = 0;
        while ($r = $revRes->fetch_assoc()) {
            $reviews[] = $r;
            $totalRatingSum += (int)$r['rating'];
        }
        $total_reviews = count($reviews);
        if ($total_reviews > 0) {
            $avg_rating = round($totalRatingSum / $total_reviews, 1);
        }
        $stmtRevs->close();
    }
}

// Find minimum starting price safely (PHP 5.4 compatible)
$min_price = null;
if (!empty($rooms)) {
    foreach ($rooms as $rItem) {
        if ($min_price === null || (float)$rItem['price'] < $min_price) {
            $min_price = (float)$rItem['price'];
        }
    }
}

// Curated hotel photography fallback
$hotel_photos = array(
    "https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80",
    "https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=800&q=80",
    "https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=800&q=80",
    "https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=800&q=80"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $hotel ? htmlspecialchars($hotel['hotel_name']) . " - Details & Booking" : "Hotel Not Found" ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #eff6ff;
            --secondary: #0f172a;
            --accent: #10b981;
            --warning: #f59e0b;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            --card-hover: 0 16px 36px rgba(37, 99, 235, 0.12);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #334155;
            line-height: 1.6;
        }

        /* Top Navigation */
        .navbar-custom {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 0;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }
        .navbar-brand {
            font-size: 22px;
            font-weight: 800;
            color: var(--secondary) !important;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .navbar-brand .brand-icon {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: white;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .nav-link {
            font-weight: 600;
            color: #475569 !important;
            padding: 8px 16px !important;
            transition: all 0.2s ease;
        }
        .nav-link:hover {
            color: var(--primary) !important;
        }

        /* Hero Showcase */
        .hotel-hero {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 30px 0 24px;
        }
        .breadcrumb-item a {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
        }
        .breadcrumb-item a:hover {
            color: var(--primary);
        }
        .hotel-gallery-main {
            height: 380px;
            border-radius: 16px;
            overflow: hidden;
            position: relative;
            box-shadow: var(--card-shadow);
        }
        .hotel-gallery-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .hotel-gallery-main:hover img {
            transform: scale(1.02);
        }
        .gallery-thumb {
            height: 116px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 14px rgba(0,0,0,0.06);
        }
        .gallery-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .badge-rating {
            background: #fef3c7;
            color: #92400e;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-verified {
            background: #dcfce7;
            color: #166534;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Content Cards */
        .content-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 28px;
            border: 1px solid #e2e8f0;
            box-shadow: var(--card-shadow);
            margin-bottom: 24px;
        }
        .section-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--secondary);
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-title i {
            color: var(--primary);
        }

        /* Amenity Badges */
        .amenity-pill {
            background: #f1f5f9;
            color: #334155;
            padding: 10px 16px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s ease;
        }
        .amenity-pill i {
            color: var(--primary);
            font-size: 16px;
        }
        .amenity-pill:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        /* Room Cards */
        .room-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
            transition: all 0.25s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .room-card:hover {
            border-color: #93c5fd;
            box-shadow: var(--card-hover);
            transform: translateY(-2px);
        }
        .room-price-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            text-align: right;
        }
        .room-price {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
        }

        /* Sticky Booking Sidebar */
        .sticky-sidebar {
            position: sticky;
            top: 90px;
        }
        .sidebar-booking-card {
            background: #ffffff;
            border-radius: 16px;
            border: 2px solid #e2e8f0;
            padding: 26px;
            box-shadow: 0 14px 34px rgba(0,0,0,0.08);
        }
        .btn-book-primary {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 12px 22px;
            border: none;
            transition: all 0.2s ease;
        }
        .btn-book-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            color: white;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
        }

        /* Reviews */
        .review-card {
            border-bottom: 1px solid #f1f5f9;
            padding: 18px 0;
        }
        .review-card:last-child {
            border-bottom: none;
        }
        .user-avatar-circle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        /* Star Input */
        .star-rating-select {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 6px;
        }
        .star-rating-select input {
            display: none;
        }
        .star-rating-select label {
            cursor: pointer;
            font-size: 24px;
            color: #cbd5e1;
            transition: color 0.15s ease;
        }
        .star-rating-select input:checked ~ label,
        .star-rating-select label:hover,
        .star-rating-select label:hover ~ label {
            color: #f59e0b;
        }

        /* Footer */
        footer {
            background: var(--secondary);
            color: #94a3b8;
            padding: 40px 0 25px;
            margin-top: 60px;
        }
        footer a {
            color: #cbd5e1;
            text-decoration: none;
        }
        footer a:hover {
            color: white;
        }
    </style>
</head>
<body>

    <!-- ================= NAVBAR ================= -->
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <span class="brand-icon"><i class="fa-solid fa-hotel"></i></span>
                HotelBook
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fa-solid fa-house me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="user/hotels.php"><i class="fa-solid fa-building me-1"></i> Hotels</a>
                    </li>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="user/my-bookings.php"><i class="fa-solid fa-calendar-check me-1"></i> My Bookings</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="user/profile.php"><i class="fa-solid fa-user me-1"></i> Profile</a>
                        </li>
                        <li class="nav-item ms-lg-2">
                            <a class="btn btn-outline-danger btn-sm px-3 rounded-pill" href="user/logout.php">
                                <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Logout
                            </a>
                        </li>
                    <?php elseif (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role']) === 'ADMIN')): ?>
                        <li class="nav-item">
                            <a class="btn btn-info btn-sm px-3 text-white rounded-pill" href="admin/dashboard.php">
                                <i class="fa-solid fa-gauge me-1"></i> Admin Dashboard
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-2">
                            <a class="btn btn-outline-primary btn-sm px-3 rounded-pill me-2" href="user/login.php">
                                <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm px-3 rounded-pill" href="user/register.php">
                                <i class="fa-solid fa-user-plus me-1"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <?php if (!$hotel): ?>
        <!-- Hotel Not Found Error State -->
        <div class="container my-5 py-5">
            <div class="content-card text-center py-5">
                <div class="mb-4">
                    <i class="fa-solid fa-circle-exclamation text-warning" style="font-size: 64px;"></i>
                </div>
                <h2 class="fw-bold mb-2">Hotel Not Found</h2>
                <p class="text-muted mb-4">The hotel you are looking for does not exist or may have been deactivated.</p>
                <a href="user/hotels.php" class="btn btn-primary px-4 py-2 rounded-pill">
                    <i class="fa-solid fa-arrow-left me-2"></i> Browse Available Hotels
                </a>
            </div>
        </div>
    <?php else: ?>

        <!-- ================= HERO & HOTEL SHOWCASE ================= -->
        <section class="hotel-hero">
            <div class="container">
                <!-- Breadcrumbs -->
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="user/hotels.php">Hotels</a></li>
                        <li class="breadcrumb-item"><a href="user/hotels.php?city=<?= urlencode($hotel['city']) ?>"><?= htmlspecialchars($hotel['city']) ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($hotel['hotel_name']) ?></li>
                    </ol>
                </nav>

                <!-- Alerts -->
                <?php if (!empty($success_msg)): ?>
                    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i> <?= htmlspecialchars($success_msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error_msg)): ?>
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i> <?= htmlspecialchars($error_msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Hotel Header Info -->
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge-rating">
                                <i class="fa-solid fa-star text-warning"></i>
                                <?= number_format($avg_rating, 1) ?> / 5.0
                            </span>
                            <span class="badge-verified">
                                <i class="fa-solid fa-shield-check"></i> Verified Hotel
                            </span>
                            <span class="text-muted small">
                                (<?= $total_reviews ?> <?= $total_reviews === 1 ? 'Review' : 'Reviews' ?>)
                            </span>
                        </div>
                        <h1 class="fw-bold mb-2 text-dark"><?= htmlspecialchars($hotel['hotel_name']) ?></h1>
                        <p class="text-muted mb-0">
                            <i class="fa-solid fa-location-dot text-primary me-2"></i>
                            <?= htmlspecialchars($hotel['address']) ?>,
                            <?= htmlspecialchars($hotel['city']) ?>,
                            <?= htmlspecialchars($hotel['state']) ?> - <?= htmlspecialchars($hotel['pincode']) ?>,
                            <?= htmlspecialchars($hotel['country']) ?>
                        </p>
                    </div>

                    <div class="text-end d-flex flex-column align-items-end">
                        <?php if ($min_price): ?>
                            <div class="text-muted small">Starting from</div>
                            <div class="text-primary fw-bold fs-3">
                                ₹<?= number_format($min_price, 2) ?> <span class="text-muted fs-6 fw-normal">/ night</span>
                            </div>
                        <?php endif; ?>
                        <a href="#available-rooms" class="btn btn-book-primary mt-2">
                            <i class="fa-solid fa-bed me-1"></i> Select Room
                        </a>
                    </div>
                </div>

                <!-- Hotel Photo Showcase -->
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div class="hotel-gallery-main">
                            <img src="<?= $hotel_photos[0] ?>" alt="<?= htmlspecialchars($hotel['hotel_name']) ?>">
                        </div>
                    </div>
                    <div class="col-lg-4 d-flex flex-column gap-3 justify-content-between">
                        <div class="gallery-thumb">
                            <img src="<?= $hotel_photos[1] ?>" alt="Hotel Lounge">
                        </div>
                        <div class="gallery-thumb">
                            <img src="<?= $hotel_photos[2] ?>" alt="Hotel Bedroom">
                        </div>
                        <div class="gallery-thumb">
                            <img src="<?= $hotel_photos[3] ?>" alt="Hotel Amenities">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= MAIN CONTENT SECTION ================= -->
        <main class="container my-5">
            <div class="row g-4">
                
                <!-- LEFT COLUMN: Overview, Amenities, Rooms, Reviews -->
                <div class="col-lg-8">

                    <!-- Hotel Overview Card -->
                    <div class="content-card">
                        <h2 class="section-title">
                            <i class="fa-solid fa-circle-info"></i> About the Hotel
                        </h2>
                        <p class="text-secondary" style="font-size: 15px; white-space: pre-line;">
                            <?= htmlspecialchars(!empty($hotel['description']) ? $hotel['description'] : 'Welcome to ' . $hotel['hotel_name'] . '. Enjoy modern comfort, attentive hospitality, and prime access to local highlights, dining, and transportation.') ?>
                        </p>

                        <hr class="my-4 text-muted">

                        <!-- Key Highlights -->
                        <div class="row g-3 text-center">
                            <div class="col-sm-4">
                                <div class="p-3 bg-light rounded-3">
                                    <i class="fa-solid fa-clock text-primary fs-4 mb-2"></i>
                                    <div class="fw-bold small">Check-in: 12:00 PM</div>
                                    <div class="text-muted extra-small" style="font-size: 12px;">Check-out: 11:00 AM</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-3 bg-light rounded-3">
                                    <i class="fa-solid fa-bell-concierge text-primary fs-4 mb-2"></i>
                                    <div class="fw-bold small">24/7 Front Desk</div>
                                    <div class="text-muted extra-small" style="font-size: 12px;">Concierge assistance</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="p-3 bg-light rounded-3">
                                    <i class="fa-solid fa-shield-virus text-primary fs-4 mb-2"></i>
                                    <div class="fw-bold small">Safe & Sanitized</div>
                                    <div class="text-muted extra-small" style="font-size: 12px;">Daily sanitization</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Property Amenities Card -->
                    <div class="content-card">
                        <h2 class="section-title">
                            <i class="fa-solid fa-sparkles"></i> Popular Amenities
                        </h2>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="amenity-pill"><i class="fa-solid fa-wifi"></i> High-Speed Free Wi-Fi</span>
                            <span class="amenity-pill"><i class="fa-solid fa-snowflake"></i> Air Conditioning</span>
                            <span class="amenity-pill"><i class="fa-solid fa-tv"></i> Smart Flat Screen TV</span>
                            <span class="amenity-pill"><i class="fa-solid fa-utensils"></i> In-House Restaurant</span>
                            <span class="amenity-pill"><i class="fa-solid fa-mug-hot"></i> Complimentary Breakfast</span>
                            <span class="amenity-pill"><i class="fa-solid fa-square-parking"></i> Free Onsite Parking</span>
                            <span class="amenity-pill"><i class="fa-solid fa-person-swimming"></i> Swimming Pool</span>
                            <span class="amenity-pill"><i class="fa-solid fa-bolt"></i> 24/7 Power Backup</span>
                            <span class="amenity-pill"><i class="fa-solid fa-broom"></i> Daily Housekeeping</span>
                            <span class="amenity-pill"><i class="fa-solid fa-water-ladder"></i> Hot & Cold Shower</span>
                        </div>
                    </div>

                    <!-- Available Rooms Card -->
                    <div class="content-card" id="available-rooms">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="section-title mb-0">
                                <i class="fa-solid fa-door-open"></i> Available Rooms & Rates
                            </h2>
                            <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-2 rounded-pill">
                                <?= count($rooms) ?> <?= count($rooms) === 1 ? 'Room Available' : 'Rooms Available' ?>
                            </span>
                        </div>

                        <?php if (empty($rooms)): ?>
                            <div class="text-center py-5 bg-light rounded-4 my-3">
                                <i class="fa-solid fa-bed text-muted mb-3" style="font-size: 48px;"></i>
                                <h5 class="fw-bold">No Rooms Currently Available</h5>
                                <p class="text-muted mb-3">All rooms for this property are booked or under scheduled maintenance.</p>
                                <a href="user/hotels.php" class="btn btn-outline-primary btn-sm px-3 rounded-pill">
                                    Explore Other Hotels
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="room-list mt-3">
                                <?php foreach ($rooms as $room): ?>
                                    <div class="room-card">
                                        <div class="row align-items-center g-3">
                                            <div class="col-md-7">
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <span class="badge bg-secondary-subtle text-dark fw-bold">
                                                        Room #<?= htmlspecialchars($room['room_number']) ?>
                                                    </span>
                                                    <?php if (!empty($room['floor_no'])): ?>
                                                        <span class="badge bg-light text-muted border">
                                                            Floor <?= htmlspecialchars($room['floor_no']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="badge bg-success-subtle text-success fw-bold">
                                                        <i class="fa-solid fa-circle-check me-1"></i> Available
                                                    </span>
                                                </div>

                                                <h4 class="fw-bold mb-2 text-dark">
                                                    <?= htmlspecialchars($room['room_type']) ?>
                                                </h4>

                                                <p class="text-muted small mb-2">
                                                    <?= htmlspecialchars($room['description']) ?>
                                                </p>

                                                <div class="d-flex flex-wrap gap-3 text-secondary small mb-3">
                                                    <span><i class="fa-solid fa-user-group text-primary me-1"></i> Max Guests: <strong><?= (int)$room['max_guests'] ?></strong></span>
                                                    <span><i class="fa-solid fa-wind text-primary me-1"></i> AC / Heating</span>
                                                    <span><i class="fa-solid fa-wifi text-primary me-1"></i> Free Wi-Fi</span>
                                                </div>

                                                <!-- Room Amenities Badges -->
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php 
                                                    $amenityList = explode(',', $room['amenities']);
                                                    foreach ($amenityList as $am):
                                                        $amTrimmed = trim($am);
                                                        if (!empty($amTrimmed)):
                                                    ?>
                                                        <span class="badge bg-light text-secondary border fw-normal" style="font-size: 11px;">
                                                            <?= htmlspecialchars($amTrimmed) ?>
                                                        </span>
                                                    <?php 
                                                        endif;
                                                    endforeach; 
                                                    ?>
                                                </div>
                                            </div>

                                            <div class="col-md-5">
                                                <div class="room-price-box">
                                                    <span class="text-muted small">Price per night</span>
                                                    <div class="room-price my-1">
                                                        ₹<?= number_format($room['price'], 2) ?>
                                                    </div>
                                                    <span class="badge bg-success-subtle text-success small mb-3">
                                                        + Applicable Taxes Included
                                                    </span>

                                                    <div class="mt-2">
                                                        <?php if (isset($_SESSION['user_id'])): ?>
                                                            <a href="user/booking.php?room_id=<?= (int)$room['room_id'] ?>" class="btn btn-book-primary w-100">
                                                                <i class="fa-solid fa-bolt me-1"></i> Book Now
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="user/login.php?redirect=<?= urlencode('booking.php?room_id=' . $room['room_id']) ?>" class="btn btn-book-primary w-100">
                                                                <i class="fa-solid fa-right-to-bracket me-1"></i> Login to Book
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Guest Reviews Card -->
                    <div class="content-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2 class="section-title mb-0">
                                <i class="fa-solid fa-comment-dots"></i> Guest Reviews
                            </h2>
                            <div class="badge-rating fs-6">
                                <i class="fa-solid fa-star text-warning"></i> <?= number_format($avg_rating, 1) ?> / 5.0
                            </div>
                        </div>

                        <?php if (empty($reviews)): ?>
                            <div class="text-center py-4 bg-light rounded-3 mb-4">
                                <i class="fa-regular fa-comments text-muted mb-2 fs-3"></i>
                                <p class="text-muted mb-0">No reviews yet for this property. Be the first to review!</p>
                            </div>
                        <?php else: ?>
                            <div class="review-list mb-4">
                                <?php foreach ($reviews as $rev): ?>
                                    <div class="review-card">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="user-avatar-circle">
                                                    <?= strtoupper(substr($rev['user_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($rev['user_name']) ?></div>
                                                    <div class="text-muted small">
                                                        <i class="fa-regular fa-clock me-1"></i>
                                                        <?= date('M d, Y', strtotime($rev['created_at'])) ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-warning">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fa-<?= $i <= (int)$rev['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <p class="text-secondary mb-0 ms-md-5 ps-md-3">
                                            <?= nl2br(htmlspecialchars($rev['review_text'])) ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Submit Review Form -->
                        <div class="p-4 bg-light rounded-4 border">
                            <h5 class="fw-bold mb-3"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Leave a Review</h5>

                            <?php if (isset($_SESSION['user_id'])): ?>
                                <form method="POST" action="hotel_details.php?id=<?= $hotel_id ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small text-muted">Your Rating:</label>
                                        <div class="star-rating-select">
                                            <input type="radio" id="star5" name="rating" value="5" checked><label for="star5">★</label>
                                            <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                                            <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                                            <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                                            <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="review_text" class="form-label fw-semibold small text-muted">Your Experience / Feedback:</label>
                                        <textarea class="form-control" id="review_text" name="review_text" rows="3" placeholder="Share your experience regarding cleanliness, comfort, service, food, and hospitality..." required></textarea>
                                    </div>
                                    <button type="submit" name="submit_review" class="btn btn-primary px-4 py-2 rounded-pill fw-bold">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Submit Review
                                    </button>
                                </form>
                            <?php else: ?>
                                <p class="text-muted mb-2">You need to be logged in to leave a review for this hotel.</p>
                                <a href="user/login.php?redirect=<?= urlencode('hotel_details.php?id=' . $hotel_id) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                    <i class="fa-solid fa-right-to-bracket me-1"></i> Login to Review
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Sticky Booking Card & Hotel Contact -->
                <div class="col-lg-4">
                    <div class="sticky-sidebar">

                        <!-- Booking Widget Card -->
                        <div class="sidebar-booking-card mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="text-muted small">Price Starting</span>
                                    <div class="fw-bold fs-3 text-primary">
                                        ₹<?= $min_price ? number_format($min_price, 2) : '---' ?>
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold">
                                    Best Rate Guarantee
                                </span>
                            </div>

                            <hr class="my-3 text-muted">

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Select Room to Book:</label>
                                <?php if (!empty($rooms)): ?>
                                    <select class="form-select mb-3" id="quickRoomSelector">
                                        <?php foreach ($rooms as $rm): ?>
                                            <option value="<?= (int)$rm['room_id'] ?>">
                                                <?= htmlspecialchars($rm['room_type']) ?> (#<?= htmlspecialchars($rm['room_number']) ?>) - ₹<?= number_format($rm['price'], 2) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-book-primary w-100 py-3" onclick="proceedToBooking()">
                                        <i class="fa-solid fa-calendar-check me-2"></i> Reserve Selected Room
                                    </button>
                                <?php else: ?>
                                    <div class="alert alert-warning small mb-0">
                                        No rooms available to book right now.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="p-3 bg-light rounded-3 mt-3">
                                <div class="d-flex align-items-center gap-2 text-muted small mb-2">
                                    <i class="fa-solid fa-rotate-left text-success"></i> Free cancellation within 24 hours
                                </div>
                                <div class="d-flex align-items-center gap-2 text-muted small">
                                    <i class="fa-solid fa-credit-card text-success"></i> Multiple online payment options
                                </div>
                            </div>
                        </div>

                        <!-- Hotel Contact & Address Card -->
                        <div class="content-card">
                            <h3 class="section-title fs-5 mb-3">
                                <i class="fa-solid fa-address-book"></i> Hotel Contact
                            </h3>

                            <div class="d-flex flex-column gap-3">
                                <div class="d-flex align-items-start gap-3">
                                    <i class="fa-solid fa-map-location-dot text-primary mt-1 fs-5"></i>
                                    <div>
                                        <strong class="d-block text-dark">Address</strong>
                                        <span class="text-muted small">
                                            <?= htmlspecialchars($hotel['address']) ?>, <?= htmlspecialchars($hotel['city']) ?>, <?= htmlspecialchars($hotel['state']) ?> <?= htmlspecialchars($hotel['pincode']) ?>
                                        </span>
                                    </div>
                                </div>

                                <?php if (!empty($hotel['contact_no'])): ?>
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fa-solid fa-phone text-primary fs-5"></i>
                                        <div>
                                            <strong class="d-block text-dark">Phone Number</strong>
                                            <a href="tel:<?= htmlspecialchars($hotel['contact_no']) ?>" class="text-decoration-none text-primary small">
                                                <?= htmlspecialchars($hotel['contact_no']) ?>
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($hotel['email'])): ?>
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fa-solid fa-envelope text-primary fs-5"></i>
                                        <div>
                                            <strong class="d-block text-dark">Email Support</strong>
                                            <a href="mailto:<?= htmlspecialchars($hotel['email']) ?>" class="text-decoration-none text-primary small">
                                                <?= htmlspecialchars($hotel['email']) ?>
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-2 pt-2 border-top">
                                    <a href="https://maps.google.com/?q=<?= urlencode($hotel['hotel_name'] . ' ' . $hotel['address'] . ' ' . $hotel['city']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm w-100 rounded-pill">
                                        <i class="fa-solid fa-location-arrow me-1"></i> Get Directions on Google Maps
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Hotel Policies Card -->
                        <div class="content-card">
                            <h3 class="section-title fs-5 mb-3">
                                <i class="fa-solid fa-circle-exclamation"></i> Hotel Policies
                            </h3>
                            <ul class="list-unstyled small text-muted mb-0 d-flex flex-column gap-2">
                                <li><i class="fa-solid fa-check text-success me-2"></i> Valid government photo ID is mandatory at check-in.</li>
                                <li><i class="fa-solid fa-check text-success me-2"></i> Primary guest must be at least 18 years old.</li>
                                <li><i class="fa-solid fa-check text-success me-2"></i> Couples are welcome with valid government IDs.</li>
                                <li><i class="fa-solid fa-check text-success me-2"></i> Pets are subject to prior hotel approval.</li>
                            </ul>
                        </div>

                    </div>
                </div>

            </div>
        </main>

    <?php endif; ?>

    <!-- ================= FOOTER ================= -->
    <footer>
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-md-5">
                    <h5 class="fw-bold text-white mb-2">
                        <i class="fa-solid fa-hotel text-primary me-2"></i>HotelBook
                    </h5>
                    <p class="small text-muted mb-3">
                        Your trusted portal for finding and booking premier hotels, luxury suites, and budget-friendly accommodations across top destinations.
                    </p>
                    <div class="d-flex gap-3 text-white">
                        <a href="#"><i class="fa-brands fa-facebook fa-lg"></i></a>
                        <a href="#"><i class="fa-brands fa-instagram fa-lg"></i></a>
                        <a href="#"><i class="fa-brands fa-twitter fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-md-3">
                    <h6 class="text-white fw-bold mb-3">Quick Navigation</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="user/hotels.php">Browse Hotels</a></li>
                        <li><a href="user/my-bookings.php">My Bookings</a></li>
                        <li><a href="user/login.php">User Login</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="text-white fw-bold mb-3">Customer Support</h6>
                    <p class="small text-muted mb-2"><i class="fa-solid fa-phone me-2 text-primary"></i> 24/7 Helpline: +91 99999 99999</p>
                    <p class="small text-muted mb-2"><i class="fa-solid fa-envelope me-2 text-primary"></i> support@hotelbook.com</p>
                    <p class="small text-muted"><i class="fa-solid fa-clock me-2 text-primary"></i> Working hours: 24 Hours / 7 Days</p>
                </div>
            </div>
            <hr class="border-secondary my-3">
            <div class="text-center small text-muted">
                &copy; <?= date("Y") ?> Hotel Booking System. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function proceedToBooking() {
            var selector = document.getElementById('quickRoomSelector');
            if (selector && selector.value) {
                var roomId = selector.value;
                <?php if (isset($_SESSION['user_id'])): ?>
                    window.location.href = 'user/booking.php?room_id=' + roomId;
                <?php else: ?>
                    window.location.href = 'user/login.php?redirect=' + encodeURIComponent('booking.php?room_id=' + roomId);
                <?php endif; ?>
            }
        }
    </script>
</body>
</html>
