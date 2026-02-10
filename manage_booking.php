<?php
session_start();

if (!isset($_SESSION)) {
    die('SESSION NOT STARTED');
}

require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

if (!isset($_SESSION['id'])) {
    header('Location: index.php');
    exit();
}

$staff_id = $_SESSION['id'];
$role = $_SESSION['role'] ?? 'Staff';

$stmt = $conn->prepare("
    SELECT name, profile_picture, role, department
    FROM staff
    WHERE id = ?
");

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' && 
    isset($_POST['action']) && 
    $_POST['action'] === 'get_booking_details'
) {
    if ($role !== 'Admin') {
        echo json_encode(['success' => false, 'message' => 'Akses tidak dibenarkan']);
        exit;
    }

    $booking_id = (int) $_POST['booking_id'];

    $stmt = $conn->prepare("
        SELECT
            b.*,
            s.name AS staff_name,
            s.department,
            e.equipment_name,
            e.model
        FROM booking b
        JOIN staff s ON b.staff_id = s.id
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.id = ?
    ");

    $stmt->bind_param("i", $booking_id);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'success' => (bool)$result,
        'data' => $result
    ]);
    exit;
}

$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();
$staff_info = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'create_booking') {
        $equipment_id = $_POST['equipment_id'];
        $quantity = $_POST['quantity'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $purpose = $_POST['purpose'];

        $check_stmt = $conn->prepare("
            SELECT COUNT(*) AS available
            FROM equipment_units
            WHERE equipment_id = ?
            AND unit_status = 'Available'
        ");

        $check_stmt->bind_param("i", $equipment_id);
        $check_stmt->execute();
        $equipment = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();

        if ($quantity <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Sila pilih sekurang-kurangnya satu asset'
            ]);
            exit();
        }

        if ($equipment['available'] < $quantity) {
            echo json_encode([
                'success' => false,
                'message' => 'Stok tidak mencukupi'
            ]);
            exit();
        }

        $asset_tags = $_POST['asset_tags'];

        $stmt = $conn->prepare("
            INSERT INTO booking 
            (staff_id, equipment_id, quantity, asset_tags, booking_date, start_date, end_date, purpose, status)
            VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, 'Pending')
        ");

        $stmt->bind_param(
            "iiissss",
            $staff_id,
            $equipment_id,
            $quantity,
            $asset_tags,
            $start_date,
            $end_date,
            $purpose
        );
        
        if ($stmt->execute()) {
           $booking_id = $stmt->insert_id;

           createNotification(
            $conn, 
            null, 
            'Admin',
            'booking',
            'New Booking Request',
            'A new booking request has been submitted',
            $booking_id
           );

           createNotification(
            $conn, 
            $staff_id,
            'Staff',
            'booking',
            'Booking Submitted',
            'Your booking request has been successfully submitted and is pending approval',
            $booking_id
           );

           echo json_encode([
            'success' => true,
            'message' => 'Permohonan berjaya dihantar'
           ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Ralat: ' . $stmt->error
        ]);
    }
    $stmt->close();
    exit();
}

    if ($_POST['action'] === 'cancel_booking') {
        $booking_id = $_POST['booking_id'];
        $stmt = $conn->prepare("
            UPDATE booking 
            SET status = 'Rejected', rejected_reason = 'Dibatalkan oleh staf' 
            WHERE id = ? AND staff_id = ? AND status = 'Pending'
        ");
        $stmt->bind_param("ii", $booking_id, $staff_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            createNotification(
                $conn, 
                null, 
                'Admin',
                'booking',
                'Booking Cancelled',
                'A booking has been cancelled by Staff',
                $booking_id
            );

            createNotification(
                $conn,
                $staff_id,
                'Staff',
                'booking',
                'Booking Cancelled',
                'Your booking has been cancelled successfully',
                $booking_id
            );

            echo json_encode([
                'success' => true,
                'message' => 'Permohonan berjaya dibatalkan'
            ]);

        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Tidak dapat membatalkan permohonan'
            ]);
        }
        $stmt->close();
        exit();
    }
    
    if ($_POST['action'] === 'approve_booking' && $role === 'Admin') {
        $booking_id = $_POST['booking_id'];
        $admin_id = $staff_id;
        
        $stmt = $conn->prepare("
            SELECT asset_tags
            FROM booking 
            WHERE id = ? AND status = 'Pending'
        ");

        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$booking) {
            echo json_encode(['success' => false, 'message' => 'Booking tidak sah']);
            exit;
        }

        $assetTags = json_decode($booking['asset_tags'], true);

        $get = $conn->prepare("SELECT staff_id FROM booking WHERE id = ?");
        $get->bind_param("i", $booking_id);
        $get->execute();
        $data = $get->get_result()->fetch_assoc();
        $get->close();

        $requester_id = $data['staff_id'];
        
        $stmt = $conn->prepare("
            UPDATE booking
            SET status = 'Approved', approved_by = ?, approval_date = NOW()
            WHERE id = ? 
        ");

        $stmt->bind_param("ii", $admin_id, $booking_id);
        $stmt->execute();
        $stmt->close();

        createNotification(
            $conn, 
            $admin_id,
            'Admin',
            'booking',
            'Booking Approved',
            'You approved a booking request',
            $booking_id
        );

        createNotification(
            $conn,
            $requester_id,
            'Staff',
            'booking',
            'Booking Approved',
            'Your booking request has been approved',
            $booking_id
        );

        $updateUnit = $conn->prepare("
            UPDATE equipment_units
            SET unit_status = 'Booked'
            WHERE asset_tag = ?
        ");

        foreach ($assetTags as $tag) {
            $updateUnit->bind_param("s", $tag);
            $updateUnit->execute();
        }

        $updateUnit->close();

        echo json_encode(['success' => true, 'message' => 'Permohonan diluluskan & asset ditandakan Booked']);
        exit;
    }
    
    if ($_POST['action'] === 'reject_booking' && $role === 'Admin') {

    $booking_id = (int)$_POST['booking_id'];
    $reason = trim($_POST['reason']);
    $admin_id = $staff_id;

    // get requester id
    $get = $conn->prepare("SELECT staff_id FROM booking WHERE id = ?");
    $get->bind_param("i", $booking_id);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    $requester_id = $data['staff_id'];

    $stmt = $conn->prepare("
        UPDATE booking 
        SET status = 'Rejected',
            rejected_reason = ?,
            approved_by = ?,
            approval_date = NOW()
        WHERE id = ?
    ");

    if(!$stmt){
        die($conn->error);
    }

    $stmt->bind_param("sii", $reason, $admin_id, $booking_id);
    $stmt->execute();
    $stmt->close();

    // ✅ MOVE notifications INSIDE
    createNotification(
        $conn,
        $admin_id,
        'Admin',
        'booking',
        'Booking Rejected',
        'You have rejected the request',
        $booking_id
    );

    createNotification(
        $conn, 
        $requester_id,
        'Staff',
        'booking',
        'Booking Rejected',
        'Your booking request has been rejected',   
        $booking_id
    );

    echo json_encode(['success'=>true]);
    exit;
}

    
    if ($_POST['action'] === 'update_status' && $role === 'Admin') {
        $booking_id = $_POST['booking_id'];
        $new_status = $_POST['status'];
        $admin_id = $staff_id;

        $get = $conn->prepare("SELECT staff_id FROM booking WHERE id = ?");
        $get->bind_param("i", $booking_id);
        $get->execute();
        $data = $get->get_result()->fetch_assoc();
        $get->close();

        $requester_id = $data['staff_id'];
        
        if ($new_status === 'Returned') {
            $stmt = $conn->prepare("UPDATE booking SET status = ?, actual_return_date = NOW() WHERE id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE booking SET status = ? WHERE id = ?");
        }
        $stmt->bind_param("si", $new_status, $booking_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Status dikemaskini']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ralat: ' . $stmt->error]);
        }

        createNotification(
            $conn,
            $admin_id,
            'Admin',
            'booking',
            'Booking Status Updated',
            "Booking status updated to {$new_status}",
            $booking_id
        );

        createNotification(
            $conn,
            $requester_id,
            'Staff',
            'booking',
            'Booking Status Updated',
            'Your booking status has been updated. Please check the details',
            $booking_id
        );

        $stmt->close();
        exit();
    }
    
    if ($_POST['action'] === 'get_equipment') {
        try {
            $category = $_POST['category'] ?? '';

            if ($category === '') {
                echo json_encode(['success' => true, 'equipment' => []]);
                exit();
            }

            $equipmentStmt = $conn->prepare("
                SELECT 
                    e.id AS equipment_id,
                    e.equipment_name AS equipment_name,
                    e.model as model,
                    COUNT(u.id) AS quantity_available,
                    GROUP_CONCAT(u.asset_tag SEPARATOR ', ') AS asset_tags
                FROM equipment e
                JOIN equipment_units u ON u.equipment_id = e.id
                WHERE e.category = ?
                    AND u.unit_status = 'Available'
                GROUP BY e.id, e.equipment_name, model
                HAVING quantity_available > 0
                ORDER BY e.equipment_name
            ");

            if (!$equipmentStmt) {
                throw new Exception($conn->error);
            }

            $equipmentStmt->bind_param("s", $category);
            $equipmentStmt->execute();
            $result = $equipmentStmt->get_result();

            $equipment = [];
            while ($row = $result->fetch_assoc()) {
                $equipment[] = $row;
            }

            echo json_encode(['success' => true, 'equipment' => $equipment]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'SQL Error',
                'debug' => $e->getMessage()
            ]);
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard - SMART ICT Booking Management System</title>
        <link rel="stylesheet" href="css/manage_booking.css">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    </head>
    <body>
        
        <aside id="sidebar" class="sidebar">
            <div class="profile-section">
                <div class="profile-avatar">
                    <?php if (!empty($staff_info['profile_picture'])): ?>
                        <img src="<?php echo htmlspecialchars($staff_info['profile_picture']); ?>" alt="Profile">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                    <?php endif; ?>
                </div>
            </div>

            <nav class="sidebar-nav">
                <?php if ($_SESSION['role'] === 'Admin'): ?>
                    <a href="admin.php" class="nav-item active">
                        <span class="nav-icon">📊</span>
                        <span class="nav-label">DASHBOARD</span>
                    </a>

                    <a href="staff_list.php" class="nav-item">
                        <span class="nav-icon">👥</span>
                        <span class="nav-label">STAFF</span>
                    </a>

                    <a href="equipment.php" class="nav-item">
                        <span class="nav-icon">💻</span>
                        <span class="nav-label">EQUIPMENT</span>
                    </a>

                    <a href="manage_booking.php" class="nav-item">
                        <span class="nav-icon">📅</span>
                        <span class="nav-label">BOOKINGS</span>
                    </a>

                    <a href="maintenance.php" class="nav-item">
                        <span class="nav-icon">🛠️</span>
                        <span class="nav-label">MAINTENANCE</span>
                    </a>

                    <a href="reports.php" class="nav-item">
                        <span class="nav-icon">📈</span>
                        <span class="nav-label">REPORTS</span>
                    </a>

                <?php else: ?>
                    <!-- ===== STAFF MENU ===== -->
                    <a href="dashboard.php" class="nav-item active">
                        <span class="nav-icon">📊</span>
                        <span class="nav-label">DASHBOARD</span>
                    </a>

                    <a href="equipment.php" class="nav-item">
                        <span class="nav-icon">💻</span>
                        <span class="nav-label">EQUIPMENT LIST</span>
                    </a>

                    <a href="manage_booking.php" class="nav-item">
                        <span class="nav-icon">📝</span>
                        <span class="nav-label">NEW BOOKING</span>
                    </a>

                    <a href="maintenance.php" class="nav-item">
                        <span class="nav-icon">💬</span>
                        <span class="nav-label">ISSUE</span>
                    </a>
                <?php endif; ?>
                    <!-- ===== COMMON ===== -->
                <a href="notifications.php" class="nav-item notification-menu active">
                    <span class="nav-icon">🔔</span>
                    <span class="nav-label">NOTIFICATIONS</span>

                    <?php if ($unread_count > 0): ?>
                        <span class="sidebar-badge"></span>
                    <?php endif; ?>
                </a>

                <a href="logout.php" class="nav-item logout">
                    <span class="nav-icon">🚪</span>
                    <span class="nav-label">LOGOUT</span>
                </a>
            </nav>
        </aside>

        <div id="main-content" class="main-content">
            <header class="header">
                <div class="header-left">
                    <button id="hamburger" class="hamburger">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                    <div class="logo-section">
                        <div class="logo-circle">
                            <img src="images/logo.png" alt="Logo" onerror="this.style.display='none'">
                        </div>
                        <div class="logo-text">
                            <h1>SMART ICT BOOKING MANAGEMENT SYSTEM</h1>
                            <p>PERBADANAN KEMAJUAN NEGERI KEDAH (PKNK)</p>
                        </div>
                    </div>
                </div>
                <div class="header-right">
                    <button class="notification-bell">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                        </svg>
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </button>
                </div>
            </header>

            <div class="content-wrapper">
                <?php if ($role === 'Admin'): ?>
                    <div class="page-header">
                        <h2> Manage Booking </h2>
                        <p> Manage ICT Equipment and Applications </p>
                    </div>

                    <div class="stats-grid">
                        <?php
                        $pending_count = $conn->query("SELECT COUNT(*) as count FROM booking WHERE status = 'Pending'")->fetch_assoc()['count'];
                        $approved_today = $conn->query("SELECT COUNT(*) as count FROM booking WHERE DATE(approval_date) = CURDATE()")->fetch_assoc()['count'];
                        $overdue_count = $conn->query("SELECT COUNT(*) as count FROM booking WHERE status = 'Borrowed' AND end_date < CURDATE()")->fetch_assoc()['count'];
                        $borrowed_count = $conn->query("SELECT COUNT(*) as count FROM booking WHERE status = 'Borrowed'")->fetch_assoc()['count'];
                        ?>

                        <div class="stat-card pending">
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $pending_count; ?></h3>
                                <p> Pending Approval </p>
                            </div>
                        </div>

                        <div class="stat-card approved">
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $approved_today; ?></h3>
                                <p> Approved Today</p>
                            </div>
                        </div>

                        <div class="stat-card borrowed">
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 11 8.76l1-1.36 1 1.36L15.38 12 17 10.83 14.92 8H20v6z"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $borrowed_count; ?></h3>
                                <p> Borrowed </p>
                            </div>
                        </div>

                        <div class="stat-card overdue">
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                                </svg>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $overdue_count; ?></h3>
                                <p> Overdue </p>
                            </div>
                        </div>
                    </div>

                    <div class="filter-section">
                        <div class="filter-group">
                            <label>Status:</label>
                            <select id="filterStatus">
                                <option value="">All</option>
                                <option value="Pending"> Pending </option>
                                <option value="Approved"> Approved </option>
                                <option value="Rejected"> Rejected </option>
                                <option value="Borrowed"> Borrowed </option>
                                <option value="Returned"> Returned </option>
                                <option value="Overdue"> Overdue </option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label> Date: </label>
                            <input type="date" id="filterDate">
                        </div>
                        <button class="btn-secondary" onclick="resetFilters()">Reset</button>
                    </div>

                    <div class="table-container">
                        <table class="data-table" id="bookingsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Equipment</th>
                                    <th>Quantity</th>
                                    <th>Start Date</th>
                                    <th>Return Date</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = "
                                    SELECT b.*, s.name as staff_name, s.department, equipment_name as equipment_name, e.model
                                    FROM booking b
                                    JOIN staff s ON b.staff_id = s.id
                                    JOIN equipment e ON b.equipment_id = e.id
                                    ORDER BY b.booking_date DESC
                                ";
                                $result = $conn->query($query);
                                
                                while ($row = $result->fetch_assoc()):
                                    $status_class = strtolower($row['status']);
                                    $is_overdue = ($row['status'] === 'Borrowed' && strtotime($row['end_date']) < time());
                                    if ($is_overdue) $status_class = 'overdue';
                                ?>
                                <tr data-status="<?php echo $row['status']; ?>" 
                                data-date="<?php echo date('Y-m-d', strtotime($row['start_date'])); ?>">
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['staff_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['equipment_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($row['model']); ?></small>
                                    </td>
                                    <td><?php echo $row['quantity']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['start_date'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['end_date'])); ?></td>
                                    <td><?php echo htmlspecialchars(substr($row['purpose'], 0, 50)) . '...'; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php 
                                            if ($is_overdue) {
                                                echo 'Overdue';
                                            } else {
                                                echo $row['status']; 
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($row['status'] === 'Pending'): ?>
                                                <button class="btn-approve" onclick="approveBooking(<?php echo $row['id']; ?>)">
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                                                        <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/>
                                                    </svg>
                                                </button>
                                                <button class="btn-reject" onclick="showRejectModal(<?php echo $row['id']; ?>)">
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                                                        <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($row['status'] === 'Approved'): ?>
                                                <button class="btn-primary" onclick="updateStatus(<?php echo $row['id']; ?>, 'Borrowed')"> Borrowed </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($row['status'] === 'Borrowed'): ?>
                                                <button class="btn-success" onclick="updateStatus(<?php echo $row['id']; ?>, 'Returned')"> Returned </button>
                                            <?php endif; ?>
                                            
                                            <button class="btn-info" onclick="viewDetails(<?php echo $row['id']; ?>)">
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                                                    <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>

                    <div class="page-header">
                        <h2> Bookings </h2>
                        <p>ICT Equipment Applications</p>
                    </div>

                    <div class="content-grid">
                        <div class="form-card">
                            <h3> Equipment Applications </h3>
                            <form id="bookingForm">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" value="<?php echo htmlspecialchars($staff_info['name']); ?>" readonly>
                                </div>

                                <div class="form-group">
                                    <label> Department </label>
                                    <input type="text" value="<?php echo htmlspecialchars($staff_info['department']); ?>" readonly>
                                </div>

                                <div class="form-group">
                                    <label>ICT Category *</label>
                                    <select id="category" required onchange="loadEquipment()">
                                        <option value="">Choose Category</option>
                                        <option value="Laptop">Laptop</option>
                                        <option value="Projector">Projector</option>
                                        <option value="Network Device">Network Device</option>
                                        <option value="Accessories">Accessories</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Name / Code Equipment *</label>
                                    <select id="equipment_id" name="equipment_id" required>
                                        <option value=""> Choose Category</option>
                                    </select>
                                    <small id="stockInfo"></small>
                                </div>

                                <div id="equipmentDetails" class="equipment-details" style="display:none;">
                                    <p><strong>Stok Tersedia:</strong> <span id="availableStock"></span></p>
                                    <p><strong>Asset Tag:</strong></p>
                                    <div id="assetTags" class="asset-tags selectable"></div>

                                    <p class="stock-info">
                                        <strong> Quantity Dipilih: </strong>
                                        <span id="selectedQty">0</span>
                                    </p>
                                </div>

                                <div class="form-group">
                                    <label>Quantity *</label>
                                    <input type="number" id="quantity" name="quantity" readonly required>
                                    <small class="hint">Quantity akan dikira automatik berdasarkan asset tag dipilih</small>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Start Date *</label>
                                        <input type="date" id="start_date" name="start_date" required>
                                    </div>

                                    <div class="form-group">
                                        <label>End Date *</label>
                                        <input type="date" id="end_date" name="end_date" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Purpose *</label>
                                    <textarea id="purpose" name="purpose" rows="4" required placeholder="Nyatakan tujuan peminjaman peralatan ICT..."></textarea>
                                </div>

                                <button type="submit" class="btn-primary"> Submit </button>
                            </form>
                        </div>

                        <div class="history-card">
                            <h3>Sejarah Peminjaman Saya</h3>
                            
                            <div class="filter-tabs">
                                <button class="tab-btn active" data-status="">Semua</button>
                                <button class="tab-btn" data-status="Pending">Menunggu</button>
                                <button class="tab-btn" data-status="Approved">Diluluskan</button>
                                <button class="tab-btn" data-status="Borrowed">Dipinjam</button>
                                <button class="tab-btn" data-status="Returned">Dipulangkan</button>
                            </div>

                            <div id="myBookings">
                                <?php
                                $my_bookings = $conn->query("
                                    SELECT b.*, equipment_name as equipment_name
                                    FROM booking b
                                    JOIN equipment e ON b.equipment_id = e.id
                                    WHERE b.staff_id = $staff_id
                                    ORDER BY b.created_at DESC
                                ");
                                
                                if ($my_bookings->num_rows > 0):
                                    while ($booking = $my_bookings->fetch_assoc()):
                                        $status_class = strtolower($booking['status']);
                                        $is_overdue = ($booking['status'] === 'Borrowed' && strtotime($booking['end_date']) < time());
                                        if ($is_overdue) $status_class = 'overdue';
                                ?>
                                <div class="booking-item" data-status="<?php echo $booking['status']; ?>">
                                    <div class="booking-header">
                                        <div>
                                            <h4><?php echo htmlspecialchars($booking['equipment_name']); ?></h4>
                                        </div>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $is_overdue ? 'Overdue' : $booking['status']; ?>
                                        </span>
                                    </div>
                                    <div class="booking-details">
                                        <p><strong>Quantity:</strong> <?php echo $booking['quantity']; ?></p>
                                        <p><strong>Start Date:</strong> <?php echo date('d/m/Y', strtotime($booking['start_date'])); ?></p>
                                        <p><strong>End Date:</strong> <?php echo date('d/m/Y', strtotime($booking['end_date'])); ?></p>
                                        <p><strong>Purpose:</strong> <?php echo htmlspecialchars($booking['purpose']); ?></p>
                                        
                                        <?php if ($booking['status'] === 'Rejected' && $booking['rejected_reason']): ?>
                                        <p class="rejection-reason"><strong> Rejected Reason:</strong> <?php echo htmlspecialchars($booking['rejected_reason']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($booking['status'] === 'Pending'): ?>
                                    <div class="booking-actions">
                                        <button class="btn-danger" onclick="cancelBooking(<?php echo $booking['id']; ?>)"> Cancel </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <div class="empty-state">
                                    <svg viewBox="0 0 24 24" width="48" height="48" fill="currentColor">
                                        <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11z"/>
                                    </svg>
                                    <p> No Records </p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="rejectModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3> Reject </h3>
                    <button class="close-modal" onclick="closeRejectModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Reject Reason *</label>
                        <textarea id="rejectReason" rows="4" placeholder="Nyatakan sebab permohonan ditolak..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="closeRejectModal()"> Cancel </button>
                    <button class="btn-danger" onclick="confirmReject()"> Reject </button>
                </div>
            </div>
        </div>

        <div id="detailsModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3> Applications Details</h3>
                    <button class="close-modal" onclick="closeDetailsModal()">&times;</button>
                </div>
                <div class="modal-body" id="detailsContent">
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="closeDetailsModal()"> Close </button>
                </div>
            </div>
        </div>

        <script>
            var currentRejectId = null;

            const hamburger = document.getElementById('hamburger');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');

            const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (sidebarCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            }

            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            });

            const today = new Date().toISOString().split('T')[0];
            document.getElementById('start_date')?.setAttribute('min', today);
            document.getElementById('end_date')?.setAttribute('min', today);

            document.getElementById('start_date')?.addEventListener('change', function() {
                document.getElementById('end_date').setAttribute('min', this.value);
            });

            async function loadEquipment() {
                const category = document.getElementById('category').value;
                const equipmentSelect = document.getElementById('equipment_id');
                const stockInfo = document.getElementById('stockInfo');

                if (!category) {
                    equipmentSelect.disabled = true;
                    equipmentSelect.innerHTML = '<option value="">Choose Category</option>';
                    stockInfo.textContent = '';
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('action', 'get_equipment');
                    formData.append('category', category);

                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    equipmentSelect.innerHTML = '';
                    stockInfo.textContent = '';

                    if (data.success && data.equipment.length > 0) {
                        equipmentSelect.disabled = false;
                        equipmentSelect.innerHTML = '<option value="">Choose Equipment</option>';

                        data.equipment.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.equipment_id;
                            option.textContent = `${item.equipment_name} - ${item.model}`;
                            option.dataset.assetTags = item.asset_tags;
                            option.dataset.quantity = item.quantity_available;
                            equipmentSelect.appendChild(option);
                        });
                    } else {
                        equipmentSelect.innerHTML = '<option value="">No Equipment</option>';
                        equipmentSelect.disabled = true;
                    }

                } catch (error) {
                    console.error(error);
                    showMessage('Ralat mendapatkan senarai peralatan', 'error');
                }
            }

            document.getElementById('equipment_id').addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                const assetTags = selected.dataset.assetTags;

                if (!assetTags) {
                    document.getElementById('equipmentDetails').style.display = 'none';
                    return;
                }

                const container = document.getElementById('assetTags');
                container.innerHTML = '';

                document.getElementById('equipmentDetails').style.display = 'block';
                document.getElementById('quantity').value = 0;
                document.getElementById('selectedQty').textContent = 0;

                assetTags.split(',').forEach((tag, index) => {
                    const id = `asset_${index}`;

                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.className = 'asset-checkbox';
                    checkbox.id = id;
                    checkbox.value = tag.trim();

                    const label = document.createElement('label');
                    label.className = 'asset-label';
                    label.htmlFor = id;
                    label.textContent = tag.trim();

                    checkbox.addEventListener('change', updateQuantity);

                    container.appendChild(checkbox);
                    container.appendChild(label);
                });
                updateQuantity();
            });

            function updateQuantity() {
                const checked = document.querySelectorAll('.asset-checkbox:checked');
                const qty = checked.length;

                document.getElementById('selectedQty').textContent = qty;
                document.getElementById('quantity').value = qty;
            }

            document.getElementById('bookingForm')?.addEventListener('submit', async function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                const selectedAssets = [];
                document.querySelectorAll('.asset-checkbox:checked').forEach(cb => {
                    selectedAssets.push(cb.value);
                });

                if (selectedAssets.length === 0) {
                    showMessage('Sila pilih sekurang-kurangnya satu asset', 'error');
                    return;
                }

                formData.append('asset_tags', JSON.stringify(selectedAssets));
                formData.append('action', 'create_booking');

                const selectedEquipment = document.getElementById('equipment_id').selectedOptions[0];
                const maxQuantity = parseInt(selectedEquipment.dataset.quantity);
                const requestedQuantity = selectedAssets.length;

                if (requestedQuantity > maxQuantity) {
                    showMessage(`Kuantiti melebihi stok tersedia (${maxQuantity})`, 'error');
                    return;
                }

                try {
                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        showMessage(data.message, 'success');
                        this.reset();
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showMessage(data.message, 'error');
                    }
                } catch (error) {
                    console.error(error);
                    showMessage('Ralat menghantar permohonan', 'error');
                }
            });

            async function cancelBooking(bookingId) {
                if (!confirm('Adakah anda pasti untuk membatalkan permohonan ini?')) return;
                
                const formData = new FormData();
                formData.append('action', 'cancel_booking');
                formData.append('booking_id', bookingId);
                
                try {
                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage(data.message, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showMessage(data.message, 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showMessage('Ralat membatalkan permohonan', 'error');
                }
            }

            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    const status = this.dataset.status;
                    const bookings = document.querySelectorAll('.booking-item');
                    
                    bookings.forEach(booking => {
                        if (status === '' || booking.dataset.status === status) {
                            booking.style.display = 'block';
                        } else {
                            booking.style.display = 'none';
                        }
                    });
                });
            });

            async function approveBooking(bookingId) {
                if (!confirm('Luluskan permohonan ini?')) return;
                
                const formData = new FormData();
                formData.append('action', 'approve_booking');
                formData.append('booking_id', bookingId);
                
                try {
                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage(data.message, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showMessage(data.message, 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showMessage('Ralat meluluskan permohonan', 'error');
                }
            }

            function showRejectModal(bookingId) {
                currentRejectId = bookingId;
                document.getElementById('rejectModal').style.display = 'flex';
                document.getElementById('rejectReason').value = '';
            }

            function closeRejectModal() {
                document.getElementById('rejectModal').style.display = 'none';
                currentRejectId = null;
            }

            function closeDetailsModal() {
                const modal = document.getElementById('detailsModal');
                modal.style.display = 'none';
                document.getElementById('detailsContent').innerHTML = '';
            }

            async function confirmReject() {
                const reason = document.getElementById('rejectReason').value.trim();
                
                if (!reason) {
                    showMessage('Sila nyatakan sebab penolakan', 'error');
                    return;
                }
                
                const formData = new FormData();
                formData.append('action', 'reject_booking');
                formData.append('booking_id', currentRejectId);
                formData.append('reason', reason);
                
                try {
                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage(data.message, 'success');
                        closeRejectModal();
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showMessage(data.message, 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showMessage('Ralat menolak permohonan', 'error');
                }
            }

            async function updateStatus(bookingId, newStatus) {
                const confirmMsg = newStatus === 'Borrowed' ? 
                    'Tandakan sebagai dipinjam?' : 
                    'Tandakan sebagai dipulangkan?';
                
                if (!confirm(confirmMsg)) return;
                
                const formData = new FormData();
                formData.append('action', 'update_status');
                formData.append('booking_id', bookingId);
                formData.append('status', newStatus);
                
                try {
                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage(data.message, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showMessage(data.message, 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showMessage('Ralat mengemas kini status', 'error');
                }
            }

            async function viewDetails(bookingId) {
                const formData = new FormData();
                formData.append('action', 'get_booking_details');
                formData.append('booking_id', bookingId);

                try {
                    const response = await fetch('manage_booking.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        const b = data.data;

                        document.getElementById('detailsContent').innerHTML = `
                            <p><strong>Staff:</strong> ${b.staff_name}</p>
                            <p><strong>Department:</strong> ${b.department}</p>
                            <p><strong>Equipment:</strong> ${b.equipment_name} (${b.model})</p>
                            <p><strong>Quantity:</strong> ${b.quantity}</p>
                            <p><strong>Start Date:</strong> ${b.start_date}</p>
                            <p><strong>End Date:</strong> ${b.end_date}</p>
                            <p><strong>Status:</strong> ${b.status}</p>
                            <p><strong>Purpose:</strong><br>${b.purpose}</p>
                            ${b.rejected_reason ? `<p><strong>Reject Reason:</strong> ${b.rejected_reason}</p>` : ''}
                        `;

                        document.getElementById('detailsModal').style.display = 'flex';
                    } else {
                        showMessage(data.message, 'error');
                    }
                } catch (error) {
                    console.error(error);
                    showMessage('Ralat mendapatkan butiran', 'error');
                }
            }


            function resetFilters() {
                document.getElementById('filterStatus').value = '';
                document.getElementById('filterDate').value = '';
                filterTable();
            }

            function filterTable() {
                const status = document.getElementById('filterStatus')?.value.toLowerCase() || '';
                const date = document.getElementById('filterDate')?.value || '';

                const rows = document.querySelectorAll('#bookingsTable tbody tr');

                rows.forEach(row => {
                    const rowStatus = row.dataset.status.toLowerCase();
                    const rowDate = row.dataset.date.substring(0, 10);

                    const statusMatch = !status || rowStatus === status;
                    const dateMatch = !date || rowDate === date;

                    row.style.display = (statusMatch && dateMatch) ? '' : 'none';
                });
            }

            document.getElementById('filterStatus').addEventListener('change', filterTable);
            document.getElementById('filterDate').addEventListener('change', filterTable);

            function showMessage(message, type = 'info') {
                const messageDiv = document.createElement('div');
                messageDiv.className = `message-toast ${type}`;
                messageDiv.textContent = message;
                
                document.body.appendChild(messageDiv);
                
                setTimeout(() => {
                    messageDiv.classList.add('show');
                }, 100);
                
                setTimeout(() => {
                    messageDiv.classList.remove('show');
                    setTimeout(() => messageDiv.remove(), 300);
                }, 3000);
            }

            window.onclick = function(event) {
                if (event.target.classList.contains('modal')) {
                    event.target.style.display = 'none';
                }
            }
        </script>
    </body>
</html>