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

/* Update payment status */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = (int)$_POST['payment_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare(
        "UPDATE payments SET payment_status=? WHERE payment_id=?"
    );

    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: payments.php");
    exit;
}

/* Payment list */
$payments = $conn->query("
    SELECT
        p.payment_id,
        p.booking_id,
        p.transaction_id,
        p.amount,
        p.payment_method,
        p.payment_status AS status,
        COALESCE(p.paid_at, p.created_at) AS payment_date,
        b.booking_code,
        COALESCE(u.full_name, 'Guest') AS full_name
    FROM payments p
    LEFT JOIN bookings b ON p.booking_id = b.booking_id
    LEFT JOIN users u ON b.user_id = u.user_id
    ORDER BY p.payment_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payments | Admin</title>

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
    padding: 18px 7%;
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
    margin-top: 20px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

th {
    background: #f8fafc;
}

select {
    padding: 8px;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
}

button {
    padding: 8px 12px;
    border: 0;
    border-radius: 5px;
    background: #2563eb;
    color: white;
    cursor: pointer;
}

.status {
    font-weight: bold;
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

    <h1>Payment Management</h1>

    <br>

    <div class="box">

        <table>

            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Booking</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php if ($payments && $payments->num_rows > 0): ?>
            <?php while ($p = $payments->fetch_assoc()): ?>

            <tr>

                <td>#<?= $p['payment_id'] ?></td>

                <td>
                    <?= htmlspecialchars($p['full_name']) ?>
                </td>

                <td>
                    #<?= $p['booking_id'] ?>
                </td>

                <td>
                    ₹<?= number_format($p['amount'], 2) ?>
                </td>

                <td>
                    <?= htmlspecialchars($p['payment_method']) ?>
                </td>

                <td>
                    <?= !empty($p['payment_date']) ? date("d M Y", strtotime($p['payment_date'])) : 'N/A' ?>
                </td>

                <td class="status">
                    <?= htmlspecialchars($p['status']) ?>
                </td>

                <td>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="payment_id"
                            value="<?= $p['payment_id'] ?>"
                        >

                        <select name="status">

                            <option value="PENDING"
                                <?= $p['status'] == 'PENDING' ? 'selected' : '' ?>>
                                Pending
                            </option>

                            <option value="PAID"
                                <?= $p['status'] == 'PAID' ? 'selected' : '' ?>>
                                Paid
                            </option>

                            <option value="FAILED"
                                <?= $p['status'] == 'FAILED' ? 'selected' : '' ?>>
                                Failed
                            </option>

                            <option value="REFUNDED"
                                <?= $p['status'] == 'REFUNDED' ? 'selected' : '' ?>>
                                Refunded
                            </option>

                        </select>

                        <button type="submit">
                            Update
                        </button>

                    </form>

                </td>

            </tr>

            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="8" style="text-align:center; padding:30px; color:#64748b;">
                    No payment records found.
                </td>
            </tr>
            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>

<?php $conn->close(); ?>