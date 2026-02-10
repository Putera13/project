<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

// Check if session is started
if (!isset($_SESSION)) {
    die('SESSION NOT STARTED');
}

require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

// Check if user is logged in
if (!isset($_SESSION['id'])) {
    header('Location: index.php');
    exit();
}

$staff_id = $_SESSION['id'];
$role = $_SESSION['role'] ?? 'Staff';

// Get staff information for sidebar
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

// ========== AJAX HANDLERS ==========

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    // Mark single notification as read
    if ($_POST['ajax_action'] === 'mark_read') {
        $notification_id = intval($_POST['notification_id']);
        
        // Security: Check if user has permission to mark this notification
        if ($role === 'Admin') {
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
            $stmt->bind_param("i", $notification_id);
        } else {
            // Staff can only mark their own notifications
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND staff_id = ?");
            $stmt->bind_param("ii", $notification_id, $staff_id);
        }
        
        $success = $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => $success]);
        exit();
    }
    
    // Mark all notifications as read
    if ($_POST['ajax_action'] === 'mark_all_read') {
        if ($role === 'Admin') {
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE role = 'Admin'");
        } else {
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE staff_id = ?");
            $stmt->bind_param("i", $staff_id);
        }
        
        $success = $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => $success]);
        exit();
    }
    
    // Get unread count (for notification bell)
    if ($_POST['ajax_action'] === 'get_unread_count') {
        if ($role === 'Admin') {
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0 AND role = 'Admin'");
        } else {
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0 AND staff_id = ?");
            $stmt->bind_param("i", $staff_id);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        $stmt->close();
        
        echo json_encode(['count' => $count]);
        exit();
    }
    
    // Fetch notifications with filters
    if ($_POST['ajax_action'] === 'fetch_notifications') {
        $filter = $_POST['filter'] ?? 'all';
        $offset = intval($_POST['offset'] ?? 0);
        $limit = 20; // Load 20 notifications at a time
        
        // Build query based on role and filter
        if ($role === 'Admin') {
            $base_query = "SELECT * FROM notifications WHERE role = 'Admin'";
        } else {
            $base_query = "SELECT * FROM notifications WHERE staff_id = ?";
        }
        
        // Add filter conditions
        if ($filter === 'unread') {
            $base_query .= " AND is_read = 0";
        } elseif (in_array($filter, ['booking', 'maintenance', 'equipment', 'system'])) {
            $base_query .= " AND type = '$filter'";
        }
        
        $base_query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        // Prepare and execute query
        if ($role === 'Admin') {
            $stmt = $conn->prepare($base_query);
            $stmt->bind_param("ii", $limit, $offset);
        } else {
            $stmt = $conn->prepare($base_query);
            $stmt->bind_param("iii", $staff_id, $limit, $offset);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        $stmt->close();
        
        echo json_encode(['notifications' => $notifications]);
        exit();
    }
}

// ========== FETCH NOTIFICATIONS FOR PAGE LOAD ==========

$filter = $_GET['filter'] ?? 'all';
$offset = 0;
$limit = 20;

// Build query based on role and filter
if ($role === 'Admin') {
    $base_query = "SELECT * FROM notifications WHERE role = 'Admin'";
} else {
    $base_query = "SELECT * FROM notifications WHERE staff_id = ?";
}

// Add filter conditions
if ($filter === 'unread') {
    $base_query .= " AND is_read = 0";
} elseif (in_array($filter, ['booking', 'maintenance', 'equipment', 'system'])) {
    $base_query .= " AND type = '$filter'";
}

$base_query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";

// Prepare and execute query
if ($role === 'Admin') {
    $stmt = $conn->prepare($base_query);
    $stmt->bind_param("ii", $limit, $offset);
} else {
    $stmt = $conn->prepare($base_query);
    $stmt->bind_param("iii", $staff_id, $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total unread count
if ($role === 'Admin') {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0 AND role = 'Admin'");
} else {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0 AND staff_id = ?");
    $stmt->bind_param("i", $staff_id);
}

$stmt->execute();
$result = $stmt->get_result();
$unread_count = $result->fetch_assoc()['count'];
$stmt->close();

?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - SMART ICT Booking Management System</title>
    <link rel="stylesheet" href="css/notifications.css">
</head>
<body>
    <!-- SIDEBAR (from your existing code) -->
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
                <a href="admin.php" class="nav-item">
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
                <!-- STAFF MENU -->
                <a href="dashboard.php" class="nav-item">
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
            
            <!-- COMMON -->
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

    <!-- MAIN CONTENT -->
    <div id="main-content" class="main-content">
        <!-- HEADER (from your existing code) -->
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

        <!-- NOTIFICATIONS PAGE CONTENT -->
        <div class="page-container">
            <div class="page-header">
                <h2>Notifications</h2>
                <button id="mark-all-read-btn" class="btn-mark-all">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    Mark All as Read
                </button>
            </div>

            <!-- FILTER TABS -->
            <div class="filter-tabs">
                <button class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>" data-filter="all">
                    All
                </button>
                <button class="filter-tab <?php echo $filter === 'unread' ? 'active' : ''; ?>" data-filter="unread">
                    Unread
                    <?php if ($unread_count > 0): ?>
                        <span class="tab-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </button>
                <button class="filter-tab <?php echo $filter === 'booking' ? 'active' : ''; ?>" data-filter="booking">
                    📅 Booking
                </button>
                <button class="filter-tab <?php echo $filter === 'maintenance' ? 'active' : ''; ?>" data-filter="maintenance">
                    🛠️ Maintenance
                </button>
                <button class="filter-tab <?php echo $filter === 'equipment' ? 'active' : ''; ?>" data-filter="equipment">
                    💻 Equipment
                </button>
                <button class="filter-tab <?php echo $filter === 'system' ? 'active' : ''; ?>" data-filter="system">
                    ⚙️ System
                </button>
            </div>

            <!-- NOTIFICATIONS LIST -->
            <div class="notifications-container" id="notifications-list">
                <?php if (empty($notifications)): ?>
                    <div class="empty-state">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <h3>No notifications found</h3>
                        <p>You're all caught up!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notification-item <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>" 
                             data-id="<?php echo $notif['id']; ?>"
                             data-type="<?php echo $notif['type']; ?>"
                             data-reference="<?php echo $notif['reference_id']; ?>">
                            
                            <div class="notification-icon <?php echo $notif['type']; ?>">
                                <?php
                                $icons = [
                                    'booking' => '📅',
                                    'maintenance' => '🛠️',
                                    'equipment' => '💻',
                                    'system' => '⚙️',
                                    'staff' => '👤'
                                ];
                                echo $icons[$notif['type']];
                                ?>
                            </div>

                            <div class="notification-content">
                                <div class="notification-header">
                                    <h4><?php echo htmlspecialchars($notif['title']); ?></h4>
                                    <span class="notification-time" data-time="<?php echo $notif['created_at']; ?>"></span>
                                </div>
                                <p class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></p>
                            </div>

                            <?php if (!$notif['is_read']): ?>
                                <div class="notification-actions">
                                    <button class="btn-mark-read" data-id="<?php echo $notif['id']; ?>">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- LOAD MORE BUTTON -->
            <?php if (count($notifications) >= $limit): ?>
                <div class="load-more-container">
                    <button id="load-more-btn" class="btn-load-more">Load More</button>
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

        document.querySelectorAll('.notification-time').forEach(el => {
            const timestamp = el.dataset.time;
            if (timestamp) {
                el.textContent = timeAgo(timestamp);
            }
        });

        // ========== GLOBAL VARIABLES ==========
        let currentFilter = '<?php echo $filter; ?>';
        let currentOffset = <?php echo $limit; ?>;
        const limit = 20;

        // ========== HELPER FUNCTIONS ==========

        // Time ago formatter
        function timeAgo(timestamp) {
            const now = new Date();
            const past = new Date(timestamp.replace(' ', 'T'));
            const seconds = Math.floor((now - past) / 1000);

            const intervals = {
                year: 31536000,
                month: 2592000,
                week: 604800,
                day: 86400,
                hour: 3600,
                minute: 60
            };

            for (const [unit, secondsInUnit] of Object.entries(intervals)) {
                const interval = Math.floor(seconds / secondsInUnit);
                if (interval >= 1) {
                    return interval === 1 ? `1 ${unit} ago` : `${interval} ${unit}s ago`;
                }
            }

            return 'Just now';
        }

        // Get notification icon
        function getNotificationIcon(type) {
            const icons = {
                'booking': '📅',
                'maintenance': '🛠️',
                'equipment': '💻',
                'system': '⚙️'
            };
            return icons[type] || '📢';
        }

        // ========== AJAX FUNCTIONS ==========

        // Mark single notification as read
        function markAsRead(notificationId) {
            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=mark_read&notification_id=${notificationId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    const notifElement = document.querySelector(`.notification-item[data-id="${notificationId}"]`);
                    if (notifElement) {
                        notifElement.classList.remove('unread');
                        notifElement.classList.add('read');
                        
                        // Remove mark as read button
                        const actionBtn = notifElement.querySelector('.notification-actions');
                        if (actionBtn) actionBtn.remove();
                    }
                    
                    // Update unread count
                    updateUnreadCount();
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Mark all notifications as read
        function markAllAsRead() {
            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'ajax_action=mark_all_read'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update all notification items
                    document.querySelectorAll('.notification-item.unread').forEach(item => {
                        item.classList.remove('unread');
                        item.classList.add('read');
                        const actionBtn = item.querySelector('.notification-actions');
                        if (actionBtn) actionBtn.remove();
                    });
                    
                    // Update unread count
                    updateUnreadCount();
                    
                    // Show success message
                    alert('All notifications marked as read!');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Update unread count (for badge)
        function updateUnreadCount() {
            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'ajax_action=get_unread_count'
            })
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector('.notification-badge');
                const tabBadge = document.querySelector('.filter-tab[data-filter="unread"] .tab-badge');
                
                if (data.count > 0) {
                    if (badge) {
                        badge.textContent = data.count;
                        badge.style.display = 'block';
                    } else {
                        const bell = document.querySelector('.notification-bell');
                        const newBadge = document.createElement('span');
                        newBadge.className = 'notification-badge';
                        newBadge.textContent = data.count;
                        bell.appendChild(newBadge);
                    }
                    
                    if (tabBadge) {
                        tabBadge.textContent = data.count;
                    }
                } else {
                    if (badge) badge.style.display = 'none';
                    if (tabBadge) tabBadge.style.display = 'none';
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Load more notifications
        function loadMoreNotifications() {
            const loadMoreBtn = document.getElementById('load-more-btn');
            if (loadMoreBtn) loadMoreBtn.disabled = true;

            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=fetch_notifications&filter=${currentFilter}&offset=${currentOffset}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.notifications && data.notifications.length > 0) {
                    const container = document.getElementById('notifications-list');
                    
                    data.notifications.forEach(notif => {
                        const notifHTML = `
                            <div class="notification-item ${notif.is_read ? 'read' : 'unread'}" 
                                 data-id="${notif.id}"
                                 data-type="${notif.type}"
                                 data-reference="${notif.reference_id || ''}">
                                
                                <div class="notification-icon ${notif.type}">
                                    ${getNotificationIcon(notif.type)}
                                </div>

                                <div class="notification-content">
                                    <div class="notification-header">
                                        <h4>${notif.title}</h4>
                                        <span class="notification-time">${timeAgo(notif.created_at)}</span>
                                    </div>
                                    <p class="notification-message">${notif.message}</p>
                                </div>

                                ${!notif.is_read ? `
                                    <div class="notification-actions">
                                        <button class="btn-mark-read" data-id="${notif.id}">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                        </button>
                                    </div>
                                ` : ''}
                            </div>
                        `;
                        container.insertAdjacentHTML('beforeend', notifHTML);
                    });

                    currentOffset += data.notifications.length;

                    // Hide load more button if less than limit returned
                    if (data.notifications.length < limit) {
                        const loadMoreContainer = document.querySelector('.load-more-container');
                        if (loadMoreContainer) loadMoreContainer.style.display = 'none';
                    }
                } else {
                    // No more notifications
                    const loadMoreContainer = document.querySelector('.load-more-container');
                    if (loadMoreContainer) loadMoreContainer.style.display = 'none';
                }

                if (loadMoreBtn) loadMoreBtn.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                if (loadMoreBtn) loadMoreBtn.disabled = false;
            });
        }

        // ========== EVENT LISTENERS ==========

        // Mark single notification as read
        document.addEventListener('click', function(e) {
            if (e.target.closest('.btn-mark-read')) {
                const btn = e.target.closest('.btn-mark-read');
                const notificationId = btn.getAttribute('data-id');
                markAsRead(notificationId);
            }
        });

        // Mark all notifications as read
        document.getElementById('mark-all-read-btn').addEventListener('click', function() {
            if (confirm('Mark all notifications as read?')) {
                markAllAsRead();
            }
        });

        // Click notification to navigate
        document.addEventListener('click', function(e) {
            const notifItem = e.target.closest('.notification-item');
            if (notifItem && !e.target.closest('.btn-mark-read')) {
                const type = notifItem.getAttribute('data-type');
                const referenceId = notifItem.getAttribute('data-reference');
                const notificationId = notifItem.getAttribute('data-id');

                // Mark as read first
                if (notifItem.classList.contains('unread')) {
                    markAsRead(notificationId);
                }

                // Redirect based on type
                const redirectUrls = {
                    'booking': 'manage_booking.php',
                    'maintenance': 'maintenance.php',
                    'equipment': 'equipment.php',
                    'system': '#'
                };

                const redirectUrl = redirectUrls[type];
                if (redirectUrl && redirectUrl !== '#') {
                    window.location.href = redirectUrl;
                }
            }
        });

        // Filter tabs
        document.querySelectorAll('.filter-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                window.location.href = `notifications.php?filter=${filter}`;
            });
        });

        // Load more button
        const loadMoreBtn = document.getElementById('load-more-btn');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', loadMoreNotifications);
        }

        // Hamburger menu toggle
        document.getElementById('hamburger').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('main-content').classList.toggle('shifted');
        });

        // Auto-refresh unread count every 30 seconds
        setInterval(updateUnreadCount, 30000);

        // Initial load
        document.addEventListener('DOMContentLoaded', function() {
            updateUnreadCount();
        });
    </script>
</body>
</html>