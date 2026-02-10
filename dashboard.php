<?php
session_start();

require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

$staff_id = $_SESSION['id'];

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

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM booking WHERE staff_id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$total_booking = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as pending FROM booking WHERE staff_id = ? AND status = 'pending'");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$pending_booking = $stmt->get_result()->fetch_assoc()['pending'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) as approved FROM booking WHERE staff_id = ? AND status = 'approved'");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$approved_booking = $stmt->get_result()->fetch_assoc()['approved'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) as overdue
    FROM booking 
    WHERE staff_id = ?
    AND status NOT IN ('returned', 'cancelled')
    AND end_date < NOW()
");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$overdue_booking = $stmt->get_result()->fetch_assoc()['overdue'];
$stmt->close();

$result = $conn->query("
    SELECT equipment_condition AS status, COUNT(*) AS cnt
    FROM equipment
    GROUP BY equipment_condition
    ORDER BY equipment_condition
");

$equipment_labels = [];
$equipment_data = [];

while ($row = $result->fetch_assoc()) {
    $equipment_labels[] = $row['status'];
    $equipment_data[] = (int)$row['cnt'];
}

$full_name = $_SESSION['staff_name'] ?? '';
$first_name = explode(' ', trim($full_name))[0];
?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title> SIBMS - Dashboard </title>
        <link rel="stylesheet" href="css/dashboard.css">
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
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2zm-2 1H8v-6c0-2.48 1.51-4.5 4-4.5s4 2.02 4 4.5v6z"/>
                        </svg>
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </button>
                </div>
            </header>

            <div class="page-title">
                <h2>DASHBOARD / HOME</h2>
            </div>

            <div class="welcome-section">
                <div class="welcome-info">
                    <h3>WELCOME, <span class="user-highlight"><?php echo strtoupper(htmlspecialchars($first_name ?? 'Staff')); ?></span></h3>
                    <div class="user-details">
                        <span><strong>ROLE:</strong> <?php echo htmlspecialchars($staff_info['role'] ?? '????'); ?></span>
                        <span><strong>DEPARTMENT:</strong> <?php echo htmlspecialchars($staff_info['department'] ?? '????'); ?></span>
                    </div>
                </div>
                <div class="datetime-section">
                    <div class="date-box">
                        <div class="label">DATE:</div>
                        <div id="current-date" class="value">09/12/2025</div>
                    </div>
                    <div class="time-box">
                        <div class="label">TIME:</div>
                        <div id="current-time" class="value">09:37:33</div>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card green">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">TOTAL BOOKING:</div>
                        <div class="stat-value"><?php echo $total_booking; ?></div>
                    </div>
                </div>

                <div class="stat-card yellow">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm4.2 14.2L11 13V7h1.5v5.2l4.5 2.7-.8 1.3z"/>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">PENDING:</div>
                        <div class="stat-value"><?php echo $pending_booking; ?></div>
                    </div>
                </div>

                <div class="stat-card green">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">APPROVED:</div>
                        <div class="stat-value"><?php echo $approved_booking; ?></div>
                    </div>
                </div>

                <div class="stat-card red">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm4.2 14.2L11 13V7h1.5v5.2l4.5 2.7-.8 1.3z"/>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-label">OVERDUE:</div>
                        <div class="stat-value"><?php echo $overdue_booking; ?></div>
                    </div>
                </div>
            </div>

            <div class="quick-actions-section">
                <h3>QUICK ACTIONS:</h3>
                <div class="quick-actions-grid">
                    <a href="manage_booking.php" class="action-btn green">
                        <span class="btn-icon">➕</span>
                        NEW BOOKING
                    </a>
                    <a href="manage_booking.php" class="action-btn blue">
                        <span class="btn-icon">📋</span>
                        HISTORY
                    </a>
                </div>
            </div>

            <div class="bottom-section">
                <div class="equipment-section">
                    <h3>EQUIPMENT STATUS OVERVIEW</h3>
                    <div class="chart-container">
                        <canvas id="equipmentChart"></canvas>
                    </div>
                </div>

                <div class="announcements-section">
                    <h3>SYSTEM ANNOUNCEMENT</h3>
                    <div class="announcements-list">
                        <?php if (empty($announcements)): ?>
                            <div class="no-announcements">
                                <div class="announcement-icon">📢</div>
                                <h4>No Announcements</h4>
                                <p>There are no active announcements at this time.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($announcements as $announcement): ?>
                                <div class="announcement-item">
                                    <div class="announcement-header">
                                        <h4><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                        <span class="announcement-date">
                                            <?php echo date('d/m/Y', strtotime($announcement['created_at'])); ?>
                                        </span>
                                    </div>
                                    <p><?php echo htmlspecialchars($announcement['message']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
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

            function updateDateTime() {
                const now = new Date();
            
                const dateOptions = {
                    timeZone: 'Asia/Kuala_Lumpur',
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                };
                const dateStr = now.toLocaleDateString('en-GB', dateOptions);
            
                const timeOptions = {
                    timeZone: 'Asia/Kuala_Lumpur',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                };
                const timeStr = now.toLocaleTimeString('en-GB', timeOptions);
            
                document.getElementById('current-date').textContent = dateStr;
                document.getElementById('current-time').textContent = timeStr;
            }

            updateDateTime();
            setInterval(updateDateTime, 1000);

            const equipmentLabels = <?php echo json_encode($equipment_labels); ?>;
            const equipmentData = <?php echo json_encode($equipment_data); ?>;

            const statusColors = {
                'Available': '#4CAF50',
                'In Use': '#2196F3',
                'Maintenance': '#FF9800',
                'Unavailable': '#f44336'
            };

            const backgroundColors = equipmentLabels.map(label => statusColors[label] || '#9E9E9E');

            const ctx = document.getElementById('equipmentChart').getContext('2d');
            const equipmentChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: equipmentLabels,
                    datasets: [{
                        label: 'Equipment Count',
                        data: equipmentData,
                        backgroundColor: backgroundColors,
                        borderColor: backgroundColors,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        title: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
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