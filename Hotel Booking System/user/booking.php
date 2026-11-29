<?php
session_start();

require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    $rId = 0;
    if (isset($_GET['room_id'])) {
        $rId = (int)$_GET['room_id'];
    } elseif (isset($_POST['room_id'])) {
        $rId = (int)$_POST['room_id'];
    }
    $target = ($rId > 0) ? "booking.php?room_id=" . $rId : "booking.php";
    header("Location: login.php?redirect=" . urlencode($target));
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$msg = "";
$success_msg = "";

/* Fetch all available rooms for selection */
$availableRooms = array();
$arQuery = $conn->query("
    SELECT r.room_id, r.room_number, r.room_type, r.price,
           h.hotel_id, h.hotel_name, h.city
    FROM rooms r
    JOIN hotels h ON r.hotel_id = h.hotel_id
    WHERE r.status = 'AVAILABLE'
    ORDER BY h.hotel_name ASC, r.room_number ASC
");
if ($arQuery) {
    while ($ar = $arQuery->fetch_assoc()) {
        $availableRooms[] = $ar;
    }
}

/* Get requested room */
$room_id = 0;
if (isset($_GET['room_id'])) {
    $room_id = (int)$_GET['room_id'];
} elseif (isset($_POST['room_id'])) {
    $room_id = (int)$_POST['room_id'];
}

$room = null;
if ($room_id > 0) {
    $stmt = $conn->prepare("
        SELECT r.room_id, r.room_number, r.room_type, r.price,
               h.hotel_id, h.hotel_name, h.city
        FROM rooms r
        JOIN hotels h ON r.hotel_id = h.hotel_id
        WHERE r.room_id = ? AND r.status = 'AVAILABLE'
        LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param("i", $room_id);
        $stmt->execute();
        $room = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

/* If no room selected yet but rooms are available, do not error out; allow user to pick */

/* Create booking */
if ($_SERVER["REQUEST_METHOD"] === "POST" && $room) {

    $check_in  = trim($_POST['check_in'] ?? '');
    $check_out = trim($_POST['check_out'] ?? '');

    if ($check_in === "" || $check_out === "") {

        $msg = "Please select both check-in and check-out dates.";

    } elseif ($check_out <= $check_in) {

        $msg = "Check-out date must be after check-in date.";

    } elseif ($check_in < date('Y-m-d')) {

        $msg = "Check-in date cannot be in the past.";

    } else {

        /* Check room availability conflict */
        $check = $conn->prepare("
            SELECT booking_id, check_in, check_out
            FROM bookings
            WHERE room_id = ?
            AND booking_status IN ('CONFIRMED','PENDING')
            AND check_in < ?
            AND check_out > ?
            LIMIT 1
        ");

        if ($check) {
            $check->bind_param("iss", $room_id, $check_out, $check_in);
            $check->execute();
            $conflictRes = $check->get_result();

            if ($conflictRes && $conflictRes->num_rows > 0) {

                $conflictRow = $conflictRes->fetch_assoc();
                $msg = "This room is already booked from " . date('d M Y', strtotime($conflictRow['check_in'])) . " to " . date('d M Y', strtotime($conflictRow['check_out'])) . ". Please select different dates or choose another room.";

            } else {

                /* Calculate total */
                $days = (int)ceil((strtotime($check_out) - strtotime($check_in)) / 86400);
                if ($days < 1) {
                    $days = 1;
                }

                $pricePerNight = (float)$room['price'];
                $total = $days * $pricePerNight;
                $booking_code = 'BK' . strtoupper(substr(uniqid(), -8));

                /* Insert booking */
                $insert = $conn->prepare("
                    INSERT INTO bookings
                    (booking_code, user_id, room_id, check_in,
                     check_out, guests, room_price_per_night, number_of_nights,
                     subtotal, total_amount, booking_status)
                    VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, 'CONFIRMED')
                ");

                if ($insert) {
                    $insert->bind_param(
                        "siissdidd",
                        $booking_code,
                        $user_id,
                        $room_id,
                        $check_in,
                        $check_out,
                        $pricePerNight,
                        $days,
                        $total,
                        $total
                    );

                    if ($insert->execute()) {

                        $new_booking_id = $conn->insert_id;
                        $txn_id = 'TXN' . strtoupper(substr(uniqid(), -10));

                        $payStmt = $conn->prepare("
                            INSERT INTO payments
                            (booking_id, transaction_id, amount, payment_method, payment_status, paid_at)
                            VALUES (?, ?, ?, 'UPI', 'PAID', NOW())
                        ");
                        if ($payStmt) {
                            $payStmt->bind_param("isd", $new_booking_id, $txn_id, $total);
                            $payStmt->execute();
                            $payStmt->close();
                        }

                        header("Location: my-booking.php?success=1");
                        exit;

                    } else {

                        $msg = "Booking failed. Please try again: " . $insert->error;
                    }

                    $insert->close();
                } else {
                    $msg = "Database error. Please try again: " . $conn->error;
                }
            }

            $check->close();
        }
    }
}

/* Retrieve existing bookings for this room */
$bookedDates = array();
if ($room) {
    $bStmt = $conn->prepare("
        SELECT check_in, check_out
        FROM bookings
        WHERE room_id = ?
        AND booking_status IN ('CONFIRMED','PENDING')
        AND check_out >= CURDATE()
        ORDER BY check_in ASC
    ");
    if ($bStmt) {
        $bStmt->bind_param("i", $room_id);
        $bStmt->execute();
        $bRes = $bStmt->get_result();
        while ($bRow = $bRes->fetch_assoc()) {
            $bookedDates[] = $bRow;
        }
        $bStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Book Room | Hotel Booking</title>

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
    font-size: 14px;
}

.navbar a:hover {
    color: #60a5fa;
}

.logo {
    font-size: 21px;
    font-weight: bold;
}

.container {
    max-width: 650px;
    margin: 40px auto;
    padding: 0 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,.08);
}

h1 {
    font-size: 26px;
    margin-bottom: 8px;
    color: #0f172a;
}

.subtitle {
    color: #64748b;
    margin-bottom: 22px;
    font-size: 15px;
}

.room-selector-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 18px;
    border-radius: 8px;
    margin-bottom: 22px;
}

.room-selector-box label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    color: #334155;
    margin-bottom: 8px;
}

.room-select {
    width: 100%;
    padding: 11px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
    background: #fff;
    color: #1e293b;
}

.room {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    padding: 18px;
    border-radius: 8px;
    margin-bottom: 22px;
}

.room h2 {
    font-size: 20px;
    color: #166534;
    margin-bottom: 6px;
}

.room p {
    color: #374151;
    margin: 4px 0;
    font-size: 14px;
}

.price-tag {
    font-size: 18px;
    color: #15803d;
    font-weight: bold;
    margin-top: 8px !important;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
    font-size: 14px;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
}

input:focus, select:focus {
    outline: none;
    border-color: #2563eb;
}

button {
    width: 100%;
    padding: 13px;
    border: 0;
    border-radius: 6px;
    background: #2563eb;
    color: white;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
    transition: background .2s;
}

button:hover {
    background: #1d4ed8;
}

.message {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 14px;
}

.info-box {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    padding: 14px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.5;
}

.back {
    display: block;
    text-align: center;
    margin-top: 18px;
    color: #2563eb;
    text-decoration: none;
    font-size: 14px;
}

.back:hover {
    text-decoration: underline;
}

.room-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
    margin-top: 15px;
}

.room-item-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.room-item-card:hover {
    border-color: #2563eb;
}

.btn-select {
    padding: 8px 16px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: bold;
}

.btn-select:hover {
    background: #1d4ed8;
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
        <a href="my-booking.php">My Bookings</a>
        <?php if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['role']) && strtoupper($_SESSION['role'] ?? '') === 'ADMIN')): ?>
            <a href="../admin/dashboard.php" style="color: #38bdf8; font-weight: bold;">Admin Panel</a>
        <?php endif; ?>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>


<div class="container">

<div class="card">

<h1>Book Your Room</h1>

<p class="subtitle">
    Select your hotel room and stay dates to confirm your reservation.
</p>

<?php if ($msg): ?>
    <div class="message">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<!-- Quick Room Selector -->
<div class="room-selector-box">
    <label for="room_picker">Choose Hotel &amp; Room:</label>
    <select id="room_picker" class="room-select" onchange="if(this.value){ window.location.href='booking.php?room_id='+this.value; }">
        <option value="">-- Click here to select a Room --</option>
        <?php foreach ($availableRooms as $ar): ?>
            <option value="<?= $ar['room_id'] ?>" <?= ($room && $room['room_id'] == $ar['room_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($ar['hotel_name']) ?> (<?= htmlspecialchars($ar['city']) ?>) - <?= htmlspecialchars($ar['room_type']) ?> (Room <?= htmlspecialchars($ar['room_number']) ?>) - &#8377;<?= number_format($ar['price'], 2) ?>/night
            </option>
        <?php endforeach; ?>
    </select>
</div>

<?php if ($room): ?>

    <div class="room">
        <h2><?= htmlspecialchars($room['hotel_name']) ?> &bull; <?= htmlspecialchars($room['city']) ?></h2>
        <p><strong>Room Type:</strong> <?= htmlspecialchars($room['room_type']) ?> (Room #<?= htmlspecialchars($room['room_number']) ?>)</p>
        <p class="price-tag">&#8377;<?= number_format($room['price'], 2) ?> / night</p>
    </div>

    <?php if (!empty($bookedDates)): ?>
        <div style="background:#fff7ed; border:1px solid #fdba74; border-radius:8px; padding:14px 18px; margin-bottom:20px; font-size:13px; color:#9a3412;">
            <strong style="font-size:14px; color:#c2410c;">Unavailable / Already Booked Dates:</strong>
            <p style="margin:6px 0; color:#7c2d12;">This room is already reserved for the following dates:</p>
            <ul style="margin:6px 0 10px 22px;">
                <?php foreach ($bookedDates as $bd): ?>
                    <li><strong style="color:#b91c1c;"><?= date('d M Y', strtotime($bd['check_in'])) ?></strong> to <strong style="color:#b91c1c;"><?= date('d M Y', strtotime($bd['check_out'])) ?></strong></li>
                <?php endforeach; ?>
            </ul>
            <div>Please pick dates outside these ranges, or select another room from the dropdown above.</div>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="room_id" value="<?= $room['room_id'] ?>">

        <div class="form-group">
            <label for="check_in">Check-in Date</label>
            <input
                type="date"
                id="check_in"
                name="check_in"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($_POST['check_in'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="check_out">Check-out Date</label>
            <input
                type="date"
                id="check_out"
                name="check_out"
                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                value="<?= htmlspecialchars($_POST['check_out'] ?? '') ?>"
                required
            >
        </div>

        <div id="price_estimate" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; margin-bottom:18px; font-size:14px; display:none;">
            <span>Estimated Total: <strong id="total_price_text" style="color:#15803d; font-size:16px;"></strong></span>
        </div>

        <button type="submit">
            Confirm Booking
        </button>

    </form>

    <script>
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    const pricePerNight = <?= (float)$room['price'] ?>;
    const estimateDiv = document.getElementById('price_estimate');
    const totalText = document.getElementById('total_price_text');

    function updatePrice() {
        if (checkInInput.value && checkOutInput.value) {
            const d1 = new Date(checkInInput.value);
            const d2 = new Date(checkOutInput.value);
            const diffTime = d2 - d1;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            if (diffDays > 0) {
                const total = diffDays * pricePerNight;
                totalText.textContent = `₹${total.toLocaleString('en-IN')} (${diffDays} night${diffDays > 1 ? 's' : ''})`;
                estimateDiv.style.display = 'block';
            } else {
                estimateDiv.style.display = 'none';
            }
        } else {
            estimateDiv.style.display = 'none';
        }
    }
    checkInInput.addEventListener('change', function() {
        if (checkInInput.value) {
            const nextDay = new Date(checkInInput.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOutInput.min = nextDay.toISOString().split('T')[0];
        }
        updatePrice();
    });
    checkOutInput.addEventListener('change', updatePrice);
    updatePrice();
    </script>

<?php else: ?>

    <div class="info-box">
        <strong>Please select a room to start booking:</strong>
        <p style="margin-top:4px;">You can choose any room from the dropdown above, or pick from the available rooms listed below.</p>
    </div>

    <div class="room-grid">
        <?php foreach ($availableRooms as $ar): ?>
            <div class="room-item-card">
                <div>
                    <strong><?= htmlspecialchars($ar['hotel_name']) ?></strong> (<?= htmlspecialchars($ar['city']) ?>)<br>
                    <span style="font-size:13px; color:#64748b;"><?= htmlspecialchars($ar['room_type']) ?> &bull; Room #<?= htmlspecialchars($ar['room_number']) ?></span><br>
                    <span style="font-size:14px; color:#15803d; font-weight:bold;">&#8377;<?= number_format($ar['price'], 2) ?>/night</span>
                </div>
                <a href="booking.php?room_id=<?= $ar['room_id'] ?>" class="btn-select">Select</a>
            </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>

<a href="hotel-details.php?id=<?= $room ? $room['hotel_id'] : '' ?>" class="back" style="margin-top:20px; margin-bottom:8px; <?= !$room ? 'display:none;' : '' ?>">
    &larr; View Other Rooms in this Hotel
</a>
<a href="hotels.php" class="back" style="margin-top:8px; color:#64748b; font-size:13px;">
    &larr; Back to All Hotels
</a>

</div>

</div>

</body>
</html>