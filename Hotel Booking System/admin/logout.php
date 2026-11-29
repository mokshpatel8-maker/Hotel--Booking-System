<?php
session_start();

unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);

if (empty($_SESSION['user_id'])) {
    session_destroy();
}

header("Location: login.php");
exit;
?>