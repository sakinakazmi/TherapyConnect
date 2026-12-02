<?php
/**
 * Admin Dashboard
 * System overview and statistics
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
check_role('admin');

$user_id = $_SESSION['user_id'];
$page_title = "Admin Dashboard";

// Get system statistics
$stats = [];

// Total users by role
$result = mysqli_query($conn, "SELECT role, COUNT(*) as count FROM users GROUP BY role");
while ($row = mysqli_fetch_assoc($result)) {
    $stats[$row['role'] . '_count'] = $row['count'];
}

// Pending therapists
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'therapist' AND status = 'pending'");
$stats['pending_therapists'] = mysqli_fetch_assoc($result)['count'];

// Total appointments
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments");
$stats['total_appointments'] = mysqli_fetch_assoc($result)['count'];

// Appointments by status
$result = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM appointments GROUP BY status");
while ($row = mysqli_fetch_assoc($result)) {
    $stats['appointments_' . $row['status']] = $row['count'];
}

// Total revenue (estimate)
$result = mysqli_query($conn, "
    SELECT SUM(t.hourly_rate) as revenue 
    FROM appointments a 
    JOIN therapists t ON a.therapist_id = t.user_id 
    WHERE a.status = 'completed'
");
$stats['total_revenue'] = mysqli_fetch_assoc($result)['revenue'] ?? 0;

// Recent users
$recent_users = mysqli_query($conn, "
    SELECT u.*, 
           CASE WHEN u.role = 'therapist' THEN t.specialization ELSE NULL END as specialization
    FROM users u
    LEFT JOIN therapists t ON u.id = t.user_id
    ORDER BY u.created_at DESC
    LIMIT 10
");

// Recent appointments
$recent_appointments = mysqli_query($conn, "
    SELECT a.*, 
           p.name as patient_name, 
           t.name as therapist_name
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN users t ON a.therapist_id = t.id
    ORDER BY a.created_at DESC
    LIMIT 10
");

include '../includes/header.php';
?>

<style>
    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: #fff;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 1rem;
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        background: #f5f5f5;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }

    .stat-content {
        flex: 1;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .stat-label {
        color: #666;
        font-size: 0.9rem;
    }

    .stat-change {
        font-size: 0.85rem;
        margin-top: 0.5rem;
    }

    .stat-change.positive {
        color: #10b981;
    }

    .stat-change.negative {
        color: #ef4444;
    }

    .section-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-top: 2rem;
    }

    .section-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 1.5rem;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .section-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1a1a1a;
    }

    .view-all {
        color: #1a1a1a;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .view-all:hover {
        text-decoration: underline;
    }

    .list-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 0.5rem;
        transition: all 0.2s;
    }

    .list-item:hover {
        background: #f9fafb;
    }

    .list-item-info {
        flex: 1;
    }

    .list-item-name {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .list-item-meta {
        font-size: 0.85rem;
        color: #666;
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .action-card {
        background: #fff;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        text-align: center;
        text-decoration: none;
        transition: all 0.3s;
    }

    .action-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .action-icon {
        font-size: 2.5rem;
        margin-bottom: 0.75rem;
    }

    .action-title {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .action-desc {
        color: #666;
        font-size: 0.85rem;
    }

    @media (max-width: 968px) {
        .section-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">Admin Dashboard</h1>
    <p style="color: #666; margin-bottom: 2rem;">System overview and management</p>

    <!-- Statistics -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon">👥</div>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo $stats['patient_count'] ?? 0; ?></div>
                <div class="stat-label">Total Patients</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon">👨‍⚕️</div>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo $stats['therapist_count'] ?? 0; ?></div>
                <div class="stat-label">Active Therapists</div>
                <?php if ($stats['pending_therapists'] > 0): ?>
                    <div class="stat-change positive">
                        +<?php echo $stats['pending_therapists']; ?> pending approval
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon">📅</div>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo $stats['total_appointments']; ?></div>
                <div class="stat-label">Total Appointments</div>
                <div class="stat-change">
                    <?php echo $stats['appointments_scheduled'] ?? 0; ?> scheduled
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon">💰</div>
            </div>
            <div class="stat-content">
                <div class="stat-number">$<?php echo number_format($stats['total_revenue'], 0); ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-change positive">
                    <?php echo $stats['appointments_completed'] ?? 0; ?> completed
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="manage-users.php" class="action-card">
            <div class="action-icon">👥</div>
            <div class="action-title">Manage Users</div>
            <div class="action-desc">View all users</div>
        </a>
        <a href="manage-users.php?filter=pending" class="action-card">
            <div class="action-icon">⏳</div>
            <div class="action-title">Pending Approvals</div>
            <div class="action-desc"><?php echo $stats['pending_therapists']; ?> therapists</div>
        </a>
        <a href="../shared/appointments.php" class="action-card">
            <div class="action-icon">📅</div>
            <div class="action-title">All Appointments</div>
            <div class="action-desc">View schedule</div>
        </a>
    </div>

    <!-- Recent Activity -->
    <div class="section-grid">
        <!-- Recent Users -->
        <div class="section-card">
            <div class="section-header">
                <h2 class="section-title">Recent Users</h2>
                <a href="manage-users.php" class="view-all">View All →</a>
            </div>
            <div>
                <?php while ($user = mysqli_fetch_assoc($recent_users)): ?>
                    <div class="list-item">
                        <div class="list-item-info">
                            <div class="list-item-name"><?php echo htmlspecialchars($user['name']); ?></div>
                            <div class="list-item-meta">
                                <?php echo ucfirst($user['role']); ?> • 
                                <?php echo $user['role'] === 'therapist' ? htmlspecialchars($user['specialization']) : htmlspecialchars($user['email']); ?> •
                                <?php echo time_ago($user['created_at']); ?>
                            </div>
                        </div>
                        <span class="badge badge-<?php 
                            echo $user['status'] === 'active' ? 'success' : 
                                ($user['status'] === 'pending' ? 'warning' : 'danger'); 
                        ?>">
                            <?php echo ucfirst($user['status']); ?>
                        </span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="section-card">
            <div class="section-header">
                <h2 class="section-title">Recent Appointments</h2>
                <a href="../shared/appointments.php" class="view-all">View All →</a>
            </div>
            <div>
                <?php while ($appointment = mysqli_fetch_assoc($recent_appointments)): ?>
                    <div class="list-item">
                        <div class="list-item-info">
                            <div class="list-item-name">
                                <?php echo htmlspecialchars($appointment['patient_name']); ?> → 
                                <?php echo htmlspecialchars($appointment['therapist_name']); ?>
                            </div>
                            <div class="list-item-meta">
                                <?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?> at 
                                <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?> •
                                <?php echo ucfirst($appointment['type']); ?>
                            </div>
                        </div>
                        <span class="badge badge-<?php 
                            echo $appointment['status'] === 'scheduled' ? 'info' : 
                                ($appointment['status'] === 'completed' ? 'success' : 'danger'); 
                        ?>">
                            <?php echo ucfirst($appointment['status']); ?>
                        </span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>