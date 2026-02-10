<?php
session_start();
require_once 'config/db.php';

if ($_SESSION['role'] !== 'Admin') {
    header("Location: admin.php");
    exit;
}

$unit_id = intval($_POST['unit_id']);
$status = $_POST['unit_status'];

$stmt = $conn->prepare("
    UPDATE equipment_units
    SET unit_status = ?
    WHERE id = ?
");
$stmt->bind_param("si", $status, $unit_id);

if ($stmt->execute()) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    echo "Update failed";
}
$stmt->close();
