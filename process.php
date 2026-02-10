<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$_SESSION['role'] = $row['role'];
$_SESSION['department'] = $row['department'];

if (empty($email)) {
    header("Location: index.php?error=empty_email");
    exit;
}

if (empty($password)) {
    header("Location: index.php?error=empty_password");
    exit;
}

try {
    $sql = "SELECT * FROM staff WHERE email = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        header("Location: index.php?error=db_error");
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        header("Location: index.php?error=staff_not_found");
        exit;
    }

    $row = $result->fetch_assoc();

    if (!password_verify($password, $row['password'])) {
        $stmt->close();
        header("Location: index.php?error=invalid_password");
        exit;
    }

    $_SESSION['id'] = $row['id'];
    $_SESSION['staff_id'] = $row['staff_id'];
    $_SESSION['email'] = $row['email'];
    $_SESSION['role'] = $row['role'];
    $_SESSION['staff_name'] = $row['name'];
    $_SESSION['department'] = $row['department'];
    $stmt->close();

    if ($row['role'] === 'Admin') {
        header("Location: admin.php");
        exit;
    } else {
        header("Location: dashboard.php");
        exit;
    }

} catch (Exception $e) {
    header("Location: index.php?error=db_error");
    exit;
}
?>