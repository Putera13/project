<?php
session_start();
require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: dashboard.php");
    exit;
}

$staff_id = $_SESSION['id'];
$role = $_SESSION['role'] ?? 'Staff';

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

$equipment_id = isset($_GET['equipment_id']) ? (int)$_GET['equipment_id'] : 0;
if ($equipment_id <= 0) {
    die("Invalid equipment");
}

$eq = $conn->prepare("
    SELECT equipment_name, category, model
    FROM equipment
    WHERE id = ?
");
$eq->bind_param("i", $equipment_id);
$eq->execute();
$res = $eq->get_result();
$equipment = $res->fetch_assoc();
$eq->close();


if (!$equipment) {
    die("Equipment not found");
}

$units = $conn->prepare("
    SELECT id, asset_tag, serial_number, unit_status
    FROM equipment_units
    WHERE equipment_id = ?
    ORDER BY id ASC
");
$units->bind_param("i", $equipment_id);
$units->execute();
$units_res = $units->get_result();

?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <title> Equipment Units </title>
        <link rel="stylesheet" href="css/equipment_units.css">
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

                    <a href="booking_history.php" class="nav-item">
                        <span class="nav-icon">📅</span>
                        <span class="nav-label">BOOKING HISTORY</span>
                    </a>

                    <a href="feedback.php" class="nav-item">
                        <span class="nav-icon">💬</span>
                        <span class="nav-label">FEEDBACK</span>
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

            <h2> Equipment Units </h2>
            <p><strong> <?php echo htmlspecialchars($equipment['equipment_name']); ?></strong>(<?php echo $equipment['category']; ?> | <?php echo $equipment['model']; ?>)</p>
            
            <div class="table-box">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th> Asset Tag </th>
                            <th> Serial Number </th>
                            <th> Status </th>
                            <th> Action </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while ($u = $units_res->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i++; ?></td>
                                <td><?= htmlspecialchars($u['asset_tag']); ?></td>
                                <td><?= htmlspecialchars($u['serial_number']); ?></td>
                                <td>
                                    <span class="badge <?= strtolower($u['unit_status']); ?>">
                                        <?= $u['unit_status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button onclick="openStatusModal(
                                        <?= $u['id']; ?>,
                                        '<?= $u['unit_status']; ?>'
                                    )">Update</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <div class="page-actions">
                    <a href="equipment.php" class="btn-back">
                        ← Back to Equipment
                    </a>
                </div>
            </div>

        </div>

        <div class="modal" id="statusModal">
            <div class="modal-content">
                <button class="modal-close" onclick="closeModal()">×</button>
                <h3>Update Unit Status</h3>
                <form method="post" action="update_unit_status.php">
                    <input type="hidden" name="unit_id" id="unit_id">
                    <label>Status</label>
                    <select name="unit_status" id="unit_status" required>
                        <option value="Available">Available</option>
                        <option value="Booked">Booked</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                    <div class="modal-actions">
                        <button type="submit">Save</button>
                        <button type="button" onclick="closeModal()">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        
        <script>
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

            function openStatusModal(id, status){
                document.getElementById('unit_id').value = id;
                document.getElementById('unit_status').value = status;
                document.getElementById('statusModal').style.display = 'flex';  
            }      
            function closeModal(){
                document.getElementById('statusModal').style.display = 'none';
            }

            const sidebarBadge = document.querySelector('.sidebar-badge');
            const sidebarMenu = document.querySelector('.notification-menu');

            if (data.count > 0) {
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