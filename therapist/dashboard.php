<?php
/**
 * Therapist Dashboard
 * Main dashboard for therapist users
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is a therapist
check_role('therapist');

$user_id = $_SESSION['user_id'];
$page_title = "Dashboard";

// Get statistics
$stats = [];

// Total patients
$stmt = mysqli_prepare($conn, "SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE therapist_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_patients'] = mysqli_fetch_assoc($result)['total'];

// Upcoming appointments
$today = date('Y-m-d');
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE therapist_id = ? AND appointment_date >= ? AND status = 'scheduled'");
mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['upcoming_appointments'] = mysqli_fetch_assoc($result)['total'];

// Completed sessions
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE therapist_id = ? AND status = 'completed'");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['completed_sessions'] = mysqli_fetch_assoc($result)['total'];

// Unread messages
$stats['unread_messages'] = get_unread_count($user_id);

// Get today's appointments
$stmt = mysqli_prepare($conn, "
    SELECT a.*, u.name as patient_name
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.therapist_id = ? AND a.appointment_date = ? AND a.status = 'scheduled'
    ORDER BY a.appointment_time ASC
");
mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
mysqli_stmt_execute($stmt);
$today_appointments = mysqli_stmt_get_result($stmt);

// Get upcoming appointments (next 7 days)
$next_week = date('Y-m-d', strtotime('+7 days'));
$stmt = mysqli_prepare($conn, "
    SELECT a.*, u.name as patient_name
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.therapist_id = ? AND a.appointment_date > ? AND a.appointment_date <= ? AND a.status = 'scheduled'
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "iss", $user_id, $today, $next_week);
mysqli_stmt_execute($stmt);
$upcoming_appointments = mysqli_stmt_get_result($stmt);

// Get recent patients
$stmt = mysqli_prepare($conn, "
    SELECT DISTINCT u.id, u.name, u.email, 
           (SELECT COUNT(*) FROM appointments WHERE patient_id = u.id AND therapist_id = ? AND status = 'completed') as session_count,
           (SELECT MAX(appointment_date) FROM appointments WHERE patient_id = u.id AND therapist_id = ?) as last_session
    FROM users u
    JOIN appointments a ON u.id = a.patient_id
    WHERE a.therapist_id = ?
    GROUP BY u.id
    ORDER BY last_session DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "iii", $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt);
$recent_patients = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>

<style>
    .dashboard-grid {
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

    .stat-icon {
        width: 50px;
        height: 50px;
        background: #f5f5f5;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 1rem;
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

    .content-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .section-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 1.5rem;
    }

    .appointment-list {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 1.5rem;
    }

    .appointment-item {
        padding: 1rem;
        border-left: 3px solid #1a1a1a;
        background: #f9fafb;
        border-radius: 6px;
        margin-bottom: 1rem;
        transition: all 0.3s;
    }

    .appointment-item:hover {
        background: #f3f4f6;
    }

    .appointment-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 0.5rem;
    }

    .patient-name {
        font-weight: 600;
        color: #1a1a1a;
        font-size: 1rem;
    }

    .appointment-time {
        color: #666;
        font-size: 0.9rem;
    }

    .appointment-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .btn-sm {
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-size: 0.85rem;
        text-decoration: none;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
    }

    .btn-join {
        background: #1a1a1a;
        color: #fff;
    }

    .btn-join:hover {
        background: #333;
    }

    .btn-message {
        background: transparent;
        color: #1a1a1a;
        border: 1px solid #e0e0e0;
    }

    .btn-message:hover {
        border-color: #1a1a1a;
    }

    .patient-list {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 1.5rem;
    }

    .patient-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
        margin-bottom: 1rem;
        transition: all 0.3s;
        text-decoration: none;
        color: inherit;
    }

    .patient-item:hover {
        background: #f3f4f6;
        transform: translateX(5px);
    }

    .patient-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        flex-shrink: 0;
    }

    .patient-info {
        flex: 1;
    }

    .patient-info-name {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .patient-info-meta {
        color: #666;
        font-size: 0.85rem;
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
        .content-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">Welcome back, Dr. <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
    <p style="color: #666; margin-bottom: 2rem;">Here's your practice overview for today</p>

    <!-- Statistics -->
    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-number"><?php echo $stats['total_patients']; ?></div>
            <div class="stat-label">Total Patients</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-number"><?php echo $stats['upcoming_appointments']; ?></div>
            <div class="stat-label">Upcoming Sessions</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✓</div>
            <div class="stat-number"><?php echo $stats['completed_sessions']; ?></div>
            <div class="stat-label">Completed Sessions</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💬</div>
            <div class="stat-number"><?php echo $stats['unread_messages']; ?></div>
            <div class="stat-label">Unread Messages</div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="patients.php" class="action-card">
            <div class="action-icon">👥</div>
            <div class="action-title">My Patients</div>
            <div class="action-desc">View patient list</div>
        </a>
        <a href="../shared/appointments.php" class="action-card">
            <div class="action-icon">📅</div>
            <div class="action-title">All Appointments</div>
            <div class="action-desc">Manage schedule</div>
        </a>
        <a href="../shared/messages.php" class="action-card">
            <div class="action-icon">💬</div>
            <div class="action-title">Messages</div>
            <div class="action-desc">Chat with patients</div>
        </a>
    </div>

    <div class="content-grid">
        <!-- Today's Appointments -->
        <div>
            <h2 class="section-title">Today's Schedule</h2>
            <div class="appointment-list">
                <?php if (mysqli_num_rows($today_appointments) > 0): ?>
                    <?php while ($appointment = mysqli_fetch_assoc($today_appointments)): ?>
                        <div class="appointment-item">
                            <div class="appointment-header">
                                <div>
                                    <div class="patient-name"><?php echo htmlspecialchars($appointment['patient_name']); ?></div>
                                    <div class="appointment-time">
                                        🕐 <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?> • 
                                        <span class="badge badge-info"><?php echo ucfirst($appointment['type']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php if (!empty($appointment['notes'])): ?>
                                <div style="color: #666; font-size: 0.9rem; margin-top: 0.5rem;">
                                    📝 <?php echo htmlspecialchars($appointment['notes']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="appointment-actions">
                                <a href="../shared/video-call.php?appointment=<?php echo $appointment['id']; ?>" class="btn-sm btn-join">Start Session</a>
                                <a href="../shared/messages.php?user=<?php echo $appointment['patient_id']; ?>" class="btn-sm btn-message">Message</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📅</div>
                        <div class="empty-state-text">No sessions scheduled for today</div>
                        <div class="empty-state-subtext">Enjoy your day off!</div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Upcoming This Week -->
            <h2 class="section-title" style="margin-top: 2rem;">Upcoming This Week</h2>
            <div class="appointment-list">
                <?php if (mysqli_num_rows($upcoming_appointments) > 0): ?>
                    <?php while ($appointment = mysqli_fetch_assoc($upcoming_appointments)): ?>
                        <div class="appointment-item">
                            <div class="appointment-header">
                                <div>
                                    <div class="patient-name"><?php echo htmlspecialchars($appointment['patient_name']); ?></div>
                                    <div class="appointment-time">
                                        📅 <?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?> at 
                                        <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                    </div>
                                </div>
                                <span class="badge badge-info"><?php echo ucfirst($appointment['type']); ?></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📅</div>
                        <div class="empty-state-text">No upcoming sessions this week</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Patients -->
        <div>
            <h2 class="section-title">Recent Patients</h2>
            <div class="patient-list">
                <?php if (mysqli_num_rows($recent_patients) > 0): ?>
                    <?php while ($patient = mysqli_fetch_assoc($recent_patients)): ?>
                        <a href="../shared/messages.php?user=<?php echo $patient['id']; ?>" class="patient-item">
                            <div class="patient-avatar">
                                <?php echo strtoupper(substr($patient['name'], 0, 1)); ?>
                            </div>
                            <div class="patient-info">
                                <div class="patient-info-name"><?php echo htmlspecialchars($patient['name']); ?></div>
                                <div class="patient-info-meta">
                                    <?php echo $patient['session_count']; ?> sessions • 
                                    Last: <?php echo $patient['last_session'] ? date('M d', strtotime($patient['last_session'])) : 'N/A'; ?>
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                    <a href="patients.php" style="display: block; text-align: center; padding: 1rem; color: #1a1a1a; text-decoration: none; font-weight: 500;">
                        View All Patients →
                    </a>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👥</div>
                        <div class="empty-state-text">No patients yet</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>