<?php
session_start();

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

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $date_joined = mysqli_real_escape_string($conn, $_POST['date_joined']);

    if ($password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $profile_picture_path = '';
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
            $file_type = $_FILES['profile_picture']['type'];

            if (in_array($file_type, $allowed_types)) {
                $upload_dir = 'uploads/';

                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $unique_filename = 'staff_' . time() . '_' . rand(100000, 999999) . '.' . $file_extension;
                $target_file = $upload_dir . $unique_filename;

                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                    $profile_picture_path = $target_file;
                } else {
                    $error_message = "Failed to upload profile picture.";
                }
            } else {
                $error_message = "Only JPG and PNG files are allowed.";
            }
        }

        if (empty($error_message)) {
            $sql = "INSERT INTO staff (staff_id, name, email, department, role, status, password, profile_picture, date_joined)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssss", $staff_id, $name, $email, $department, $role, $status, $hashed_password, $profile_picture_path, $date_joined);

            if ($stmt->execute()) {
                createNotification(
                    $conn, 
                    NULL,
                    'Admin',
                    'staff',
                    'New Staff Added',
                    "A new staff member ($name) has been added to the system.",
                    NULL
                );
                
                $success_message = "Staff member added successfully!";
                header("refresh:2;url=staff_list.php");
            } else {
                $error_message = "Error adding staff: " . $conn->error;
            }

            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard - SMART ICT Booking Management System</title>
        <link rel="stylesheet" href="css/add_staff.css">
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
                <h2 class="page-title"> ADD NEW STAFF </h2>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <form class="staff-form" method="POST" enctype="multipart/form-data" id="addStaffForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="staff_id"> Staff Id: </label>
                            <input type="text" id="staff_id" name="staff_id" placeholder="Enter Staff ID" required>
                        </div>

                        <div class="form-group">
                            <label for="status"> Status: </label>
                            <select id="status" name="status" required>
                                <option value="Active" selected> Active </option>
                                <option value="Inactive"> Inactive </option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="name"> Full Name: </label>
                            <input type="text" id="name" name="name" placeholder="Enter Full Name" required>
                        </div>

                        <div class="form-group">
                            <label for="password"> Password: </label>
                            <div class="password-input">
                                <input type="password" id="password" name="password" placeholder="Enter Password" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" placeholder="Enter Email Address" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password:</label>
                            <div class="password-input">
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="department">Department:</label>
                            <select id="department" name="department" required>
                                <option value="" disabled selected>SELECT DEPARTMENT</option>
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

                        <div class="file-input-wrapper">
                            <input type="file" id="profile_picture" name="profile_picture"
                                accept="image/jpeg,image/jpg,image/png,image/webp"
                                onchange="updateFileName(this)">
                            <button type="button" class="file-button">Choose File</button>
                            <span class="file-name">No file chosen</span>
                        </div>

                        <div class="form-group">
                            <label for="role">Role:</label>
                            <select id="role" name="role" required>
                                <option value="" disabled selected>SELECT ROLE</option>
                                <option value="Admin">Admin</option>
                                <option value="Staff">Staff</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="date_joined">Date Joined:</label>
                            <input type="date" id="date_joined" name="date_joined" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-back" onclick="window.location.href='staff_list.php'">
                            <i class="fas fa-arrow-left"></i> BACK
                        </button>
                        <div class="action-buttons-right">
                            <button type="submit" name="submit" class="btn btn-save">
                                <i class="fas fa-save"></i> SAVE
                            </button>
                            <button type="reset" class="btn btn-reset">
                                <i class="fas fa-redo"></i> RESET
                            </button>
                            <button type="button" class="btn btn-cancel" onclick="window.location.href='staff_list.php'">
                                <i class="fas fa-times"></i> CANCEL
                            </button>
                        </div>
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

            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');

                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            });

            function togglePassword(inputId) {
                const input = document.getElementById(inputId);
                const button = input.parentElement.querySelector('.toggle-password i');

                if (input.type === 'password') {
                    input.type = 'text';
                    button.classList.remove('fa-eye');
                    button.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    button.classList.remove('fa-eye-slash');
                    button.classList.add('fa-eye');
                }
            }

            document.querySelector('.file-button').addEventListener('click', function () {
                document.getElementById('profile_picture').click();
            });

            function updateFileName(input) {
                const fileName = input.files[0]?.name || 'No file chosen';
                const fileNameSpan = input.parentElement.querySelector('.file-name');
                fileNameSpan.textContent = fileName;
                fileNameSpan.style.color = input.files[0] ? '#333' : '#999';
            }

            document.getElementById('addStaffForm').addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;

                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return false;
                }

                if (password.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long!');
                    return false;
                }
            });

            document.querySelector('.menu-toggle').addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('collapsed');
            });

            document.querySelector('.file-button').addEventListener('click', function() {
                document.getElementById('profile_picture').click();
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