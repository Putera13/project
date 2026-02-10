<?php
// Pastikan db connection wujud
if (!isset($conn)) {
    require_once __DIR__ . '/../config/db.php';
}

/**
 * Create notification
 *
 * @param mysqli $conn
 * @param int|null $staff_id        // Staff tertentu (null = broadcast ikut role)
 * @param string|null $role         // 'Admin' atau 'Staff'
 * @param string $type              // booking | maintenance | equipment | system
 * @param string $title             // Tajuk
 * @param string $message           // Mesej
 * @param int|null $reference_id    // ID rujukan (booking / etc)
 */
function createNotification(
    $conn,
    $staff_id,
    $role,
    $type,
    $title,
    $message,
    $reference_id = null
) {
    $stmt = $conn->prepare("
        INSERT INTO notifications
        (staff_id, role, type, title, message, reference_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "issssi",
        $staff_id,
        $role,
        $type,
        $title,
        $message,
        $reference_id
    );

    $stmt->execute();
    $stmt->close();
}

/**
 * Get unread notifications
 */
function getUnreadNotifications($conn, $staff_id, $role) {
    $stmt = $conn->prepare("
        SELECT *
        FROM notifications
        WHERE is_read = 0
        AND (
            staff_id = ?
            OR role = ?
        )
        ORDER BY created_at DESC
    ");

    $stmt->bind_param("is", $staff_id, $role);
    $stmt->execute();

    return $stmt->get_result();
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($conn, $notification_id) {
    $stmt = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = ?
    ");

    $stmt->bind_param("i", $notification_id);
    $stmt->execute();
    $stmt->close();
}

function getUnreadCount($conn, $staff_id, $role) {
    if ($role === 'Admin') {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS count
             FROM notifications
             WHERE is_read = 0
             AND role = 'Admin'"
        );
    } else {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS count
             FROM notifications
             WHERE is_read = 0
             AND staff_id = ?"
        );
        $stmt->bind_param("i", $staff_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();

    return (int)$count;
}
?>