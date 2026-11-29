<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=" . urlencode("my-bookings.php"));
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");
if ($conn->connect_error) {
    die("Database connection failed");
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT 
        b.booking_id,
        b.booking_code,
        b.check_in,
        b.check_out,
        b.total_amount,
        b.booking_status AS status,
        b.booked_at,
        h.hotel_id,
        h.hotel_name,
        h.city,
        r.room_id,
        r.room_number,
        r.room_type,
        r.price
    FROM bookings b
    JOIN rooms r ON b.room_id = r.room_id
    JOIN hotels h ON r.hotel_id = h.hotel_id
    WHERE b.user_id = ?
    ORDER BY b.booking_id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | Hotel Booking System</title>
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
            margin-left: 20px;
            font-size: 14px;
        }
        .navbar a:hover {
            color: #60a5fa;
        }
        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .page-title {
            font-size: 26px;
            font-weight: bold;
            color: #0f172a;
        }
        .btn-new {
            background: #2563eb;
            color: white;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }
        .btn-new:hover {
            background: #1d4ed8;
        }
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        .alert-warning {
            background: #fef9c3;
            color: #854d0e;
            border: 1px solid #fef08a;
        }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th {
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        td {
            padding: 16px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
            vertical-align: middle;
        }
        tr:last-child td {
            border-bottom: none;
        }
        tr:hover {
            background: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-confirmed {
            background: #dcfce7;
            color: #166534;
        }
        .badge-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-completed {
            background: #e0f2fe;
            color: #075985;
        }
        .btn-cancel {
            background: #ef4444;
            color: white;
            padding: 6px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
        }
        .btn-cancel:hover {
            background: #dc2626;
        }
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
        }
        .empty-state p {
            margin-bottom: 18px;
            font-size: 16px;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="home.php" class="logo">Hotel Booking</a>
    <div>
        <a href="home.php">Home</a>
        <a href="hotels.php">Hotels</a>
        <a href="my-bookings.php" style="color:#60a5fa; font-weight:bold;">My Bookings</a>
        <?php if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role']) === 'ADMIN')): ?>
            <a href="../admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Panel</a>
        <?php endif; ?>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">My Bookings</h1>
        <a href="hotels.php" class="btn-new">+ Book Another Room</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            🎉 <strong>Booking Confirmed!</strong> Your reservation has been placed successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['cancelled'])): ?>
        <div class="alert alert-warning">
            ℹ️ <strong>Booking Cancelled!</strong> Your reservation has been cancelled. The dates are now available for booking again.
        </div>
    <?php endif; ?>

    <div class="card">
        <?php if ($bookings && $bookings->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Hotel & Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $bookings->fetch_assoc()): ?>
                        <?php 
                            $status = strtoupper($row['status']);
                            $badgeClass = 'badge-pending';
                            if ($status === 'CONFIRMED') $badgeClass = 'badge-confirmed';
                            elseif ($status === 'CANCELLED') $badgeClass = 'badge-cancelled';
                            elseif ($status === 'COMPLETED') $badgeClass = 'badge-completed';
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($row['booking_code']) ?></strong>
                            </td>
                            <td>
                                <div style="font-weight:600; color:#0f172a;">
                                    <?= htmlspecialchars($row['hotel_name']) ?>
                                </div>
                                <div style="font-size:12px; color:#64748b;">
                                    <?= htmlspecialchars($row['city']) ?> • Room <?= htmlspecialchars($row['room_number']) ?> (<?= htmlspecialchars($row['room_type']) ?>)
                                </div>
                            </td>
                            <td>
                                <?= date('d M Y', strtotime($row['check_in'])) ?>
                            </td>
                            <td>
                                <?= date('d M Y', strtotime($row['check_out'])) ?>
                            </td>
                            <td>
                                <strong>₹<?= number_format($row['total_amount'], 2) ?></strong>
                            </td>
                            <td>
                                <span class="badge <?= $badgeClass ?>"><?= $status ?></span>
                            </td>
                            <td>
                                <?php if ($status === 'CONFIRMED'): ?>
                                    <a href="cancel-booking.php?id=<?= $row['booking_id'] ?>" 
                                       class="btn-cancel" 
                                       onclick="return confirm('Are you sure you want to cancel this booking? This will make the room available for new bookings.');">
                                        Cancel
                                    </a>
                                <?php else: ?>
                                    <span style="color:#94a3b8; font-size:12px;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <p>You have not made any hotel room reservations yet.</p>
                <a href="hotels.php" class="btn-new">Browse Available Hotels</a>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
<?php $conn->close(); ?>
