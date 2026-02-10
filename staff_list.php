<?php
session_start();

require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

$staff_id = $_SESSION['id'];

$stmt = $conn->prepare("
    SELECT profile_picture 
    FROM staff
    WHERE id = ?
");

$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();
$staff_info = $result->fetch_assoc();
$stmt->close();

$records_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

$total_query = "SELECT COUNT(*) as total FROM staff";
$total_result = $conn->query($total_query);
$total_row = $total_result->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $records_per_page);

$query = "SELECT id, staff_id, name, department, role, status, last_login, profile_picture
            FROM staff
            ORDER BY id DESC
            LIMIT $records_per_page OFFSET $offset";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard - SMART ICT Booking Management System</title>
        <link rel="stylesheet" href="css/staff_list.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

            <div class="content-wrapper">
                <h2 class="page-title"> MANAGE USER / STAFF </h2>
                <div class="filters-section">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search Bar">
                    </div>

                    <div class="filter-group">
                        <select id="roleFilter" class="filter-select">
                            <option value=""> Filter Role </option>
                            <option value="Admin"> Admin </option>
                            <option value="Staff"> Staff </option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <select id="departmentFilter" class="filter-select">
                            <option value=""> Filter Department </option>
                            <option value="Teknikal"> Teknikal </option>
                            <option value="Industri"> Industri </option>
                            <option value="Pembangunan Perniagaan"> Pembangunan Perniagaan </option>
                            <option value="Pengurusan Kompleks & Penyewaan"> Pengurusan Kompleks & Penyewaan </option>
                            <option value="Hartanah"> Hartanah </option>
                            <option value="Perancangan Strategik"> Perancangan Strategik </option>
                            <option value="Keusahawanan"> Keusahawanan </option>
                            <option value="Unit Teknologi Digital"> Unit Teknologi Digital </option>
                            <option value="Audit Dalam"> Audit Dalam </option>
                            <option value="Korporat & Perundangan"> Korporat & Perundangan </option>
                            <option value="Komunikasi Korporat"> Komunikasi Korporat </option>
                            <option value="Pengurusan Sumber Manusia"> Pengurusan Sumber Manusia </option>
                            <option value="Khidmat Pengurusan"> Khidmat Pengurusan </option>
                            <option value="Perolehan"> Perolehan </option>
                            <option value="Pengurusan Kualiti"> Pengurusan Kualiti </option>
                            <option value="Integriti"> Integriti </option>
                            <option value="Kewangan"> Kewangan </option>
                            <option value="Pelaburan"> Pelaburan </option>
                            <option value="Pengurusan Ladang"> Pengurusan Ladang </option>
                        </select>
                    </div>
                    <button class="btn-add-staff" onclick="window.location.href='add_staff.php'">
                        <i class="fas fa-plus"></i> Add Staff
                    </button>
                </div>

                <div class="table-header">
                    <h3> STAFF TABLE </h3>
                    <span class="total-users"> Total Staff: (<?php echo $total_records; ?>) </span>
                </div>

                <div class="table-container">
                    <table class="staff-table">
                        <thead>
                            <tr>
                                <th> PROFILE PICTURE </th>
                                <th> STAFF ID </th>
                                <th> NAME </th>
                                <th> DEPARTMENT </th>
                                <th> ROLE </th>
                                <th> STATUS </th>
                                <th> LAST LOGIN </th>
                                <th> ACTIONS </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="avatar">
                                                <?php if (!empty($row['profile_picture'])): ?>
                                                    <img src="<?php echo htmlspecialchars($row['profile_picture']); ?>" alt="Avatar">
                                                <?php else: ?>
                                                    <i class="fas fa-user-circle"></i>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['staff_id']); ?></td>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['department']); ?></td>
                                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                                <?php echo htmlspecialchars($row['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $row['last_login'] ? date('d/m/Y H:i', strtotime($row['last_login'])) : 'Never'; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-action btn-edit" onclick="editStaff(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn-action btn-delete" onclick="deleteStaff(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="no-data">No staff members found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <div class="pagination-dots-left">
                            <?php if ($page > 1): ?>
                                <span class="dot"></span>
                                <span class="dot active"></span>
                                <span class="dot"></span>
                            <?php endif; ?>
                        </div>

                        <div class="pagination-numbers">
                            <?php if ($page > 1): ?>
                                <a href="?page=1" class="page-link"> 1 </a>
                            <?php else: ?>
                                <span class="page-link active"> 1 </span>
                            <?php endif; ?>

                            <?php if ($total_pages > 2): ?>
                                <?php if ($page > 2 && $page < $total_pages): ?>
                                    <span class="page-dots"> ... </span>
                                    <span class="page-link active"><?php echo $page; ?></span>
                                    <span class="page-dots"> ... </span>
                                <?php else: ?>
                                    <span class="page-dots"> ... </span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($total_pages > 1): ?>
                                <?php if ($page == $total_pages): ?>
                                    <span class="page-link active"><?php echo $total_pages; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $total_pages; ?>" class="page-link"><?php echo $total_pages; ?></a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div class="pagination-dots-right">
                            <?php if ($page < $total_pages): ?>
                                <span class="dot"></span>
                                <span class="dot active"></span>
                                <span class="dot"></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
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

            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');

                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            });

            document.getElementById('searchInput').addEventListener('keyup', function() {
                const searchValue = this.value.toLowerCase();
                const tableRows = document.querySelectorAll('.staff-table tbody tr');

                tableRows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchValue) ? '': 'none';
                });
            });

            document.getElementById('roleFilter').addEventListener('change', function() {
                filterTable();
            });

            document.getElementById('departmentFilter').addEventListener('change', function() {
                filterTable();
            });

            function filterTable() {
                const roleValue = document.getElementById('roleFilter').value.toLowerCase();
                const deptValue = document.getElementById('departmentFilter').value.toLowerCase();
                const tableRows = document.querySelectorAll('.staff-table tbody tr');

                tableRows.forEach(row => {
                    const role = row.cells[4]?.textContent.toLowerCase() || '';
                    const dept = row.cells[3]?.textContent.toLowerCase() || '';

                    const roleMatch = !roleValue || role.includes(roleValue);
                    const deptMatch = !deptValue || dept.includes(deptValue);

                    row.style.display = (roleMatch && deptMatch) ? '' : 'none';
                });
            }

            function editStaff(id) {
                window.location.href= 'edit_staff.php?id=' + id;
            }

            function deleteStaff(id) {
                if (confirm('Are you sure you want to delete this staff member?')) {
                    window.location.href = 'delete_staff.php?id=' + id;
                }
            }

            document.querySelector('.menu-toggle').addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('collapsed');
            });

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

<?php
$conn->close();
?>