<?php
session_start();

require_once 'config/db.php';

if (isset($_SESSION['staff_id'])) {
    $staff_id = $_SESSION['staff_id'];
    $logout_time = date('Y-m-d H:i:s');

    if (!$conn->connect_error) {
        $query = "UPDATE staff SET last_login = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $logout_time, $staff_id);
        $stmt->execute();
        $stmt->close();
    }
}

if (!$conn->connect_error) {
    $conn->close();
}

$_SESSION = array();

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

session_destroy();

header("Location: index.php?message=logged_out");
exit();
?>