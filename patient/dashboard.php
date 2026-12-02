<?php
/**
 * Patient Dashboard
 * Main dashboard for patient users
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is a patient
check_role('patient');

$user_id = $_SESSION['user_id'];
$page_title = "Dashboard";

// Get statistics
$stats = [];

// Total appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_appointments'] = mysqli_fetch_assoc($result)['total'];

// Upcoming appointments
$today = date('Y-m-d');
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ? AND appointment_date >= ? AND status = 'scheduled'");
mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['upcoming_appointments'] = mysqli_fetch_assoc($result)['total'];

// Completed sessions
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ? AND status = 'completed'");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['completed_sessions'] = mysqli_fetch_assoc($result)['total'];

// Unread messages
$stats['unread_messages'] = get_unread_count($user_id);

// Get upcoming appointments
$stmt = mysqli_prepare($conn, "
    SELECT a.*, u.name as therapist_name, t.specialization 
    FROM appointments a
    JOIN users u ON a.therapist_id = u.id
    JOIN therapists t ON u.id = t.user_id
    WHERE a.patient_id = ? AND a.appointment_date >= ? AND a.status = 'scheduled'
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
mysqli_stmt_execute($stmt);
$upcoming_appointments = mysqli_stmt_get_result($stmt);

// Get recent messages
$stmt = mysqli_prepare($conn, "
    SELECT m.*, u.name as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.receiver_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$recent_messages = mysqli_stmt_get_result($stmt);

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

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .section-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1a1a1a;
    }

    .view-all-link {
        color: #1a1a1a;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .view-all-link:hover {
        text-decoration: underline;
    }

    .appointment-card {
        background: #fff;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 1rem;
        transition: all 0.3s;
    }

    .appointment-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .appointment-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 1rem;
    }

    .therapist-info h3 {
        font-size: 1.1rem;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .therapist-info p {
        color: #666;
        font-size: 0.9rem;
    }

    .appointment-time {
        display: flex;
        gap: 1rem;
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }

    .appointment-time span {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .appointment-actions {
        display: flex;
        gap: 0.75rem;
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

    .message-card {
        background: #fff;
        padding: 1rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 1rem;
        display: flex;
        gap: 1rem;
        align-items: start;
        transition: all 0.3s;
        text-decoration: none;
        color: inherit;
    }

    .message-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .message-avatar {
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

    .message-content {
        flex: 1;
    }

    .message-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.25rem;
    }

    .message-sender {
        font-weight: 600;
        color: #1a1a1a;
    }

    .message-time {
        color: #999;
        font-size: 0.85rem;
    }

    .message-text {
        color: #666;
        font-size: 0.9rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .message-card.unread {
        background: #f9fafb;
        border-left: 3px solid #1a1a1a;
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
</style>

<div class="container">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
    <p style="color: #666; margin-bottom: 2rem;">Here's what's happening with your therapy journey</p>

    <!-- Statistics -->
    <div class="dashboard-grid">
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
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-number"><?php echo $stats['total_appointments']; ?></div>
            <div class="stat-label">Total Appointments</div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="find-therapists.php" class="action-card">
            <div class="action-icon">🔍</div>
            <div class="action-title">Find Therapist</div>
            <div class="action-desc">Browse available therapists</div>
        </a>
        <a href="../shared/appointments.php" class="action-card">
            <div class="action-icon">📅</div>
            <div class="action-title">My Appointments</div>
            <div class="action-desc">View all sessions</div>
        </a>
        <a href="../shared/messages.php" class="action-card">
            <div class="action-icon">💬</div>
            <div class="action-title">Messages</div>
            <div class="action-desc">Chat with therapists</div>
        </a>
    </div>

    <!-- Upcoming Appointments -->
    <div class="section-header">
        <h2 class="section-title">Upcoming Sessions</h2>
        <a href="../shared/appointments.php" class="view-all-link">View All →</a>
    </div>

    <?php if (mysqli_num_rows($upcoming_appointments) > 0): ?>
        <?php while ($appointment = mysqli_fetch_assoc($upcoming_appointments)): ?>
            <div class="appointment-card">
                <div class="appointment-header">
                    <div class="therapist-info">
                        <h3><?php echo htmlspecialchars($appointment['therapist_name']); ?></h3>
                        <p><?php echo htmlspecialchars($appointment['specialization']); ?></p>
                    </div>
                    <span class="badge badge-info"><?php echo ucfirst($appointment['type']); ?></span>
                </div>
                <div class="appointment-time">
                    <span>📅 <?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></span>
                    <span>🕐 <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span>
                </div>
                <div class="appointment-actions">
                    <a href="../shared/video-call.php?appointment=<?php echo $appointment['id']; ?>" class="btn-sm btn-join">Join Session</a>
                    <a href="../shared/messages.php?user=<?php echo $appointment['therapist_id']; ?>" class="btn-sm btn-message">Message</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📅</div>
            <div class="empty-state-text">No upcoming sessions</div>
            <div class="empty-state-subtext">Book your first session with a therapist</div>
        </div>
    <?php endif; ?>

    <!-- Recent Messages -->
    <div class="section-header" style="margin-top: 2rem;">
        <h2 class="section-title">Recent Messages</h2>
        <a href="../shared/messages.php" class="view-all-link">View All →</a>
    </div>

    <?php if (mysqli_num_rows($recent_messages) > 0): ?>
        <?php while ($message = mysqli_fetch_assoc($recent_messages)): ?>
            <a href="../shared/messages.php?user=<?php echo $message['sender_id']; ?>" class="message-card <?php echo $message['read_status'] == 0 ? 'unread' : ''; ?>">
                <div class="message-avatar">
                    <?php echo strtoupper(substr($message['sender_name'], 0, 1)); ?>
                </div>
                <div class="message-content">
                    <div class="message-header">
                        <span class="message-sender"><?php echo htmlspecialchars($message['sender_name']); ?></span>
                        <span class="message-time"><?php echo time_ago($message['created_at']); ?></span>
                    </div>
                    <div class="message-text"><?php echo !empty($message['is_voice']) ? '🎤 Voice message' : htmlspecialchars($message['message']); ?></div>
                </div>
            </a>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">💬</div>
            <div class="empty-state-text">No messages yet</div>
            <div class="empty-state-subtext">Start a conversation with your therapist</div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>