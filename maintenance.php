<?php
session_start();
require_once 'config/db.php';
require_once 'includes/helpers.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

if (!isset($_SESSION['staff_id'])) {
    header("Location: index.php");
    exit();
}

$staff_id = $_SESSION['id'];
$role = $_SESSION['role'];

$stmt = $conn->prepare("
    SELECT name, profile_picture, role, department
    FROM staff
    WHERE id = ?
");

$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();
$staff_info = $result->fetch_assoc();
$stmt->close();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'report') {
    $equipment_unit_id = intval($_POST['equipment_unit_id']);
    $issue_type = trim($_POST['issue_type']);
    $description = trim($_POST['description']);
    
    $conn->begin_transaction();
    
    try {
        $stmt = $conn->prepare("INSERT INTO maintenance (equipment_unit_id, issue_type, description, reported_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $equipment_unit_id, $issue_type, $description, $staff_id);
        $stmt->execute();
        $maintenance_id = $conn->insert_id;
        $stmt->close();

        $action = "Maintenance issue reported: " . $issue_type;
        $stmt = $conn->prepare("INSERT INTO maintenance_logs (maintenance_id, action, updated_by) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $maintenance_id, $action, $staff_id);
        $stmt->execute();
        $stmt->close();

        createNotification(
            $conn, 
            null, 
            'Admin',
            'maintenance',
            'New Maintenance Report',
            'A new maintenance issue has been reported',
            $maintenance_id
        );

        createNotification(
            $conn, 
            $staff_id,
            'Staff',
            'maintenance',
            'Maintenance Reported', 
            'Your maintenance issue has been successfully submitted',
            $maintenance_id
        );
        
        $conn->commit();
        $_SESSION['success_message'] = "Maintenance issue reported successfully.";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "Error reporting maintenance: " . $e->getMessage();
    }
    
    header("Location: maintenance.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if ($role !== 'Admin') {
        $_SESSION['error_message'] = "Unauthorized access.";
        header("Location: maintenance.php");
        exit();
    }
    
    $maintenance_id = intval($_POST['maintenance_id']);
    $new_status = trim($_POST['status']);
    $assigned_to = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
    $remarks = trim($_POST['remarks']);
    
    $conn->begin_transaction();
    
    try {
        $stmt = $conn->prepare("SELECT equipment_unit_id, status FROM maintenance WHERE id = ?");
        $stmt->bind_param("i", $maintenance_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $equipment_unit_id = $result['equipment_unit_id'];
        $old_status = $result['status'];
        $stmt->close();

        $completion_date = ($new_status === 'Completed' || $new_status === 'Unrepairable') ? date('Y-m-d H:i:s') : null;
        
        if ($assigned_to !== null) {
            $stmt = $conn->prepare("UPDATE maintenance SET status = ?, assigned_to = ?, completion_date = ?, remarks = ? WHERE id = ?");
            $stmt->bind_param("sissi", $new_status, $assigned_to, $completion_date, $remarks, $maintenance_id);
        } else {
            $stmt = $conn->prepare("UPDATE maintenance SET status = ?, completion_date = ?, remarks = ? WHERE id = ?");
            $stmt->bind_param("sssi", $new_status, $completion_date, $remarks, $maintenance_id);
        }
        $stmt->execute();
        $stmt->close();
        
        switch ($new_status) {
            case 'Reported':
            case 'In Progress':
                $unit_status = 'Maintenance';
                break;

            case 'Completed':
                $unit_status = 'Available';
                break;

            case 'Unrepairable':
                $unit_status = 'Damaged';
                break;

            default:
                $unit_status = 'Available';
        }
        
        $stmt = $conn->prepare("UPDATE equipment_units SET unit_status = ? WHERE id = ?");
        $stmt->bind_param("si", $unit_status, $equipment_unit_id);
        $stmt->execute();
        $stmt->close();
        
        $action = "Status changed from '$old_status' to '$new_status'";
        if (!empty($remarks)) {
            $action .= ". Remarks: " . $remarks;
        }
        $stmt = $conn->prepare("INSERT INTO maintenance_logs (maintenance_id, action, updated_by) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $maintenance_id, $action, $staff_id);
        $stmt->execute();
        $stmt->close();

        createNotification(
            $conn, 
            null,
            'Admin',
            'maintenance',
            'Maintenance Status Updated',
            "Maintenance status has been updated to '$new_status'.",
            $maintenance_id
        );

        createNotification(
            $conn,
            $staff_id,
            'Staff',
            'maintenance',
            'Maintenance Status Updated',
            "Maintenance status has been updated to '$new_status'.",
            $maintenance_id
        );
        
        $conn->commit();
        $_SESSION['success_message'] = "Maintenance status updated successfully.";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "Error updating maintenance: " . $e->getMessage();
    }
    
    header("Location: maintenance.php");
    exit();
}

if ($role === 'Admin') {
    $query = "SELECT m.*, 
              eu.asset_tag, eu.serial_number,
              e.equipment_name,
              s1.name as reporter_name,
              s2.name as assignee_name
              FROM maintenance m
              INNER JOIN equipment_units eu ON m.equipment_unit_id = eu.id
              INNER JOIN equipment e ON eu.equipment_id = e.id
              INNER JOIN staff s1 ON m.reported_by = s1.id
              LEFT JOIN staff s2 ON m.assigned_to = s2.id
              ORDER BY m.reported_at DESC";
    $result = $conn->query($query);
} else {
    $stmt = $conn->prepare("SELECT m.*, 
                            eu.asset_tag, eu.serial_number,
                            e.equipment_name,
                            s1.name as reporter_name,
                            s2.name as assignee_name
                            FROM maintenance m
                            INNER JOIN equipment_units eu ON m.equipment_unit_id = eu.id
                            INNER JOIN equipment e ON eu.equipment_id = e.id
                            INNER JOIN staff s1 ON m.reported_by = s1.id
                            LEFT JOIN staff s2 ON m.assigned_to = s2.id
                            WHERE m.reported_by = ?
                            ORDER BY m.reported_at DESC");
    $stmt->bind_param("i", $staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
}

$units_query = "SELECT eu.id, eu.asset_tag, e.equipment_name 
                FROM equipment_units eu
                JOIN equipment e ON eu.equipment_id = e.id
                WHERE eu.unit_status IN ('Available')
                ORDER BY e.equipment_name, eu.asset_tag";
$units_result = $conn->query($units_query);

if (!$units_result){
    die("Units query error: " . $conn->error);
};

$staff_result = null;
if ($role === 'Admin') {
    $staff_query = "SELECT id, name FROM staff WHERE role IN ('Admin', 'Staff') ORDER BY name";
    $staff_result = $conn->query($staff_query);
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard - SMART ICT Booking Management System</title>
        <link rel="stylesheet" href="css/maintenance.css">
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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

            <main class="content">
                <div class="page-header">
                    <h2>Maintenance Management</h2>
                    <button class="btn btn-primary" onclick="openReportModal()">
                        <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                            <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
                        </svg>
                        Report Issue
                    </button>
                </div>

                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        echo htmlspecialchars($_SESSION['success_message']); 
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-error">
                        <?php 
                        echo htmlspecialchars($_SESSION['error_message']); 
                        unset($_SESSION['error_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <div class="table-container">
                    <table class="maintenance-table">
                        <thead>
                            <tr>
                                <th>Asset Tag</th>
                                <th>Equipment</th>
                                <th>Issue Type</th>
                                <th>Description</th>
                                <th>Reported By</th>
                                <th>Reported At</th>
                                <th>Status</th>
                                <th>Assigned To</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['asset_tag']); ?></td>
                                        <td><?php echo htmlspecialchars($row['equipment_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['issue_type']); ?></td>
                                        <td class="description-cell"><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td><?php echo htmlspecialchars($row['reporter_name']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['reported_at'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $row['status'])); ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $row['assignee_name'] ? htmlspecialchars($row['assignee_name']) : '-'; ?></td>
                                        <td>
                                            <button class="btn-icon btn-view" onclick='viewDetails(<?php echo json_encode($row); ?>)' title="View Details">
                                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                                    <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                                </svg>
                                            </button>
                                            <?php if ($role === 'Admin'): ?>
                                                <button class="btn-icon btn-edit" onclick='openUpdateModal(<?php echo json_encode($row); ?>)' title="Update Status">
                                                    <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
                                                        <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="no-data">No maintenance records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>

        <div id="reportModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Report Maintenance Issue</h3>
                    <span class="close" onclick="closeReportModal()">&times;</span>
                </div>
                <form method="POST" action="maintenance.php">
                    <input type="hidden" name="action" value="report">
                    
                    <div class="form-group">
                        <label for="equipment_unit_id">
                            Equipment Unit <span class="required">*</span>
                        </label>
                        <select name="equipment_unit_id" id="equipment_unit_id" class="searchable" required>
                            <option value="">Select Equipment Unit</option>
                            <?php 
                            while ($unit = $units_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $unit['id']; ?>">
                                    <?php echo htmlspecialchars($unit['equipment_name']) . ' - ' . htmlspecialchars($unit['asset_tag']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="issue_type">Issue Type <span class="required">*</span></label>
                        <select name="issue_type" id="issue_type" required>
                            <option value="">Select Issue Type</option>
                            <option value="Hardware Failure">Hardware Failure</option>
                            <option value="Software Issue">Software Issue</option>
                            <option value="Network Problem">Network Problem</option>
                            <option value="Physical Damage">Physical Damage</option>
                            <option value="Performance Issue">Performance Issue</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">Description <span class="required">*</span></label>
                        <textarea name="description" id="description" rows="4" required placeholder="Describe the issue in detail..."></textarea>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeReportModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($role === 'Admin'): ?>
        <div id="updateModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Update Maintenance Status</h3>
                    <span class="close" onclick="closeUpdateModal()">&times;</span>
                </div>
                <form method="POST" action="maintenance.php">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="maintenance_id" id="update_maintenance_id">
                    
                    <div class="form-group">
                        <label>Equipment</label>
                        <input type="text" id="update_equipment" readonly class="readonly-input">
                    </div>

                    <div class="form-group">
                        <label>Issue Type</label>
                        <input type="text" id="update_issue_type" readonly class="readonly-input">
                    </div>

                    <div class="form-group">
                        <label>Current Status</label>
                        <input type="text" id="update_current_status" readonly class="readonly-input">
                    </div>

                    <div class="form-group">
                        <label for="status">New Status <span class="required">*</span></label>
                        <select name="status" id="status" required>
                            <option value="Reported">Reported</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                            <option value="Unrepairable">Unrepairable</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="assigned_to">Assign To</label>
                        <select name="assigned_to" id="assigned_to">
                            <option value="">Not Assigned</option>
                            <?php 
                            if ($staff_result) {
                                $staff_result->data_seek(0);
                                while ($staff = $staff_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $staff['id']; ?>">
                                    <?php echo htmlspecialchars($staff['name']); ?>
                                </option>
                            <?php 
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="remarks">Remarks</label>
                        <textarea name="remarks" id="remarks" rows="3" placeholder="Add any additional notes..."></textarea>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeUpdateModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div id="viewModal" class="modal">
            <div class="modal-content modal-large">
                <div class="modal-header">
                    <h3>Maintenance Details</h3>
                    <span class="close" onclick="closeViewModal()">&times;</span>
                </div>
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Asset Tag:</label>
                        <span id="view_asset_tag"></span>
                    </div>
                    <div class="detail-item">
                        <label>Equipment:</label>
                        <span id="view_equipment"></span>
                    </div>
                    <div class="detail-item">
                        <label>Serial Number:</label>
                        <span id="view_serial"></span>
                    </div>
                    <div class="detail-item">
                        <label>Issue Type:</label>
                        <span id="view_issue_type"></span>
                    </div>
                    <div class="detail-item full-width">
                        <label> Description: </label>
                        <p id="view_description"></p>
                    </div>
                    <div class="detail-item">
                        <label>Reported By:</label>
                        <span id="view_reporter"></span>
                    </div>
                    <div class="detail-item">
                        <label>Reported At:</label>
                        <span id="view_reported_at"></span>
                    </div>
                    <div class="detail-item">
                        <label>Status:</label>
                        <span id="view_status"></span>
                    </div>
                    <div class="detail-item">
                        <label>Assigned To:</label>
                        <span id="view_assigned"></span>
                    </div>
                    <div class="detail-item">
                        <label>Completion Date:</label>
                        <span id="view_completion"></span>
                    </div>
                    <div class="detail-item full-width">
                        <label>Remarks:</label>
                        <p id="view_remarks"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeViewModal()">Close</button>
                </div>
            </div>
        </div>
        <script>
            function openReportModal() {
                document.getElementById('reportModal').style.display = 'block';

                $('#equipment_unit_id').select2({
                dropdownParent: $('#reportModal'),
                width: '100%'
            });
        }

            const hamburger = document.getElementById('hamburger');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (sidebarCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            }
            hamburger && hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            });

            function openReportModal() {
                document.getElementById('reportModal').style.display = 'block';
            }

            function closeReportModal() {
                document.getElementById('reportModal').style.display = 'none';
                document.querySelector('#reportModal form').reset();
            }

            function openUpdateModal(data) {
                document.getElementById('update_maintenance_id').value = data.id;
                document.getElementById('update_equipment').value = data.equipment_name + ' - ' + data.asset_tag;
                document.getElementById('update_issue_type').value = data.issue_type;
                document.getElementById('update_current_status').value = data.status;
                document.getElementById('status').value = data.status;
            
                if (data.assigned_to) {
                    document.getElementById('assigned_to').value = data.assigned_to;
                }
            
                if (data.remarks) {
                    document.getElementById('remarks').value = data.remarks;
                }
            
                document.getElementById('updateModal').style.display = 'block';
            }

            function closeUpdateModal() {
                document.getElementById('updateModal').style.display = 'none';
                document.querySelector('#updateModal form').reset();
            }

            function viewDetails(data) {
                document.getElementById('view_asset_tag').textContent = data.asset_tag;
                document.getElementById('view_equipment').textContent = data.equipment_name;
                document.getElementById('view_serial').textContent = data.serial_number;
                document.getElementById('view_issue_type').textContent = data.issue_type;
                document.getElementById('view_description').textContent = data.description;
                document.getElementById('view_reporter').textContent = data.reporter_name;
            
                const reportedDate = new Date(data.reported_at);
                document.getElementById('view_reported_at').textContent = reportedDate.toLocaleString('en-GB');
            
                const statusBadge = '<span class="status-badge status-' + data.status.toLowerCase().replace(' ', '-') + '">' + data.status + '</span>';
                document.getElementById('view_status').innerHTML = statusBadge;
            
                document.getElementById('view_assigned').textContent = data.assignee_name || 'Not Assigned';
            
                if (data.completion_date) {
                    const completionDate = new Date(data.completion_date);
                    document.getElementById('view_completion').textContent = completionDate.toLocaleString('en-GB');
                } else {
                    document.getElementById('view_completion').textContent = '-';
                }
            
                document.getElementById('view_remarks').textContent = data.remarks || 'No remarks';
            
                document.getElementById('viewModal').style.display = 'block';
            }

            function closeViewModal() {
                document.getElementById('viewModal').style.display = 'none';
            }

            window.onclick = function(event) {
                const reportModal = document.getElementById('reportModal');
                const updateModal = document.getElementById('updateModal');
                const viewModal = document.getElementById('viewModal');
            
                if (event.target == reportModal) {
                    closeReportModal();
                }
                if (event.target == updateModal) {
                    closeUpdateModal();
                }
                if (event.target == viewModal) {
                    closeViewModal();
                }
            }

            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 300);
                });
            }, 5000);

            const sidebarBadge = document.querySelector('.sidebar-badge');
            const sidebarMenu = document.querySelector('.notification-menu');

            if (typeof data !== 'undefined' && data.count > 0) {
                if (sidebarBadge) {
                    sidebarBadge.textContent = data.count || '';
                    sidebarBadge.style.display = 'flex';
                } else if (sidebarMenu) {
                    const badge = document.createElement('span');
                    badge.className = 'sidebar-badge';
                    badge.textContent = '';
                    sidebarMenu.appendChild(badge);
                }
            } else {
                if (sidebarBadge) sidebarBadge.remove();
            }
        </script>
    </body>
</html>