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

$limit = 5;
$page = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add' && $role === 'Admin') {
        $conn->begin_transaction();

        try {
            $equipment_name = trim($_POST['equipment_name']);
            $category = trim($_POST['category']);
            $model = trim($_POST['model']);
            $quantity_total = (int)$_POST['quantity_total'];
            $quantity_available = $quantity_total;
            $location = trim($_POST['location']);
            $equipment_condition = trim($_POST['equipment_condition'] ?? '');
            $purchase_date = $_POST['purchase_date'] ?: null;
            $asset_prefix = trim($_POST['asset_prefix']);
            $serial_prefix = trim($_POST['serial_prefix']);
            $current_img = null;

            if (!empty($_FILES['image']['name'])) {
                $img = $_FILES['image'];
                $ext = pathinfo($img['name'], PATHINFO_EXTENSION);
                $newname = 'equip_' . time() . '_' . rand(100,999) . '.' . $ext;
                $dest = __DIR__ . '/uploads/' . $newname;
                if (!move_uploaded_file($img['tmp_name'], $dest)) {
                    $errors[] = 'Image upload failed.';
                } else {
                    $image_path = 'uploads/' . $newname;
                    if ($current_img && file_exists(__DIR__ . '/' . $current_img)) {
                        @unlink(__DIR__ . '/' . $current_img);
                    }
                }
            } else {
                $image_path = $current_img;
            }

            $stmt = $conn->prepare("
                INSERT INTO equipment
                (equipment_name, category, model,
                quantity_total, quantity_available,
                location, equipment_condition,
                purchase_date, image)
                VALUES (?,?,?,?,?,?,?,?,?)
            ");

            $stmt->bind_param(
                "sssiissss",
                $equipment_name,
                $category,
                $model,
                $quantity_total,
                $quantity_available,
                $location,
                $equipment_condition,
                $purchase_date,
                $image_path
            );

            $stmt->execute();
            $equipment_id = $conn->insert_id;
            $stmt->close();

            $last = $conn->prepare("
                SELECT asset_tag FROM equipment_units
                WHERE asset_tag LIKE CONCAT(?, '%')
                ORDER BY asset_tag DESC
                LIMIT 1
            ");
            $last->bind_param("s", $asset_prefix);
            $last->execute();
            $res = $last->get_result();

            $start = 1;
            if ($row = $res->fetch_assoc()) {
                preg_match('/(\d+)$/', $row['asset_tag'], $m);
                $start = (int)$m[1] + 1;
            }
            $last->close();

            $u = $conn->prepare("
                INSERT INTO equipment_units
                (equipment_id, asset_tag, serial_number, unit_status)
                VALUES (?, ?, ?, 'Available')
            ");

            for ($i = 0; $i < $quantity_total; $i++) {
                $num = $start + $i;
                $suffix = str_pad($num, 3, '0', STR_PAD_LEFT);

                $asset_tag = $asset_prefix . '-' . $suffix;
                $serial = $serial_prefix . '-' . $suffix;

                $u->bind_param("iss", $equipment_id, $asset_tag, $serial);
                $u->execute();
            }

            $u->close();

            $conn->commit();

            createNotification(
                $conn,
                null, 
                'Admin',
                'equipment',
                'New Equipment Added',
                "New equipment '$equipment_name' has been added to inventory.",
                $equipment_id
            );

            $success = "Equipment & units added successfully.";

        } catch (Exception $e) {

            $conn->rollback();
            $errors[] = "Failed: " . $e->getMessage();

        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'edit' && $role === 'Admin') {
        
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['equipment_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $serial = trim($_POST['serial_number'] ?? '');
        $status = trim($_POST['status'] ?? 'Available');
        $asset_tag = trim($_POST['asset_tag'] ?? '');
        $quantity_total = intval($_POST['quantity_total'] ?? 1);
        $location = trim($_POST['location'] ?? '');
        $equipment_condition = trim($_POST['equipment_condition'] ?? '');
        $purchase_date = $_POST['purchase_date'] ?: null;
        $last_maintenance = $_POST['last_maintenance'] ?: null;

        $current_img = null;
        $r = $conn->query("SELECT image FROM equipment WHERE id = {$id} LIMIT 1");
        if ($r) {
            $row = $r->fetch_assoc();
            $current_img = $row['image'] ?? null;
        }

        if (!empty($_FILES['image']['name'])) {
            $img = $_FILES['image'];
            $ext = pathinfo($img['name'], PATHINFO_EXTENSION);
            $newname = 'equip_' . time() . '_' . rand(100,999) . '.' . $ext;
            $dest = __DIR__ . '/uploads/' . $newname;
            if (!move_uploaded_file($img['tmp_name'], $dest)) {
                $errors[] = 'Image upload failed.';
            } else {
                $image_path = 'uploads/' . $newname;
                if ($current_img && file_exists(__DIR__ . '/' . $current_img)) {
                    @unlink(__DIR__ . '/' . $current_img);
                }
            }
        } else {
            $image_path = $current_img;
        }

        if (!$name) { $errors[] = 'Equipment name required.'; }

        if (empty($errors)) {
            $stmt = $conn->prepare("
                UPDATE equipment SET
                    equipment_name = ?,
                    category = ?,
                    model = ?,
                    quantity_total = ?,
                    location = ?,
                    equipment_condition = ?,
                    purchase_date = ?,
                    last_maintenance = ?,
                    image = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "sssisssssi",
                $name,
                $category,
                $model,
                $quantity_total,
                $location,
                $equipment_condition,
                $purchase_date,
                $last_maintenance,
                $image_path,
                $id 
            );


            if ($stmt->execute()) {
                createNotification(
                    $conn, 
                    null, 
                    'Admin',
                    'equipment',
                    'Equipment Updated',
                    "Equipment '$name' has been updated.",
                    $id
                );

                $success = 'Equipment updated successfully.';
            } else {
                $errors[] = 'Failed to update equipment: ' . $stmt->error;
            }
            $stmt->close();
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete' && $role === 'Admin') {
        $id = intval($_POST['id'] ?? 0);

        $r = $conn->query("SELECT image FROM equipment WHERE id = {$id} LIMIT 1");
        if ($r) {
            $row = $r->fetch_assoc();
            $img = $row['image'] ?? null;
            if ($img && file_exists(__DIR__ . '/' . $img)) {
                @unlink(__DIR__ . '/' . $img);
            }
        }

        $stmt = $conn->prepare("DELETE FROM equipment WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            createNotification(
                $conn, 
                null, 
                'Admin',
                'equipment',
                'Equipment Deleted',
                'An equipment item has been removed from the inventory.',
                $id
            );

            $success = 'Equipment deleted.';
        } else {
            $errors[] = 'Failed to delete: ' . $stmt->error;
        }
        $stmt->close();
    }
}

$resTotal = $conn->query("SELECT COUNT(*) as total FROM equipment");
$totalItems = ($resTotal) ? $resTotal->fetch_assoc()['total'] : 0;
$totalPages = ceil($totalItems / $limit);

$equipment = [];
$res = $conn->query("
    SELECT
        e.id,
        e.equipment_name,
        e.category,
        e.model,
        e.quantity_total,
        SUM(CASE WHEN u.unit_status = 'Available' THEN 1 ELSE 0 END) AS quantity_available,
        SUM(CASE WHEN u.unit_status = 'Booked' THEN 1 ELSE 0 END) AS quantity_booked,
        SUM(CASE WHEN u.unit_status = 'Maintenance' THEN 1 ELSE 0 END) AS quantity_maintenance,
        e.location,
        e.equipment_condition,
        e.purchase_date,
        e.image
    FROM equipment e
    LEFT JOIN equipment_units u
        ON e.id = u.equipment_id
        AND u.unit_status = 'Available'
    GROUP BY e.id
    ORDER BY e.equipment_name ASC 
    LIMIT $limit OFFSET $offset
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $equipment[] = $row;
    }
}

function e($s) { return htmlspecialchars($s); }
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Dashboard - SMART ICT Booking Management System</title>
        <link rel="stylesheet" href="css/equipment.css">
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

            <div class="page-title"><h2> EQUIPMENT / LIST </h2></div>

            <div class="content-wrapper">
                <?php if ($success): ?>
                    <div class="alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors)):?>
                    <div class="alert error">
                        <?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?>
                    </div>
                <?php endif; ?>

                <div class="controls">
                    <?php if ($role === 'Admin'): ?>
                        <button id="btn-add" class="btn"> + Add Equipment </button>
                    <?php endif; ?>
                    
                    <input id="searchInput" type="text" placeholder="Search equipment...">
                </div>

                <div class="table-wrap">
                    <table id="equipmentTable">
                        <thead>
                            <tr>
                                <?php if ($role === 'Admin'): ?>
                                    <th>#</th>
                                <?php endif; ?>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Model</th>
                                <th> Quantity </th>
                                <th>Available</th>
                                <th>Location</th>
                                <th>Condition</th>
                                <th>Image</th>
                                <?php if ($role === 'Admin'): ?>
                                    <th>Action</th>
                                <?php else: ?>
                                    <th>Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equipment as $eq): ?>
                                <tr data-name="<?php echo e(strtolower($eq['equipment_name'])); ?>">
                                    <?php if ($role === 'Admin'): ?>
                                        <td><?php echo e($eq['id']); ?></td>
                                    <?php endif; ?>
                                    <td><?php echo e($eq['equipment_name']); ?></td>
                                    <td><?php echo e($eq['category']); ?></td>
                                    <td><?php echo e($eq['model']); ?></td>
                                    <td><?php echo e($eq['quantity_total']); ?></td>
                                    <td><?php echo e($eq['quantity_available']); ?></td>
                                    <td><?php echo e($eq['location']); ?></td>
                                    <td><?php echo e($eq['equipment_condition']); ?></td>
                                    <td class="img-col">
                                        <?php if (!empty($eq['image']) && file_exists(__DIR__ . '/' . $eq['image'])): ?>
                                            <img src="<?php echo e($eq['image']); ?>" alt="img" />
                                        <?php else: ?>
                                            <div class="no-img">-</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <?php if ($role === 'Admin'): ?>
                                            <button class="btn small editBtn"
                                                data-id="<?php echo e($eq['id']); ?>"
                                                data-name="<?php echo e($eq['equipment_name']); ?>"
                                                data-category="<?php echo e($eq['category']); ?>"
                                                data-model="<?php echo e($eq['model']); ?>"
                                                data-location="<?php echo e($eq['location']); ?>"
                                                data-condition="<?php echo e($eq['equipment_condition']); ?>"
                                                data-purchase="<?php echo e($eq['purchase_date']); ?>"
                                                data-image="<?php echo e($eq['image']); ?>"
                                            >Edit</button>

                                            <form method="post" class="inline-form" onsubmit="return confirm('Delete this equipment?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo e($eq['id']); ?>">
                                                <button type="submit" class="btn small danger">Delete</button>
                                            </form>

                                            <a href="equipment_units.php?equipment_id=<?= $eq['id'] ?>" 
                                                class="btn btn-units">
                                                View Units
                                            </a>

                                        <?php else: ?>
                                        <!-- For staff: link to booking request page with equipment id -->
                                            <a href="manage_booking.php" class="btn small">Request</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($equipment)): ?>
                                <tr><td colspan="<?php echo ($role === 'Admin') ? 10 : 9; ?>">No equipment found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p == $page): ?>
                                    <span class="current"><?php echo $p; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $p; ?>"><?php echo $p; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>"> Next &raquo;</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Modal (Add / Edit) - Admin only -->
        <?php if ($role === 'Admin'): ?>
        <div id="modal" class="modal" aria-hidden="true">
            <div class="modal-content">
                <button class="modal-close" id="modalClose">×</button>
                <h3 id="modalTitle">Add Equipment</h3>

                <form id="equipForm" method="post" enctype="multipart/form-data">
                    <div class="form-grid">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="equipId" value="">
                        <label>Name <input type="text" name="equipment_name" id="equipment_name" required></label>
                        <label>Category <input type="text" name="category" id="category"></label>
                        <label>Model <input type="text" name="model" id="model"></label>
                        <label> Asset Tag Prefix
                            <input type="text" name="asset_prefix" placeholder="PKNK-LAP" required>
                        </label>
                        <label> Serial Number Prefix
                            <input type="text" name="serial_prefix" placeholder="LENOVO-2024" required>
                        </label>
                        <label>Status
                            <select name="status" id="status">
                                <option>Available</option>
                                <option>Booked</option>
                                <option> Under Maintenance</option>
                                <option>Damaged</option>
                            </select>
                        </label>
                        <label>Total Quantity
                            <input type="number" name="quantity_total" id="quantity_total" min="1" value="1" required>
                        </label>
                        <label>Location <input type="text" name="location" id="location"></label>
                        <label>Condition 
                            <select name="equipment_condition" id="equipment_condition">
                                <option>New</option>
                                <option>Good</option>
                                <option>Fair</option>
                                <option>Poor</option>
                            </select>
                        </label>
                        <label>Purchase Date <input type="date" name="purchase_date" id="purchase_date"></label>
                        <label>Image <input type="file" name="image" id="image" accept="image/*"></label>

                        <div class="modal-actions">
                            <button type="submit" class="btn">Save</button>
                            <button type="button" class="btn ghost" id="modalCancel">Cancel</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <script>
            // Sidebar hamburger (same behavior as admin page)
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

            // Search/filter
            const searchInput = document.getElementById('searchInput');
            searchInput && searchInput.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                document.querySelectorAll('#equipmentTable tbody tr').forEach(tr => {
                    const name = tr.getAttribute('data-name') || '';
                    tr.style.display = (name.indexOf(q) !== -1) ? '' : 'none';
                });
            });

            // Modal logic for admin (add / edit)
            <?php if ($role === 'Admin'): ?>
            const btnAdd = document.getElementById('btn-add');
            const modal = document.getElementById('modal');
            const modalClose = document.getElementById('modalClose');
            const modalCancel = document.getElementById('modalCancel');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const equipForm = document.getElementById('equipForm');

            function openModal(mode = 'add', data = {}) {
                modal.setAttribute('aria-hidden', 'false');
                modal.style.display = 'flex';
                if (mode === 'add') {
                    modalTitle.textContent = 'Add Equipment';
                    formAction.value = 'add';
                    equipForm.reset();
                    document.getElementById('equipId').value = '';
                } else {
                    modalTitle.textContent = 'Edit Equipment';
                    formAction.value = 'edit';
                    document.getElementById('equipId').value = data.id || '';
                    document.getElementById('equipment_name').value = data.name || '';
                    document.getElementById('category').value = data.category || '';
                    document.getElementById('model').value = data.model || '';
                    document.getElementById('quantity_total').value = data.quantity_total || 1;
                    document.getElementById('location').value = data.location || '';
                    document.getElementById('equipment_condition').value = data.condition || '';
                    document.getElementById('purchase_date').value = data.purchase || '';
                    document.getElementById('last_maintenance').value = data.maint || '';
                    // image left to optional upload
                }
            }

            function closeModal() {
                modal.setAttribute('aria-hidden', 'true');
                modal.style.display = 'none';
            }

            btnAdd && btnAdd.addEventListener('click', () => openModal('add'));
            modalClose && modalClose.addEventListener('click', closeModal);
            modalCancel && modalCancel.addEventListener('click', closeModal);

            // Edit buttons
            document.querySelectorAll('.editBtn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const data = {
                        id: btn.getAttribute('data-id'),
                        name: btn.getAttribute('data-name'),
                        category: btn.getAttribute('data-category'),
                        model: btn.getAttribute('data-model'),
                        serial: btn.getAttribute('data-serial'),
                        status: btn.getAttribute('data-status'),
                        location: btn.getAttribute('data-location'),
                        equipment_condition: btn.getAttribute('data-condition'),
                        purchase: btn.getAttribute('data-purchase'),
                        maint: btn.getAttribute('data-maint'),
                        image: btn.getAttribute('data-image')
                    };
                    openModal('edit', data);
                });
            });
            <?php endif; ?>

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