<?php
/**
 * Therapist Patients Page
 * View and manage patient list
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is a therapist
check_role('therapist');

$user_id = $_SESSION['user_id'];
$page_title = "My Patients";

// Get search filter
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query
$query = "
    SELECT DISTINCT u.id, u.name, u.email, u.phone,
           (SELECT COUNT(*) FROM appointments WHERE patient_id = u.id AND therapist_id = ? AND status = 'completed') as completed_sessions,
           (SELECT COUNT(*) FROM appointments WHERE patient_id = u.id AND therapist_id = ? AND status = 'scheduled') as upcoming_sessions,
           (SELECT MAX(appointment_date) FROM appointments WHERE patient_id = u.id AND therapist_id = ?) as last_session,
           (SELECT MIN(appointment_date) FROM appointments WHERE patient_id = u.id AND therapist_id = ?) as first_session
    FROM users u
    JOIN appointments a ON u.id = a.patient_id
    WHERE a.therapist_id = ?
";

$params = [$user_id, $user_id, $user_id, $user_id, $user_id];
$types = 'iiiii';

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$query .= " GROUP BY u.id ORDER BY last_session DESC";

// Execute query
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$patients = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>

<style>
    .search-section {
        background: #fff;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 2rem;
    }

    .search-form {
        display: flex;
        gap: 1rem;
    }

    .search-input {
        flex: 1;
        padding: 0.75rem 1rem;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 0.95rem;
    }

    .search-input:focus {
        outline: none;
        border-color: #1a1a1a;
    }

    .patients-grid {
        display: grid;
        gap: 1.5rem;
    }

    .patient-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        padding: 1.5rem;
        transition: all 0.3s;
    }

    .patient-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .patient-header {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
        align-items: start;
    }

    .patient-avatar {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        font-weight: 600;
        flex-shrink: 0;
    }

    .patient-main-info {
        flex: 1;
    }

    .patient-name {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.5rem;
    }

    .patient-contact {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        color: #666;
        font-size: 0.9rem;
    }

    .contact-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .patient-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
        margin-bottom: 1rem;
    }

    .stat-box {
        text-align: center;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .stat-label {
        color: #666;
        font-size: 0.85rem;
    }

    .patient-timeline {
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
        margin-bottom: 1rem;
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
    }

    .timeline-item {
        text-align: center;
    }

    .timeline-label {
        color: #666;
        margin-bottom: 0.25rem;
    }

    .timeline-value {
        color: #1a1a1a;
        font-weight: 500;
    }

    .patient-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 0.75rem 1.5rem;
        border-radius: 6px;
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
        font-weight: 500;
    }

    .btn-primary-action {
        background: #1a1a1a;
        color: #fff;
    }

    .btn-primary-action:hover {
        background: #333;
    }

    .btn-secondary-action {
        background: transparent;
        color: #1a1a1a;
        border: 1px solid #e0e0e0;
    }

    .btn-secondary-action:hover {
        border-color: #1a1a1a;
    }

    .results-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .results-count {
        color: #666;
        font-size: 0.95rem;
    }

    @media (max-width: 768px) {
        .patient-header {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .patient-stats {
            grid-template-columns: 1fr 1fr;
        }

        .patient-timeline {
            flex-direction: column;
            gap: 1rem;
        }

        .patient-actions {
            flex-direction: column;
        }

        .btn-action {
            width: 100%;
            text-align: center;
        }
    }
</style>

<div class="container">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">My Patients</h1>
    <p style="color: #666; margin-bottom: 2rem;">Manage your patient relationships and track their progress</p>

    <!-- Search Section -->
    <div class="search-section">
        <form method="GET" action="" class="search-form">
            <input type="text" name="search" class="search-input" placeholder="Search patients by name or email..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>

    <div class="results-header">
        <div class="results-count">
            <?php echo mysqli_num_rows($patients); ?> patient(s) found
        </div>
    </div>

    <!-- Patients Grid -->
    <div class="patients-grid">
        <?php if (mysqli_num_rows($patients) > 0): ?>
            <?php while ($patient = mysqli_fetch_assoc($patients)): ?>
                <div class="patient-card">
                    <div class="patient-header">
                        <div class="patient-avatar">
                            <?php echo strtoupper(substr($patient['name'], 0, 1)); ?>
                        </div>
                        <div class="patient-main-info">
                            <div class="patient-name"><?php echo htmlspecialchars($patient['name']); ?></div>
                            <div class="patient-contact">
                                <div class="contact-item">
                                    <span>📧</span>
                                    <span><?php echo htmlspecialchars($patient['email']); ?></span>
                                </div>
                                <?php if (!empty($patient['phone'])): ?>
                                    <div class="contact-item">
                                        <span>📱</span>
                                        <span><?php echo htmlspecialchars($patient['phone']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Patient Stats -->
                    <div class="patient-stats">
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $patient['completed_sessions']; ?></div>
                            <div class="stat-label">Completed Sessions</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $patient['upcoming_sessions']; ?></div>
                            <div class="stat-label">Upcoming Sessions</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $patient['completed_sessions'] + $patient['upcoming_sessions']; ?></div>
                            <div class="stat-label">Total Sessions</div>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <div class="patient-timeline">
                        <div class="timeline-item">
                            <div class="timeline-label">First Session</div>
                            <div class="timeline-value">
                                <?php echo $patient['first_session'] ? date('M d, Y', strtotime($patient['first_session'])) : 'N/A'; ?>
                            </div>
                        </div>
                        <div class="timeline-item">
                            <div class="timeline-label">Last Session</div>
                            <div class="timeline-value">
                                <?php echo $patient['last_session'] ? date('M d, Y', strtotime($patient['last_session'])) : 'N/A'; ?>
                            </div>
                        </div>
                        <div class="timeline-item">
                            <div class="timeline-label">Duration</div>
                            <div class="timeline-value">
                                <?php 
                                if ($patient['first_session'] && $patient['last_session']) {
                                    $days = round((strtotime($patient['last_session']) - strtotime($patient['first_session'])) / (60 * 60 * 24));
                                    echo $days . ' days';
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="patient-actions">
                        <a href="../shared/messages.php?user=<?php echo $patient['id']; ?>" class="btn-action btn-primary-action">
                            💬 Message
                        </a>
                        <a href="../shared/appointments.php?patient=<?php echo $patient['id']; ?>" class="btn-action btn-secondary-action">
                            📅 View Sessions
                        </a>
                        <button class="btn-action btn-secondary-action" onclick="viewNotes(<?php echo $patient['id']; ?>, '<?php echo htmlspecialchars($patient['name']); ?>')">
                            📝 Notes
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state" style="background: #fff; padding: 3rem; border-radius: 12px;">
                <div class="empty-state-icon">👥</div>
                <div class="empty-state-text">No patients found</div>
                <div class="empty-state-subtext">
                    <?php if (!empty($search)): ?>
                        Try adjusting your search criteria
                    <?php else: ?>
                        Your patients will appear here once they book appointments
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function viewNotes(patientId, patientName) {
        // In a real application, this would open a modal or navigate to a notes page
        alert('Patient Notes for ' + patientName + '\n\nThis feature would display session notes, progress tracking, and treatment plans.\n\n(This is a demo - full implementation would include a notes management system)');
    }

    // Optional: Add quick actions to patient cards
    document.addEventListener('DOMContentLoaded', function() {
        const patientCards = document.querySelectorAll('.patient-card');
        
        patientCards.forEach(card => {
            card.style.cursor = 'default';
        });
    });
</script>

<?php include '../includes/footer.php'; ?>