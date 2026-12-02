<?php
/**
 * Admin User Management
 * Approve, suspend, and manage all users
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
check_role('admin');

$user_id = $_SESSION['user_id'];
$page_title = "Manage Users";

$success = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $target_user_id = intval($_POST['user_id']);
    
    if ($_POST['action'] === 'approve') {
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = 'active' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $target_user_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "User approved successfully";
        }
        mysqli_stmt_close($stmt);
    }
    
    if ($_POST['action'] === 'suspend') {
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = 'suspended' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $target_user_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "User suspended successfully";
        }
        mysqli_stmt_close($stmt);
    }
    
    if ($_POST['action'] === 'activate') {
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = 'active' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $target_user_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "User activated successfully";
        }
        mysqli_stmt_close($stmt);
    }
    
    if ($_POST['action'] === 'delete') {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "ii", $target_user_id, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "User deleted successfully";
        }
        mysqli_stmt_close($stmt);
    }
}

// Get filters
$filter = isset($_GET['filter']) ? sanitize_input($_GET['filter']) : 'all';
$role_filter = isset($_GET['role']) ? sanitize_input($_GET['role']) : 'all';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query
$query = "
    SELECT u.*, 
           CASE WHEN u.role = 'therapist' THEN t.specialization ELSE NULL END as specialization,
           CASE WHEN u.role = 'therapist' THEN t.license_number ELSE NULL END as license_number,
           (SELECT COUNT(*) FROM appointments WHERE patient_id = u.id OR therapist_id = u.id) as appointment_count
    FROM users u
    LEFT JOIN therapists t ON u.id = t.user_id
    WHERE 1=1
";

$params = [];
$types = '';

// Filter by status
if ($filter === 'pending') {
    $query .= " AND u.status = 'pending'";
} elseif ($filter === 'active') {
    $query .= " AND u.status = 'active'";
} elseif ($filter === 'suspended') {
    $query .= " AND u.status = 'suspended'";
}

// Filter by role
if ($role_filter !== 'all') {
    $query .= " AND u.role = ?";
    $params[] = $role_filter;
    $types .= 's';
}

// Search
if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$query .= " ORDER BY u.created_at DESC";

// Execute query
$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$users = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .filters-section {
        background: #fff;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 2rem;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: 1fr auto auto;
        gap: 1rem;
        align-items: center;
    }

    .filter-tabs {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .filter-tab {
        padding: 0.5rem 1rem;
        border-radius: 6px;
        border: 1px solid #e0e0e0;
        background: transparent;
        color: #666;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
    }

    .filter-tab:hover {
        border-color: #1a1a1a;
        color: #1a1a1a;
    }

    .filter-tab.active {
        background: #1a1a1a;
        color: #fff;
        border-color: #1a1a1a;
    }

    .users-table {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        overflow: hidden;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table th {
        background: #f9fafb;
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        color: #1a1a1a;
        font-size: 0.9rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .table td {
        padding: 1rem;
        border-bottom: 1px solid #f0f0f0;
        font-size: 0.9rem;
    }

    .table tr:hover {
        background: #f9fafb;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        flex-shrink: 0;
    }

    .user-details {
        flex: 1;
    }

    .user-name {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .user-email {
        color: #666;
        font-size: 0.85rem;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .btn-small {
        padding: 0.5rem 1rem;
        font-size: 0.85rem;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-approve {
        background: #10b981;
        color: #fff;
    }

    .btn-approve:hover {
        background: #059669;
    }

    .btn-suspend {
        background: #ef4444;
        color: #fff;
    }

    .btn-suspend:hover {
        background: #dc2626;
    }

    .btn-activate {
        background: #3b82f6;
        color: #fff;
    }

    .btn-activate:hover {
        background: #2563eb;
    }

    .btn-delete {
        background: #6b7280;
        color: #fff;
    }

    .btn-delete:hover {
        background: #4b5563;
    }

    @media (max-width: 968px) {
        .filters-grid {
            grid-template-columns: 1fr;
        }

        .users-table {
            overflow-x: auto;
        }

        .table {
            min-width: 800px;
        }
    }
</style>

<div class="container">
    <div class="page-header">
        <div>
            <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">User Management</h1>
            <p style="color: #666;">Manage all platform users</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="filters-section">
        <div class="filter-tabs">
            <a href="?filter=all&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All Users</a>
            <a href="?filter=pending&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="?filter=active&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'active' ? 'active' : ''; ?>">Active</a>
            <a href="?filter=suspended&role=<?php echo $role_filter; ?>&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'suspended' ? 'active' : ''; ?>">Suspended</a>
        </div>

        <form method="GET" class="filters-grid">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <input type="text" name="search" class="form-input" placeholder="Search by name or email..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <select name="role" class="form-select" onchange="this.form.submit()">
                <option value="all" <?php echo $role_filter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                <option value="patient" <?php echo $role_filter === 'patient' ? 'selected' : ''; ?>>Patients</option>
                <option value="therapist" <?php echo $role_filter === 'therapist' ? 'selected' : ''; ?>>Therapists</option>
                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admins</option>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>

    <!-- Users Table -->
    <div class="users-table">
        <table class="table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Appointments</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($users) > 0): ?>
                    <?php while ($user = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                    </div>
                                    <div class="user-details">
                                        <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                        <?php if ($user['role'] === 'therapist' && $user['specialization']): ?>
                                            <div class="user-email"><?php echo htmlspecialchars($user['specialization']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo ucfirst($user['role']); ?></span>
                                <?php if ($user['role'] === 'therapist' && $user['license_number']): ?>
                                    <div style="font-size: 0.8rem; color: #666; margin-top: 0.25rem;">
                                        <?php echo htmlspecialchars($user['license_number']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $user['status'] === 'active' ? 'success' : 
                                        ($user['status'] === 'pending' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td style="color: #666;">
                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </td>
                            <td style="color: #666;">
                                <?php echo $user['appointment_count']; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($user['status'] === 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-small btn-approve">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($user['status'] === 'active'): ?>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to suspend this user?')">
                                            <input type="hidden" name="action" value="suspend">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-small btn-suspend">Suspend</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($user['status'] === 'suspended'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-small btn-activate">Activate</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($user['id'] != $user_id): ?>
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn-small btn-delete">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem; color: #666;">
                            <div style="font-size: 3rem; margin-bottom: 1rem;">👥</div>
                            <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">No users found</div>
                            <div style="font-size: 0.9rem;">Try adjusting your filters</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 2rem; text-align: center; color: #666; font-size: 0.9rem;">
        Showing <?php echo mysqli_num_rows($users); ?> user(s)
    </div>
</div>

<?php include '../includes/footer.php'; ?>