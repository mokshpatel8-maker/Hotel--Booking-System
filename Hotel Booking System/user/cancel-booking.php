<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "hotel_booking_system"
);

if ($conn->connect_error) {
    die("Database connection failed");
}

$user_id = $_SESSION['user_id'];
$booking_id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($booking_id <= 0) {
    header("Location: my-booking.php");
    exit;
}

/* Cancel user's own booking */
$stmt = $conn->prepare("
    UPDATE bookings
    SET booking_status = 'CANCELLED'
    WHERE booking_id = ?
      AND user_id = ?
      AND booking_status = 'CONFIRMED'
");

$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();

$stmt->close();
$conn->close();

header("Location: my-booking.php?cancelled=1");
exit;
?>
