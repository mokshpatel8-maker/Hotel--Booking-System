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

/* Update booking status */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['booking_id'], $_POST['status'])) {
    $booking_id = (int)$_POST['booking_id'];
    $status = $_POST['status'];

    $allowed = ['PENDING', 'CONFIRMED', 'CANCELLED', 'COMPLETED'];
    if (in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE bookings SET booking_status=? WHERE booking_id=?");
        $stmt->bind_param("si", $status, $booking_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: bookings.php");
    exit;
}

/* Delete booking */
if (isset($_GET['delete'])) {
    $booking_id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id=?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $stmt->close();

    header("Location: bookings.php");
    exit;
}

/* Bookings list */
$bookings = $conn->query("
    SELECT
        b.booking_id,
        b.booking_code,
        b.check_in,
        b.check_out,
        b.guests,
        b.total_amount,
        b.booking_status AS status,
        b.booked_at,
        u.full_name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        h.hotel_name,
        r.room_number,
        r.room_type
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    LEFT JOIN rooms r ON b.room_id = r.room_id
    LEFT JOIN hotels h ON r.hotel_id = h.hotel_id
    ORDER BY b.booking_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Bookings | Admin</title>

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
    color: white;
    padding: 18px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
    font-size: 14px;
}

nav a:hover {
    color: #93c5fd;
}

.container {
    max-width: 1200px;
    margin: 35px auto;
    padding: 20px;
}

.header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,.06);
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 14px;
}

th, td {
    padding: 12px 10px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
}

th {
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
}

select {
    padding: 6px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    font-size: 13px;
}

button, .btn {
    padding: 6px 12px;
    border: 0;
    border-radius: 5px;
    background: #2563eb;
    color: white;
    cursor: pointer;
    font-size: 13px;
    text-decoration: none;
    display: inline-block;
}

button:hover, .btn:hover {
    background: #1d4ed8;
}

.btn-delete {
    background: #dc2626;
    margin-left: 6px;
}

.btn-delete:hover {
    background: #b91c1c;
}

.badge {
    display: inline-block;
    padding: 4px 9px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}

.status-CONFIRMED {
    background: #dcfce7;
    color: #166534;
}

.status-PENDING {
    background: #fef9c3;
    color: #854d0e;
}

.status-CANCELLED {
    background: #fee2e2;
    color: #991b1b;
}

.status-COMPLETED {
    background: #dbeafe;
    color: #1e40af;
}

.meta-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}

.action-form {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

@media(max-width:768px){
    nav div { display: none; }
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

    <div class="header-row">
        <div>
            <h1>Booking Management</h1>
            <p style="color: #64748b; margin-top: 4px;">View and manage customer reservations</p>
        </div>
        <a href="dashboard.php" class="btn">← Back to Dashboard</a>
    </div>

    <div class="box">

        <table>

            <thead>
                <tr>
                    <th>Booking Code</th>
                    <th>Customer</th>
                    <th>Hotel & Room</th>
                    <th>Check In / Out</th>
                    <th>Guests</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($bookings && $bookings->num_rows > 0): ?>
                <?php while ($b = $bookings->fetch_assoc()): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars(isset($b['booking_code']) ? $b['booking_code'] : ('#' . $b['booking_id'])) ?></strong>
                        <div class="meta-sub"><?= date('d M Y, h:i A', strtotime($b['booked_at'])) ?></div>
                    </td>

                    <td>
                        <strong><?= htmlspecialchars(isset($b['customer_name']) ? $b['customer_name'] : 'N/A') ?></strong>
                        <div class="meta-sub"><?= htmlspecialchars(isset($b['customer_email']) ? $b['customer_email'] : '') ?></div>
                        <?php if (!empty($b['customer_phone'])): ?>
                            <div class="meta-sub"><?= htmlspecialchars($b['customer_phone']) ?></div>
                        <?php endif; ?>
                    </td>

                    <td>
                        <strong><?= htmlspecialchars(isset($b['hotel_name']) ? $b['hotel_name'] : 'N/A') ?></strong>
                        <div class="meta-sub">
                            <?= htmlspecialchars(isset($b['room_type']) ? $b['room_type'] : '') ?>
                            <?= !empty($b['room_number']) ? '(Room ' . htmlspecialchars($b['room_number']) . ')' : '' ?>
                        </div>
                    </td>

                    <td>
                        <?= date('d M Y', strtotime($b['check_in'])) ?><br>
                        <span class="meta-sub">to <?= date('d M Y', strtotime($b['check_out'])) ?></span>
                    </td>

                    <td><?= (int)$b['guests'] ?></td>

                    <td>
                        <strong>₹<?= number_format((float)$b['total_amount'], 2) ?></strong>
                    </td>

                    <td>
                        <span class="badge status-<?= htmlspecialchars($b['status']) ?>">
                            <?= htmlspecialchars($b['status']) ?>
                        </span>
                    </td>

                    <td>
                        <form method="POST" class="action-form">
                            <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                            <select name="status">
                                <option value="PENDING" <?= $b['status'] === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                                <option value="CONFIRMED" <?= $b['status'] === 'CONFIRMED' ? 'selected' : '' ?>>CONFIRMED</option>
                                <option value="COMPLETED" <?= $b['status'] === 'COMPLETED' ? 'selected' : '' ?>>COMPLETED</option>
                                <option value="CANCELLED" <?= $b['status'] === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option>
                            </select>
                            <button type="submit">Update</button>
                        </form>
                        <a
                            href="bookings.php?delete=<?= (int)$b['booking_id'] ?>"
                            class="btn btn-delete"
                            onclick="return confirm('Are you sure you want to delete this booking?');"
                        >Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding: 30px; color: #64748b;">
                        No bookings found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>

        </table>

    </div>

</div>

</body>
</html>

<?php $conn->close(); ?>