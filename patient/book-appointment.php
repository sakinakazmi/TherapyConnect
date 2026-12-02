<?php

/**
 * Book Appointment Page
 * Allows patients to book therapy sessions
 */

session_start();
require_once '../config/db.php';

// Check if user is logged in and is a patient
check_role('patient');

$user_id = $_SESSION['user_id'];
$page_title = "Book Appointment";

$errors = [];
$success = '';

// Get therapist ID from URL
$therapist_id = isset($_GET['therapist']) ? intval($_GET['therapist']) : 0;

// Fetch therapist details
if ($therapist_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT u.id, u.name, u.email, t.specialization, t.bio, t.experience, 
               t.hourly_rate, t.rating, t.total_sessions
        FROM users u
        JOIN therapists t ON u.id = t.user_id
        WHERE u.id = ? AND u.role = 'therapist' AND u.status = 'active'
    ");
    mysqli_stmt_bind_param($stmt, "i", $therapist_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $therapist = mysqli_fetch_assoc($result);

    if (!$therapist) {
        header("Location: find-therapists.php");
        exit();
    }
} else {
    header("Location: find-therapists.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_date = sanitize_input($_POST['appointment_date']);
    $appointment_time = sanitize_input($_POST['appointment_time']);
    $session_type = sanitize_input($_POST['session_type']);
    $notes = sanitize_input($_POST['notes']);

    // Validation
    if (empty($appointment_date)) {
        $errors[] = "Please select a date";
    } elseif (strtotime($appointment_date) < strtotime(date('Y-m-d'))) {
        $errors[] = "Cannot book appointments in the past";
    }

    if (empty($appointment_time)) {
        $errors[] = "Please select a time";
    }

    // Check for conflicting appointments
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "
            SELECT id FROM appointments 
            WHERE therapist_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'
        ");
        mysqli_stmt_bind_param($stmt, "iss", $therapist_id, $appointment_date, $appointment_time);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "This time slot is already booked. Please choose another time.";
        }
        mysqli_stmt_close($stmt);
    }

    // Create appointment
    if (empty($errors)) {
        $session_link = generate_session_link();

        $stmt = mysqli_prepare($conn, "
            INSERT INTO appointments (patient_id, therapist_id, appointment_date, appointment_time, status, type, notes, session_link)
            VALUES (?, ?, ?, ?, 'scheduled', ?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt, "iisssss", $user_id, $therapist_id, $appointment_date, $appointment_time, $session_type, $notes, $session_link);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Appointment booked successfully! You will receive a confirmation email shortly.";

            // Send notification message to therapist
            $notification_msg = "New appointment booked for " . date('M d, Y', strtotime($appointment_date)) . " at " . date('g:i A', strtotime($appointment_time));
            $msg_stmt = mysqli_prepare($conn, "INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($msg_stmt, "iis", $user_id, $therapist_id, $notification_msg);
            mysqli_stmt_execute($msg_stmt);
            mysqli_stmt_close($msg_stmt);
        } else {
            $errors[] = "Failed to book appointment. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<style>
    .booking-container {
        max-width: 900px;
        margin: 0 auto;
    }

    .booking-grid {
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 2rem;
    }

    .therapist-summary {
        background: #fff;
        border-radius: 12px;
        padding: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        height: fit-content;
        position: sticky;
        top: 90px;
    }

    .therapist-summary-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #1a1a1a;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 600;
        margin: 0 auto 1rem;
    }

    .therapist-summary-name {
        text-align: center;
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .therapist-summary-spec {
        text-align: center;
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }

    .therapist-summary-rating {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .summary-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .summary-stat {
        text-align: center;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
    }

    .summary-stat-value {
        font-weight: 600;
        font-size: 1.1rem;
        color: #1a1a1a;
        margin-bottom: 0.25rem;
    }

    .summary-stat-label {
        color: #666;
        font-size: 0.8rem;
    }

    .price-display {
        text-align: center;
        padding: 1rem;
        background: #1a1a1a;
        color: #fff;
        border-radius: 8px;
        font-size: 1.5rem;
        font-weight: 600;
    }

    .price-label {
        font-size: 0.85rem;
        font-weight: 400;
        opacity: 0.9;
    }

    .booking-form {
        background: #fff;
        border-radius: 12px;
        padding: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .form-section {
        margin-bottom: 2rem;
    }

    .form-section-title {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 1rem;
        color: #1a1a1a;
    }

    .session-type-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .session-type-option {
        position: relative;
    }

    .session-type-option input {
        position: absolute;
        opacity: 0;
    }

    .session-type-label {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        padding: 1.5rem 1rem;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        text-align: center;
    }

    .session-type-option input:checked+.session-type-label {
        border-color: #1a1a1a;
        background: #f9fafb;
    }

    .session-type-icon {
        font-size: 2rem;
    }

    .session-type-name {
        font-weight: 500;
        color: #1a1a1a;
    }

    .time-slots {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 0.75rem;
    }

    .time-slot {
        position: relative;
    }

    .time-slot input {
        position: absolute;
        opacity: 0;
    }

    .time-slot-label {
        display: block;
        padding: 0.75rem;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 0.9rem;
    }

    .time-slot input:checked+.time-slot-label {
        background: #1a1a1a;
        color: #fff;
        border-color: #1a1a1a;
    }

    .time-slot-label:hover {
        border-color: #1a1a1a;
    }

    @media (max-width: 768px) {
        .booking-grid {
            grid-template-columns: 1fr;
        }

        .therapist-summary {
            position: relative;
            top: 0;
        }

        .session-type-grid {
            grid-template-columns: 1fr;
        }

        .time-slots {
            grid-template-columns: repeat(3, 1fr);
        }
    }
</style>

<div class="container">
    <div class="booking-container">
        <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">Book Your Session</h1>
        <p style="color: #666; margin-bottom: 2rem;">Schedule an appointment with your therapist</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
                <div style="margin-top: 1rem;">
                    <a href="../shared/appointments.php" class="btn btn-primary">View Appointments</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="booking-grid">
            <!-- Therapist Summary -->
            <div class="therapist-summary">
                <div class="therapist-summary-avatar">
                    <?php echo strtoupper(substr($therapist['name'], 0, 1)); ?>
                </div>
                <div class="therapist-summary-name"><?php echo htmlspecialchars($therapist['name']); ?></div>
                <div class="therapist-summary-spec"><?php echo htmlspecialchars($therapist['specialization']); ?></div>
                <div class="therapist-summary-rating">
                    <span style="color: #fbbf24;">⭐ <?php echo number_format($therapist['rating'], 1); ?></span>
                    <span style="color: #666;">(<?php echo $therapist['total_sessions']; ?> sessions)</span>
                </div>
                <div class="summary-stats">
                    <div class="summary-stat">
                        <div class="summary-stat-value"><?php echo $therapist['experience']; ?>+</div>
                        <div class="summary-stat-label">Years</div>
                    </div>
                    <div class="summary-stat">
                        <div class="summary-stat-value"><?php echo $therapist['total_sessions']; ?></div>
                        <div class="summary-stat-label">Sessions</div>
                    </div>
                </div>
                <div class="price-display">
                    $<?php echo number_format($therapist['hourly_rate'], 0); ?>
                    <div class="price-label">per hour</div>
                </div>
            </div>

            <!-- Booking Form -->
            <div class="booking-form">
                <form method="POST" action="" id="bookingForm">
                    <!-- Session Type -->
                    <div class="form-section">
                        <div class="form-section-title">Select Session Type</div>
                        <div class="session-type-grid">
                            <div class="session-type-option">
                                <input type="radio" name="session_type" id="video" value="video" checked>
                                <label for="video" class="session-type-label">
                                    <span class="session-type-icon">🎥</span>
                                    <span class="session-type-name">Video Call</span>
                                </label>
                            </div>
                            <div class="session-type-option">
                                <input type="radio" name="session_type" id="audio" value="audio">
                                <label for="audio" class="session-type-label">
                                    <span class="session-type-icon">🎙️</span>
                                    <span class="session-type-name">Audio Call</span>
                                </label>
                            </div>
                            <div class="session-type-option">
                                <input type="radio" name="session_type" id="chat" value="chat">
                                <label for="chat" class="session-type-label">
                                    <span class="session-type-icon">💬</span>
                                    <span class="session-type-name">Chat Only</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Date Selection -->
                    <div class="form-section">
                        <div class="form-section-title">Choose Date & Time</div>
                        <div class="form-group">
                            <label class="form-label">Select Date</label>
                            <input type="date" name="appointment_date" class="form-input" required min="<?php echo date('Y-m-d'); ?>" id="dateInput">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Select Time</label>
                            <div class="time-slots" id="timeSlots">
                                <?php
                                $times = ['09:00:00', '10:00:00', '11:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00'];
                                foreach ($times as $time):
                                ?>
                                    <div class="time-slot">
                                        <input type="radio" name="appointment_time" id="time_<?php echo $time; ?>" value="<?php echo $time; ?>" required>
                                        <label for="time_<?php echo $time; ?>" class="time-slot-label">
                                            <?php echo date('g:i A', strtotime($time)); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="form-section">
                        <div class="form-section-title">Additional Information</div>
                        <div class="form-group">
                            <label class="form-label">Notes (Optional)</label>
                            <textarea name="notes" class="form-textarea" placeholder="Let your therapist know what you'd like to focus on in this session..."></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;">Book Appointment</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Check availability when date changes
    document.getElementById('dateInput').addEventListener('change', function() {
        const date = this.value;
        const therapistId = <?php echo $therapist_id; ?>;

        if (date) {
            // Here you could make an AJAX call to check real-time availability
            // For now, we'll just enable all time slots
            console.log('Checking availability for: ' + date);
        }
    });

    // Form validation
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        const date = document.querySelector('input[name="appointment_date"]').value;
        const time = document.querySelector('input[name="appointment_time"]:checked');

        if (!date) {
            e.preventDefault();
            alert('Please select a date');
            return false;
        }

        if (!time) {
            e.preventDefault();
            alert('Please select a time slot');
            return false;
        }

        // Confirm booking
        const sessionType = document.querySelector('input[name="session_type"]:checked').value;
        const formattedDate = new Date(date).toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        const formattedTime = new Date('2000-01-01 ' + time.value).toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });

        if (!confirm(`Confirm booking for ${formattedDate} at ${formattedTime} (${sessionType})?`)) {
            e.preventDefault();
            return false;
        }
    });
</script>

<?php include '../includes/footer.php'; ?>