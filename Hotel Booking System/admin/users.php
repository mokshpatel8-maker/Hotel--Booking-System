<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "hotel_booking_system");

if ($conn->connect_error) die("Database connection failed");

/* Update status */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = (int)$_POST['user_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare(
        "UPDATE users SET status=? WHERE user_id=? AND role='USER'"
    );

    $stmt->bind_param("si", $status, $id);
    $stmt->execute();

    header("Location: users.php");
    exit;
}

/* Delete user */
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare(
        "DELETE FROM users WHERE user_id=? AND role='USER'"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: users.php");
    exit;
}

/* Users */
$users = $conn->query("
    SELECT user_id, full_name, email, phone, status
    FROM users
    WHERE role='USER'
    ORDER BY user_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>User Management | Admin</title>

<style>
*{box-sizing:border-box;margin:0;padding:0}

body{
    font-family:Arial,sans-serif;
    background:#f5f7fa;
    color:#1e293b;
}

nav{
    background:#1e293b;
    color:#fff;
    padding:18px 7%;
    display:flex;
    justify-content:space-between;
}

nav a{
    color:#fff;
    text-decoration:none;
    margin-left:18px;
}

.container{
    max-width:1100px;
    margin:35px auto;
    padding:20px;
}

.box{
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 4px 15px rgba(0,0,0,.06);
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th,td{
    padding:13px;
    border-bottom:1px solid #e2e8f0;
    text-align:left;
}

th{
    background:#f8fafc;
}

select{
    padding:8px;
    border:1px solid #cbd5e1;
    border-radius:5px;
}

button,.btn{
    padding:8px 12px;
    border:0;
    border-radius:5px;
    background:#2563eb;
    color:#fff;
    text-decoration:none;
    cursor:pointer;
}

.delete{
    background:#dc2626;
}

.actions{
    white-space:nowrap;
}

@media(max-width:600px){
    nav div{display:none}
}
</style>

</head>

<body>

<nav>

    <strong>Admin Panel</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="users.php">Users</a>
        <a href="logout.php">Logout</a>
    </div>

</nav>

<div class="container">

    <h1>User Management</h1><br>

    <div class="box">

        <table>

            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($user = $users->fetch_assoc()): ?>

            <tr>

                <td><?= $user['user_id'] ?></td>

                <td>
                    <?= htmlspecialchars($user['full_name']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($user['email']) ?>
                </td>

                <td>
                    <?= htmlspecialchars(isset($user['phone']) ? $user['phone'] : '-') ?>
                </td>

                <td>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="user_id"
                            value="<?= $user['user_id'] ?>"
                        >

                        <select name="status">

                            <option value="ACTIVE"
                                <?= $user['status']=='ACTIVE' ? 'selected' : '' ?>>
                                Active
                            </option>

                            <option value="INACTIVE"
                                <?= $user['status']=='INACTIVE' ? 'selected' : '' ?>>
                                Inactive
                            </option>

                        </select>

                        <button type="submit">
                            Update
                        </button>

                    </form>

                </td>

                <td class="actions">

                    <a
                        href="users.php?delete=<?= $user['user_id'] ?>"
                        class="btn delete"
                        onclick="return confirm('Delete this user?')"
                    >
                        Delete
                    </a>

                </td>

            </tr>

            <?php endwhile; ?>

        </table>

    </div>

</div>

</body>
</html>

<?php $conn->close(); ?>