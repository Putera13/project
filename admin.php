<?php
session_start();
require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$staff_id = $_SESSION['id'];
$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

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

$result = $conn->query("SELECT COUNT(*) as total FROM equipment");
$total_equipment = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM booking");
$total_bookings = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as pending FROM booking WHERE status = 'pending'");
$pending_approval = $result->fetch_assoc()['pending'];

$result = $conn->query("
    SELECT COUNT(*) as maintenance 
    FROM equipment 
    WHERE equipment_condition = 'Maintenance'
");
$maintenance_count = $result->fetch_assoc()['maintenance'];

$result = $conn->query("
    SELECT s.name, e.equipment_name
    FROM booking b
    JOIN staff s ON b.staff_id = s.id
    JOIN equipment e ON b.equipment_id = e.id
    WHERE b.status NOT IN ('Returned', 'Cancelled')
    AND b.end_date < NOW()
    LIMIT 2
");

$overdue_items = [];
while ($row = $result->fetch_assoc()) {
    $overdue_items[] = $row['name'] . ' - ' . $row['equipment_name'];
}

$result = $conn->query("
    SELECT 
        CASE 
            WHEN quantity_available > 0 THEN 'Available'
            ELSE 'Unavailable'
        END as availability,
        COUNT(*) as cnt
    FROM equipment
    GROUP BY availability
");

$equipment_availability = [];
while ($row = $result->fetch_assoc()) {
    $equipment_availability[$row['availability']] = (int)$row['cnt'];
}

$result = $conn->query("
    SELECT equipment_name 
    FROM equipment 
    WHERE quantity_available = 0
    LIMIT 3
");

$result = $conn->query("SELECT COUNT(*) as total FROM staff");
$total_staff = $result->fetch_assoc()['total'];

$result = $conn->query("
    SELECT DATE(start_date) as booking_date, COUNT(*) as cnt 
    FROM booking 
    WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(start_date)
    ORDER BY booking_date ASC
");
$booking_trends = [];
while ($row = $result->fetch_assoc()) {
    $booking_trends[] = $row;
}

$alerts = [];

if (isset($equipment_availability['Unavailable']) && $equipment_availability['Unavailable'] > 0) {
    $result = $conn->query("SELECT equipment_name FROM equipment WHERE quantity_available = 0 LIMIT 3");
    $unavailable_items = [];
    while ($row = $result->fetch_assoc()) {
        $unavailable_items[] = $row['equipment_name'];
    }
    $alerts[] = [
        'type' => 'equipment',
        'icon' => '❗',
        'title' => 'Equipment Unavailable:',
        'message' => implode(', ', $unavailable_items) . ' currently unavailable'
    ];
}


if ($maintenance_count > 0) {
    $result = $conn->query("SELECT equipment_name FROM equipment WHERE equipment_condition = 'Maintenance' LIMIT 3");
    $maintenance_items = [];
    while ($row = $result->fetch_assoc()) {
        $maintenance_items[] = $row['equipment_name'];
    }
    $alerts[] = [
        'type' => 'support',
        'icon' => '🔧',
        'title' => 'Technical Supports:',
        'message' => implode(', ', $maintenance_items) . ' under maintenance'
    ];
}

$result = $conn->query("
    SELECT COUNT(*) as overdue
    FROM booking
    WHERE status NOT IN ('Returned', 'Cancelled')
    AND end_date < NOW()
");
$overdue_count = $result->fetch_assoc()['overdue'];

if ($overdue_count > 0) {
    $result = $conn->query("
        SELECT s.name, e.equipment_name
        FROM booking b
        JOIN staff s ON b.staff_id = s.id
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.status NOT IN ('Returned', 'Cancelled')
        AND b.end_date < NOW()
        LIMIT 2
    ");
    $overdue_items = [];
    while ($row = $result->fetch_assoc()) {
        $overdue_items[] = $row['name'] . ' - ' . $row['equipment_name'];
    }
    $alerts[] = [
        'type' => 'reminder',
        'icon' => '🕐',
        'title' => 'Booking Reminder:',
        'message' => implode(', ', $overdue_items) . ' overdue for return'
    ];
}

if (empty($alerts)) {
    $alerts = [
        [
            'type' => 'equipment',
            'icon' => '❗',
            'title' => 'Equipment Unavailable:',
            'message' => 'All equipment functioning normally'
        ],
        [
            'type' => 'support',
            'icon' => '🔧',
            'title' => 'Technical Supports:',
            'message' => 'No pending technical support requests'
        ],
        [
            'type' => 'reminder',
            'icon' => '🕐',
            'title' => 'Booking Reminder:',
            'message' => 'All bookings are up to date'
        ]
    ];
}

$full_name = $_SESSION['staff_name'] ?? '';
$first_name = explode(' ', trim($full_name))[0];
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard - SMART ICT Booking Management System</title>
        <link rel="stylesheet" href="css/admin.css">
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

            <div class="page-title">
                <h2>DASHBOARD / HOME</h2>
            </div>

            <div class="welcome-section">
                <div class="welcome-card">
                    <div class="welcome-text">
                        WELCOME, <span class="user-name">(<?php echo strtoupper(htmlspecialchars($first_name)); ?>)</span>
                    </div>
                    <div class="user-details">
                        <div class="detail-item">
                            <span class="detail-label">ROLE:</span>
                            <span class="detail-value"><?php echo strtoupper(htmlspecialchars($_SESSION['role'] ?? '')); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">DEPARTMENT:</span>
                            <span class="detail-value"><?php echo strtoupper(htmlspecialchars($_SESSION['department'] ?? '')); ?></span>
                        </div>
                    </div>
                </div>
                <div class="datetime-card">
                    <div class="date-display">
                        <span class="dt-label">DATE:</span>
                        <span id="current-date" class="dt-value">21/11/2025</span>
                    </div>
                    <div class="time-display">
                        <span class="dt-label">TIME:</span>
                        <span id="current-time" class="dt-value">14:09:32 AM/PM</span>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M20 18c1.1 0 1.99-.9 1.99-2L22 6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2H0v2h24v-2h-4zM4 6h16v10H4V6z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">TOTAL EQUIPMENT</div>
                        <div class="stat-value"><?php echo $total_equipment; ?></div>
                    </div>
                </div>

                <div class="stat-box">
                    <div class="stat-icon orange">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">TOTAL BOOKING</div>
                        <div class="stat-value"><?php echo $total_bookings; ?></div>
                    </div>
                </div>

                <div class="stat-box">
                    <div class="stat-icon green">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">PENDING APPROVAL:</div>
                        <div class="stat-value"><?php echo $pending_approval; ?></div>
                    </div>
                </div>

                <div class="stat-box">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">MAINTENANCE</div>
                        <div class="stat-value"><?php echo $maintenance_count; ?></div>
                    </div>
                </div>

                <div class="stat-box">
                    <div class="stat-icon red">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">OVERDUE :</div>
                        <div class="stat-value"><?php echo $overdue_count; ?></div>
                    </div>
                </div>

                <div class="stat-box">
                    <div class="stat-icon blue">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                        </svg>  
                    </div>
                    <div class="stat-content">
                        <div class="stat-label">TOTAL USERS</div>
                        <div class="stat-value"><?php echo $total_staff; ?></div>
                    </div>
                </div>
            </div>

            <div class="quick-actions-section">
                <div class="quick-actions-label">QUICK ACTIONS :</div>
                <div class="quick-actions-buttons">
                    <a href="equipment.php" class="action-button green">
                        <span class="action-icon">➕</span>
                        <span>MANAGE EQUIPMENT</span>
                    </a>
                    <a href="reports.php" class="action-button orange">
                        <span class="action-icon">📋</span>
                        <span>VIEW REPORTS</span>
                    </a>
                    <a href="manage_booking.php" class="action-button green">
                        <span class="action-icon">✓</span>
                        <span>APPROVE BOOKING</span>
                    </a>
                    <a href="maintenance.php" class="action-button purple">
                        <span class="action-icon">📊</span>
                        <span>MAINTENANCE</span>
                    </a>
                </div>
            </div>

            <div class="charts-section">
                <div class="chart-card">
                    <h3>EQUIPMENT AVAILABILITY</h3>
                    <div class="chart-container">
                        <canvas id="equipmentChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <h3>BOOKING TRENDS</h3>
                    <div class="chart-container">
                        <canvas id="bookingChart"></canvas>
                    </div>
                </div>

                <div class="alerts-card">
                    <h3>SYSTEM ALERTS</h3>
                    <div class="alerts-list">
                        <?php foreach ($alerts as $alert): ?>
                            <div class="alert-item <?php echo $alert['type']; ?>">
                                <div class="alert-icon"><?php echo $alert['icon']; ?></div>
                                <div class="alert-content">
                                    <div class="alert-title"><?php echo htmlspecialchars($alert['title']); ?></div>
                                    <div class="alert-message"><?php echo htmlspecialchars($alert['message']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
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
                    hour12: true
                };
                const timeStr = now.toLocaleTimeString('en-US', timeOptions);
            
                document.getElementById('current-date').textContent = dateStr;
                document.getElementById('current-time').textContent = timeStr;
            }

            updateDateTime();
            setInterval(updateDateTime, 1000);

            const equipmentData = <?php echo json_encode($equipment_availability); ?>;
        
            const equipmentLabels = Object.keys(equipmentData);
            const equipmentValues = Object.values(equipmentData);
        
            const equipmentColors = {
                'Available': '#4FC3F7',
                'In Use': '#FFD54F',
                'Maintenance': '#FF7043',
                'Unavailable': '#E57373'
            };
        
            const pieColors = equipmentLabels.map(label => equipmentColors[label] || '#9E9E9E');

            const equipmentCtx = document.getElementById('equipmentChart').getContext('2d');
            const equipmentChart = new Chart(equipmentCtx, {
                type: 'pie',
                data: {
                    labels: equipmentLabels,
                    datasets: [{
                        data: equipmentValues,
                        backgroundColor: pieColors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12
                                }
                            }
                        }
                    }
                }
            });

            const bookingTrends = <?php echo json_encode($booking_trends); ?>;
        
            const today = new Date();
            const last7Days = [];
            const bookingCounts = [];
        
            for (let i = 6; i >= 0; i--) {
                const date = new Date(today);
                date.setDate(date.getDate() - i);
                const dateStr = date.toISOString().split('T')[0];
                last7Days.push(date.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit' }));
            
                const found = bookingTrends.find(item => item.booking_date === dateStr);
                bookingCounts.push(found ? parseInt(found.cnt) : 0);
            }

            const bookingCtx = document.getElementById('bookingChart').getContext('2d');
            const bookingChart = new Chart(bookingCtx, {
                type: 'bar',
                data: {
                    labels: last7Days,
                    datasets: [{
                        label: 'Bookings',
                        data: bookingCounts,
                        backgroundColor: [
                            '#FF6384',
                            '#36A2EB',
                            '#FFCE56',
                            '#4BC0C0',
                            '#9966FF',
                            '#FF9F40',
                            '#FF6384'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: {
                                display: false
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