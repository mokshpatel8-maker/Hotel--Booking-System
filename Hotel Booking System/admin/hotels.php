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

$msg = "";

/* Delete hotel */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM hotels WHERE hotel_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: hotels.php");
    exit;
}

/* Add / Update hotel */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id          = (int)(isset($_POST['hotel_id']) ? $_POST['hotel_id'] : 0);
    $name        = trim($_POST['hotel_name']);
    $city        = trim($_POST['city']);
    $description = trim($_POST['description']);
    $status      = $_POST['status'];

    if ($id > 0) {

        $stmt = $conn->prepare("
            UPDATE hotels
            SET hotel_name=?, city=?, description=?, status=?
            WHERE hotel_id=?
        ");

        $stmt->bind_param(
            "ssssi",
            $name, $city, $description, $status, $id
        );

    } else {

        $address = $city . ', India';
        $stmt = $conn->prepare("
            INSERT INTO hotels
            (hotel_name, address, city, description, status)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssss",
            $name, $address, $city, $description, $status
        );
    }

    $stmt->execute();
    $stmt->close();

    header("Location: hotels.php");
    exit;
}

/* Edit hotel */
$edit = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM hotels WHERE hotel_id=?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* Hotels */
$hotels = $conn->query("
    SELECT *
    FROM hotels
    ORDER BY hotel_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hotel Management</title>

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
    padding: 18px 6%;
    display: flex;
    justify-content: space-between;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
}

.container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 20px;
}

.form-box,
.table-box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,.06);
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

input,
textarea,
select {
    width: 100%;
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}

textarea {
    resize: vertical;
    min-height: 80px;
}

.full {
    grid-column: 1 / -1;
}

button,
.btn {
    display: inline-block;
    padding: 10px 16px;
    border: 0;
    border-radius: 6px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    cursor: pointer;
}

.cancel {
    background: #64748b;
}

.delete {
    background: #dc2626;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

th {
    background: #f8fafc;
}

.actions a {
    margin-right: 5px;
}

@media(max-width:700px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

    .table-box {
        overflow-x: auto;
    }

    nav div {
        display: none;
    }
}

</style>

</head>

<body>

<nav>

    <strong>Admin Panel</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="hotels.php">Hotels</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>


<div class="container">

<h1>Hotel Management</h1>

<br>


<!-- Add / Edit -->

<div class="form-box">

<h2>
    <?= $edit ? "Edit Hotel" : "Add Hotel" ?>
</h2>

<br>

<form method="POST">

<input
    type="hidden"
    name="hotel_id"
    value="<?= isset($edit['hotel_id']) ? $edit['hotel_id'] : 0 ?>"
>

<div class="form-grid">

<input
    type="text"
    name="hotel_name"
    placeholder="Hotel Name"
    value="<?= htmlspecialchars(isset($edit['hotel_name']) ? $edit['hotel_name'] : '') ?>"
    required
>

<input
    type="text"
    name="city"
    placeholder="City"
    value="<?= htmlspecialchars(isset($edit['city']) ? $edit['city'] : '') ?>"
    required
>

<textarea
    name="description"
    class="full"
    placeholder="Hotel Description"
><?= htmlspecialchars(isset($edit['description']) ? $edit['description'] : '') ?></textarea>

<select name="status">

<option value="ACTIVE"
    <?= ((isset($edit['status']) ? $edit['status'] : '') === 'ACTIVE') ? 'selected' : '' ?>>
    Active
</option>

<option value="INACTIVE"
    <?= ((isset($edit['status']) ? $edit['status'] : '') === 'INACTIVE') ? 'selected' : '' ?>>
    Inactive
</option>

</select>

<div>

<button type="submit">
    <?= $edit ? "Update Hotel" : "Add Hotel" ?>
</button>

<?php if ($edit): ?>

<a href="hotels.php" class="btn cancel">
    Cancel
</a>

<?php endif; ?>

</div>

</div>

</form>

</div>


<!-- Hotel List -->

<div class="table-box">

<h2>Hotels</h2>

<br>

<table>

<thead>

<tr>
    <th>ID</th>
    <th>Hotel</th>
    <th>City</th>
    <th>Status</th>
    <th>Action</th>
</tr>

</thead>

<tbody>

<?php while ($hotel = $hotels->fetch_assoc()): ?>

<tr>

<td>
    <?= $hotel['hotel_id'] ?>
</td>

<td>
    <?= htmlspecialchars($hotel['hotel_name']) ?>
</td>

<td>
    <?= htmlspecialchars($hotel['city']) ?>
</td>

<td>
    <?= htmlspecialchars($hotel['status']) ?>
</td>

<td class="actions">

<a
    class="btn"
    href="hotels.php?edit=<?= $hotel['hotel_id'] ?>"
>
    Edit
</a>

<a
    class="btn delete"
    href="hotels.php?delete=<?= $hotel['hotel_id'] ?>"
    onclick="return confirm('Delete this hotel?')"
>
    Delete
</a>

</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

</div>

</body>
</html>

<?php $conn->close(); ?>