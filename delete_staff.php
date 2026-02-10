<?php
require_once 'config/db.php';
require_once 'includes/notification_helper.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $staff_id = (int)$_GET['id'];

    $select_query = "SELECT profile_picture FROM staff WHERE id = ?";
    $stmt = $conn->prepare($select_query);
    $stmt->bind_param("i", $staff_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $staff = $result->fetch_assoc();

        $delete_query = "DELETE FROM staff WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $staff_id);

        if ($delete_stmt->execute()) {
            createNotification(
                $conn,
                null,
                'Admin',
                'staff',
                'Staff Deleted',
                'A staff account has been deleted from the system.',
                $staff_id
            );
            
            if (!empty($staff['profile_picture']) && file_exists($staff['profile_picture'])) {
                unlink($staff['profile_picture']);
            }

            header("Location: staff_list.php?message=deleted");
            exit();
        } else {
            header("Location: staff_list.php?error=delete_failed");
            exit();
        }

        $delete_stmt->close();
    } else {
        header("Location: staff_list.php?error=not_found");
        exit();
    }

    $stmt->close();
} else {
    header("Location: staff_list.php?error=no_id");
    exit();
}

$conn->close();
?>