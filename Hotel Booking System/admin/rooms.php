<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");
if ($conn->connect_error) die("Database connection failed");

/* Delete */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM rooms WHERE room_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: rooms.php");
    exit;
}

/* Add / Update */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id     = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
    $hotel  = (int)$_POST['hotel_id'];
    $number = trim($_POST['room_number']);
    $type   = trim($_POST['room_type']);
    $price  = (float)$_POST['price'];
    $status = $_POST['status'];

    if ($id) {
        $stmt = $conn->prepare("
            UPDATE rooms
            SET hotel_id=?, room_number=?, room_type=?, price=?, price_per_night=?, status=?
            WHERE room_id=?
        ");
        $stmt->bind_param("issddsi",
            $hotel, $number, $type, $price, $price, $status, $id
        );
    } else {
        $stmt = $conn->prepare("
            INSERT INTO rooms
            (hotel_id, room_number, room_type, price, price_per_night, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issdds",
            $hotel, $number, $type, $price, $price, $status
        );
    }

    $stmt->execute();
    header("Location: rooms.php");
    exit;
}

/* Edit */
$edit = null;

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM rooms WHERE room_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit = $stmt->get_result()->fetch_assoc();
}

/* Hotels */
$hotelList = $conn->query("
    SELECT hotel_id, hotel_name
    FROM hotels
    WHERE status='ACTIVE'
    ORDER BY hotel_name
");

/* Rooms */
$rooms = $conn->query("
    SELECT r.*, h.hotel_name
    FROM rooms r
    JOIN hotels h ON r.hotel_id = h.hotel_id
    ORDER BY r.room_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Room Management</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial;background:#f5f7fa;color:#1e293b}
nav{background:#1e293b;color:#fff;padding:18px 7%;
display:flex;justify-content:space-between}
nav a{color:#fff;text-decoration:none;margin-left:18px}
.container{max-width:1100px;margin:35px auto;padding:20px}
.box{background:#fff;padding:25px;border-radius:10px;
margin-bottom:25px;box-shadow:0 4px 15px rgba(0,0,0,.06)}
.form{display:grid;grid-template-columns:1fr 1fr;gap:15px}
input,select{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:6px}
button,.btn{padding:10px 15px;border:0;border-radius:6px;
background:#2563eb;color:#fff;text-decoration:none;cursor:pointer}
.red{background:#dc2626}
.gray{background:#64748b}
table{width:100%;border-collapse:collapse}
th,td{padding:13px;border-bottom:1px solid #e2e8f0;text-align:left}
th{background:#f8fafc}
.actions{white-space:nowrap}
@media(max-width:700px){
.form{grid-template-columns:1fr}
.table{overflow-x:auto}
nav div{display:none}
}
</style>
</head>

<body>

<nav>
    <strong>Admin Panel</strong>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="hotels.php">Hotels</a>
        <a href="rooms.php">Rooms</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">

<h1>Room Management</h1><br>

<!-- Add / Edit Room -->
<div class="box">

<h2><?= $edit ? "Edit Room" : "Add Room" ?></h2><br>

<form method="POST" class="form">

<input type="hidden" name="id"
value="<?= isset($edit['room_id']) ? $edit['room_id'] : 0 ?>">

<select name="hotel_id" required>
    <option value="">Select Hotel</option>

    <?php while ($h = $hotelList->fetch_assoc()): ?>

        <option value="<?= $h['hotel_id'] ?>"
        <?= ((isset($edit['hotel_id']) ? $edit['hotel_id'] : '') == $h['hotel_id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($h['hotel_name']) ?>
        </option>

    <?php endwhile; ?>
</select>

<input
    type="text"
    name="room_number"
    placeholder="Room Number"
    value="<?= htmlspecialchars(isset($edit['room_number']) ? $edit['room_number'] : '') ?>"
    required
>

<input
    type="text"
    name="room_type"
    placeholder="Room Type"
    value="<?= htmlspecialchars(isset($edit['room_type']) ? $edit['room_type'] : '') ?>"
    required
>

<input
    type="number"
    name="price"
    placeholder="Price per Night"
    min="0"
    step="0.01"
    value="<?= isset($edit['price']) ? $edit['price'] : '' ?>"
    required
>

<select name="status">
    <option value="ACTIVE"
    <?= ((isset($edit['status']) ? $edit['status'] : '') == 'ACTIVE') ? 'selected' : '' ?>>
        Active
    </option>

    <option value="INACTIVE"
    <?= ((isset($edit['status']) ? $edit['status'] : '') == 'INACTIVE') ? 'selected' : '' ?>>
        Inactive
    </option>
</select>

<div>
    <button type="submit">
        <?= $edit ? "Update Room" : "Add Room" ?>
    </button>

    <?php if ($edit): ?>
        <a href="rooms.php" class="btn gray">Cancel</a>
    <?php endif; ?>
</div>

</form>
</div>

<!-- Room List -->
<div class="box">

<h2>Room List</h2><br>

<div class="table">

<table>

<tr>
    <th>ID</th>
    <th>Hotel</th>
    <th>Room</th>
    <th>Type</th>
    <th>Price</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while ($r = $rooms->fetch_assoc()): ?>

<tr>

<td><?= $r['room_id'] ?></td>

<td><?= htmlspecialchars($r['hotel_name']) ?></td>

<td><?= htmlspecialchars($r['room_number']) ?></td>

<td><?= htmlspecialchars($r['room_type']) ?></td>

<td>₹<?= number_format($r['price'], 2) ?></td>

<td><?= htmlspecialchars($r['status']) ?></td>

<td class="actions">

<a class="btn"
href="rooms.php?edit=<?= $r['room_id'] ?>">
Edit
</a>

<a class="btn red"
href="rooms.php?delete=<?= $r['room_id'] ?>"
onclick="return confirm('Delete this room?')">
Delete
</a>

</td>

</tr>

<?php endwhile; ?>

</table>

</div>
</div>

</div>

</body>
</html>

<?php $conn->close(); ?>