<?php
/**
 * Appointments Page
 * Manage appointments for both patients and therapists
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in
if (!is_logged_in()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$page_title = "Appointments";

// Handle appointment status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'cancel' && isset($_POST['appointment_id'])) {
        $appointment_id = intval($_POST['appointment_id']);
        
        // Verify user owns this appointment
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM appointments WHERE id = ? AND (patient_id = ? OR therapist_id = ?)");
        mysqli_stmt_bind_param($check_stmt, "iii", $appointment_id, $user_id, $user_id);
        mysqli_stmt_execute($check_stmt);
        
        if (mysqli_stmt_get_result($check_stmt)->num_rows > 0) {
            $update_stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'cancelled' WHERE id = ?");
            mysqli_stmt_bind_param($update_stmt, "i", $appointment_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
            
            header("Location: appointments.php?success=cancelled");
            exit();
        }
        mysqli_stmt_close($check_stmt);
    }
    
    if ($_POST['action'] === 'complete' && isset($_POST['appointment_id']) && $role === 'therapist') {
        $appointment_id = intval($_POST['appointment_id']);
        
        $stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'completed' WHERE id = ? AND therapist_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $appointment_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Update therapist's total sessions
        $stmt2 = mysqli_prepare($conn, "UPDATE therapists SET total_sessions = total_sessions + 1 WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt2, "i", $user_id);
        mysqli_stmt_execute($stmt2);
        mysqli_stmt_close($stmt2);
        
        header("Location: appointments.php?success=completed");
        exit();
    }
}

// Get filter
$filter = isset($_GET['filter']) ? sanitize_input($_GET['filter']) : 'all';
$today = date('Y-m-d');

// Build query based on role and filter
if ($role === 'patient') {
    $query = "
        SELECT a.*, u.name as therapist_name, t.specialization, t.hourly_rate
        FROM appointments a
        JOIN users u ON a.therapist_id = u.id
        JOIN therapists t ON u.id = t.user_id
        WHERE a.patient_id = ?
    ";
} else {
    $query = "
        SELECT a.*, u.name as patient_name, u.email as patient_email
        FROM appointments a
        JOIN users u ON a.patient_id = u.id
        WHERE a.therapist_id = ?
    ";
}

// Add filter conditions
switch ($filter) {
    case 'upcoming':
        $query .= " AND a.appointment_date >= '$today' AND a.status = 'scheduled'";
        break;
    case 'past':
        $query .= " AND (a.appointment_date < '$today' OR a.status IN ('completed', 'cancelled'))";
        break;
    case 'completed':
        $query .= " AND a.status = 'completed'";
        break;
    case 'cancelled':
        $query .= " AND a.status = 'cancelled'";
        break;
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$appointments = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .page-actions {
        display: flex;
        gap: 1rem;
    }

    .filter-tabs {
        display: flex;
        gap: 0.5rem;
        background: #fff;
        padding: 0.5rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 2rem;
    }

    .filter-tab {
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #666;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
    }

    .filter-tab:hover {
        background: #f5f5f5;
        color: #1a1a1a;
    }

    .filter-tab.active {
        background: #1a1a1a;
        color: #fff;
    }

    .appointments-grid {
        display: grid;
        gap: 1.5rem;
    }

    .appointment-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 1.5rem;
        transition: all 0.3s;
    }

    .appointment-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .appointment-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #f0f0f0;
    }

    .appointment-user {
        display: flex;
        gap: 1rem;
        align-items: center;
    }

    .appointment-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1.1rem;
    }

    .appointment-user-info h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .appointment-user-info p {
        color: #666;
        font-size: 0.9rem;
    }

    .appointment-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .detail-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
    }

    .detail-icon {
        font-size: 1.5rem;
    }

    .detail-content {
        flex: 1;
    }

    .detail-label {
        font-size: 0.8rem;
        color: #666;
        margin-bottom: 0.25rem;
    }

    .detail-value {
        font-weight: 600;
        color: #1a1a1a;
    }

    .appointment-notes {
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
        margin-bottom: 1rem;
    }

    .notes-label {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #1a1a1a;
    }

    .notes-text {
        color: #666;
        line-height: 1.6;
    }

    .appointment-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .appointment-actions .btn {
        flex: 1;
        min-width: 150px;
        text-align: center;
    }

    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .filter-tabs {
            overflow-x: auto;
            flex-wrap: nowrap;
        }

        .appointment-details {
            grid-template-columns: 1fr;
        }

        .appointment-actions {
            flex-direction: column;
        }

        .appointment-actions .btn {
            width: 100%;
        }
    }
</style>

<div class="container">
    <div class="page-header">
        <div>
            <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">My Appointments</h1>
            <p style="color: #666;">Manage your therapy sessions</p>
        </div>
        <?php if ($role === 'patient'): ?>
            <a href="../patient/find-therapists.php" class="btn btn-primary">Book New Session</a>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php 
            if ($_GET['success'] === 'cancelled') {
                echo 'Appointment cancelled successfully';
            } elseif ($_GET['success'] === 'completed') {
                echo 'Appointment marked as completed';
            }
            ?>
        </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
        <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
        <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
        <a href="?filter=past" class="filter-tab <?php echo $filter === 'past' ? 'active' : ''; ?>">Past</a>
        <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed</a>
        <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
    </div>

    <!-- Appointments Grid -->
    <div class="appointments-grid">
        <?php if (mysqli_num_rows($appointments) > 0): ?>
            <?php while ($appointment = mysqli_fetch_assoc($appointments)): ?>
                <?php
                $is_upcoming = strtotime($appointment['appointment_date']) >= strtotime($today) && $appointment['status'] === 'scheduled';
                $other_user = $role === 'patient' ? $appointment['therapist_name'] : $appointment['patient_name'];
                ?>
                <div class="appointment-card">
                    <div class="appointment-header">
                        <div class="appointment-user">
                            <div class="appointment-avatar">
                                <?php echo strtoupper(substr($other_user, 0, 1)); ?>
                            </div>
                            <div class="appointment-user-info">
                                <h3><?php echo htmlspecialchars($other_user); ?></h3>
                                <?php if ($role === 'patient'): ?>
                                    <p><?php echo htmlspecialchars($appointment['specialization']); ?></p>
                                <?php else: ?>
                                    <p><?php echo htmlspecialchars($appointment['patient_email']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="badge badge-<?php 
                            echo $appointment['status'] === 'scheduled' ? 'info' : 
                                ($appointment['status'] === 'completed' ? 'success' : 
                                ($appointment['status'] === 'cancelled' ? 'danger' : 'warning')); 
                        ?>">
                            <?php echo ucfirst($appointment['status']); ?>
                        </span>
                    </div>

                    <div class="appointment-details">
                        <div class="detail-item">
                            <div class="detail-icon">📅</div>
                            <div class="detail-content">
                                <div class="detail-label">Date</div>
                                <div class="detail-value"><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></div>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-icon">🕐</div>
                            <div class="detail-content">
                                <div class="detail-label">Time</div>
                                <div class="detail-value"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-icon">
                                <?php 
                                echo $appointment['type'] === 'video' ? '🎥' : 
                                    ($appointment['type'] === 'audio' ? '🎙️' : '💬'); 
                                ?>
                            </div>
                            <div class="detail-content">
                                <div class="detail-label">Session Type</div>
                                <div class="detail-value"><?php echo ucfirst($appointment['type']); ?> Call</div>
                            </div>
                        </div>

                        <?php if ($role === 'patient'): ?>
                            <div class="detail-item">
                                <div class="detail-icon">💰</div>
                                <div class="detail-content">
                                    <div class="detail-label">Cost</div>
                                    <div class="detail-value">$<?php echo number_format($appointment['hourly_rate'], 2); ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($appointment['notes'])): ?>
                        <div class="appointment-notes">
                            <div class="notes-label">📝 Session Notes</div>
                            <div class="notes-text"><?php echo htmlspecialchars($appointment['notes']); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="appointment-actions">
                        <?php if ($is_upcoming): ?>
                            <a href="video-call.php?appointment=<?php echo $appointment['id']; ?>" class="btn btn-primary">
                                <?php echo $appointment['type'] === 'video' ? '🎥' : '🎙️'; ?> Join Session
                            </a>
                            <a href="messages.php?user=<?php echo $role === 'patient' ? $appointment['therapist_id'] : $appointment['patient_id']; ?>" class="btn btn-secondary">
                                💬 Message
                            </a>
                            <form method="POST" style="display: inline; flex: 1;" onsubmit="return confirm('Are you sure you want to cancel this appointment?')">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                <button type="submit" class="btn btn-secondary" style="width: 100%; border-color: #fecaca; color: #991b1b;">Cancel</button>
                            </form>
                        <?php elseif ($appointment['status'] === 'scheduled' && $role === 'therapist'): ?>
                            <form method="POST" style="display: inline; flex: 1;">
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                <button type="submit" class="btn btn-primary" style="width: 100%;">Mark as Completed</button>
                            </form>
                            <form method="POST" style="display: inline; flex: 1;" onsubmit="return confirm('Are you sure you want to cancel?')">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                <button type="submit" class="btn btn-secondary" style="width: 100%;">Cancel</button>
                            </form>
                        <?php else: ?>
                            <a href="messages.php?user=<?php echo $role === 'patient' ? $appointment['therapist_id'] : $appointment['patient_id']; ?>" class="btn btn-secondary">
                                💬 Message
                            </a>
                            <?php if ($role === 'patient' && $appointment['status'] === 'completed'): ?>
                                <button class="btn btn-secondary" onclick="alert('Rating system coming soon!')">
                                    ⭐ Rate Session
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state" style="background: #fff; padding: 3rem; border-radius: 12px; text-align: center;">
                <div class="empty-state-icon">📅</div>
                <div class="empty-state-text">No appointments found</div>
                <div class="empty-state-subtext">
                    <?php if ($role === 'patient'): ?>
                        <a href="../patient/find-therapists.php" style="color: #1a1a1a; font-weight: 500;">Book your first session</a>
                    <?php else: ?>
                        Your appointments will appear here
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>