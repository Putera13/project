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

// Get filter values
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$equipment_filter = isset($_GET['equipment']) ? $_GET['equipment'] : '';
$unit_status_filter = isset($_GET['unit_status']) ? $_GET['unit_status'] : '';
$booking_status_filter = isset($_GET['booking_status']) ? $_GET['booking_status'] : '';
$department_filter = isset($_GET['department']) ? $_GET['department'] : '';

// Build WHERE clauses
$booking_where = "WHERE 1=1";
$params_booking = [];
$types_booking = "";

if ($date_from) {
    $booking_where .= " AND b.start_date >= ?";
    $params_booking[] = $date_from;
    $types_booking .= "s";
}
if ($date_to) {
    $booking_where .= " AND b.end_date <= ?";
    $params_booking[] = $date_to;
    $types_booking .= "s";
}
if ($equipment_filter) {
    $booking_where .= " AND e.id = ?";
    $params_booking[] = $equipment_filter;
    $types_booking .= "i";
}
if ($booking_status_filter) {
    $booking_where .= " AND b.booking_status = ?";
    $params_booking[] = $booking_status_filter;
    $types_booking .= "s";
}
if ($department_filter) {
    $booking_where .= " AND s.department = ?";
    $params_booking[] = $department_filter;
    $types_booking .= "s";
}

// KPI: Total Equipment
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM equipment");
$stmt->execute();
$total_equipment = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Total Equipment Units
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM equipment_units");
$stmt->execute();
$total_units = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Available Units
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM equipment_units WHERE unit_status = 'Available'");
$stmt->execute();
$available_units = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Booked Units
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM equipment_units WHERE unit_status = 'Booked'");
$stmt->execute();
$booked_units = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Units Under Maintenance
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM equipment_units WHERE unit_status = 'Maintenance'");
$stmt->execute();
$maintenance_units = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Total Bookings
$query = "SELECT COUNT(DISTINCT b.id) as total 
          FROM booking b
          JOIN equipment e ON b.equipment_id = e.id
          JOIN equipment_units eu ON e.id = eu.equipment_id
          JOIN staff s ON b.staff_id = s.id
          $booking_where";
$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$total_bookings = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Active Bookings
$active_where = $booking_where . " AND b.status = 'Active'";

$query = "SELECT COUNT(DISTINCT b.id) as total
          FROM booking b
          JOIN equipment e ON b.equipment_id = e.id
          JOIN equipment_units eu ON e.id = eu.equipment_id
          JOIN staff s ON b.staff_id = s.id
          $active_where";

$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$active_bookings = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// KPI: Completed Bookings
$completed_where = $booking_where . " AND b.status = 'Completed'";
$query = "SELECT COUNT(*) as total FROM booking b 
          JOIN equipment_units eu ON b.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id 
          JOIN staff s ON b.staff_id = s.id " . $completed_where;
$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$completed_bookings = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Get all equipment for filter dropdown
$equipment_list = [];
$stmt = $conn->prepare("SELECT id, equipment_name FROM equipment ORDER BY equipment_name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $equipment_list[] = $row;
}
$stmt->close();

// Get all departments for filter dropdown
$departments = [];
$stmt = $conn->prepare("SELECT DISTINCT department FROM staff ORDER BY department");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $departments[] = $row['department'];
}
$stmt->close();

// Chart Data: Bookings per month
$chart_bookings = [];
$query = "SELECT DATE_FORMAT(b.start_date, '%Y-%m') as month, COUNT(*) as count 
          FROM booking b 
          JOIN equipment_units eu ON b.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id 
          JOIN staff s ON b.staff_id = s.id " . $booking_where . " 
          GROUP BY month ORDER BY month";
$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chart_bookings[] = $row;
}
$stmt->close();

// Chart Data: Equipment unit status distribution
$status_distribution = [];
$unit_where = "WHERE 1=1";
$params_unit = [];
$types_unit = "";
if ($unit_status_filter) {
    $unit_where .= " AND unit_status = ?";
    $params_unit[] = $unit_status_filter;
    $types_unit .= "s";
}
$query = "SELECT unit_status, COUNT(*) as count FROM equipment_units " . $unit_where . " GROUP BY unit_status";
$stmt = $conn->prepare($query);
if (!empty($params_unit)) {
    $stmt->bind_param($types_unit, ...$params_unit);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $status_distribution[] = $row;
}
$stmt->close();

// Chart Data: Monthly maintenance trend
$maintenance_trend = [];
$maint_where = "WHERE 1=1";
$params_maint = [];
$types_maint = "";
if ($date_from) {
    $maint_where .= " AND m.reported_date >= ?";
    $params_maint[] = $date_from;
    $types_maint .= "s";
}
if ($date_to) {
    $maint_where .= " AND m.reported_date <= ?";
    $params_maint[] = $date_to;
    $types_maint .= "s";
}
    $query = "SELECT DATE_FORMAT(m.reported_at, '%Y-%m') as month, COUNT(*) as count 
            FROM maintenance m " . $maint_where . " 
            GROUP BY month ORDER BY month";
$stmt = $conn->prepare($query);
if (!empty($params_maint)) {
    $stmt->bind_param($types_maint, ...$params_maint);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $maintenance_trend[] = $row;
}
$stmt->close();

// Booking Report Table
$booking_report = [];
$query = "SELECT b.id, e.equipment_name, eu.asset_tag, s.name as staff_name, 
          s.department, b.start_date, b.end_date, b.status 
          FROM booking b 
          JOIN equipment_units eu ON b.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id 
          JOIN staff s ON b.staff_id = s.id " . $booking_where . " 
          ORDER BY b.start_date DESC";
$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $booking_report[] = $row;
}
$stmt->close();

// Maintenance Report Table
$maintenance_report = [];
$maint_table_where = "WHERE 1=1";
$params_maint_table = [];
$types_maint_table = "";
if ($date_from) {
    $maint_table_where .= " AND m.reported_date >= ?";
    $params_maint_table[] = $date_from;
    $types_maint_table .= "s";
}
if ($date_to) {
    $maint_table_where .= " AND m.reported_date <= ?";
    $params_maint_table[] = $date_to;
    $types_maint_table .= "s";
}
if ($equipment_filter) {
    $maint_table_where .= " AND e.id = ?";
    $params_maint_table[] = $equipment_filter;
    $types_maint_table .= "i";
}
$query = "SELECT m.id, eu.asset_tag, e.equipment_name, m.issue_type, m.reported_at, m.status,
          DATEDIFF(CURDATE(), m.reported_at) as days_in_maintenance 
          FROM maintenance m 
          JOIN equipment_units eu ON m.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id " . $maint_table_where . " 
          ORDER BY m.reported_at DESC";
$stmt = $conn->prepare($query);
if (!empty($params_maint_table)) {
    $stmt->bind_param($types_maint_table, ...$params_maint_table);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $maintenance_report[] = $row;
}
$stmt->close();

// Advanced Analytics: Equipment Utilization Rate
$utilization_rate = 0;
if ($total_units > 0) {
    $utilization_rate = round(($booked_units / $total_units) * 100, 2);
}

// Advanced Analytics: Most Booked Equipment
$most_booked = [];
$query = "SELECT e.equipment_name, COUNT(b.id) as booking_count 
          FROM booking b 
          JOIN equipment_units eu ON b.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id 
          JOIN staff s ON b.staff_id = s.id " . $booking_where . " 
          GROUP BY e.id ORDER BY booking_count DESC LIMIT 5";
$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $most_booked[] = $row;
}
$stmt->close();

// Advanced Analytics: Most Problematic Equipment
$most_problematic = [];
$query = "SELECT e.equipment_name, COUNT(m.id) as maintenance_count 
          FROM maintenance m 
          JOIN equipment_units eu ON m.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id " . $maint_table_where . " 
          GROUP BY e.id ORDER BY maintenance_count DESC LIMIT 5";
$stmt = $conn->prepare($query);
if (!empty($params_maint_table)) {
    $stmt->bind_param($types_maint_table, ...$params_maint_table);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $most_problematic[] = $row;
}
$stmt->close();

// Advanced Analytics: Booking count by department
$dept_bookings = [];
$query = "SELECT s.department, COUNT(b.id) as booking_count 
          FROM booking b 
          JOIN equipment_units eu ON b.id = eu.id 
          JOIN equipment e ON eu.equipment_id = e.id 
          JOIN staff s ON b.staff_id = s.id " . $booking_where . " 
          GROUP BY s.department ORDER BY booking_count DESC";
$stmt = $conn->prepare($query);
if (!empty($params_booking)) {
    $stmt->bind_param($types_booking, ...$params_booking);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $dept_bookings[] = $row;
}
$stmt->close();

// Handle Export
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    
    if ($export_type == 'excel') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="booking_report_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Booking Report
        fputcsv($output, array('BOOKING REPORT'));
        fputcsv($output, array('Booking ID', 'Equipment Name', 'Asset Tag', 'Staff Name', 'Department', 'Start Date', 'End Date', 'Booking Status'));
        foreach ($booking_report as $row) {
            fputcsv($output, [
                $row['id'],
                $row['equipment_name'],
                $row['asset_tag'],
                $row['staff_name'],
                $row['department'],
                $row['start_date'],
                $row['end_date'],
                $row['status']
            ]);

        }
        
        fputcsv($output, array());
        
        // Maintenance Report
        fputcsv($output, array('MAINTENANCE REPORT'));
        fputcsv($output, array('Maintenance ID', 'Asset Tag', 'Equipment Name', 'Issue', 'Reported Date', 'Status', 'Days in Maintenance'));
        foreach ($maintenance_report as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit();
    }
    
    if ($export_type == 'pdf') {
        require_once('tcpdf/tcpdf.php');
        
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('SMART ICT Booking System');
        $pdf->SetTitle('Booking Report');
        $pdf->SetSubject('Report');
        
        $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
        $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        
        $pdf->AddPage();
        
        $html = '<h1>SMART ICT BOOKING MANAGEMENT SYSTEM</h1>';
        $html .= '<p>Report Generated: ' . date('Y-m-d H:i:s') . '</p>';
        
        if ($date_from || $date_to || $equipment_filter || $unit_status_filter || $booking_status_filter || $department_filter) {
            $html .= '<h3>Applied Filters:</h3>';
            $html .= '<p>';
            if ($date_from) $html .= 'Date From: ' . $date_from . '<br>';
            if ($date_to) $html .= 'Date To: ' . $date_to . '<br>';
            if ($equipment_filter) {
                foreach ($equipment_list as $eq) {
                    if ($eq['id'] == $equipment_filter) {
                        $html .= 'Equipment: ' . $eq['equipment_name'] . '<br>';
                        break;
                    }
                }
            }
            if ($unit_status_filter) $html .= 'Unit Status: ' . $unit_status_filter . '<br>';
            if ($booking_status_filter) $html .= 'Booking Status: ' . $booking_status_filter . '<br>';
            if ($department_filter) $html .= 'Department: ' . $department_filter . '<br>';
            $html .= '</p>';
        }
        
        $html .= '<h2>Booking Report</h2>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr style="background-color: #f0f0f0;">
                    <th>ID</th>
                    <th>Equipment</th>
                    <th>Asset Tag</th>
                    <th>Staff</th>
                    <th>Department</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                  </tr>';
        foreach ($booking_report as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $row['id'] . '</td>';
            $html .= '<td>' . $row['equipment_name'] . '</td>';
            $html .= '<td>' . $row['asset_tag'] . '</td>';
            $html .= '<td>' . $row['staff_name'] . '</td>';
            $html .= '<td>' . $row['department'] . '</td>';
            $html .= '<td>' . $row['start_date'] . '</td>';
            $html .= '<td>' . $row['end_date'] . '</td>';
            $html .= '<td>' . $row['status'] . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';
        
        $html .= '<br><br><h2>Maintenance Report</h2>';
        $html .= '<table border="1" cellpadding="5">';
        $html .= '<tr style="background-color: #f0f0f0;">
                    <th>ID</th>
                    <th>Asset Tag</th>
                    <th>Equipment</th>
                    <th>Issue</th>
                    <th>Reported Date</th>
                    <th>Status</th>
                    <th>Days</th>
                  </tr>';
        foreach ($maintenance_report as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $row['id'] . '</td>';
            $html .= '<td>' . $row['asset_tag'] . '</td>';
            $html .= '<td>' . $row['equipment_name'] . '</td>';
            $html .= '<td>' . $row['issue_type'] . '</td>';
            $html .= '<td>' . $row['reported_at'] . '</td>';
            $html .= '<td>' . $row['status'] . '</td>';
            $html .= '<td>' . $row['days_in_maintenance'] . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';
        
        $pdf->writeHTML($html, true, false, true, false, '');
        
        $pdf->Output('booking_report_' . date('Y-m-d') . '.pdf', 'D');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Reports - SMART ICT Booking System</title>
        <link rel="stylesheet" href="css/reports.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

            <!-- KPI Cards -->
            <section class="kpi-section">
                <div class="kpi-grid">
                    <div class="kpi-card">
                        <div class="kpi-icon"><i class="fas fa-laptop"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $total_equipment; ?></h3>
                            <p>Total Equipment</p>
                        </div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-icon"><i class="fas fa-boxes"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $total_units; ?></h3>
                            <p>Total Units</p>
                        </div>
                    </div>
                    <div class="kpi-card success">
                        <div class="kpi-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $available_units; ?></h3>
                            <p>Available Units</p>
                        </div>
                    </div>
                    <div class="kpi-card warning">
                        <div class="kpi-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $booked_units; ?></h3>
                            <p>Booked Units</p>
                        </div>
                    </div>
                    <div class="kpi-card danger">
                        <div class="kpi-icon"><i class="fas fa-tools"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $maintenance_units; ?></h3>
                            <p>Under Maintenance</p>
                        </div>
                    </div>
                    <div class="kpi-card info">
                        <div class="kpi-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $total_bookings; ?></h3>
                            <p>Total Bookings</p>
                        </div>
                    </div>
                    <div class="kpi-card primary">
                        <div class="kpi-icon"><i class="fas fa-hourglass-half"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $active_bookings; ?></h3>
                            <p>Active Bookings</p>
                        </div>
                    </div>
                    <div class="kpi-card success">
                        <div class="kpi-icon"><i class="fas fa-check-double"></i></div>
                        <div class="kpi-info">
                            <h3><?php echo $completed_bookings; ?></h3>
                            <p>Completed Bookings</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Filter Panel -->
            <section class="filter-section">
                <div class="section-header">
                    <h2><i class="fas fa-filter"></i> Filters</h2>
                    <button class="btn-toggle-filter" onclick="toggleFilter()">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                <form method="GET" action="reports.php" class="filter-form" id="filterForm">
                    <div class="filter-grid">
                        <div class="filter-item">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="filter-item">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                        </div>
                        <div class="filter-item">
                            <label>Equipment</label>
                            <select name="equipment">
                                <option value="">All Equipment</option>
                                <?php foreach ($equipment_list as $eq): ?>
                                    <option value="<?php echo $eq['id']; ?>" <?php echo $equipment_filter == $eq['id'] ? 'selected' : ''; ?>>
                                        <?php echo $eq['equipment_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label>Unit Status</label>
                            <select name="unit_status">
                                <option value="">All Status</option>
                                <option value="Available" <?php echo $unit_status_filter == 'Available' ? 'selected' : ''; ?>>Available</option>
                                <option value="Booked" <?php echo $unit_status_filter == 'Booked' ? 'selected' : ''; ?>>Booked</option>
                                <option value="Maintenance" <?php echo $unit_status_filter == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label>Booking Status</label>
                            <select name="booking_status">
                                <option value="">All Status</option>
                                <option value="Active" <?php echo $booking_status_filter == 'Active' ? 'selected' : ''; ?>>Active</option>
                                <option value="Completed" <?php echo $booking_status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="Cancelled" <?php echo $booking_status_filter == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label>Department</label>
                            <select name="department">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept; ?>" <?php echo $department_filter == $dept ? 'selected' : ''; ?>>
                                        <?php echo $dept; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="reports.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </div>
                </form>
            </section>

            <!-- Advanced Analytics -->
            <section class="analytics-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Advanced Analytics</h2>
                </div>
                <div class="analytics-grid">
                    <div class="analytics-card">
                        <h3>Equipment Utilization Rate</h3>
                        <div class="utilization-meter">
                            <div class="meter-value" style="width: <?php echo $utilization_rate; ?>%;">
                                <?php echo $utilization_rate; ?>%
                            </div>
                        </div>
                    </div>
                    <div class="analytics-card">
                        <h3>Most Booked Equipment</h3>
                        <ul class="ranking-list">
                            <?php if (empty($most_booked)): ?>
                                <li class="empty-state">No data available</li>
                            <?php else: ?>
                                <?php foreach ($most_booked as $item): ?>
                                    <li>
                                        <span><?php echo $item['equipment_name']; ?></span>
                                        <span class="badge"><?php echo $item['booking_count']; ?> bookings</span>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="analytics-card">
                        <h3>Most Problematic Equipment</h3>
                        <ul class="ranking-list">
                            <?php if (empty($most_problematic)): ?>
                                <li class="empty-state">No data available</li>
                            <?php else: ?>
                                <?php foreach ($most_problematic as $item): ?>
                                <li>
                                    <span><?php echo $item['equipment_name']; ?></span>
                                    <span class="badge badge-danger"><?php echo $item['maintenance_count']; ?> issues</span>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="analytics-card">
                    <h3>Bookings by Department</h3>
                    <ul class="ranking-list">
                        <?php if (empty($dept_bookings)): ?>
                            <li class="empty-state">No data available</li>
                        <?php else: ?>
                            <?php foreach ($dept_bookings as $item): ?>
                                <li>
                                    <span><?php echo $item['department']; ?></span>
                                    <span class="badge badge-info"><?php echo $item['booking_count']; ?> bookings</span>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Charts Section -->
        <section class="charts-section">
            <div class="section-header">
                <h2><i class="fas fa-chart-pie"></i> Visual Analytics</h2>
            </div>
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>Bookings per Month</h3>
                    <canvas id="bookingsChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3>Unit Status Distribution</h3>
                    <canvas id="statusChart"></canvas>
                </div>
                <div class="chart-card full-width">
                    <h3>Monthly Maintenance Trend</h3>
                    <canvas id="maintenanceChart"></canvas>
                </div>
            </div>
        </section>

        <!-- Export Buttons -->
        <section class="export-section">
            <div class="export-buttons">
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>" class="btn btn-danger">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
            </div>
        </section>

        <!-- Booking Report Table -->
        <section class="table-section">
            <div class="section-header">
                <h2><i class="fas fa-table"></i> Booking Report</h2>
            </div>
            <div class="table-container">
                <?php if (empty($booking_report)): ?>
                    <div class="empty-state-box">
                        <i class="fas fa-inbox"></i>
                        <p>No booking data available for the selected filters.</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Equipment Name</th>
                                <th>Asset Tag</th>
                                <th>Staff Name</th>
                                <th>Department</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($booking_report as $row): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo $row['equipment_name']; ?></td>
                                    <td><?php echo $row['asset_tag']; ?></td>
                                    <td><?php echo $row['staff_name']; ?></td>
                                    <td><?php echo $row['department']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['start_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['end_date'])); ?></td>
                                    <td><span class="status-badge status-<?php echo strtolower($row['booking_status']); ?>"><?php echo $row['booking_status']; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>

        <!-- Maintenance Report Table -->
        <section class="table-section">
            <div class="section-header">
                <h2><i class="fas fa-wrench"></i> Maintenance Report</h2>
            </div>
            <div class="table-container">
                <?php if (empty($maintenance_report)): ?>
                    <div class="empty-state-box">
                        <i class="fas fa-inbox"></i>
                        <p>No maintenance data available for the selected filters.</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Maintenance ID</th>
                                <th>Asset Tag</th>
                                <th>Equipment Name</th>
                                <th>Issue</th>
                                <th>Reported Date</th>
                                <th>Status</th>
                                <th>Days in Maintenance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($maintenance_report as $row): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo $row['asset_tag']; ?></td>
                                    <td><?php echo $row['equipment_name']; ?></td>
                                    <td><?php echo $row['issue']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['reported_date'])); ?></td>
                                    <td><span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                                    <td><?php echo $row['days_in_maintenance']; ?> days</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>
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
    // Toggle filter panel
    function toggleFilter() {
        const filterForm = document.getElementById('filterForm');
        const toggleBtn = document.querySelector('.btn-toggle-filter i');
        
        if (filterForm.style.display === 'none') {
            filterForm.style.display = 'block';
            toggleBtn.classList.remove('fa-chevron-down');
            toggleBtn.classList.add('fa-chevron-up');
        } else {
            filterForm.style.display = 'none';
            toggleBtn.classList.remove('fa-chevron-up');
            toggleBtn.classList.add('fa-chevron-down');
        }
    }

    // Chart.js Configuration
    const chartConfig = {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'bottom'
            }
        }
    };

    // Bookings per Month Chart
    const bookingsData = <?php echo json_encode($chart_bookings); ?>;
    const bookingsLabels = bookingsData.map(item => item.month);
    const bookingsCounts = bookingsData.map(item => item.count);

    const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
    new Chart(bookingsCtx, {
        type: 'bar',
        data: {
            labels: bookingsLabels,
            datasets: [{
                label: 'Number of Bookings',
                data: bookingsCounts,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            ...chartConfig,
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

    // Unit Status Distribution Chart
    const statusData = <?php echo json_encode($status_distribution); ?>;
    const statusLabels = statusData.map(item => item.unit_status);
    const statusCounts = statusData.map(item => item.count);

    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'pie',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusCounts,
                backgroundColor: [
                    'rgba(75, 192, 192, 0.6)',
                    'rgba(255, 206, 86, 0.6)',
                    'rgba(255, 99, 132, 0.6)',
                    'rgba(153, 102, 255, 0.6)'
                ],
                borderColor: [
                    'rgba(75, 192, 192, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(255, 99, 132, 1)',
                    'rgba(153, 102, 255, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: chartConfig
    });

    // Monthly Maintenance Trend Chart
    const maintenanceData = <?php echo json_encode($maintenance_trend); ?>;
    const maintenanceLabels = maintenanceData.map(item => item.month);
    const maintenanceCounts = maintenanceData.map(item => item.count);

    const maintenanceCtx = document.getElementById('maintenanceChart').getContext('2d');
    new Chart(maintenanceCtx, {
        type: 'line',
        data: {
            labels: maintenanceLabels,
            datasets: [{
                label: 'Maintenance Issues',
                data: maintenanceCounts,
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            ...chartConfig,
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