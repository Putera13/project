<?php
session_start();

require_once 'config/db.php';
require_once 'includes/notification_helper.php';

$unread_count = getUnreadCount($conn, $_SESSION['id'], $_SESSION['role']);

$error_message = '';
$success_message = '';
$staff_data = null;

$user_id = $_SESSION['id'];

$user_stmt = $conn->prepare("SELECT profile_picture FROM staff WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user_info = $user_result->fetch_assoc();
$user_stmt->close();

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: staff_list.php?error=no_id");
    exit();
}

$staff_id = (int)$_GET['id'];

// Fetch existing staff data
$query = "SELECT * FROM staff WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: staff_list.php?error=not_found");
    exit();
}

$staff_data = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    $staff_id_input = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $date_joined = mysqli_real_escape_string($conn, $_POST['date_joined']);
    
    // Handle password update (optional)
    $password_update = '';
    if (!empty($_POST['password'])) {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate passwords match
        if ($password !== $confirm_password) {
            $error_message = "Passwords do not match!";
        } elseif (strlen($password) < 6) {
            $error_message = "Password must be at least 6 characters long!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $password_update = ", password = '$hashed_password'";
        }
    }
    
    // Handle file upload (optional)
    $profile_picture_path = $staff_data['avatar'];
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $file_type = $_FILES['profile_picture']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'uploads/';
            
            // Create uploads directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $unique_filename = 'staff_' . time() . '_' . rand(100000, 999999) . '.' . $file_extension;
            $target_file = $upload_dir . $unique_filename;
            
            // Move uploaded file
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                // Delete old avatar if exists
                if (!empty($staff_data['avatar']) && file_exists($staff_data['avatar'])) {
                    unlink($staff_data['avatar']);
                }
                $profile_picture_path = $target_file;
            } else {
                $error_message = "Failed to upload profile picture.";
            }
        } else {
            $error_message = "Only JPG and PNG files are allowed.";
        }
    }
    
    // Update database if no errors
    if (empty($error_message)) {
        $sql = "UPDATE staff SET 
                staff_id = ?, 
                name = ?, 
                email = ?, 
                department = ?, 
                role = ?, 
                status = ?, 
                avatar = ?, 
                date_joined = ?
                $password_update
                WHERE id = ?";
        
        $update_stmt = $conn->prepare($sql);
        $update_stmt->bind_param("ssssssssi", $staff_id_input, $full_name, $email, $department, $role, $status, $profile_picture_path, $date_joined, $staff_id);
        
        if ($update_stmt->execute()) {
            createNotification(
                $conn,
                null,
                'Admin',
                'staff',
                'Staff Edit',
                'A staff account has been edited from the system',
                $staff_id
            );
            
            $success_message = "Staff member updated successfully!";
            // Refresh staff data
            $query = "SELECT * FROM staff WHERE id = ?";
            $refresh_stmt = $conn->prepare($query);
            $refresh_stmt->bind_param("i", $staff_id);
            $refresh_stmt->execute();
            $result = $refresh_stmt->get_result();
            $staff_data = $result->fetch_assoc();
            $refresh_stmt->close();
            
            // Redirect to staff list after 2 seconds
            header("refresh:2;url=staff_list.php?message=updated");
        } else {
            $error_message = "Error updating staff: " . $conn->error;
        }
        
        $update_stmt->close();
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
                    <?php if (!empty($user_info['profile_picture'])): ?>
                        <img src="<?php echo htmlspecialchars($user_info['profile_picture']); ?>" alt="Profile">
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
            <h2 class="page-title">EDIT STAFF</h2>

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

            <form class="staff-form" method="POST" enctype="multipart/form-data" id="editStaffForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="staff_id">Staff Id:</label>
                        <input type="text" id="staff_id" name="staff_id" placeholder="Enter Staff ID" value="<?php echo htmlspecialchars($staff_data['staff_id']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Status:</label>
                        <select id="status" name="status" required>
                            <option value="Active" <?php echo ($staff_data['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo ($staff_data['status'] == 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="Pending" <?php echo ($staff_data['status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="full_name">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" placeholder="Enter Full Name" value="<?php echo htmlspecialchars($staff_data['name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password:</label>
                        <div class="password-input">
                            <input type="password" id="password" name="password" placeholder="Leave blank to keep current password">
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <small style="color: #666; font-size: 12px; margin-top: 5px;">Leave blank if you don't want to change password</small>
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" placeholder="Enter Email Address" value="<?php echo htmlspecialchars($staff_data['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password:</label>
                        <div class="password-input">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="department">Department:</label>
                        <select id="department" name="department" required>
                            <option value="" disabled>SELECT DEPARTMENT</option>
                            <option value="Teknikal" <?php echo ($staff_data['department'] == 'Teknikal') ? 'selected' : ''; ?>>Teknikal</option>
                            <option value="Industri" <?php echo ($staff_data['department'] == 'Industri') ? 'selected' : ''; ?>>Industri</option>
                            <option value="Pembangunan Perniagaan" <?php echo ($staff_data['department'] == 'Pembangunan Perniagaan') ? 'selected' : ''; ?>>Pembangunan Perniagaan</option>
                            <option value="Pengurusan Kompleks & Penyewaan" <?php echo ($staff_data['department'] == 'Pengurusan Kompleks & Penyewaan') ? 'selected' : ''; ?>>Pengurusan Kompleks & Penyewaan</option>
                            <option value="Hartanah" <?php echo ($staff_data['department'] == 'Hartanah') ? 'selected' : ''; ?>>Hartanah</option>
                            <option value="Perancangan Strategik" <?php echo ($staff_data['department'] == 'Perancangan Strategik') ? 'selected' : ''; ?>>Perancangan Strategik</option>
                            <option value="Keusahawanan" <?php echo ($staff_data['department'] == 'Keusahawanan') ? 'selected' : ''; ?>>Keusahawanan</option>
                            <option value="Unit Teknologi Digital" <?php echo ($staff_data['department'] == 'Unit Teknologi Digital') ? 'selected' : ''; ?>>Unit Teknologi Digital</option>
                            <option value="Audit Dalam" <?php echo ($staff_data['department'] == 'Audit Dalam') ? 'selected' : ''; ?>>Audit Dalam</option>
                            <option value="Korporat & Perundangan" <?php echo ($staff_data['department'] == 'Korporat & Perundangan') ? 'selected' : ''; ?>>Korporat & Perundangan</option>
                            <option value="Komunikasi Korporat" <?php echo ($staff_data['department'] == 'Komunikasi Korporat') ? 'selected' : ''; ?>>Komunikasi Korporat</option>
                            <option value="Pengurusan Sumber Manusia" <?php echo ($staff_data['department'] == 'Pengurusan Sumber Manusia') ? 'selected' : ''; ?>>Pengurusan Sumber Manusia</option>
                            <option value="Khidmat Pengurusan" <?php echo ($staff_data['department'] == 'Khidmat Pengurusan') ? 'selected' : ''; ?>>Khidmat Pengurusan</option>
                            <option value="Perolehan" <?php echo ($staff_data['department'] == 'Perolehan') ? 'selected' : ''; ?>>Perolehan</option>
                            <option value="Pengurusan Kualiti" <?php echo ($staff_data['department'] == 'Pengurusan Kualiti') ? 'selected' : ''; ?>>Pengurusan Kualiti</option>
                            <option value="Integriti" <?php echo ($staff_data['department'] == 'Integriti') ? 'selected' : ''; ?>>Integriti</option>
                            <option value="Kewangan" <?php echo ($staff_data['department'] == 'Kewangan') ? 'selected' : ''; ?>>Kewangan</option>
                            <option value="Pelaburan" <?php echo ($staff_data['department'] == 'Pelaburan') ? 'selected' : ''; ?>>Pelaburan</option>
                            <option value="Pengurusan Ladang" <?php echo ($staff_data['department'] == 'Pengurusan Ladang') ? 'selected' : ''; ?>>Pengurusan Ladang</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="profile_picture">Profile Picture:</label>
                        <div class="file-input-wrapper">
                            <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/jpg,image/png" onchange="updateFileName(this)">
                            <button type="button" class="file-button">Choose File</button>
                            <span class="file-name">
                                <?php 
                                if (!empty($staff_data['avatar'])) {
                                    echo basename($staff_data['avatar']);
                                } else {
                                    echo 'No file chosen';
                                }
                                ?>
                            </span>
                        </div>
                        <?php if (!empty($staff_data['avatar'])): ?>
                            <div style="margin-top: 10px;">
                                <img src="<?php echo htmlspecialchars($staff_data['avatar']); ?>" alt="Current Avatar" style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 2px solid #6a7de8;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="role">Role:</label>
                        <select id="role" name="role" required>
                            <option value="" disabled>SELECT ROLE</option>
                            <option value="Admin" <?php echo ($staff_data['role'] == 'Admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="Staff" <?php echo ($staff_data['role'] == 'Staff') ? 'selected' : ''; ?>>Staff</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="date_joined">Date Joined:</label>
                        <input type="date" id="date_joined" name="date_joined" value="<?php echo htmlspecialchars($staff_data['date_joined']); ?>" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-back" onclick="window.location.href='staff_list.php'">
                        <i class="fas fa-arrow-left"></i> BACK
                    </button>
                    <div class="action-buttons-right">
                        <button type="submit" name="submit" class="btn btn-save">
                            <i class="fas fa-save"></i> UPDATE
                        </button>
                        <button type="reset" class="btn btn-reset" onclick="resetForm()">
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
        const originalValues = {
            staff_id: '<?php echo addslashes($staff_data['staff_id']); ?>',
            full_name: '<?php echo addslashes($staff_data['name']); ?>',
            email: '<?php echo addslashes($staff_data['email']); ?>',
            department: '<?php echo addslashes($staff_data['department']); ?>',
            role: '<?php echo addslashes($staff_data['role']); ?>',
            status: '<?php echo addslashes($staff_data['status']); ?>',
            date_joined: '<?php echo addslashes($staff_data['date_joined']); ?>'
        };

        function resetForm() {
            document.getElementById('staff_id').value = originalValues.staff_id;
            document.getElementById('full_name').value = originalValues.full_name;
            document.getElementById('email').value = originalValues.email;
            document.getElementById('department').value = originalValues.department;
            document.getElementById('role').value = originalValues.role;
            document.getElementById('status').value = originalValues.status;
            document.getElementById('date_joined').value = originalValues.date_joined;
            document.getElementById('password').value = '';
            document.getElementById('confirm_password').value = '';
            document.getElementById('profile_picture').value = '';
            document.querySelector('.file-name').textContent = '<?php echo !empty($staff_data['avatar']) ? basename($staff_data['avatar']) : 'No file chosen'; ?>';
        }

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

        function updateFileName(input) {
            const fileName = input.files[0]?.name || '<?php echo !empty($staff_data['avatar']) ? basename($staff_data['avatar']) : 'No file chosen'; ?>';
            const fileNameSpan = input.parentElement.querySelector('.file-name');
            fileNameSpan.textContent = fileName;
            fileNameSpan.style.color = input.files[0] ? '#333' : '#999';
        }

        document.getElementById('editStaffForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password || confirmPassword) {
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